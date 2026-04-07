<?php

namespace Mdigi\LaravelJasper\Tests\Feature;

use Mdigi\LaravelJasper\Contracts\JasperClientInterface;
use Mdigi\LaravelJasper\Facades\Jasper;
use Mdigi\LaravelJasper\Services\JasperReportService;
use Mdigi\LaravelJasper\Tests\TestCase;

class ServiceProviderBootTest extends TestCase
{
    public function test_it_binds_interface_to_service(): void
    {
        $svc = $this->app->make(JasperClientInterface::class);

        $this->assertInstanceOf(JasperReportService::class, $svc);
    }

    public function test_facade_resolves(): void
    {
        $this->assertInstanceOf(JasperReportService::class, Jasper::getFacadeRoot());
    }
}

