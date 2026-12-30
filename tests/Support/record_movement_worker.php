<?php

use App\Actions\RecordStockMovement;
use App\Exceptions\ApiException;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$productId, $userId, $key, $barrier, $readyName] = array_slice($argv, 1);

try {
    $product = Product::query()->findOrFail((int) $productId);
    $actor = User::query()->findOrFail((int) $userId);
    file_put_contents($barrier.DIRECTORY_SEPARATOR.$readyName, (string) getmypid(), LOCK_EX);

    $startedAt = microtime(true);
    while (! file_exists($barrier.DIRECTORY_SEPARATOR.'start')) {
        if (microtime(true) - $startedAt > 10) {
            throw new RuntimeException('The concurrency barrier timed out.');
        }

        usleep(10000);
    }

    try {
        $movement = app(RecordStockMovement::class)->handle(
            $actor,
            $product,
            ['type' => 'out', 'quantity' => 1],
            $key
        );

        echo json_encode(['status' => 'created', 'movement_id' => $movement->id, 'pid' => getmypid()], JSON_THROW_ON_ERROR);
    } catch (ApiException $exception) {
        echo json_encode(['status' => $exception->errorCode, 'http_status' => $exception->status, 'pid' => getmypid()], JSON_THROW_ON_ERROR);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage());
    exit(1);
}
