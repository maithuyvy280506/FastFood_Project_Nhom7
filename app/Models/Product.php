<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $primaryKey = 'id_product';

    public $timestamps = false;

    protected $fillable = [
        'id_category',
        'name',
        'price',
        'description',
        'image',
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

    public function isFlashSaleActive(): bool
    {
        $now = now();

        return $this->isFlashSale
            && $this->flash_sale_start_time !== null
            && $this->flash_sale_end_time !== null
            && in_array($this->flash_sale_type, [1, 2], true)
            && $this->flash_sale_value !== null
            && $this->flash_sale_start_time->lte($now)
            && $this->flash_sale_end_time->gt($now);
    }

    public function currentPrice(): int
    {
        if (! $this->isFlashSaleActive()) {
            return (int) $this->price;
        }

        $discount = $this->flash_sale_type === 1
            ? (int) round($this->price * $this->flash_sale_value / 100)
            : $this->flash_sale_value;

        return max(0, (int) $this->price - $discount);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class, 'id_product', 'id_product');
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'id_product', 'id_product');
    }
}
