<?php

declare(strict_types=1);

namespace ProStackNG\Services;

use ProStackNG\HttpClient;

class ReportsService
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * Generate a PDF or Excel report from structured data (async).
     * Poll getById() or listen for report.completed webhook.
     * Cost: ₦20 per report.
     *
     * @param  array<int,array<string,mixed>> $data
     * @return array<string,mixed>
     */
    public function generate(
        string  $title,
        array   $data,
        string  $outputFormat = 'pdf',
        ?string $description  = null
    ): array {
        $body = array_filter([
            'title'         => $title,
            'description'   => $description,
            'output_format' => $outputFormat,
            'input_format'  => 'json',
            'input_data'    => $data,
        ], fn($v) => $v !== null);

        $res = $this->http->request('POST', '/v1/reports/generate', $body);
        return $res['data'];
    }

    /** @return array<string,mixed> */
    public function getById(string $reportId): array
    {
        $res = $this->http->request('GET', "/v1/reports/{$reportId}");
        return $res['data'];
    }

    /** @return array<int,array<string,mixed>> */
    public function list(int $limit = 100): array
    {
        $res = $this->http->request('GET', "/v1/reports?limit={$limit}");
        return $res['data'];
    }
}
