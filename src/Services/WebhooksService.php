<?php

declare(strict_types=1);

namespace ProStackNG\Services;

use ProStackNG\HttpClient;

class WebhooksService
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * @param  string[] $events
     * @return array<string,mixed>
     */
    public function create(string $url, array $events): array
    {
        $res = $this->http->request('POST', '/v1/webhooks', [
            'url'    => $url,
            'events' => $events,
        ]);
        return $res['data'];
    }

    /** @return array<int,array<string,mixed>> */
    public function list(): array
    {
        $res = $this->http->request('GET', '/v1/webhooks');
        return $res['data'];
    }

    public function delete(string $webhookId): void
    {
        $this->http->request('DELETE', "/v1/webhooks/{$webhookId}");
    }
}
