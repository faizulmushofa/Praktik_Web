<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $table = 'orders';

    protected $fillable = [
        'user_id',
        'invoice_number',
        'customer_name',
        'customer_phone',
        'customer_address',
        'customer_postal_code',
        'items',
        'subtotal',
        'shipping_cost',
        'discount_amount',
        'courier',
        'payment_method',
        'voucher_code',
        'tracking_number',
        'estimated_arrival',
        'grand_total',
        'status',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'items' => 'array',
            'subtotal' => 'integer',
            'shipping_cost' => 'integer',
            'discount_amount' => 'integer',
            'grand_total' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
