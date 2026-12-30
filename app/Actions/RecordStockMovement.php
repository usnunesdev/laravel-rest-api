<?php

namespace App\Actions;

use App\Exceptions\ApiException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordStockMovement
{
    public function handle(User $actor, Product $product, array $input, string $key): StockMovement
    {
        return DB::transaction(function () use ($actor, $product, $input, $key): StockMovement {
            $lockedProduct = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $existing = StockMovement::query()
                ->where('user_id', $actor->getKey())
                ->where('product_id', $lockedProduct->getKey())
                ->where('idempotency_key', $key)
                ->first();

            if ($existing) {
                if ($existing->type !== $input['type'] || $existing->quantity !== (int) $input['quantity']) {
                    throw new ApiException(409, 'idempotency_conflict', 'A chave já foi usada com outra movimentação.');
                }

                return $existing;
            }

            if (! $lockedProduct->active) {
                throw new ApiException(409, 'product_inactive', 'Produtos inativos não aceitam movimentações.');
            }

            $quantity = (int) $input['quantity'];
            $stockAfter = $input['type'] === 'in'
                ? $lockedProduct->stock + $quantity
                : $lockedProduct->stock - $quantity;

            if ($stockAfter < 0) {
                throw new ApiException(409, 'insufficient_stock', 'O saldo disponível não atende à saída solicitada.');
            }

            $movement = StockMovement::query()->create([
                'product_id' => $lockedProduct->getKey(),
                'user_id' => $actor->getKey(),
                'type' => $input['type'],
                'quantity' => $quantity,
                'stock_after' => $stockAfter,
                'idempotency_key' => $key,
            ]);

            $lockedProduct->forceFill(['stock' => $stockAfter])->save();

            return $movement;
        }, attempts: 3);
    }
}
