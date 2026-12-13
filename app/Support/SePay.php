<?php

namespace App\Support;

use App\Models\Order;

class SePay
{
    public static function isConfigured(): bool
    {
        return filled(config('services.sepay.bank_code')) && filled(config('services.sepay.account_number'));
    }

    /**
     * @return array{qrUrl: string, bank: string, accountNumber: string, accountName: string, content: string}|null
     */
    public static function paymentDetails(Order $order): ?array
    {
        if (! $order->canPayByBankTransfer() || $order->total_price <= 0 || ! self::isConfigured()) {
            return null;
        }

        $bank = (string) config('services.sepay.bank_code');
        $accountNumber = (string) (config('services.sepay.virtual_account') ?: config('services.sepay.account_number'));
        $content = trim(config('services.sepay.transfer_prefix').' '.$order->paymentCode());

        return [
            'qrUrl' => 'https://vietqr.app/img?'.http_build_query([
                'acc' => $accountNumber,
                'bank' => $bank,
                'amount' => $order->total_price,
                'des' => $content,
                'template' => 'qronly',
            ], '', '&', PHP_QUERY_RFC3986),
            'bank' => $bank,
            'accountNumber' => $accountNumber,
            'accountName' => (string) config('services.sepay.account_name'),
            'content' => $content,
        ];
    }

    public static function receivesTransfer(string $accountNumber, ?string $subAccount, string $bank): bool
    {
        $virtualAccount = config('services.sepay.virtual_account');
        $expectedBank = config('services.sepay.bank_gateway') ?: config('services.sepay.bank_code');

        if (! self::isConfigured()
            || $accountNumber !== (string) config('services.sepay.account_number')
            || self::normalizeBank($bank) !== self::normalizeBank((string) $expectedBank)) {
            return false;
        }

        if ((string) $virtualAccount === $accountNumber) {
            return blank($subAccount) || $subAccount === $accountNumber;
        }

        return blank($virtualAccount) || $subAccount === (string) $virtualAccount;
    }

    private static function normalizeBank(string $bank): string
    {
        $name = preg_replace('/[^A-Z0-9]/', '', strtoupper($bank));

        return $name === 'MB' ? 'MBBANK' : $name;
    }
}
