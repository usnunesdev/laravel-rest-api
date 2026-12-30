<?php

namespace App\Queries;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProductQuery
{
    private const SORTABLE = ['name', 'price_cents', 'created_at'];

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Product::query()->with('category');

        if (filled($filters['q'] ?? null)) {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($filters['q'])).'%';
            $query->where(function (Builder $query) use ($term): void {
                $query->whereRaw("name ILIKE ? ESCAPE '\\'", [$term])
                    ->orWhereRaw("sku ILIKE ? ESCAPE '\\'", [$term]);
            });
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (array_key_exists('active', $filters)) {
            $query->where('active', filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN));
        }

        if (isset($filters['min_price_cents'])) {
            $query->where('price_cents', '>=', $filters['min_price_cents']);
        }

        if (isset($filters['max_price_cents'])) {
            $query->where('price_cents', '<=', $filters['max_price_cents']);
        }

        $sort = $filters['sort'] ?? '-created_at';
        $descending = str_starts_with($sort, '-');
        $column = ltrim($sort, '-');

        if (! in_array($column, self::SORTABLE, true)) {
            $column = 'created_at';
        }

        $direction = $descending ? 'desc' : 'asc';

        return $query->orderBy($column, $direction)
            ->orderBy('id', $direction)
            ->paginate((int) ($filters['per_page'] ?? 20), ['*'], 'page', (int) ($filters['page'] ?? 1))
            ->withQueryString();
    }
}
