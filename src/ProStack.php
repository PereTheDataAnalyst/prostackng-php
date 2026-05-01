<?php

declare(strict_types=1);

namespace ProStackNG;

use ProStackNG\Exceptions\AuthenticationException;
use ProStackNG\Exceptions\InsufficientBalanceException;
use ProStackNG\Exceptions\NetworkException;
use ProStackNG\Exceptions\ProStackException;
use ProStackNG\Exceptions\RateLimitException;
use ProStackNG\Exceptions\ServerException;
use ProStackNG\Exceptions\ValidationException;
use ProStackNG\Services\IdentityService;
use ProStackNG\Services\NotificationsService;
use ProStackNG\Services\PaymentsService;
use ProStackNG\Services\ReportsService;
use ProStackNG\Services\VtuService;
use ProStackNG\Services\WebhooksService;

/**
 * ProStack NG PHP SDK
 *
 * The single entry point for all ProStack API calls.
 *
 * @example
 * <?php
 * require 'vendor/autoload.php';
 * use ProStackNG\ProStack;
 *
 * $client = new ProStack('psk_live_...');
 *
 * // Send an SMS
 * $sms = $client->notifications->sendSms('08012345678', 'Your OTP is 4821');
 *
 * // Verify a BVN
 * $bvn = $client->identity->verifyBvn('12345678901', 'John', 'Doe');
 * if ($bvn['status'] === 'verified') {
 *     echo "Verified: {$bvn['first_name']} {$bvn['last_name']}";
 * }
 *
 * // Initiate payment
 * $payment = $client->payments->initiate(5000, 'customer@example.com');
 * header('Location: ' . $payment['authorization_url']);
 */
class ProStack
{
    private const DEFAULT_BASE_URL = 'https://prostack-api.onrender.com';

    /** Send SMS and email notifications */
    public readonly NotificationsService $notifications;

    /** Initiate and verify payments */
    public readonly PaymentsService $payments;

    /** Verify BVN, NIN, and phone numbers */
    public readonly IdentityService $identity;

    /** Buy airtime, data, electricity, cable TV */
    public readonly VtuService $vtu;

    /** Generate PDF and Excel reports */
    public readonly ReportsService $reports;

    /** Manage webhook endpoints */
    public readonly WebhooksService $webhooks;

    /** Resolved environment: 'test' or 'live' */
    public readonly string $environment;

    /**
     * @param  string $apiKey     Your ProStack API key (psk_test_... or psk_live_...)
     * @param  float  $timeout    Request timeout in seconds (default: 30)
     * @param  int    $maxRetries Max retry attempts on 429/5xx (default: 3)
     * @param  string $baseUrl    Override API base URL (for testing)
     * @throws \InvalidArgumentException if apiKey is empty
     */
    public function __construct(
        string $apiKey,
        float  $timeout    = 30.0,
        int    $maxRetries = 3,
        string $baseUrl    = self::DEFAULT_BASE_URL
    ) {
        if (empty($apiKey)) {
            throw new \InvalidArgumentException(
                '[prostackng] apiKey is required. Get yours at https://prostack-api-dashboard.vercel.app'
            );
        }

        $this->environment = str_starts_with($apiKey, 'psk_test_') ? 'test' : 'live';

        $http = new HttpClient($apiKey, $baseUrl, $timeout, $maxRetries);

        $this->notifications = new NotificationsService($http);
        $this->payments      = new PaymentsService($http);
        $this->identity      = new IdentityService($http);
        $this->vtu           = new VtuService($http);
        $this->reports       = new ReportsService($http);
        $this->webhooks      = new WebhooksService($http);
    }

    /**
     * Verify a ProStack webhook signature.
     * Always call this before processing any webhook event.
     *
     * @param  string $payload   Raw request body
     * @param  string $signature X-ProStack-Signature header value
     * @param  string $secret    Your webhook signing secret
     *
     * @example
     * $valid = ProStack::verifyWebhook(
     *     file_get_contents('php://input'),
     *     $_SERVER['HTTP_X_PROSTACK_SIGNATURE'] ?? '',
     *     $_ENV['PROSTACK_WEBHOOK_SECRET']
     * );
     * if (!$valid) { http_response_code(400); exit; }
     */
    public static function verifyWebhook(
        string $payload,
        string $signature,
        string $secret
    ): bool {
        return Webhook::verify($payload, $signature, $secret);
    }

    /**
     * Parse a raw webhook body into an associative array.
     * Always call verifyWebhook() first.
     *
     * @return array<string,mixed>
     */
    public static function parseWebhookPayload(string $rawBody): array
    {
        return Webhook::parse($rawBody);
    }
}
