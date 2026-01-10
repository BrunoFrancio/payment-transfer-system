<?php

namespace App\Http\Actions\Health;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthQueueAction
{
    public function __invoke(): JsonResponse
    {
        $driver = config('queue.default');
        $status = 'ok';
        $details = [
            'driver' => $driver,
        ];

        try {
            $result = match ($driver) {
                'redis' => $this->checkRedis($details),
                'database' => $this->checkDatabase($details),
                'sync' => $this->checkSync($details),
                default => $this->checkUnknown($details, $driver),
            };

            $status = $result['status'];
            $details = $result['details'];
        } catch (\Exception $e) {
            $status = 'fail';
            $details['error'] = [
                'message' => $e->getMessage(),
                'type' => get_class($e),
            ];
        }

        $httpStatus = $status === 'ok' ? 200 : ($status === 'unknown' ? 200 : 503);

        return response()->json([
            'status' => $status,
            'queue' => $details,
        ], $httpStatus);
    }

    /**
     * Verifica conexão com Redis.
     */
    private function checkRedis(array $details): array
    {
        $connection = Redis::connection();
        $ping = $connection->ping();
        $connected = $ping === true || $ping === 'PONG';

        $redisHost = config('database.redis.default.host');
        $redisUrl = config('database.redis.default.url');
        $connectionInfo = $redisHost ?? $redisUrl ?? 'unknown';

        $details['redis'] = [
            'connected' => $connected,
            'connection' => $connectionInfo,
        ];

        return [
            'status' => $connected ? 'ok' : 'fail',
            'details' => $details,
        ];
    }

    /**
     * Verifica conexão com banco de dados.
     */
    private function checkDatabase(array $details): array
    {
        $result = DB::selectOne('SELECT 1 as test');
        $connected = $result !== null
            && isset($result->test)
            && $result->test === 1;

        $details['database'] = [
            'connected' => $connected,
            'connection' => config('database.default', 'unknown'),
        ];

        return [
            'status' => $connected ? 'ok' : 'fail',
            'details' => $details,
        ];
    }

    /**
     * Verifica driver sync (não requer serviço externo).
     */
    private function checkSync(array $details): array
    {
        $details['sync'] = [
            'connected' => true,
            'note' => 'Synchronous queue (no external service required)',
        ];

        return [
            'status' => 'ok',
            'details' => $details,
        ];
    }

    /**
     * Trata drivers desconhecidos.
     */
    private function checkUnknown(array $details, string $driver): array
    {
        $details['unknown'] = [
            'connected' => false,
            'note' => "Driver '{$driver}' not explicitly checked",
        ];

        return [
            'status' => 'unknown',
            'details' => $details,
        ];
    }
}
