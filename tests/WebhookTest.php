<?php

declare(strict_types=1);

namespace ProStackNG\Tests;

use PHPUnit\Framework\TestCase;
use ProStackNG\ProStack;
use ProStackNG\Webhook;

class WebhookTest extends TestCase
{
    private function sign(string $payload, string $secret): string
    {
        return hash_hmac('sha256', $payload, $secret);
    }

    public function test_valid_signature_returns_true(): void
    {
        $payload = '{"event":"payment.success","data":{},"timestamp":"2026-05-01"}';
        $secret  = 'my_webhook_secret';
        $sig     = $this->sign($payload, $secret);

        $this->assertTrue(Webhook::verify($payload, $sig, $secret));
    }

    public function test_invalid_signature_returns_false(): void
    {
        $this->assertFalse(Webhook::verify('{"event":"test"}', 'deadbeef', 'secret'));
    }

    public function test_empty_signature_returns_false(): void
    {
        $this->assertFalse(Webhook::verify('{}', '', 'secret'));
    }

    public function test_empty_secret_returns_false(): void
    {
        $this->assertFalse(Webhook::verify('{}', 'abc123', ''));
    }

    public function test_signature_case_insensitive(): void
    {
        $payload = '{"event":"vtu.success"}';
        $secret  = 'case_secret';
        $sig     = strtoupper($this->sign($payload, $secret));

        $this->assertTrue(Webhook::verify($payload, $sig, $secret));
    }

    public function test_parse_returns_array(): void
    {
        $raw    = '{"event":"payment.success","data":{"id":"pay_1","amount":5000},"timestamp":""}';
        $parsed = Webhook::parse($raw);

        $this->assertSame('payment.success', $parsed['event']);
        $this->assertSame(5000, $parsed['data']['amount']);
    }

    public function test_static_proxy_on_prostack(): void
    {
        $payload = '{"event":"test"}';
        $secret  = 'proxy_secret';
        $sig     = $this->sign($payload, $secret);

        $this->assertTrue(ProStack::verifyWebhook($payload, $sig, $secret));

        $parsed = ProStack::parseWebhookPayload($payload);
        $this->assertSame('test', $parsed['event']);
    }
}
