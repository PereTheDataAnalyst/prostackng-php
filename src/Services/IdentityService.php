<?php

declare(strict_types=1);

namespace ProStackNG\Services;

use ProStackNG\HttpClient;

class IdentityService
{
    public function __construct(private readonly HttpClient $http) {}

    /** @return array<string,mixed> */
    public function verifyBvn(
        string  $bvn,
        ?string $firstName   = null,
        ?string $lastName    = null,
        ?string $dateOfBirth = null
    ): array {
        $body = array_filter([
            'bvn'           => $bvn,
            'first_name'    => $firstName,
            'last_name'     => $lastName,
            'date_of_birth' => $dateOfBirth,
        ], fn($v) => $v !== null);

        $res = $this->http->request('POST', '/v1/identity/verify-bvn', $body);
        return $res['data'];
    }

    /** @return array<string,mixed> */
    public function verifyNin(
        string  $nin,
        ?string $firstName = null,
        ?string $lastName  = null
    ): array {
        $body = array_filter([
            'nin'        => $nin,
            'first_name' => $firstName,
            'last_name'  => $lastName,
        ], fn($v) => $v !== null);

        $res = $this->http->request('POST', '/v1/identity/verify-nin', $body);
        return $res['data'];
    }

    /** @return array<string,mixed> */
    public function verifyPhone(string $phone, ?string $network = null): array
    {
        $body = array_filter([
            'phone'   => $phone,
            'network' => $network,
        ], fn($v) => $v !== null);

        $res = $this->http->request('POST', '/v1/identity/verify-phone', $body);
        return $res['data'];
    }

    /** @return array<int,array<string,mixed>> */
    public function list(int $limit = 100): array
    {
        $res = $this->http->request('GET', "/v1/identity?limit={$limit}");
        return $res['data'];
    }
}
