<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class RefundReconciliation
{
    public static function verify(Order $order, string $reference, int $amount): string
    {
        $token = trim((string) config('refund_reconciliation.token'));
        $account = trim((string) config('refund_reconciliation.account'));
        if ($token === '' || $account === '') {
            throw new RuntimeException('Chưa cấu hình API tra cứu SePay và tài khoản cửa hàng.');
        }
        if (!$order->needsRefund() || $amount <= 0 || $amount !== (int) $order->total_price) {
            throw new RuntimeException('Đơn không đủ điều kiện hoàn tiền hoặc số tiền không khớp.');
        }
        $reference = trim($reference);
        if ($reference === '') {
            throw new RuntimeException('Vui lòng nhập mã giao dịch hoàn tiền.');
        }
        $originalId = (string) $order->sepay_transaction_id;
        if (!ctype_digit($originalId)) {
            throw new RuntimeException('Thiếu ID giao dịch tiền vào SePay. Cần tra soát khoản tiền vào trước.');
        }
        $http = Http::withToken($token)->acceptJson()->connectTimeout(5)->timeout(12)
            ->withOptions(['allow_redirects' => false]);
        $base = 'https://my.sepay.vn/userapi/transactions/';

        // Xác minh khoản thanh toán ban đầu.
        $incoming = $http->get($base.'details/'.$originalId);
        $original = $incoming->json('transaction');
        if (!$incoming->successful() || (int) $incoming->json('status') !== 200 || !is_array($original)
            || (string) ($original['id'] ?? '') !== $originalId
            || (string) ($original['account_number'] ?? '') !== $account
            || !self::matchesAmount($original['amount_in'] ?? null, $amount)
            || !self::matchesAmount($original['amount_out'] ?? null, 0)) {
            throw new RuntimeException('Không xác minh được khoản tiền vào đúng số tiền và tài khoản của đơn.');
        }

        // Tìm giao dịch hoàn tiền theo mã tham chiếu chính xác.
        $response = $http->get($base.'list', [
            'reference_number' => $reference,
            'account_number' => $account,
            'limit' => 100,
        ]);
        if (!$response->successful() || (int) $response->json('status') !== 200
            || !is_array($response->json('transactions'))) {
            throw new RuntimeException('SePay chưa trả về dữ liệu giao dịch hợp lệ. Chưa ghi nhận hoàn tiền.');
        }
        $matches = array_values(array_filter($response->json('transactions'), static function ($row) use ($reference, $account) {
            return is_array($row)
                && strcasecmp((string) ($row['reference_number'] ?? ''), $reference) === 0
                && (string) ($row['account_number'] ?? '') === $account;
        }));
        if (count($matches) !== 1) {
            throw new RuntimeException('Không tìm thấy duy nhất một giao dịch có mã tham chiếu này trên SePay.');
        }
        $row = $matches[0];
        if (!self::matchesAmount($row['amount_out'] ?? null, $amount)
            || !self::matchesAmount($row['amount_in'] ?? null, 0)) {
            throw new RuntimeException('Giao dịch không phải tiền ra hoặc số tiền thực chuyển không khớp.');
        }

        // Không kiểm tra nội dung chuyển khoản (transaction_content).
        // Giữ kiểm tra thời điểm giao dịch như code cũ.
        $outDate = strtotime((string) ($row['transaction_date'] ?? ''));
        $inDate = strtotime((string) ($original['transaction_date'] ?? ''));
        if ($outDate === false || $inDate === false || $outDate < $inDate
            || $outDate < $order->updated_at->getTimestamp()) {
            throw new RuntimeException('Thời điểm giao dịch tiền ra không hợp lệ. Cần kiểm tra thời điểm hủy và cập nhật đơn hàng.');
        }
        return strtoupper((string) $row['reference_number']);
    }

    private static function matchesAmount(mixed $value, int $expected): bool
    {
        if (!is_string($value) && !is_int($value)) return false;
        $value = (string) $value;
        return preg_match('/^([0-9]+)(?:\.0+)?$/D', $value, $m) === 1
            && (ltrim($m[1], '0') ?: '0') === (string) $expected;
    }
}
