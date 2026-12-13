<?php

namespace App\Models;

use App\Support\DatabaseSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 0;
    public const STATUS_PREPARING = 1;
    public const STATUS_DELIVERING = 2;
    public const STATUS_DELIVERED = 3;
    public const STATUS_CANCELLED = 4;
    public const STATUS_AWAITING_PAYMENT = 5;
    public const STATUS_AWAITING_RECEIPT = 6;

    public const PAYMENT_COD = 1;
    public const PAYMENT_BANK_TRANSFER = 2;
    public const CODE_PREFIX = 'DH';

    protected $primaryKey = 'id_order';
    protected $hidden = ['refund_account', 'payment_report_reference'];
    protected $fillable = [
        'id_user', 'customer_name', 'customer_phone', 'customer_address',
        'id_promotion', 'discount_amount', 'total_price', 'note',
        'shipping_fee', 'status', 'method',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'method' => 'integer',
            'discount_amount' => 'integer',
            'total_price' => 'integer',
            'shipping_fee' => 'integer',
            'paid_at' => 'datetime',
            'payment_reported_at' => 'datetime',
            'refunded_at' => 'datetime',
            'refund_account' => 'encrypted:array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function details(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'id_order', 'id_order');
    }

    public function orderCode(): string
    {
        return self::CODE_PREFIX.str_pad((string) $this->getKey(), 3, '0', STR_PAD_LEFT);
    }

    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        return DatabaseSearch::apply($query, ltrim($keyword, '#'), ['customer_name', 'customer_phone', 'id_order'], [
            DatabaseSearch::numberCode($query, 'id_order', self::CODE_PREFIX),
            DatabaseSearch::formattedDate($query, 'created_at'),
        ]);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Chờ xác nhận',
            self::STATUS_PREPARING => 'Đang chuẩn bị',
            self::STATUS_DELIVERING => 'Đang giao',
            self::STATUS_DELIVERED => 'Đã nhận món',
            self::STATUS_CANCELLED => 'Đã hủy',
            self::STATUS_AWAITING_PAYMENT => 'Chờ thanh toán',
            self::STATUS_AWAITING_RECEIPT => 'Đã giao - Chờ khách xác nhận',
            default => 'Không xác định',
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => '#e67e22',
            self::STATUS_PREPARING => '#3498db',
            self::STATUS_DELIVERING => '#9b59b6',
            self::STATUS_DELIVERED => '#27ae60',
            self::STATUS_CANCELLED => '#e74c3c',
            self::STATUS_AWAITING_PAYMENT, self::STATUS_AWAITING_RECEIPT => '#b45309',
            default => '#7f8c8d',
        };
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_AWAITING_PAYMENT], true) && (! $this->isPaid() || $this->isBankTransfer());
    }

    public function isBankTransfer(): bool
    {
        return $this->method === self::PAYMENT_BANK_TRANSFER;
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function paymentCode(): string
    {
        return $this->sepay_payment_code ?? $this->orderCode();
    }

    public function trackingVersion(): string
    {
        return hash('sha256', json_encode([
            $this->status,
            $this->isPaid(),
            $this->isRefunded(),
            $this->payment_reported_at !== null,
            $this->getRawOriginal('refund_account') !== null,
        ], JSON_THROW_ON_ERROR));
    }

    public function isRefunded(): bool
    {
        return $this->refunded_at !== null;
    }

    public function needsRefund(): bool
    {
        return $this->status === self::STATUS_CANCELLED && $this->isBankTransfer() && $this->isPaid() && ! $this->isRefunded();
    }

    public function refundMemo(): string
    {
        return 'Hoàn tiền '.$this->orderCode();
    }

    public function canPayByBankTransfer(): bool
    {
        return $this->isBankTransfer() && ! $this->isPaid() && $this->status !== self::STATUS_CANCELLED;
    }

    public function canReportPayment(): bool
    {
        return $this->isBankTransfer() && ! $this->isPaid() && $this->total_price > 0;
    }

    public function paymentStatusLabel(): string
    {
        return match (true) {
            $this->isRefunded() => 'Đã hoàn tiền',
            $this->needsRefund() => 'Chờ hoàn tiền',
            $this->isPaid() => 'Đã thanh toán',
            $this->payment_reported_at !== null => 'Đang đối soát thanh toán',
            $this->status === self::STATUS_CANCELLED => 'Chưa thanh toán',
            $this->method === self::PAYMENT_COD && $this->status !== self::STATUS_DELIVERED => 'Chưa thanh toán',
            default => 'Chờ xác nhận thanh toán',
        };
    }
}
