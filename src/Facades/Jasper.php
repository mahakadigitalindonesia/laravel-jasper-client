<?php

namespace Mdigi\LaravelJasper\Facades;

use Illuminate\Support\Facades\Facade;
use Mdigi\LaravelJasper\JasperServiceProvider;

/**
 * @method static \Mdigi\LaravelJasper\DTO\TemplateUploadResponse uploadTemplate(string $filePath, ?string $name = null)
 * @method static \Mdigi\LaravelJasper\DTO\GenerateReportResponse generateAsync(\Mdigi\LaravelJasper\DTO\SubmitJobRequest|array $payload)
 * @method static \Mdigi\LaravelJasper\DTO\GenerationStatusResponse getGenerationStatus(string $jobId)
 * @method static string downloadGeneratedReport(string $jobId)
 * @method static array listDataSources()
 */
class Jasper extends Facade
{
    protected static function getFacadeAccessor()
    {
        return JasperServiceProvider::CONTAINER_KEY;
    }
}

