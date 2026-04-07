<?php

namespace Mdigi\LaravelJasper\DTO;

class GenerateReportResponse
{
    /** @var string|null */
    private $jobId;

    /** @var string|null */
    private $status;

    /** @var string|null */
    private $submittedAt;

    public function __construct(?string $jobId, ?string $status, ?string $submittedAt)
    {
        $this->jobId = $jobId;
        $this->status = $status;
        $this->submittedAt = $submittedAt;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            array_key_exists('job_id', $data) ? (is_null($data['job_id']) ? null : (string) $data['job_id']) : null,
            array_key_exists('status', $data) ? (is_null($data['status']) ? null : (string) $data['status']) : null,
            array_key_exists('submitted_at', $data) ? (is_null($data['submitted_at']) ? null : (string) $data['submitted_at']) : null
        );
    }

    public function getJobId(): ?string
    {
        return $this->jobId;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getSubmittedAt(): ?string
    {
        return $this->submittedAt;
    }
}

