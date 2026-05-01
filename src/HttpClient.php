<?php

declare(strict_types=1);

namespace ProStackNG;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use ProStackNG\Exceptions\AuthenticationException;
use ProStackNG\Exceptions\InsufficientBalanceException;
use ProStackNG\Exceptions\NetworkException;
use ProStackNG\Exceptions\ProStackException;
use ProStackNG\Exceptions\RateLimitException;
use ProStackNG\Exceptions\ServerException;
use ProStackNG\Exceptions\ValidationException;

class HttpClient
{
    private GuzzleClient $guzzle;

    private const RETRYABLE_CODES    = [429, 500, 502, 503, 504];
    private const DEFAULT_BASE_URL   = 'https://prostack-api.onrender.com';

    public function __construct(
        protected readonly string $apiKey,
        protected readonly string $baseUrl    = self::DEFAULT_BASE_URL,
        protected readonly float  $timeout    = 30.0,
        protected readonly int    $maxRetries = 3,
    ) {
        $this->guzzle = $this->makeClient();
    }

    /**
     * Override in tests to inject a mock Guzzle client.
     */
    protected function makeClient(): GuzzleClient
    {
        return new GuzzleClient([
            'base_uri' => rtrim($this->baseUrl, '/'),
            'timeout'  => $this->timeout,
            'headers'  => [
                'X-API-Key'    => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
                'User-Agent'   => 'prostackng-php/1.0.0',
            ],
        ]);
    }

    /**
     * @param  array<string,mixed>|null $body
     * @return array<string,mixed>
     * @throws ProStackException
     */
    public function request(string $method, string $path, ?array $body = null): array
    {
        $lastException = null;

        for ($attempt = 0; $attempt <= $this->maxRetries; $attempt++) {
            if ($attempt > 0) {
                $waitMs = $this->backoffMs(
                    $attempt - 1,
                    $lastException instanceof RateLimitException ? $lastException->retryAfter : null
                );
                usleep($waitMs * 1000);
            }

            try {
                $options = [];
                if ($body !== null) {
                    $options['json'] = $body;
                }

                $response = $this->guzzle->request($method, $path, $options);
                return json_decode((string) $response->getBody(), true) ?? [];

            } catch (ConnectException $e) {
                throw new NetworkException("Network error: {$e->getMessage()}", $e);

            } catch (RequestException $e) {
                if ($e->hasResponse()) {
                    $response  = $e->getResponse();
                    $status    = $response->getStatusCode();
                    $decoded   = json_decode((string) $response->getBody(), true) ?? [];
                    $exception = $this->buildException($status, $decoded);

                    if (!in_array($status, self::RETRYABLE_CODES, true)) {
                        throw $exception;
                    }

                    $lastException = $exception;
                    if ($attempt === $this->maxRetries) {
                        throw $exception;
                    }
                } else {
                    throw new NetworkException("Request failed: {$e->getMessage()}", $e);
                }
            }
        }

        throw $lastException ?? new ProStackException('Request failed', 0);
    }

    private function buildException(int $status, array $body): ProStackException
    {
        $msg = $body['message'] ?? $body['error'] ?? 'Unknown error';

        return match (true) {
            $status === 401, $status === 403 => new AuthenticationException($msg, $status, $body),
            $status === 400                  => new ValidationException($msg, $body),
            $status === 402                  => new InsufficientBalanceException(
                                                   $msg,
                                                   (float) ($body['balance']  ?? 0),
                                                   (float) ($body['required'] ?? 0),
                                                   $body
                                               ),
            $status === 422                  => new ValidationException($msg, $body),
            $status === 429                  => new RateLimitException(
                                                   $msg,
                                                   (int) ($body['retry_after'] ?? 60),
                                                   $body
                                               ),
            $status >= 500                   => new ServerException($msg, $status, $body),
            default                          => new ProStackException($msg, $status, $body),
        };
    }

    private function backoffMs(int $attempt, ?int $retryAfter): int
    {
        if ($retryAfter !== null) {
            return $retryAfter * 1000;
        }
        $base   = (int) (500 * (2 ** $attempt));
        $jitter = (int) ($base * (lcg_value() * 0.2 - 0.1));
        return min($base + $jitter, 30_000);
    }
}
