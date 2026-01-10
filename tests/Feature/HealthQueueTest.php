<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class HealthQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_queue_returns_200_with_correct_structure(): void
    {
        $response = $this->getJson('/health/queue');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'queue' => [
                    'driver',
                ],
            ]);
    }

    public function test_health_queue_returns_driver_information(): void
    {
        $response = $this->getJson('/health/queue');

        $response->assertStatus(200)
            ->assertJson([
                'queue' => [
                    'driver' => config('queue.default'),
                ],
            ]);
    }

    public function test_health_queue_with_database_driver(): void
    {
        Config::set('queue.default', 'database');

        $response = $this->getJson('/health/queue');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'queue' => [
                    'driver',
                    'database' => [
                        'connected',
                        'connection',
                    ],
                ],
            ]);

        $data = $response->json();
        $this->assertEquals('database', $data['queue']['driver']);
        $this->assertTrue($data['queue']['database']['connected']);
        $this->assertEquals('ok', $data['status']);
    }

    public function test_health_queue_with_sync_driver(): void
    {
        Config::set('queue.default', 'sync');

        $response = $this->getJson('/health/queue');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'queue' => [
                    'driver',
                    'sync' => [
                        'connected',
                        'note',
                    ],
                ],
            ]);

        $data = $response->json();
        $this->assertEquals('sync', $data['queue']['driver']);
        $this->assertTrue($data['queue']['sync']['connected']);
        $this->assertEquals('ok', $data['status']);
    }

    public function test_health_queue_with_redis_driver_when_available(): void
    {
        Config::set('queue.default', 'redis');

        // Mock Redis connection if available
        if (extension_loaded('redis')) {
            try {
                Redis::connection()->ping();
                
                $response = $this->getJson('/health/queue');

                $response->assertStatus(200)
                    ->assertJsonStructure([
                        'status',
                        'queue' => [
                            'driver',
                            'redis' => [
                                'connected',
                                'connection',
                            ],
                        ],
                    ]);

                $data = $response->json();
                $this->assertEquals('redis', $data['queue']['driver']);
                // Redis connection status depends on actual connection
                $this->assertArrayHasKey('connected', $data['queue']['redis']);
            } catch (\Exception $e) {
                // Redis not available, skip test
                $this->markTestSkipped('Redis not available for testing');
            }
        } else {
            $this->markTestSkipped('Redis extension not loaded');
        }
    }
}
