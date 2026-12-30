<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MovementConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_two_independent_processes_cannot_sell_the_last_unit_twice(): void
    {
        $actor = User::factory()->create(['access_level' => 'writer']);
        $category = Category::query()->create(['name' => 'Concorrência', 'slug' => 'concorrencia']);
        $product = Product::query()->create([
            'name' => 'Última unidade', 'sku' => 'LAST-001', 'category_id' => $category->id,
            'price_cents' => 100, 'active' => true,
        ]);
        $product->forceFill(['stock' => 1])->save();

        $barrier = storage_path('framework/testing/movement-'.bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($barrier);
        $worker = base_path('tests/Support/record_movement_worker.php');
        $processes = [];

        try {
            foreach (['first', 'second'] as $name) {
                $process = new Process([
                    PHP_BINARY,
                    $worker,
                    (string) $product->id,
                    (string) $actor->id,
                    'concurrent-'.$name,
                    $barrier,
                    $name.'.ready',
                ], base_path(), null, null, 20);
                $process->start();
                $processes[$name] = $process;
            }

            $deadline = microtime(true) + 10;
            while (! (is_file($barrier.'/first.ready') && is_file($barrier.'/second.ready'))) {
                if (microtime(true) > $deadline) {
                    $this->fail('Both independent workers did not reach the start barrier.');
                }

                usleep(10000);
            }

            file_put_contents($barrier.'/start', 'go', LOCK_EX);

            $results = [];
            foreach ($processes as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
                $results[] = json_decode(trim($process->getOutput()), true, flags: JSON_THROW_ON_ERROR);
            }
        } finally {
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }

            File::deleteDirectory($barrier);
        }

        $this->assertCount(1, array_filter($results, fn (array $result): bool => $result['status'] === 'created'));
        $this->assertCount(1, array_filter($results, fn (array $result): bool => $result['status'] === 'insufficient_stock'));
        $this->assertCount(2, array_unique(array_column($results, 'pid')));
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(1, StockMovement::query()->where('product_id', $product->id)->count());
    }
}
