<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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
        
        $attempts = 0;
        $lastException = null;

        while ($attempts <= self::MAX_RETRIES) {
            try {
                /** @var Response $response */
                $response = Http::timeout(self::TIMEOUT_SECONDS)->get($url);

                if ($response->successful()) {
                    $json = $response->json();
                    $authorized = (bool) data_get($json, 'data.authorization', false);
                    
                    if (!$authorized) {
                        $this->loggingService->logExternalServiceFailure(
                            'authorization',
                            $url,
                            $response->status(),
                            'Authorization denied by service'
                        );
                    }
                    
                    return $authorized;
                }

                // Se não foi sucesso mas também não foi timeout, loga e retorna false
                $this->loggingService->logExternalServiceFailure(
                    'authorization',
                    $url,
                    $response->status(),
                    $response->body()
                );
                
                return false;
            } catch (ConnectionException $e) {
                $attempts++;
                $lastException = $e;
                
                $this->loggingService->logExternalServiceTimeout('authorization', $url);
                
                if ($attempts > self::MAX_RETRIES) {
                    // Após esgotar tentativas, considera como não autorizado
                    $this->loggingService->logExternalServiceFailure(
                        'authorization',
                        $url,
                        0,
                        'Max retries exceeded: ' . $e->getMessage()
                    );
                    return false;
                }
                
                // Aguarda um pouco antes de tentar novamente (exponential backoff)
                usleep(100000 * $attempts); // 100ms, 200ms
            }
        }

        return false;
    }
}
