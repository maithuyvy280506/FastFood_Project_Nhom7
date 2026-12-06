<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $table = 'products';

    protected $primaryKey = 'id_product';

    public $timestamps = false;

    const FLASH_SALE_PERCENT = 1;

    const FLASH_SALE_FIXED = 2;

    protected $fillable = [
        'id_category',
        'name',
        'price',
        'description',
        'image',
        'variants',
        'is_active',
        'isFlashSale',
        'flash_sale_start_time',
        'flash_sale_end_time',
        'flash_sale_type',
        'flash_sale_value',
    ];

    protected function casts(): array
    {
        return [
            'isFlashSale' => 'boolean',
            'is_active' => 'boolean',
            'price' => 'integer',
            'flash_sale_start_time' => 'datetime',
            'flash_sale_end_time' => 'datetime',
            'flash_sale_type' => 'integer',
            'flash_sale_value' => 'integer',
            'variants' => 'array',
        ];
    }

    // ==================== TRẠNG THÁI FLASH SALE ====================

    public function flashSaleStatus(): string
    {
        $now = now();

        if (! $this->flash_sale_start_time || ! $this->flash_sale_end_time) {
            return 'inactive';
        }

        if ($this->flash_sale_end_time->lte($this->flash_sale_start_time)) {
            return 'invalid';
        }

        if ($now->gte($this->flash_sale_end_time)) {
            return 'expired';
        }

        if (! $this->isFlashSale || ! $this->is_active) {
            return 'inactive';
        }

        if (! in_array($this->flash_sale_type, [
            self::FLASH_SALE_PERCENT,
            self::FLASH_SALE_FIXED,
        ], true)) {
            return 'invalid';
        }

        if ($this->flash_sale_value === null || $this->flash_sale_value <= 0) {
            return 'invalid';
        }

        if (
            $this->flash_sale_type === self::FLASH_SALE_PERCENT
            && $this->flash_sale_value > 100
        ) {
            return 'invalid';
        }

        if (
            $this->flash_sale_type === self::FLASH_SALE_FIXED
            && $this->flash_sale_value > $this->price
        ) {
            return 'invalid';
        }

        if ($now->lt($this->flash_sale_start_time)) {
            return 'upcoming';
        }

        return 'active';
    }

    // ==================== TÊN TRẠNG THÁI ====================

    public function flashSaleStatusLabel(): string
    {
        return match ($this->flashSaleStatus()) {
            'upcoming' => 'Sắp diễn ra',
            'active' => 'Đang diễn ra',
            'expired' => 'Đã kết thúc',
            'invalid' => 'Không hợp lệ',
            default => 'Không hoạt động',
        };
    }

    // ==================== MÀU TRẠNG THÁI ====================

    public function flashSaleStatusColor(): string
    {
        return match ($this->flashSaleStatus()) {
            'upcoming' => '#d97706',
            'active' => '#16a34a',
            'expired' => '#dc2626',
            'invalid' => '#dc2626',
            default => '#64748b',
        };
    }

    public function isFlashSaleActive(): bool
    {
        return $this->flashSaleStatus() === 'active';
    }

    public function isFlashSaleUpcoming(): bool
    {
        return $this->flashSaleStatus() === 'upcoming';
    }

    public function isFlashSaleExpired(): bool
    {
        return $this->flashSaleStatus() === 'expired';
    }

    // ==================== KIỂM TRA MÓN ĐÃ CÓ LỊCH SALE ====================

    public function hasPendingFlashSale(): bool
    {
        return $this->isFlashSale
            && $this->flash_sale_end_time !== null
            && $this->flash_sale_end_time->gt(now());
    }

    // ==================== TÍNH GIÁ SAU KHI GIẢM ====================

    public function flashSaleDiscount(): int
    {
        if (! $this->isFlashSaleActive()) {
            return 0;
        }

        $price = max(0, (int) $this->price);
        $value = max(0, (int) $this->flash_sale_value);

        $discount = match ($this->flash_sale_type) {
            self::FLASH_SALE_PERCENT => (int) round($price * $value / 100),

            self::FLASH_SALE_FIXED => $value,

            default => 0,
        };

        return min($price, max(0, $discount));
    }

    public function currentPrice(): int
    {
        return max(
            0,
            (int) $this->price - $this->flashSaleDiscount()
        );
    }

    public function imageUrl(): ?string
    {
        $path = str_replace('\\', '/', trim((string) $this->image));
        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $path = ltrim($path, '/');
        if (Str::startsWith($path, 'storage/app/public/')) {
            return asset('storage/'.Str::after($path, 'storage/app/public/'));
        }

        if (Str::startsWith($path, 'public/')) {
            return asset(Str::after($path, 'public/'));
        }

        if (Str::startsWith($path, 'storage/') || is_file(public_path($path))) {
            return asset($path);
        }

        return asset('storage/'.$path);
    }

    // ==================== QUAN HỆ DATABASE ====================

    public function carts(): HasMany
    {
        return $this->hasMany(
            Cart::class,
            'id_product',
            'id_product'
        );
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(
            OrderDetail::class,
            'id_product',
            'id_product'
        );
    }
}
