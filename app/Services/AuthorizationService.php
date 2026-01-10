<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class AuthorizationService
{
    private const MAX_RETRIES = 2;
    private const TIMEOUT_SECONDS = 3;

    public function __construct(
        private ?LoggingService $loggingService = null,
    ) {
        $this->loggingService = $loggingService ?? app(LoggingService::class);
    }

    public function authorize(): bool
    {
        $url = 'https://util.devi.tools/api/v2/authorize';

        for ($attempt = 0; $attempt <= self::MAX_RETRIES; $attempt++) {
            try {
                /** @var Response $response */
                $response = Http::timeout(self::TIMEOUT_SECONDS)->get($url);

                if ($response->successful()) {
                    return $this->parseAuthorized($response, $url);
                }

                $this->logFailure($url, $response->status(), $response->body());
                return false;
            } catch (ConnectionException $e) {
                $this->loggingService->logExternalServiceTimeout('authorization', $url);
                
                if ($attempt >= self::MAX_RETRIES) {
                    $this->logFailure($url, 0, 'Max retries exceeded: ' . $e->getMessage());
                    return false;
                }
                
                $this->backoff($attempt);
            }
        }

        return false;
    }

    /**
     * Extrai e valida o status de autorização da resposta.
     */
    private function parseAuthorized(Response $response, string $url): bool
    {
        $json = $response->json();
        $authorized = (bool) data_get($json, 'data.authorization', false);
        
        if (!$authorized) {
            $this->logFailure($url, $response->status(), 'Authorization denied by service');
        }
        
        return $authorized;
    }

    /**
     * Registra falha no serviço de autorização.
     */
    private function logFailure(string $url, int $statusCode, string $error): void
    {
        $this->loggingService->logExternalServiceFailure(
            'authorization',
            $url,
            $statusCode,
            $error
        );
    }

    /**
     * Aplica backoff exponencial antes da próxima tentativa.
     */
    private function backoff(int $attempt): void
    {
        // Exponential backoff: 100ms, 200ms
        usleep(100000 * ($attempt + 1));
    }
}
