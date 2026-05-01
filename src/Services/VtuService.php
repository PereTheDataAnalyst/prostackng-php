<?php

declare(strict_types=1);

namespace ProStackNG\Services;

use ProStackNG\HttpClient;

class VtuService
{
    public function __construct(private readonly HttpClient $http) {}

    /** @return array<string,mixed> */
    public function buyAirtime(string $phone, float $amount, string $network): array
    {
        $res = $this->http->request('POST', '/v1/vtu/airtime', [
            'phone'   => $phone,
            'amount'  => $amount,
            'network' => $network,
        ]);
        return $res['data'];
    }

    /** @return array<string,mixed> */
    public function buyData(string $phone, string $planId, string $network): array
    {
        $res = $this->http->request('POST', '/v1/vtu/data', [
            'phone'   => $phone,
            'plan_id' => $planId,
            'network' => $network,
        ]);
        return $res['data'];
    }

    /** @return array<string,mixed> */
    public function payElectricity(
        string $meterNumber,
        string $disco,
        string $meterType,
        float  $amount
    ): array {
        $res = $this->http->request('POST', '/v1/vtu/electricity', [
            'meter_number' => $meterNumber,
            'disco'        => $disco,
            'meter_type'   => $meterType,
            'amount'       => $amount,
        ]);
        return $res['data'];
    }

    /** @return array<string,mixed> */
    public function payCableTv(string $decoderNumber, string $provider, string $package): array
    {
        $res = $this->http->request('POST', '/v1/vtu/cable-tv', [
            'decoder_number' => $decoderNumber,
            'provider'       => $provider,
            'package'        => $package,
        ]);
        return $res['data'];
    }

    /** @return array<int,array{id:string,name:string,amount:float,validity:string}> */
    public function listDataPlans(string $network): array
    {
        $res = $this->http->request('GET', "/v1/vtu/data-plans?network={$network}");
        return $res['data'];
    }

    /** @return array<int,array<string,mixed>> */
    public function list(int $limit = 100): array
    {
        $res = $this->http->request('GET', "/v1/vtu?limit={$limit}");
        return $res['data'];
    }
}
