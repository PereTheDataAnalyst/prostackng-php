<?php

declare(strict_types=1);

namespace ProStackNG;

/**
 * ProStack NG webhook signature verification.
 *
 * ProStack signs every outbound webhook payload with HMAC-SHA256.
 * Always verify before processing events.
 */
class Webhook
{
    /**
     * Verify a ProStack webhook signature.
     *
     * @param  string $payload   Raw request body — do NOT json_decode() first
     * @param  string $signature Value of the X-ProStack-Signature header
     * @param  string $secret    Your webhook signing secret
     * @return bool              True if valid, false if tampered
     *
     * @example (Laravel)
     * Route::post('/webhooks/prostack', function (Request $request) {
     *     $valid = Webhook::verify(
     *         $request->getContent(),
     *         $request->header('X-ProStack-Signature'),
     *         config('services.prostack.webhook_secret')
     *     );
     *     if (!$valid) abort(400, 'Invalid signature');
     *     $event = json_decode($request->getContent(), true);
     *     // handle $event['event'] ...
     *     return response('OK');
     * });
     *
     * @example (plain PHP)
     * $payload = file_get_contents('php://input');
     * $sig     = $_SERVER['HTTP_X_PROSTACK_SIGNATURE'] ?? '';
     * if (!Webhook::verify($payload, $sig, $_ENV['PROSTACK_WEBHOOK_SECRET'])) {
     *     http_response_code(400); exit;
     * }
     */
    public static function verify(string $payload, string $signature, string $secret): bool
    {
        if ($signature === '' || $secret === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $secret);

        // Timing-safe comparison — prevents timing attacks
        return hash_equals($expected, strtolower($signature));
    }

    /**
     * Parse a raw webhook payload string into an associative array.
     * Always call verify() first.
     *
     * @return array<string,mixed>
     *
     * @example
     * $event = Webhook::parse(file_get_contents('php://input'));
     * match ($event['event']) {
     *     'payment.success'    => handlePayment($event['data']),
     *     'identity.verified'  => handleIdentity($event['data']),
     *     default              => null,
     * };
     */
    public static function parse(string $rawBody): array
    {
        return json_decode($rawBody, true) ?? [];
    }
}
