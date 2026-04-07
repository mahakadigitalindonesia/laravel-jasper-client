<?php

namespace Mdigi\LaravelJasper\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Mdigi\LaravelJasper\Exceptions\JasperConfigurationException;
use Mdigi\LaravelJasper\Exceptions\JasperRequestException;

class JasperHttpClient
{
    /** @var array<string, mixed> */
    private $config;

    /** @var \GuzzleHttp\Client */
    private $http;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config, ?Client $http = null)
    {
        $this->config = $config;
        $this->http = $http ?: new Client();
    }

    /**
     * @param array<string, string> $pathParams
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function get(string $endpoint, array $pathParams = [], array $query = []): array
    {
        return $this->requestJson('GET', $endpoint, $pathParams, $query, []);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $pathParams
     * @return array<string, mixed>
     */
    public function postJson(string $endpoint, array $payload, array $pathParams = []): array
    {
        return $this->requestJson('POST', $endpoint, $pathParams, [], $payload);
    }

    /**
     * @param array<int, array<string, mixed>> $multipart
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function postMultipart(string $endpoint, array $multipart, array $query = []): array
    {
        $url = $this->composeUrl($endpoint, []);

        $options = [
            'headers' => $this->buildHeaders(),
            'multipart' => $multipart,
            'query' => $query,
            'timeout' => $this->getTimeoutSeconds(),
        ];

        return $this->requestWithRetry(function () use ($url, $options, $endpoint) {
            try {
                $resp = $this->http->request('POST', $url, $options);
            } catch (GuzzleException $e) {
                throw new JasperRequestException('Jasper request failed: ' . $e->getMessage(), null, $endpoint, $e);
            }

            $status = $resp->getStatusCode();
            if ($status < 200 || $status >= 300) {
                throw new JasperRequestException('Jasper request failed with status ' . $status, $status, $endpoint);
            }

            $body = (string) $resp->getBody();
            $data = json_decode($body, true);
            if (!is_array($data)) {
                return [];
            }

            /** @var array<string, mixed> $data */
            return $data;
        });
    }

    /**
     * @param array<string, string> $pathParams
     */
    public function download(string $endpoint, array $pathParams = []): string
    {
        $url = $this->composeUrl($endpoint, $pathParams);

        $options = [
            'headers' => $this->buildHeaders(),
            'timeout' => $this->getTimeoutSeconds(),
        ];

        return $this->requestWithRetry(function () use ($url, $options, $endpoint) {
            try {
                $resp = $this->http->request('GET', $url, $options);
            } catch (GuzzleException $e) {
                throw new JasperRequestException('Jasper request failed: ' . $e->getMessage(), null, $endpoint, $e);
            }

            $status = $resp->getStatusCode();
            if ($status < 200 || $status >= 300) {
                throw new JasperRequestException('Jasper request failed with status ' . $status, $status, $endpoint);
            }

            return (string) $resp->getBody();
        });
    }

    /**
     * @param array<string, string> $pathParams
     * @param array<string, mixed> $query
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function requestJson(string $method, string $endpoint, array $pathParams, array $query, array $payload): array
    {
        $url = $this->composeUrl($endpoint, $pathParams);

        $options = [
            'headers' => $this->buildHeaders(),
            'timeout' => $this->getTimeoutSeconds(),
        ];

        if (!empty($query)) {
            $options['query'] = $query;
        }

        if (!empty($payload)) {
            $options['json'] = $payload;
        }

        return $this->requestWithRetry(function () use ($method, $url, $options, $endpoint) {
            try {
                $resp = $this->http->request($method, $url, $options);
            } catch (GuzzleException $e) {
                throw new JasperRequestException('Jasper request failed: ' . $e->getMessage(), null, $endpoint, $e);
            }

            $status = $resp->getStatusCode();
            if ($status < 200 || $status >= 300) {
                throw new JasperRequestException('Jasper request failed with status ' . $status, $status, $endpoint);
            }

            $body = (string) $resp->getBody();
            if ($body === '') {
                return [];
            }

            $data = json_decode($body, true);
            if (!is_array($data)) {
                return [];
            }

            /** @var array<string, mixed> $data */
            return $data;
        });
    }

    /**
     * @param callable(): mixed $fn
     * @return mixed
     */
    private function requestWithRetry(callable $fn)
    {
        $times = $this->getRetryTimes();
        $sleepMs = $this->getRetrySleepMs();

        $attempt = 0;
        while (true) {
            try {
                return $fn();
            } catch (JasperRequestException $e) {
                if ($attempt >= $times) {
                    throw $e;
                }
            }

            $attempt++;
            if ($sleepMs > 0) {
                usleep($sleepMs * 1000);
            }
        }
    }

    /**
     * @param array<string, string> $pathParams
     */
    private function composeUrl(string $endpoint, array $pathParams): string
    {
        $baseUrl = $this->getBaseUrl();
        $path = $this->replacePathParams($endpoint, $pathParams);

        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }

    /**
     * @param array<string, string> $pathParams
     */
    private function replacePathParams(string $endpoint, array $pathParams): string
    {
        $out = $endpoint;
        foreach ($pathParams as $key => $value) {
            $out = str_replace('{' . $key . '}', rawurlencode($value), $out);
        }
        return $out;
    }

    /**
     * @return array<string, string>
     */
    private function buildHeaders(): array
    {
        $headers = [
            'Accept' => 'application/json',
        ];

        $authType = (string) $this->configGet('auth.type', 'none');
        $authType = strtolower(trim($authType));

        if ($authType === 'basic') {
            $username = (string) $this->configGet('auth.username');
            $password = (string) $this->configGet('auth.password');
            if ($username === '' || $password === '') {
                throw new JasperConfigurationException('Jasper basic auth requires username and password.');
            }
            $headers['Authorization'] = 'Basic ' . base64_encode($username . ':' . $password);
        } elseif ($authType === 'bearer') {
            $token = (string) $this->configGet('auth.token');
            if ($token === '') {
                throw new JasperConfigurationException('Jasper bearer auth requires token.');
            }
            $headers['Authorization'] = 'Bearer ' . $token;
        } elseif ($authType !== 'none') {
            throw new JasperConfigurationException('Unknown JASPER_AUTH_TYPE: ' . $authType);
        }

        return $headers;
    }

    private function getBaseUrl(): string
    {
        $baseUrl = (string) $this->configGet('base_url');
        $baseUrl = trim($baseUrl);
        if ($baseUrl === '') {
            throw new JasperConfigurationException('JASPER_BASE_URL is required.');
        }
        return $baseUrl;
    }

    private function getTimeoutSeconds(): int
    {
        $timeout = (int) $this->configGet('timeout', 30);
        if ($timeout <= 0) {
            throw new JasperConfigurationException('JASPER_TIMEOUT must be > 0.');
        }
        return $timeout;
    }

    private function getRetryTimes(): int
    {
        $times = (int) $this->configGet('retry_times', 0);
        if ($times < 0) {
            throw new JasperConfigurationException('JASPER_RETRY_TIMES must be >= 0.');
        }
        return $times;
    }

    private function getRetrySleepMs(): int
    {
        $ms = (int) $this->configGet('retry_sleep_ms', 0);
        if ($ms < 0) {
            throw new JasperConfigurationException('JASPER_RETRY_SLEEP_MS must be >= 0.');
        }
        return $ms;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    private function configGet(string $key, $default = null)
    {
        $value = $this->config;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value === null ? $default : $value;
    }
}

