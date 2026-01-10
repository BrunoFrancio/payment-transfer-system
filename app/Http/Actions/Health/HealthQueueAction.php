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
            if ($driver === 'redis') {
                $connection = Redis::connection();
                $ping = $connection->ping();
                $details['redis'] = [
                    'connected' => $ping === true || $ping === 'PONG',
                    'connection' => config('database.redis.default.host', config('database.redis.default.url', 'unknown')),
                ];
                if ($details['redis']['connected'] === false) {
                    $status = 'fail';
                }
            } elseif ($driver === 'database') {
                $result = DB::selectOne('SELECT 1 as test');
                $details['database'] = [
                    'connected' => $result !== null && isset($result->test) && $result->test === 1,
                    'connection' => config('database.default', 'unknown'),
                ];
                if ($details['database']['connected'] === false) {
                    $status = 'fail';
                }
            } elseif ($driver === 'sync') {
                $details['sync'] = [
                    'connected' => true,
                    'note' => 'Synchronous queue (no external service required)',
                ];
            } else {
                $details['unknown'] = [
                    'connected' => false,
                    'note' => "Driver '{$driver}' not explicitly checked",
                ];
                $status = 'unknown';
            }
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
}
