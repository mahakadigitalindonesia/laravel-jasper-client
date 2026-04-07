<?php

namespace Mdigi\LaravelJasper\DTO;

class TemplateUploadResponse
{
    /** @var string|null */
    private $templateId;

    /** @var string|null */
    private $name;

    /** @var string|null */
    private $fileType;

    /** @var string|null */
    private $checksum;

    /** @var int|null */
    private $sizeBytes;

    /** @var string|null */
    private $createdAt;

    /** @var bool|null */
    private $reused;

    public function __construct(?string $templateId, ?string $name, ?string $fileType, ?string $checksum, ?int $sizeBytes, ?string $createdAt, ?bool $reused)
    {
        $this->templateId = $templateId;
        $this->name = $name;
        $this->fileType = $fileType;
        $this->checksum = $checksum;
        $this->sizeBytes = $sizeBytes;
        $this->createdAt = $createdAt;
        $this->reused = $reused;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $sizeBytes = null;
        if (array_key_exists('size_bytes', $data) && $data['size_bytes'] !== null) {
            $sizeBytes = (int) $data['size_bytes'];
        }

        $reused = null;
        if (array_key_exists('reused', $data) && $data['reused'] !== null) {
            $reused = (bool) $data['reused'];
        }

        return new self(
            array_key_exists('template_id', $data) ? (is_null($data['template_id']) ? null : (string) $data['template_id']) : null,
            array_key_exists('name', $data) ? (is_null($data['name']) ? null : (string) $data['name']) : null,
            array_key_exists('file_type', $data) ? (is_null($data['file_type']) ? null : (string) $data['file_type']) : null,
            array_key_exists('checksum', $data) ? (is_null($data['checksum']) ? null : (string) $data['checksum']) : null,
            $sizeBytes,
            array_key_exists('created_at', $data) ? (is_null($data['created_at']) ? null : (string) $data['created_at']) : null,
            $reused
        );
    }

    public function getTemplateId(): ?string
    {
        return $this->templateId;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getFileType(): ?string
    {
        return $this->fileType;
    }

    public function getChecksum(): ?string
    {
        return $this->checksum;
    }

    public function getSizeBytes(): ?int
    {
        return $this->sizeBytes;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getReused(): ?bool
    {
        return $this->reused;
    }
}

