<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Queries\ProductQuery;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(IndexProductRequest $request, ProductQuery $products): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Product::class);

        return ProductResource::collection($products->paginate($request->validated()));
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        Gate::authorize('create', Product::class);

        try {
            $product = Product::query()->create($request->safe()->only([
                'name', 'sku', 'category_id', 'price_cents', 'active',
            ]))->refresh()->load('category');
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23505' && str_contains($exception->getMessage(), 'products_sku_unique')) {
                throw new ApiException(409, 'sku_conflict', 'Já existe um produto com este SKU.');
            }

            throw $exception;
        }

        return ProductResource::make($product)
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.v1.products.show', $product));
    }

    public function show(Product $product): ProductResource
    {
        Gate::authorize('view', $product);

        return ProductResource::make($product->load('category'));
    }

    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        Gate::authorize('update', $product);

        try {
            $product->fill($request->safe()->only([
                'name', 'sku', 'category_id', 'price_cents', 'active',
            ]))->save();
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23505' && str_contains($exception->getMessage(), 'products_sku_unique')) {
                throw new ApiException(409, 'sku_conflict', 'Já existe um produto com este SKU.');
            }

            throw $exception;
        }

        return ProductResource::make($product->load('category'));
    }

    public function destroy(Product $product): JsonResponse
    {
        Gate::authorize('delete', $product);

        if ($product->movements()->exists()) {
            throw new ApiException(409, 'product_has_movements', 'Desative o produto para preservar o histórico de estoque.');
        }

        $product->delete();

        return response()->json(null, 204);
    }
}
