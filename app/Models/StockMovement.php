<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'product_id', 'user_id', 'type', 'quantity', 'stock_after', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'stock_after' => 'integer', 'created_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Movimentos de estoque são imutáveis.'));
        static::deleting(fn () => throw new LogicException('Movimentos de estoque são imutáveis.'));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
