<?php

namespace Mdigi\LaravelJasper\DTO;

class GenerationStatusResponse
{
    /** @var string|null */
    private $jobId;

    /** @var string|null */
    private $status;

    /** @var string|null */
    private $submittedAt;

    /** @var string|null */
    private $startedAt;

    /** @var string|null */
    private $finishedAt;

    /** @var int|null */
    private $progressPct;

    /** @var string|null */
    private $errorCode;

    /** @var string|null */
    private $errorMessage;

    /** @var string|null */
    private $downloadUrl;

    public function __construct(?string $jobId, ?string $status, ?string $submittedAt, ?string $startedAt, ?string $finishedAt, ?int $progressPct, ?string $errorCode, ?string $errorMessage, ?string $downloadUrl)
    {
        $this->jobId = $jobId;
        $this->status = $status;
        $this->submittedAt = $submittedAt;
        $this->startedAt = $startedAt;
        $this->finishedAt = $finishedAt;
        $this->progressPct = $progressPct;
        $this->errorCode = $errorCode;
        $this->errorMessage = $errorMessage;
        $this->downloadUrl = $downloadUrl;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $progressPct = null;
        if (array_key_exists('progress_pct', $data) && $data['progress_pct'] !== null) {
            $progressPct = (int) $data['progress_pct'];
        }

        return new self(
            array_key_exists('job_id', $data) ? (is_null($data['job_id']) ? null : (string) $data['job_id']) : null,
            array_key_exists('status', $data) ? (is_null($data['status']) ? null : (string) $data['status']) : null,
            array_key_exists('submitted_at', $data) ? (is_null($data['submitted_at']) ? null : (string) $data['submitted_at']) : null,
            array_key_exists('started_at', $data) ? (is_null($data['started_at']) ? null : (string) $data['started_at']) : null,
            array_key_exists('finished_at', $data) ? (is_null($data['finished_at']) ? null : (string) $data['finished_at']) : null,
            $progressPct,
            array_key_exists('error_code', $data) ? (is_null($data['error_code']) ? null : (string) $data['error_code']) : null,
            array_key_exists('error_message', $data) ? (is_null($data['error_message']) ? null : (string) $data['error_message']) : null,
            array_key_exists('download_url', $data) ? (is_null($data['download_url']) ? null : (string) $data['download_url']) : null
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

    public function getStartedAt(): ?string
    {
        return $this->startedAt;
    }

    public function getFinishedAt(): ?string
    {
        return $this->finishedAt;
    }

    public function getProgressPct(): ?int
    {
        return $this->progressPct;
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function getDownloadUrl(): ?string
    {
        return $this->downloadUrl;
    }
}

