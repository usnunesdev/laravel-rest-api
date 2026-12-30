<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'type' => $this->type,
            'quantity' => $this->quantity,
            'stock_after' => $this->stock_after,
            'idempotency_key' => $this->idempotency_key,
            'created_at' => $this->created_at?->utc()->toIso8601String(),
        ];
    }
}
