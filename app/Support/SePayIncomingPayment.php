<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SePayIncomingPayment
{
    /**
     * Record a credit obtained by an authenticated webhook or the SePay transaction API.
     */
    public function record(
        int $transactionId,
        string $account,
        ?string $subAccount,
        string $bank,
        int $amount,
        string $transactionDate,
        string $content,
        string $providerCode,
        ?string $reference,
        string $source,
    ): string {
        $context = ['source' => $source, 'sepay_transaction_id' => $transactionId];
        if (! SePay::receivesTransfer($account, $subAccount, $bank)) {
            Log::warning('SePay payment requires review', $context + ['result' => 'receiving_account_mismatch']);

            return 'receiving_account_mismatch';
        }

        $code = $this->matchingCode($content, $providerCode);
        if ($code === null) {
            Log::warning('SePay payment requires review', $context + ['result' => 'missing_or_conflicting_payment_code']);

            return 'missing_or_conflicting_payment_code';
        }

        $paidAt = Date::createFromFormat('Y-m-d H:i:s', $transactionDate, 'Asia/Ho_Chi_Minh')
            ->setTimezone(config('app.timezone'));
        $reviewReference = filled($reference) ? $reference : 'SePay #'.$transactionId;

        try {
            $result = DB::transaction(function () use ($code, $paidAt, $amount, $transactionId, $reviewReference): array {
                if (str_contains($code, 'X')) {
                    $order = Order::query()->where('sepay_payment_code', $code)->lockForUpdate()->first();
                } else {
                    $order = Order::query()->lockForUpdate()->find(ltrim(substr($code, strlen(Order::CODE_PREFIX)), '0') ?: '0');
                }

                if (! $order?->isBankTransfer() || $order->paymentCode() !== $code) {
                    return ['unknown_payment_code', null, false];
                }

                $orderId = $order->getKey();
                if ((string) $order->sepay_transaction_id === (string) $transactionId) {
                    return ['duplicate', $orderId, false];
                }
                if ($order->isPaid() || $order->isRefunded() || $order->sepay_transaction_id !== null) {
                    return ['order_already_paid', $orderId, false];
                }
                if (Order::query()->where('sepay_transaction_id', $transactionId)->exists()) {
                    return ['transaction_used_by_another_order', $orderId, false];
                }

                if ($order->total_price !== $amount || $order->created_at === null || $paidAt->lt($order->created_at)) {
                    $reported = $order->payment_reported_at === null;
                    if ($reported) {
                        $order->timestamps = false;
                        $order->payment_reported_at = now();
                        $order->payment_report_reference = $reviewReference;
                        $order->saveOrFail();
                    }

                    $reason = $order->total_price !== $amount ? 'amount_mismatch' : 'transaction_before_order';

                    return [$reason, $orderId, $reported];
                }

                if ($order->status === Order::STATUS_AWAITING_PAYMENT) {
                    $order->status = Order::STATUS_PENDING;
                }
                if ($order->status === Order::STATUS_DELIVERED) {
                    // Revenue uses updated_at as the original receipt confirmation time.
                    $order->timestamps = false;
                }
                $order->paid_at = $paidAt;
                $order->sepay_transaction_id = $transactionId;
                $order->saveOrFail();

                return [$order->needsRefund() ? 'awaiting_refund' : 'confirmed', $orderId, true];
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            // The unique index arbitrates simultaneous claims on different order rows.
            $result = ['transaction_used_by_another_order', null, false];
        }

        [$outcome, $orderId, $changed] = $result;
        if ($changed) {
            DashboardOrderChanges::publish();
        }

        $context += ['order_id' => $orderId, 'result' => $outcome];
        match ($outcome) {
            'confirmed', 'awaiting_refund' => Log::info('SePay payment recorded', $context),
            'duplicate' => null,
            default => Log::warning('SePay payment requires review', $context),
        };

        return $outcome;
    }

    private function matchingCode(string $content, string $providerCode): ?string
    {
        $prefix = Order::CODE_PREFIX;
        $paymentCodePattern = '/^'.$prefix.'[0-9]{3,19}(?:X[A-F0-9]{8})?$/D';
        preg_match_all('/(?<![A-Z0-9])'.$prefix.'[0-9][A-Z0-9]*(?![A-Z0-9])/', strtoupper($content), $matches);
        $codes = array_values(array_unique($matches[0]));

        $providerCode = strtoupper(trim($providerCode));
        $providerCode = preg_match($paymentCodePattern, $providerCode)
            ? $providerCode
            : '';

        if (count($codes) > 1 || ($codes !== [] && ! preg_match($paymentCodePattern, $codes[0]))) {
            return null;
        }
        if ($codes === []) {
            return $providerCode !== '' ? $providerCode : null;
        }

        $code = $codes[0];
        // A numeric-only SePay rule may extract the legacy prefix from the full payment code.
        if ($providerCode !== '' && $providerCode !== $code && $providerCode !== explode('X', $code, 2)[0]) {
            return null;
        }

        return $code;
    }
}
