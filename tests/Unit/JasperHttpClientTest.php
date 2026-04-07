<?php

namespace Mdigi\LaravelJasper\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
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
}

