<?php

namespace Mdigi\LaravelJasper\Exceptions;

class JasperRequestException extends JasperException
{
    /** @var int|null */
    private $statusCode;

    /** @var string|null */
    private $endpoint;

    public function __construct(string $message, ?int $statusCode = null, ?string $endpoint = null, ?\Throwable $previous = null)
    {
        $this->statusCode = $statusCode;
        $this->endpoint = $endpoint;

        parent::__construct($message, 0, $previous);
    }

    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }

    public function getEndpoint(): ?string
    {
        return $this->endpoint;
    }
}

