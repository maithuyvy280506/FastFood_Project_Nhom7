<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $primaryKey = 'id_promotion';

    protected $fillable = [
        'code',
        'name',
        'type',
        'value',
        'min_order_value',
        'quantity',
        'used',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'value' => 'integer',
            'min_order_value' => 'integer',
            'quantity' => 'integer',
            'used' => 'integer',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'status' => 'integer',
        ];
    }

    public function statusLabel(): string
    {
        $now = now();

        if ($this->status !== 1 || $this->end_date->lt($now)) {
            return 'Expired';
        }

        if ($this->start_date->gt($now)) {
            return 'Upcoming';
        }

        return 'Active';
    }
}
