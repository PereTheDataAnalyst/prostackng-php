<?php

declare(strict_types=1);

namespace ProStackNG\Services;

use ProStackNG\HttpClient;

class NotificationsService
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * Send a single SMS to a Nigerian phone number.
     *
     * @example
     * $result = $client->notifications->sendSms('08012345678', 'Your OTP is 4821');
     *
     * @return array{id:string,status:string,provider:string,cost:float,created_at:string}
     */
    public function sendSms(
        string  $to,
        string  $message,
        ?string $senderId = null
    ): array {
        $body = array_filter([
            'to'        => $to,
            'message'   => $message,
            'sender_id' => $senderId,
        ], fn($v) => $v !== null);

        $res = $this->http->request('POST', '/v1/notifications/sms', $body);
        return $res['data'];
    }

    /**
     * Send an email.
     *
     * @return array{id:string,status:string,provider:string,cost:float,created_at:string}
     */
    public function sendEmail(
        string  $to,
        string  $subject,
        string  $body,
        ?string $html      = null,
        ?string $fromName  = null
    ): array {
        $payload = array_filter([
            'to'        => $to,
            'subject'   => $subject,
            'body'      => $body,
            'html'      => $html,
            'from_name' => $fromName,
        ], fn($v) => $v !== null);

        $res = $this->http->request('POST', '/v1/notifications/email', $payload);
        return $res['data'];
    }

    /**
     * Send bulk SMS to up to 10,000 recipients (async processing).
     *
     * @param  array<int,array{to:string,message:string}> $recipients
     * @return array{job_id:string,total:int,status:string,sent:int,failed:int,pending:int}
     */
    public function sendBulkSms(array $recipients, ?string $callbackUrl = null): array
    {
        $body = array_filter([
            'recipients'   => $recipients,
            'callback_url' => $callbackUrl,
        ], fn($v) => $v !== null);

        $res = $this->http->request('POST', '/v1/notifications/bulk-sms', $body);
        return $res['data'];
    }

    /**
     * Check bulk SMS job status.
     *
     * @return array{job_id:string,total:int,status:string,sent:int,failed:int,pending:int}
     */
    public function getBulkJobStatus(string $jobId): array
    {
        $res = $this->http->request('GET', "/v1/notifications/bulk/{$jobId}");
        return $res['data'];
    }

    /**
     * List recent notification logs.
     *
     * @return array<int,array<string,mixed>>
     */
    public function list(int $limit = 100): array
    {
        $res = $this->http->request('GET', "/v1/notifications?limit={$limit}");
        return $res['data'];
    }
}
