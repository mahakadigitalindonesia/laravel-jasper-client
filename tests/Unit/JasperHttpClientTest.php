<?php

namespace Mdigi\LaravelJasper\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Mdigi\LaravelJasper\Exceptions\JasperConfigurationException;
use Mdigi\LaravelJasper\Exceptions\JasperRequestException;
use Mdigi\LaravelJasper\Http\JasperHttpClient;
use Mdigi\LaravelJasper\Tests\TestCase;

class JasperHttpClientTest extends TestCase
{
    public function test_it_builds_basic_auth_header(): void
    {
        $history = [];
        $handlerStack = HandlerStack::create(new MockHandler([new Response(200, [], json_encode(['ok' => true]))]));
        $handlerStack->push(Middleware::history($history));

        $client = new JasperHttpClient([
            'base_url' => 'http://example.test',
            'timeout' => 5,
            'retry_times' => 0,
            'retry_sleep_ms' => 0,
            'auth' => [
                'type' => 'basic',
                'username' => 'u',
                'password' => 'p',
            ],
        ], new Client(['handler' => $handlerStack]));

        $client->get('/ping');

        $this->assertCount(1, $history);
        $this->assertSame('Basic ' . base64_encode('u:p'), $history[0]['request']->getHeaderLine('Authorization'));
    }

    public function test_it_builds_bearer_auth_header(): void
    {
        $history = [];
        $handlerStack = HandlerStack::create(new MockHandler([new Response(200, [], json_encode(['ok' => true]))]));
        $handlerStack->push(Middleware::history($history));

        $client = new JasperHttpClient([
            'base_url' => 'http://example.test',
            'timeout' => 5,
            'retry_times' => 0,
            'retry_sleep_ms' => 0,
            'auth' => [
                'type' => 'bearer',
                'token' => 't123',
            ],
        ], new Client(['handler' => $handlerStack]));

        $client->get('/ping');

        $this->assertCount(1, $history);
        $this->assertSame('Bearer t123', $history[0]['request']->getHeaderLine('Authorization'));
    }

    public function test_it_replaces_job_id_placeholder(): void
    {
        $history = [];
        $handlerStack = HandlerStack::create(new MockHandler([new Response(200, [], json_encode(['ok' => true]))]));
        $handlerStack->push(Middleware::history($history));

        $client = new JasperHttpClient([
            'base_url' => 'http://example.test',
            'timeout' => 5,
            'retry_times' => 0,
            'retry_sleep_ms' => 0,
            'auth' => [
                'type' => 'none',
            ],
        ], new Client(['handler' => $handlerStack]));

        $client->get('/api/v1/reports/jobs/{job_id}', ['job_id' => 'job-123']);

        $this->assertCount(1, $history);
        $this->assertSame('http://example.test/api/v1/reports/jobs/job-123', (string) $history[0]['request']->getUri());
    }

    public function test_non_2xx_throws_request_exception(): void
    {
        $handlerStack = HandlerStack::create(new MockHandler([new Response(500, [], 'oops')]));

        $client = new JasperHttpClient([
            'base_url' => 'http://example.test',
            'timeout' => 5,
            'retry_times' => 0,
            'retry_sleep_ms' => 0,
            'auth' => [
                'type' => 'none',
            ],
        ], new Client(['handler' => $handlerStack]));

        $this->expectException(JasperRequestException::class);
        $client->get('/boom');
    }

    public function test_it_does_not_retry_on_client_error_status(): void
    {
        $history = [];
        $handlerStack = HandlerStack::create(new MockHandler([
            new Response(404, [], json_encode(['error' => 'not found'])),
            new Response(200, [], json_encode(['ok' => true])),
        ]));
        $handlerStack->push(Middleware::history($history));

        $client = new JasperHttpClient([
            'base_url' => 'http://example.test',
            'timeout' => 5,
            'retry_times' => 3,
            'retry_sleep_ms' => 0,
            'auth' => [
                'type' => 'none',
            ],
        ], new Client(['handler' => $handlerStack]));

        try {
            $client->get('/nope');
            $this->fail('Expected JasperRequestException to be thrown.');
        } catch (JasperRequestException $e) {
            $this->assertCount(1, $history);
        }
    }

    public function test_it_retries_get_on_server_error_until_success(): void
    {
        $history = [];
        $handlerStack = HandlerStack::create(new MockHandler([
            new Response(500, [], json_encode(['error' => 'first fail'])),
            new Response(500, [], json_encode(['error' => 'second fail'])),
            new Response(200, [], json_encode(['ok' => true])),
        ]));
        $handlerStack->push(Middleware::history($history));

        $client = new JasperHttpClient([
            'base_url' => 'http://example.test',
            'timeout' => 5,
            'retry_times' => 2,
            'retry_sleep_ms' => 0,
            'auth' => [
                'type' => 'none',
            ],
        ], new Client(['handler' => $handlerStack]));

        $resp = $client->get('/flaky');

        $this->assertSame(['ok' => true], $resp);
        $this->assertCount(3, $history);
    }

    public function test_it_does_not_retry_post_requests_by_default(): void
    {
        $history = [];
        $handlerStack = HandlerStack::create(new MockHandler([
            new Response(500, [], json_encode(['error' => 'temporary'])),
            new Response(200, [], json_encode(['ok' => true])),
        ]));
        $handlerStack->push(Middleware::history($history));

        $client = new JasperHttpClient([
            'base_url' => 'http://example.test',
            'timeout' => 5,
            'retry_times' => 3,
            'retry_sleep_ms' => 0,
            'auth' => [
                'type' => 'none',
            ],
        ], new Client(['handler' => $handlerStack]));

        try {
            $client->postJson('/jobs', ['x' => 1]);
            $this->fail('Expected JasperRequestException to be thrown.');
        } catch (JasperRequestException $e) {
            $this->assertCount(1, $history);
        }
    }

    public function test_it_throws_configuration_exception_for_unresolved_path_parameter(): void
    {
        $client = new JasperHttpClient([
            'base_url' => 'http://example.test',
            'timeout' => 5,
            'retry_times' => 0,
            'retry_sleep_ms' => 0,
            'auth' => [
                'type' => 'none',
            ],
        ], new Client(['handler' => HandlerStack::create(new MockHandler([
            new Response(200, [], json_encode(['ok' => true])),
        ]))]));

        $this->expectException(JasperConfigurationException::class);
        $client->get('/api/v1/reports/jobs/{job_id}');
    }
}

