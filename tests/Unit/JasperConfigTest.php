<?php

namespace Mdigi\LaravelJasper\Tests\Unit;

use Mdigi\LaravelJasper\Tests\TestCase;

class JasperConfigTest extends TestCase
{
    public function test_it_has_default_endpoints(): void
    {
        $this->assertSame('/api/v1/templates', config('jasper.endpoints.upload_template'));
        $this->assertSame('/api/v1/reports/jobs', config('jasper.endpoints.generate_async'));
        $this->assertSame('/api/v1/reports/jobs/{job_id}', config('jasper.endpoints.generate_status'));
        $this->assertSame('/api/v1/reports/jobs/{job_id}/download', config('jasper.endpoints.download_report'));
        $this->assertSame('/api/v1/datasources', config('jasper.endpoints.datasources'));
    }

    public function test_it_can_override_endpoints_via_env(): void
    {
        putenv('JASPER_ENDPOINT_UPLOAD_TEMPLATE=/custom/templates');

        $this->refreshApplication();

        $this->assertSame('/custom/templates', $this->app['config']->get('jasper.endpoints.upload_template'));
    }
}

