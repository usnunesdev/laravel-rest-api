<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovementTest extends TestCase
{
    use RefreshDatabase;

    private User $writer;

    private User $reader;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->writer = User::factory()->create(['access_level' => 'writer']);
        $this->reader = User::factory()->create(['access_level' => 'reader']);
        $category = Category::query()->create(['name' => 'Estoque', 'slug' => 'estoque']);
        $this->product = Product::query()->create([
            'name' => 'Item de teste', 'sku' => 'ITEM-001', 'category_id' => $category->id,
            'price_cents' => 1000, 'active' => true, 'stock' => 0,
        ]);
    }

    public function test_repeated_idempotency_key_returns_same_movement_without_changing_stock_twice(): void
    {
        $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'in', 'quantity' => 10], ['Idempotency-Key' => 'stock-in-001'])
            ->assertCreated()->assertJsonPath('data.stock_after', 10);

        $out = $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'out', 'quantity' => 3], ['Idempotency-Key' => 'stock-out-001'])
            ->assertCreated()->assertJsonPath('data.stock_after', 7);
        $repeated = $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'out', 'quantity' => 3], ['Idempotency-Key' => 'stock-out-001'])
            ->assertOk()->assertJsonPath('data.stock_after', 7);

        $this->assertSame($out->json('data.id'), $repeated->json('data.id'));
        $this->assertSame(7, $this->product->fresh()->stock);
        $this->assertSame(2, StockMovement::query()->count());
    }

    public function test_reusing_a_key_with_a_different_request_is_a_conflict(): void
    {
        $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'in', 'quantity' => 10], ['Idempotency-Key' => 'same-key'])
            ->assertCreated();

        $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'in', 'quantity' => 11], ['Idempotency-Key' => 'same-key'])
            ->assertConflict()->assertJsonPath('code', 'idempotency_conflict');

        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertSame(1, StockMovement::query()->count());
    }

    public function test_insufficient_stock_and_inactive_product_do_not_change_history_or_balance(): void
    {
        $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'out', 'quantity' => 8], ['Idempotency-Key' => 'too-many'])
            ->assertConflict()->assertJsonPath('code', 'insufficient_stock');
        $this->assertSame(0, $this->product->fresh()->stock);
        $this->assertSame(0, StockMovement::query()->count());

        $this->product->update(['active' => false]);
        $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'in', 'quantity' => 1], ['Idempotency-Key' => 'inactive'])
            ->assertConflict()->assertJsonPath('code', 'product_inactive');
    }

    public function test_invalid_movement_and_missing_idempotency_key_are_rejected(): void
    {
        $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'out', 'quantity' => 0], ['Idempotency-Key' => 'zero'])
            ->assertUnprocessable()->assertJsonValidationErrors(['quantity']);
        $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'in', 'quantity' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors(['idempotency_key']);
    }

    public function test_reader_cannot_change_or_view_stock_movements(): void
    {
        $this->as($this->reader)->postJson($this->movementPath(), ['type' => 'in', 'quantity' => 1], ['Idempotency-Key' => 'reader'])
            ->assertForbidden();
        $this->as($this->reader)->getJson($this->historyPath())->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_product_with_history_cannot_be_deleted(): void
    {
        $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'in', 'quantity' => 2], ['Idempotency-Key' => 'history'])
            ->assertCreated();
        $this->as($this->writer)->deleteJson('/api/v1/products/'.$this->product->id)
            ->assertConflict()->assertJsonPath('code', 'product_has_movements');
    }

    public function test_movement_history_is_ordered_and_paginated(): void
    {
        foreach ([1, 2, 3] as $index) {
            $this->as($this->writer)->postJson($this->movementPath(), ['type' => 'in', 'quantity' => 1], ['Idempotency-Key' => "entry-$index"])
                ->assertCreated();
        }

        $this->as($this->reader)->getJson($this->historyPath().'?per_page=2')
            ->assertOk()->assertJsonPath('meta.total', 3)->assertJsonCount(2, 'data');
    }

    private function movementPath(): string
    {
        return '/api/v1/products/'.$this->product->id.'/movements';
    }

    private function historyPath(): string
    {
        return $this->movementPath();
    }

    private function as(User $user): self
    {
        return $this->withToken($user->createToken('test', $user->catalogAbilities())->plainTextToken);
    }
}
