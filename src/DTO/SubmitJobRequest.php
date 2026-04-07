<?php

namespace Mdigi\LaravelJasper\DTO;

use Mdigi\LaravelJasper\Exceptions\JasperConfigurationException;

class SubmitJobRequest
{
    /** @var string */
    private $templateId;

    /** @var string */
    private $outputFormat;

    /** @var string */
    private $dataSourceKey;

    /** @var string */
    private $sqlQuery;

    /** @var array<string, mixed> */
    private $reportParams;

    /**
     * @param array<string, mixed> $reportParams
     */
    public function __construct(string $templateId, string $outputFormat, string $dataSourceKey, string $sqlQuery, array $reportParams = [])
    {
        $this->templateId = $templateId;
        $this->outputFormat = $outputFormat;
        $this->dataSourceKey = $dataSourceKey;
        $this->sqlQuery = $sqlQuery;
        $this->reportParams = $reportParams;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $templateId = isset($data['template_id']) ? (string) $data['template_id'] : '';
        $outputFormat = isset($data['output_format']) ? (string) $data['output_format'] : '';
        $dataSourceKey = isset($data['data_source_key']) ? (string) $data['data_source_key'] : '';
        $sqlQuery = isset($data['sql_query']) ? (string) $data['sql_query'] : '';
        $reportParams = isset($data['report_params']) && is_array($data['report_params']) ? $data['report_params'] : [];

        if (trim($templateId) === '') {
            throw new JasperConfigurationException('SubmitJobRequest requires template_id.');
        }
        if (trim($outputFormat) === '') {
            throw new JasperConfigurationException('SubmitJobRequest requires output_format.');
        }
        if (trim($dataSourceKey) === '') {
            throw new JasperConfigurationException('SubmitJobRequest requires data_source_key.');
        }
        if (trim($sqlQuery) === '') {
            throw new JasperConfigurationException('SubmitJobRequest requires sql_query.');
        }

        return new self($templateId, $outputFormat, $dataSourceKey, $sqlQuery, $reportParams);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'template_id' => $this->templateId,
            'output_format' => $this->outputFormat,
            'data_source_key' => $this->dataSourceKey,
            'sql_query' => $this->sqlQuery,
            'report_params' => $this->reportParams,
        ];
    }

    public function getTemplateId(): string
    {
        return $this->templateId;
    }

    public function getOutputFormat(): string
    {
        return $this->outputFormat;
    }

    public function getDataSourceKey(): string
    {
        return $this->dataSourceKey;
    }

    public function getSqlQuery(): string
    {
        return $this->sqlQuery;
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportParams(): array
    {
        return $this->reportParams;
    }
}

