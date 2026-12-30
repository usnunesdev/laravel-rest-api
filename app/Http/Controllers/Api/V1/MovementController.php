<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\RecordStockMovement;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMovementRequest;
use App\Http\Requests\StoreMovementRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class MovementController extends Controller
{
    public function index(IndexMovementRequest $request, Product $product): AnonymousResourceCollection
    {
        Gate::authorize('view', $product);

        return StockMovementResource::collection(
            $product->movements()->orderByDesc('created_at')->orderByDesc('id')
                ->paginate((int) $request->validated('per_page', 20))
                ->withQueryString()
        );
    }

    public function store(StoreMovementRequest $request, Product $product, RecordStockMovement $record): JsonResponse
    {
        Gate::authorize('update', $product);
        $data = $request->safe()->only(['type', 'quantity', 'idempotency_key']);
        $movement = $record->handle(
            $request->user(),
            $product,
            $data,
            $data['idempotency_key']
        );
        $status = $movement->wasRecentlyCreated ? 201 : 200;

        return StockMovementResource::make($movement)->response()->setStatusCode($status);
    }
}
