<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductCode extends Model
{
    protected $table = 'product_codes';

    protected $fillable = [
        'batch_id',
        'unique_code',
        'claimed_by_user_id',
        'claimed_at',
        'scan_count',
    ];

    protected function casts(): array
    {
        return [
            'batch_id' => 'integer',
            'claimed_by_user_id' => 'integer',
            'claimed_at' => 'datetime',
            'scan_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function claimer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by_user_id');
    }
}
