<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'cafe_id',
        'floor_element_id',
        'customer_name',
        'customer_phone',
        'status',
        'total_amount',
        'handled_by_staff_id',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
        ];
    }

    public function cafe(): BelongsTo
    {
        return $this->belongsTo(Cafe::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(FloorElement::class, 'floor_element_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}