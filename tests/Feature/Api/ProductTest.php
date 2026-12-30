<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private User $writer;

    private User $reader;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->writer = User::factory()->create(['access_level' => 'writer']);
        $this->reader = User::factory()->create(['access_level' => 'reader']);
        $this->category = Category::query()->create(['name' => 'Informática', 'slug' => 'informatica']);
    }

    public function test_writer_can_create_read_update_and_delete_a_product(): void
    {
        $response = $this->as($this->writer)->postJson('/api/v1/products', [
            'name' => 'Monitor 27 polegadas',
            'sku' => ' MON-027 ',
            'category_id' => $this->category->id,
            'price_cents' => 129900,
            'active' => true,
        ])->assertCreated()
            ->assertHeader('Location')
            ->assertJsonPath('data.sku', 'MON-027')
            ->assertJsonPath('data.stock', 0)
            ->assertJsonPath('data.price_cents', 129900);

        $id = $response->json('data.id');
        $this->as($this->writer)->getJson("/api/v1/products/$id")
            ->assertOk()->assertJsonPath('data.category.name', 'Informática');

        $this->as($this->writer)->patchJson("/api/v1/products/$id", ['name' => 'Monitor profissional'])
            ->assertOk()->assertJsonPath('data.name', 'Monitor profissional')
            ->assertJsonPath('data.price_cents', 129900);

        $this->as($this->writer)->putJson("/api/v1/products/$id", [
            'name' => 'Monitor profissional',
            'sku' => 'MON-027',
            'category_id' => $this->category->id,
            'price_cents' => 139900,
            'active' => false,
        ])->assertOk()->assertJsonPath('data.active', false)
            ->assertJsonPath('data.price_cents', 139900);

        $this->as($this->writer)->deleteJson("/api/v1/products/$id")->assertNoContent();
        $this->as($this->writer)->getJson("/api/v1/products/$id")->assertNotFound();
    }

    public function test_product_input_is_normalized_and_rejects_invalid_values(): void
    {
        $this->as($this->writer)->postJson('/api/v1/products', [
            'name' => 'SSD externo',
            'sku' => '  ssd-001  ',
            'category_id' => $this->category->id,
            'price_cents' => -1,
            'active' => true,
            'stock' => 100,
        ])->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['price_cents', 'stock']);

        $this->as($this->writer)->postJson('/api/v1/products', [
            'name' => 'SSD externo',
            'sku' => '  ssd-001  ',
            'category_id' => $this->category->id,
            'price_cents' => 49900,
            'active' => true,
        ])->assertCreated()->assertJsonPath('data.sku', 'SSD-001');

        $this->as($this->writer)->postJson('/api/v1/products', [
            'name' => 'Outro SSD',
            'sku' => 'ssd-001',
            'category_id' => $this->category->id,
            'price_cents' => 50000,
            'active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['sku']);

        $this->as($this->writer)->postJson('/api/v1/products', [
            'name' => 'Produto inválido',
            'sku' => 'INV-001',
            'category_id' => 999999,
            'price_cents' => 100,
            'active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['category_id']);
    }

    public function test_put_requires_complete_representation_and_patch_updates_only_sent_fields(): void
    {
        $product = $this->makeProduct();

        $this->as($this->writer)->putJson('/api/v1/products/'.$product->id, ['name' => 'Parcial'])
            ->assertUnprocessable()->assertJsonValidationErrors(['sku', 'category_id', 'price_cents', 'active']);

        $this->as($this->writer)->patchJson('/api/v1/products/'.$product->id, [])
            ->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->as($this->writer)->patchJson('/api/v1/products/'.$product->id, ['active' => false])
            ->assertOk()->assertJsonPath('data.active', false)
            ->assertJsonPath('data.name', $product->name);
    }

    public function test_reader_can_list_but_cannot_write_and_anonymous_access_is_denied(): void
    {
        $product = $this->makeProduct();
        $this->as($this->reader)->getJson('/api/v1/products')->assertOk();
        $this->as($this->reader)->postJson('/api/v1/products', [
            'name' => 'Bloqueado', 'sku' => 'NO-001', 'category_id' => $this->category->id,
            'price_cents' => 100, 'active' => true,
        ])->assertForbidden()->assertJsonPath('code', 'forbidden');
        $this->as($this->reader)->patchJson('/api/v1/products/'.$product->id, ['name' => 'Bloqueado'])
            ->assertForbidden();
        $this->flushHeaders();
        Auth::forgetGuards();
        $this->getJson('/api/v1/products')->assertUnauthorized();
    }

    public function test_search_filters_false_and_stable_pagination_are_preserved(): void
    {
        $inactive = $this->makeProduct(['name' => 'Adaptador USB', 'sku' => 'USB-100', 'active' => false, 'price_cents' => 3000]);
        $this->makeProduct(['name' => 'Adaptador USB', 'sku' => 'USB-200', 'active' => false, 'price_cents' => 3000]);
        $this->makeProduct(['name' => 'Teclado', 'sku' => 'TEC-001', 'active' => true, 'price_cents' => 8000]);

        $response = $this->as($this->reader)->getJson('/api/v1/products?q=usb&active=0&sort=name&per_page=1&page=1')
            ->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('data.0.active', false);
        $firstId = $response->json('data.0.id');
        $secondId = $this->as($this->reader)->getJson('/api/v1/products?q=usb&active=0&sort=name&per_page=1&page=2')
            ->assertOk()->json('data.0.id');

        $this->assertNotSame($firstId, $secondId);
        $this->assertStringContainsString('active=0', $response->json('links.next'));
        $this->as($this->reader)->getJson('/api/v1/products?sort=unknown')->assertUnprocessable()
            ->assertJsonValidationErrors(['sort']);
    }

    public function test_category_endpoint_returns_only_active_catalog_categories(): void
    {
        Category::query()->create(['name' => 'Desativada', 'slug' => 'desativada', 'active' => false]);

        $this->as($this->reader)->getJson('/api/v1/categories')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'informatica');
    }

    private function makeProduct(array $attributes = []): Product
    {
        return Product::query()->create(array_merge([
            'name' => 'Teclado mecânico',
            'sku' => 'TEC-'.strtoupper(fake()->unique()->bothify('###??')),
            'category_id' => $this->category->id,
            'price_cents' => 25000,
            'active' => true,
            'stock' => 0,
        ], $attributes));
    }

    private function as(User $user): self
    {
        $token = $user->createToken('test', $user->catalogAbilities())->plainTextToken;

        return $this->withToken($token);
    }
}
