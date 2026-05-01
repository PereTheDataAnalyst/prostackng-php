<?php

declare(strict_types=1);

namespace ProStackNG\Services;

use ProStackNG\HttpClient;

class PaymentsService
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * Initiate a payment. Returns authorization_url to redirect user to.
     *
     * @param  array<string,mixed>|null $metadata
     * @return array<string,mixed>
     */
    public function initiate(
        float   $amount,
        string  $email,
        ?string $reference = null,
        string  $provider  = 'paystack',
        ?array  $metadata  = null
    ): array {
        $body = array_filter([
            'amount'    => $amount,
            'email'     => $email,
            'reference' => $reference,
            'provider'  => $provider,
            'metadata'  => $metadata,
        ], fn($v) => $v !== null);

        $res = $this->http->request('POST', '/v1/payments/initiate', $body);
        return $res['data'];
    }

    /** @return array<string,mixed> */
    public function verify(string $reference): array
    {
        $res = $this->http->request('GET', "/v1/payments/verify/{$reference}");
        return $res['data'];
    }

    /** @return array<int,array<string,mixed>> */
    public function list(int $limit = 100): array
    {
        $res = $this->http->request('GET', "/v1/payments?limit={$limit}");
        return $res['data'];
    }
}
