<?php

declare(strict_types=1);

namespace ProStackNG\Tests;

use PHPUnit\Framework\TestCase;
use ProStackNG\ProStack;

class ConstructorTest extends TestCase
{
    public function test_throws_on_empty_api_key(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ProStack('');
    }

    public function test_infers_test_environment(): void
    {
        $client = new ProStack('psk_test_abc');
        $this->assertSame('test', $client->environment);
    }

    public function test_infers_live_environment(): void
    {
        $client = new ProStack('psk_live_abc');
        $this->assertSame('live', $client->environment);
    }

    public function test_all_services_exposed(): void
    {
        $client = new ProStack('psk_test_abc');
        $this->assertNotNull($client->notifications);
        $this->assertNotNull($client->payments);
        $this->assertNotNull($client->identity);
        $this->assertNotNull($client->vtu);
        $this->assertNotNull($client->reports);
        $this->assertNotNull($client->webhooks);
    }
}
