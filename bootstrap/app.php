<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\ForceJsonApi;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(ForceJsonApi::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/v1', 'api/v1/*')) {
                return null;
            }

            if ($exception instanceof ApiException) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'code' => $exception->errorCode,
                ], $exception->status);
            }

            if ($exception instanceof ValidationException) {
                return response()->json([
                    'message' => 'Os dados enviados são inválidos.',
                    'code' => 'validation_failed',
                    'errors' => $exception->errors(),
                ], 422);
            }

            $status = match (true) {
                $exception instanceof AuthenticationException => 401,
                $exception instanceof AuthorizationException => 403,
                $exception instanceof ModelNotFoundException => 404,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };

            [$code, $message] = match ($status) {
                401 => ['unauthenticated', 'Autenticação necessária.'],
                403 => ['forbidden', 'Você não tem permissão para esta operação.'],
                404 => ['not_found', 'Recurso não encontrado.'],
                409 => ['conflict', 'A operação não pode ser concluída no estado atual.'],
                422 => ['validation_failed', 'Os dados enviados são inválidos.'],
                429 => ['rate_limited', 'Limite de tentativas excedido.'],
                default => ['internal_error', 'Não foi possível concluir a solicitação.'],
            };

            return response()->json(['message' => $message, 'code' => $code], $status);
        });
    })->create();
