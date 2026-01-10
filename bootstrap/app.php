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
        // Tratamento de exceptions customizadas para API
        $exceptions->render(function (InsufficientBalanceException $e, Request $request) {
            if ($request->expectsJson() || $request->is('transfer')) {
                return response()->json([
                    'error' => 'Saldo insuficiente',
                    'message' => $e->getMessage(),
                ], $e->getCode() ?: 422);
            }
        });

        $exceptions->render(function (UnauthorizedTransferException $e, Request $request) {
            if ($request->expectsJson() || $request->is('transfer')) {
                return response()->json([
                    'error' => 'Transferência não autorizada',
                    'message' => $e->getMessage(),
                ], $e->getCode() ?: 403);
            }
        });

        $exceptions->render(function (RetailerCannotSendException $e, Request $request) {
            if ($request->expectsJson() || $request->is('transfer')) {
                return response()->json([
                    'error' => 'Lojista não pode enviar dinheiro',
                    'message' => $e->getMessage(),
                ], $e->getCode() ?: 422);
            }
        });

        $exceptions->render(function (PayeeNotFoundException $e, Request $request) {
            if ($request->expectsJson() || $request->is('transfer')) {
                return response()->json([
                    'error' => 'Recebedor não encontrado',
                    'message' => $e->getMessage(),
                ], $e->getCode() ?: 404);
            }
        });

        $exceptions->render(function (NotificationFailedException $e, Request $request) {
            if ($request->expectsJson() || $request->is('transfer')) {
                return response()->json([
                    'error' => 'Falha na notificação',
                    'message' => $e->getMessage(),
                ], $e->getCode() ?: 500);
            }
        });

        // Tratamento de ValidationException para retornar formato consistente
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('transfer')) {
                return response()->json([
                    'error' => 'Erro de validação',
                    'message' => 'Os dados fornecidos são inválidos.',
                    'errors' => $e->errors(),
                ], 422);
            }
        });
    })->create();
