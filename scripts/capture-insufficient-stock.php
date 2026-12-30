<?php

use App\Models\Category;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$actor = User::query()->where('email', 'editor@catalogo.test')->firstOrFail();
$token = $actor->createToken('capture-local', $actor->catalogAbilities())->plainTextToken;
$category = Category::query()->where('active', true)->orderBy('id')->firstOrFail();

$send = function (string $method, string $path, array $body = [], ?string $key = null) use ($kernel, $token) {
    $server = [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer '.$token,
    ];

    if ($key !== null) {
        $server['HTTP_IDEMPOTENCY_KEY'] = $key;
    }

    $request = Request::create(
        'http://localhost'.$path,
        $method,
        server: $server,
        content: json_encode($body, JSON_THROW_ON_ERROR)
    );
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);

    return $response;
};

$productResponse = $send('POST', '/api/v1/products', [
    'name' => 'Exemplo de saldo insuficiente',
    'sku' => 'CAP-'.strtoupper(bin2hex(random_bytes(4))),
    'category_id' => $category->id,
    'price_cents' => 1200,
    'active' => true,
]);
$product = json_decode($productResponse->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];
$path = '/api/v1/products/'.$product['id'].'/movements';

$send('POST', $path, ['type' => 'in', 'quantity' => 1], 'capture-in-'.bin2hex(random_bytes(6)));
$response = $send('POST', $path, ['type' => 'out', 'quantity' => 2], 'capture-out-'.bin2hex(random_bytes(6)));

echo json_encode([
    'method' => 'POST',
    'path' => $path,
    'status' => $response->getStatusCode(),
    'body' => json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
