<?php

namespace Mdigi\LaravelJasper\Tests\Unit;

use Mdigi\LaravelJasper\DTO\SubmitJobRequest;
use Mdigi\LaravelJasper\Exceptions\JasperConfigurationException;
use Mdigi\LaravelJasper\Http\JasperHttpClient;
use Mdigi\LaravelJasper\Services\JasperReportService;
use Mdigi\LaravelJasper\Tests\TestCase;

class JasperReportServiceTest extends TestCase
{
    public function test_it_closes_upload_stream_when_upload_fails(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'jasper-template-');
        if ($tmp === false) {
            $this->fail('Failed to create temporary file.');
        }
        file_put_contents($tmp, '<jrxml/>');

        $fake = new FakeJasperHttpClient();
        $fake->throwOnPostMultipart = true;

        $svc = new JasperReportService($fake, [
            'endpoints' => [
                'generate_async' => '/api/v1/reports/jobs',
                'upload_template' => '/api/v1/templates',
                'generate_status' => '/api/v1/reports/jobs/{job_id}',
                'download_report' => '/api/v1/reports/jobs/{job_id}/download',
                'datasources' => '/api/v1/datasources',
            ],
        ]);

        try {
            $svc->uploadTemplate($tmp, 'invoice-template');
            $this->fail('Expected uploadTemplate to throw RuntimeException.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated upload failure', $e->getMessage());
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }

        $this->assertNotNull($fake->lastMultipartStream);
        $this->assertFalse(is_resource($fake->lastMultipartStream));
    }

    public function test_it_can_generate_async_from_dto(): void
    {
        $fake = new FakeJasperHttpClient();
        $svc = new JasperReportService($fake, [
            'endpoints' => [
                'generate_async' => '/api/v1/reports/jobs',
                'upload_template' => '/api/v1/templates',
                'generate_status' => '/api/v1/reports/jobs/{job_id}',
                'download_report' => '/api/v1/reports/jobs/{job_id}/download',
                'datasources' => '/api/v1/datasources',
            ],
        ]);

        $req = new SubmitJobRequest('tpl-1', 'pdf', 'main-db', 'select 1', []);
        $svc->generateAsync($req);

        $this->assertSame('postJson', $fake->lastMethod);
        $this->assertSame('/api/v1/reports/jobs', $fake->lastEndpoint);
        $this->assertSame('tpl-1', $fake->lastPayload['template_id']);
    }

    public function test_it_can_download_report(): void
    {
        $fake = new FakeJasperHttpClient();
        $svc = new JasperReportService($fake, [
            'endpoints' => [
                'generate_async' => '/api/v1/reports/jobs',
                'upload_template' => '/api/v1/templates',
                'generate_status' => '/api/v1/reports/jobs/{job_id}',
                'download_report' => '/api/v1/reports/jobs/{job_id}/download',
                'datasources' => '/api/v1/datasources',
            ],
        ]);

        $bin = $svc->downloadGeneratedReport('job-1');

        $this->assertSame('download', $fake->lastMethod);
        $this->assertSame('/api/v1/reports/jobs/{job_id}/download', $fake->lastEndpoint);
        $this->assertSame(['job_id' => 'job-1'], $fake->lastPathParams);
        $this->assertSame('BINARY', $bin);
    }

    public function test_it_requires_payload_array_or_dto(): void
    {
        $this->expectException(JasperConfigurationException::class);

        $fake = new FakeJasperHttpClient();
        $svc = new JasperReportService($fake, [
            'endpoints' => [
                'generate_async' => '/api/v1/reports/jobs',
                'upload_template' => '/api/v1/templates',
                'generate_status' => '/api/v1/reports/jobs/{job_id}',
                'download_report' => '/api/v1/reports/jobs/{job_id}/download',
                'datasources' => '/api/v1/datasources',
            ],
        ]);

        $svc->generateAsync('nope');
    }
}

class FakeJasperHttpClient extends JasperHttpClient
{
    /** @var string|null */
    public $lastMethod;

    /** @var string|null */
    public $lastEndpoint;

    /** @var array<string, mixed>|null */
    public $lastPayload;

    /** @var array<string, string>|null */
    public $lastPathParams;

    /** @var mixed */
    public $lastMultipartStream;

    /** @var bool */
    public $throwOnPostMultipart = false;

    public function __construct()
    {
        parent::__construct([
            'base_url' => 'http://example.test',
            'timeout' => 5,
            'retry_times' => 0,
            'retry_sleep_ms' => 0,
            'auth' => ['type' => 'none'],
        ]);
    }

    public function get(string $endpoint, array $pathParams = [], array $query = []): array
    {
        $this->lastMethod = 'get';
        $this->lastEndpoint = $endpoint;
        $this->lastPathParams = $pathParams;

        if ($endpoint === '/api/v1/datasources') {
            return [
                ['key' => 'main-db', 'db_type' => 'postgresql', 'enabled' => true],
            ];
        }

        return ['job_id' => 'job-1', 'status' => 'FINISHED'];
    }

    public function postJson(string $endpoint, array $payload, array $pathParams = []): array
    {
        $this->lastMethod = 'postJson';
        $this->lastEndpoint = $endpoint;
        $this->lastPayload = $payload;
        $this->lastPathParams = $pathParams;

        return ['job_id' => 'job-1', 'status' => 'QUEUED', 'submitted_at' => '2026-04-07T00:00:00Z'];
    }

    public function postMultipart(string $endpoint, array $multipart, array $query = []): array
    {
        $this->lastMethod = 'postMultipart';
        $this->lastEndpoint = $endpoint;
        $this->lastMultipartStream = isset($multipart[0]['contents']) ? $multipart[0]['contents'] : null;

        if ($this->throwOnPostMultipart) {
            throw new \RuntimeException('Simulated upload failure');
        }

        return ['template_id' => 'tpl-1', 'name' => 'n', 'file_type' => 'jrxml'];
    }

    public function download(string $endpoint, array $pathParams = []): string
    {
        $this->lastMethod = 'download';
        $this->lastEndpoint = $endpoint;
        $this->lastPathParams = $pathParams;

        return 'BINARY';
    }
}

