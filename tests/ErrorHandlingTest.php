<?php

declare(strict_types=1);

namespace ProStackNG\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use ProStackNG\Exceptions\AuthenticationException;
use ProStackNG\Exceptions\InsufficientBalanceException;
use ProStackNG\Exceptions\RateLimitException;
use ProStackNG\Exceptions\ServerException;
use ProStackNG\Exceptions\ValidationException;
use ProStackNG\HttpClient;

/**
 * Testable HttpClient that accepts a Guzzle MockHandler
 */
class MockableHttpClient extends HttpClient
{
    private MockHandler $mockHandler;

    public function __construct(MockHandler $mockHandler)
    {
        $this->mockHandler = $mockHandler;
        // Call parent with dummy values — we override makeClient()
        parent::__construct('psk_test_key', 'https://prostack-api.onrender.com', 30.0, 0);
    }

    protected function makeClient(): Client
    {
        $stack = HandlerStack::create($this->mockHandler);
        return new Client([
            'base_uri'    => 'https://prostack-api.onrender.com',
            'handler'     => $stack,
            'http_errors' => true,
        ]);
    }
}

class ErrorHandlingTest extends TestCase
{
    private function jsonResponse(int $status, array $body): Response
    {
        return new Response(
            $status,
            ['Content-Type' => 'application/json'],
            json_encode($body)
        );
    }

    private function makeClient(MockHandler $mock): MockableHttpClient
    {
        return new MockableHttpClient($mock);
    }

    public function test_401_throws_authentication_exception(): void
    {
        $mock   = new MockHandler([
            new RequestException(
                'Unauthorized',
                new Request('POST', '/v1/notifications/sms'),
                $this->jsonResponse(401, ['message' => 'Invalid API key'])
            ),
        ]);
        $client = $this->makeClient($mock);

        $this->expectException(AuthenticationException::class);
        $client->request('POST', '/v1/notifications/sms', ['to' => '080', 'message' => 'x']);
    }

    public function test_422_throws_validation_exception(): void
    {
        $mock = new MockHandler([
            new RequestException(
                'Unprocessable',
                new Request('POST', '/v1/notifications/sms'),
                $this->jsonResponse(422, ['message' => 'Validation failed', 'fields' => ['to' => 'invalid']])
            ),
        ]);

        $this->expectException(ValidationException::class);
        $this->makeClient($mock)->request('POST', '/v1/notifications/sms', ['to' => 'bad']);
    }

    public function test_402_throws_insufficient_balance_exception(): void
    {
        $mock = new MockHandler([
            new RequestException(
                'Payment Required',
                new Request('POST', '/v1/identity/verify-bvn'),
                $this->jsonResponse(402, ['message' => 'Insufficient balance', 'balance' => 50.0, 'required' => 100.0])
            ),
        ]);

        try {
            $this->makeClient($mock)->request('POST', '/v1/identity/verify-bvn', ['bvn' => '123']);
            $this->fail('Expected InsufficientBalanceException');
        } catch (InsufficientBalanceException $e) {
            $this->assertSame(50.0,  $e->balance);
            $this->assertSame(100.0, $e->required);
        }
    }

    public function test_429_throws_rate_limit_exception(): void
    {
        $mock = new MockHandler([
            new RequestException(
                'Too Many Requests',
                new Request('POST', '/v1/notifications/sms'),
                $this->jsonResponse(429, ['message' => 'Rate limit exceeded', 'retry_after' => 30])
            ),
        ]);

        try {
            $this->makeClient($mock)->request('POST', '/v1/notifications/sms', ['to' => '080', 'message' => 'x']);
            $this->fail('Expected RateLimitException');
        } catch (RateLimitException $e) {
            $this->assertSame(30, $e->retryAfter);
        }
    }

    public function test_500_throws_server_exception(): void
    {
        $mock = new MockHandler([
            new RequestException(
                'Server Error',
                new Request('GET', '/v1/notifications'),
                $this->jsonResponse(500, ['message' => 'Internal server error'])
            ),
        ]);

        $this->expectException(ServerException::class);
        $this->makeClient($mock)->request('GET', '/v1/notifications');
    }

    public function test_200_returns_data_array(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data'    => ['id' => 'n1', 'status' => 'sent'],
            ])),
        ]);

        $result = $this->makeClient($mock)->request('POST', '/v1/notifications/sms', ['to' => '080', 'message' => 'hi']);
        $this->assertSame('n1', $result['data']['id']);
        $this->assertSame('sent', $result['data']['status']);
    }
}
