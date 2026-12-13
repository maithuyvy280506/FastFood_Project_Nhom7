<?php

namespace App\Console\Commands;

use App\Support\SePay;
use App\Support\SePayIncomingPayment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

#[Signature('sepay:reconcile {transaction? : SePay transaction ID} {--reference= : Bank reference number}')]
#[Description('Verify a missed incoming payment using the SePay User API v1')]
class ReconcileSePayPayment extends Command
{
    public function handle(SePayIncomingPayment $payments): int
    {
        $transaction = $this->argument('transaction');
        $reference = $this->option('reference');
        if (($transaction === null) === ($reference === null)
            || ($transaction !== null && ! preg_match('/^[1-9][0-9]{0,18}$/D', $transaction))
            || ($reference !== null && ! preg_match('/^[A-Za-z0-9._-]{1,100}$/D', $reference))) {
            $this->error('Nhập ID giao dịch SePay hoặc --reference với mã tham chiếu ngân hàng.');

            return self::INVALID;
        }

        $token = trim((string) config('refund_reconciliation.token'));
        if ($token === '' || ! SePay::isConfigured()) {
            $this->error('Cần cấu hình tài khoản nhận và SEPAY_RECONCILIATION_TOKEN có quyền đọc giao dịch User API v1.');

            return self::FAILURE;
        }
        if (! Cache::add('sepay:incoming-reconciliation', true, 2)) {
            $this->error('SePay vừa được truy vấn. Vui lòng chờ trước khi tra soát tiếp.');

            return self::FAILURE;
        }

        $account = (string) config('services.sepay.account_number');
        $endpoint = 'https://my.sepay.vn/userapi/transactions/';
        $path = $transaction !== null ? 'details/'.$transaction : 'list';
        $filters = $reference !== null ? ['reference_number' => $reference, 'account_number' => $account, 'limit' => 2] : [];

        try {
            $response = Http::withToken($token)->acceptJson()->connectTimeout(5)->timeout(12)
                ->withoutRedirecting()
                ->get($endpoint.$path, $filters);
        } catch (ConnectionException) {
            $this->error('Chưa kết nối được với SePay. Chưa ghi nhận khoản tiền.');

            return self::FAILURE;
        }

        if ($response->status() === 429) {
            $retryAfter = max(2, (int) $response->header('x-sepay-userapi-retry-after'));
            Cache::put('sepay:incoming-reconciliation', true, $retryAfter);
            $this->error('SePay giới hạn truy vấn. Thử lại sau '.$retryAfter.' giây.');

            return self::FAILURE;
        }
        if (! $response->successful() || (int) $response->json('status') !== 200) {
            $this->error('SePay chưa trả dữ liệu hợp lệ (HTTP '.$response->status().').');

            return self::FAILURE;
        }

        if ($transaction !== null) {
            $row = $response->json('transaction');
            if (! is_array($row) || (string) ($row['id'] ?? '') !== $transaction) {
                $this->error('ID giao dịch trả về không khớp.');

                return self::FAILURE;
            }
        } else {
            $rows = $response->json('transactions');
            if (! is_array($rows) || count($rows) !== 1) {
                $this->error('Cần tìm được đúng một giao dịch theo mã tham chiếu.');

                return self::FAILURE;
            }
            $row = array_values($rows)[0];
            if (! is_array($row) || strcasecmp((string) ($row['reference_number'] ?? ''), $reference) !== 0) {
                $this->error('Mã tham chiếu ngân hàng trả về không khớp.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make($row, [
            'id' => ['required', 'integer', 'min:1'],
            'account_number' => ['required', 'string', 'max:64'],
            'bank_brand_name' => ['required', 'string', 'max:100'],
            'sub_account' => ['nullable', 'string', 'max:64'],
            'transaction_date' => ['required', 'date_format:Y-m-d H:i:s'],
            'transaction_content' => ['nullable', 'string', 'max:1000'],
            'code' => ['nullable', 'string', 'max:100'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'amount_in' => ['required', 'regex:/^[0-9]+(?:\.0+)?$/D'],
            'amount_out' => ['required', 'regex:/^0+(?:\.0+)?$/D'],
        ]);
        $amount = (int) ($row['amount_in'] ?? 0);
        if ($validator->fails() || $amount <= 0 || (string) $amount !== ltrim(explode('.', (string) $row['amount_in'], 2)[0], '0')) {
            $this->error('Dữ liệu chưa chứng minh được đây là giao dịch tiền vào hợp lệ.');

            return self::FAILURE;
        }
        $transfer = $validator->validated();

        $result = $payments->record(
            (int) $transfer['id'],
            $transfer['account_number'],
            $transfer['sub_account'] ?? null,
            $transfer['bank_brand_name'],
            $amount,
            $transfer['transaction_date'],
            $transfer['transaction_content'] ?? '',
            $transfer['code'] ?? '',
            $transfer['reference_number'] ?? null,
            'user_api_v1',
        );

        return match ($result) {
            'confirmed' => $this->finish('Đã xác minh và ghi nhận thanh toán.'),
            'awaiting_refund' => $this->finish('Đã xác minh khoản tiền vào. Đơn đã hủy đang chờ hoàn tiền.'),
            'duplicate' => $this->finish('Giao dịch đã được ghi nhận trước đó.'),
            default => $this->finish('Cần tra soát thêm. Kết quả: '.$result, self::FAILURE),
        };
    }

    private function finish(string $message, int $status = self::SUCCESS): int
    {
        $this->line($message);

        return $status;
    }
}
