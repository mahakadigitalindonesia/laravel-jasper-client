<?php

namespace Mdigi\LaravelJasper\DTO;

class DataSourceItem
{
    /** @var string|null */
    private $key;

    /** @var string|null */
    private $dbType;

    /** @var bool|null */
    private $enabled;

    public function __construct(?string $key, ?string $dbType, ?bool $enabled)
    {
        $this->key = $key;
        $this->dbType = $dbType;
        $this->enabled = $enabled;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $enabled = null;
        if (array_key_exists('enabled', $data) && $data['enabled'] !== null) {
            $enabled = (bool) $data['enabled'];
        }

        return new self(
            array_key_exists('key', $data) ? (is_null($data['key']) ? null : (string) $data['key']) : null,
            array_key_exists('db_type', $data) ? (is_null($data['db_type']) ? null : (string) $data['db_type']) : null,
            $enabled
        );
    }

    public function getKey(): ?string
    {
        return $this->key;
    }

    public function getDbType(): ?string
    {
        return $this->dbType;
    }

    public function isEnabled(): ?bool
    {
        return $this->enabled;
    }
}

