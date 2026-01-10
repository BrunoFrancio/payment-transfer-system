<?php

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\NotificationFailedException;
use App\Exceptions\PayeeNotFoundException;
use App\Exceptions\RetailerCannotSendException;
use App\Exceptions\UnauthorizedTransferException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $buildJsonResponse = function (string $error, string $message, int $status, array $extra = []): \Illuminate\Http\JsonResponse {
            return response()->json(
                array_merge([
                    'error' => $error,
                    'message' => $message,
                ], $extra),
                $status
            );
        };

        $exceptionMap = [
            InsufficientBalanceException::class => [
                'error' => 'Saldo insuficiente',
                'status' => 422,
            ],
            UnauthorizedTransferException::class => [
                'error' => 'Transferência não autorizada',
                'status' => 403,
            ],
            RetailerCannotSendException::class => [
                'error' => 'Lojista não pode enviar dinheiro',
                'status' => 422,
            ],
            PayeeNotFoundException::class => [
                'error' => 'Recebedor não encontrado',
                'status' => 404,
            ],
            NotificationFailedException::class => [
                'error' => 'Falha na notificação',
                'status' => 500,
            ],
        ];

        $exceptions->render(function (InsufficientBalanceException $e, Request $request) use ($exceptionMap, $buildJsonResponse) {
            if (!$request->expectsJson()) {
                return null;
            }
            $config = $exceptionMap[InsufficientBalanceException::class];
            return $buildJsonResponse($config['error'], $e->getMessage(), $config['status']);
        });

        $exceptions->render(function (UnauthorizedTransferException $e, Request $request) use ($exceptionMap, $buildJsonResponse) {
            if (!$request->expectsJson()) {
                return null;
            }
            $config = $exceptionMap[UnauthorizedTransferException::class];
            return $buildJsonResponse($config['error'], $e->getMessage(), $config['status']);
        });

        $exceptions->render(function (RetailerCannotSendException $e, Request $request) use ($exceptionMap, $buildJsonResponse) {
            if (!$request->expectsJson()) {
                return null;
            }
            $config = $exceptionMap[RetailerCannotSendException::class];
            return $buildJsonResponse($config['error'], $e->getMessage(), $config['status']);
        });

        $exceptions->render(function (PayeeNotFoundException $e, Request $request) use ($exceptionMap, $buildJsonResponse) {
            if (!$request->expectsJson()) {
                return null;
            }
            $config = $exceptionMap[PayeeNotFoundException::class];
            return $buildJsonResponse($config['error'], $e->getMessage(), $config['status']);
        });

        $exceptions->render(function (NotificationFailedException $e, Request $request) use ($exceptionMap, $buildJsonResponse) {
            if (!$request->expectsJson()) {
                return null;
            }
            $config = $exceptionMap[NotificationFailedException::class];
            return $buildJsonResponse($config['error'], $e->getMessage(), $config['status']);
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($buildJsonResponse) {
            if (!$request->expectsJson()) {
                return null;
            }
            return $buildJsonResponse(
                'Erro de validação',
                'Os dados fornecidos são inválidos.',
                422,
                ['errors' => $e->errors()]
            );
        });
    })->create();
