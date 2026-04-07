<?php

namespace Mdigi\LaravelJasper\Contracts;

use Mdigi\LaravelJasper\DTO\DataSourceItem;
use Mdigi\LaravelJasper\DTO\GenerateReportResponse;
use Mdigi\LaravelJasper\DTO\GenerationStatusResponse;
use Mdigi\LaravelJasper\DTO\SubmitJobRequest;
use Mdigi\LaravelJasper\DTO\TemplateUploadResponse;

interface JasperClientInterface
{
    public function uploadTemplate(string $filePath, ?string $name = null): TemplateUploadResponse;

    /**
     * @param \Mdigi\LaravelJasper\DTO\SubmitJobRequest|array<string, mixed> $payload
     */
    public function generateAsync($payload): GenerateReportResponse;

    public function getGenerationStatus(string $jobId): GenerationStatusResponse;

    public function downloadGeneratedReport(string $jobId): string;

    /**
     * @return array<int, \Mdigi\LaravelJasper\DTO\DataSourceItem>
     */
    public function listDataSources(): array;
}

