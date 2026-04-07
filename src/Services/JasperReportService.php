<?php

namespace Mdigi\LaravelJasper\Services;

use Mdigi\LaravelJasper\Contracts\JasperClientInterface;
use Mdigi\LaravelJasper\DTO\DataSourceItem;
use Mdigi\LaravelJasper\DTO\GenerateReportResponse;
use Mdigi\LaravelJasper\DTO\GenerationStatusResponse;
use Mdigi\LaravelJasper\DTO\SubmitJobRequest;
use Mdigi\LaravelJasper\DTO\TemplateUploadResponse;
use Mdigi\LaravelJasper\Exceptions\JasperConfigurationException;
use Mdigi\LaravelJasper\Http\JasperHttpClient;

class JasperReportService implements JasperClientInterface
{
    /** @var \Mdigi\LaravelJasper\Http\JasperHttpClient */
    private $client;

    /** @var array<string, mixed> */
    private $config;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(JasperHttpClient $client, array $config)
    {
        $this->client = $client;
        $this->config = $config;
    }

    public function uploadTemplate(string $filePath, ?string $name = null): TemplateUploadResponse
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new JasperConfigurationException('Template file is not readable: ' . $filePath);
        }

        $endpoint = $this->endpoint('upload_template');
        $stream = fopen($filePath, 'rb');
        if ($stream === false) {
            throw new JasperConfigurationException('Template file cannot be opened: ' . $filePath);
        }

        try {
            $multipart = [
                [
                    'name' => 'file',
                    'contents' => $stream,
                    'filename' => basename($filePath),
                ],
            ];

            $query = [];
            if ($name !== null && trim($name) !== '') {
                $query['name'] = $name;
            }

            $resp = $this->client->postMultipart($endpoint, $multipart, $query);
        } finally {
            fclose($stream);
        }

        return TemplateUploadResponse::fromArray($resp);
    }

    /**
     * @param \Mdigi\LaravelJasper\DTO\SubmitJobRequest|array<string, mixed> $payload
     */
    public function generateAsync($payload): GenerateReportResponse
    {
        $endpoint = $this->endpoint('generate_async');

        $body = $payload;
        if ($payload instanceof SubmitJobRequest) {
            $body = $payload->toArray();
        }
        if (!is_array($body)) {
            throw new JasperConfigurationException('generateAsync payload must be SubmitJobRequest or array.');
        }

        /** @var array<string, mixed> $body */
        $resp = $this->client->postJson($endpoint, $body);

        return GenerateReportResponse::fromArray($resp);
    }

    public function getGenerationStatus(string $jobId): GenerationStatusResponse
    {
        $endpoint = $this->endpoint('generate_status');

        $resp = $this->client->get($endpoint, ['job_id' => $jobId]);

        return GenerationStatusResponse::fromArray($resp);
    }

    public function downloadGeneratedReport(string $jobId): string
    {
        $endpoint = $this->endpoint('download_report');

        return $this->client->download($endpoint, ['job_id' => $jobId]);
    }

    /**
     * @return array<int, \Mdigi\LaravelJasper\DTO\DataSourceItem>
     */
    public function listDataSources(): array
    {
        $endpoint = $this->endpoint('datasources');

        $resp = $this->client->get($endpoint);

        if (!is_array($resp)) {
            return [];
        }

        $items = [];
        foreach ($resp as $row) {
            if (!is_array($row) || empty($row)) {
                continue;
            }
            /** @var array<string, mixed> $row */
            $items[] = DataSourceItem::fromArray($row);
        }

        return $items;
    }

    private function endpoint(string $key): string
    {
        $endpoints = isset($this->config['endpoints']) && is_array($this->config['endpoints']) ? $this->config['endpoints'] : [];
        $value = isset($endpoints[$key]) ? (string) $endpoints[$key] : '';
        $value = trim($value);
        if ($value === '') {
            throw new JasperConfigurationException('Missing jasper.endpoints.' . $key . ' configuration.');
        }
        return $value;
    }
}

