# prostackng/prostackng (PHP)

Official PHP SDK for [ProStack NG](https://prostackng.com.ng) — Africa's unified API gateway.

**One API key. Five services. Billed in Naira.**

[![Packagist](https://img.shields.io/packagist/v/prostackng/prostackng)](https://packagist.org/packages/prostackng/prostackng)
[![PHP](https://img.shields.io/packagist/php-v/prostackng/prostackng)](https://packagist.org/packages/prostackng/prostackng)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

---

## Installation

```bash
composer require prostackng/prostackng
```

---

## Quick Start

```php
<?php
require 'vendor/autoload.php';
use ProStackNG\ProStack;

$client = new ProStack('psk_live_...');

// Send an SMS
$sms = $client->notifications->sendSms('08012345678', 'Your OTP is 4821');
echo $sms['status']; // "sent"

// Verify a BVN
$bvn = $client->identity->verifyBvn('12345678901', 'John', 'Doe');
if ($bvn['status'] === 'verified') {
    echo "Verified: {$bvn['first_name']} {$bvn['last_name']}";
}

// Initiate a payment
$payment = $client->payments->initiate(5000, 'customer@example.com');
header('Location: ' . $payment['authorization_url']);
```

Get your API key at [prostack-api-dashboard.vercel.app](https://prostack-api-dashboard.vercel.app).

---

## Services

### Notifications

```php
// Single SMS
$result = $client->notifications->sendSms(
    to: '08012345678',
    message: 'Hello!',
    senderId: 'MyApp'   // optional
);

// Email
$result = $client->notifications->sendEmail(
    to: 'user@example.com',
    subject: 'Your invoice',
    body: 'Please find your invoice attached.',
    html: '<p>Please find your invoice attached.</p>'  // optional
);

// Bulk SMS (up to 10,000 — async)
$job = $client->notifications->sendBulkSms(
    recipients: [
        ['to' => '08012345678', 'message' => 'Hi John!'],
        ['to' => '08098765432', 'message' => 'Hi Jane!'],
    ],
    callbackUrl: 'https://yourapp.com/webhooks/bulk'  // optional
);
echo $job['job_id'];

// Poll job status
$status = $client->notifications->getBulkJobStatus($job['job_id']);
echo "{$status['sent']}/{$status['total']} sent";
```

### Payments

```php
// Initiate
$payment = $client->payments->initiate(
    amount: 5000,
    email: 'user@example.com',
    provider: 'paystack',          // or 'flutterwave'
    reference: 'MY-REF-001',       // optional
    metadata: ['order_id' => '99'] // optional
);
header('Location: ' . $payment['authorization_url']);

// Verify
$result = $client->payments->verify('MY-REF-001');
if ($result['status'] === 'success') {
    // Fulfill order
}

// List
$transactions = $client->payments->list(limit: 50);
```

### Identity / KYC

> BVN and NIN require a **LIVE API key**.

```php
// BVN
$result = $client->identity->verifyBvn(
    bvn: '12345678901',
    firstName: 'John',         // optional
    lastName: 'Doe',
    dateOfBirth: '1990-01-15'  // YYYY-MM-DD, optional
);

// NIN
$result = $client->identity->verifyNin(nin: '12345678901', firstName: 'Jane');

// Phone
$result = $client->identity->verifyPhone(phone: '08012345678', network: 'mtn');
```

### VTU / Utility Bills

```php
// Airtime
$client->vtu->buyAirtime('08012345678', 500, 'mtn');

// Data
$plans = $client->vtu->listDataPlans('airtel');
$client->vtu->buyData('08012345678', $plans[0]['id'], 'airtel');

// Electricity
$result = $client->vtu->payElectricity('12345678901', 'phed', 'prepaid', 5000);
echo $result['token']; // Meter token

// Cable TV
$client->vtu->payCableTv('1234567890', 'dstv', 'CONFAM');
```

### Reports

```php
// Generate (async)
$report = $client->reports->generate(
    title: 'April 2026 Sales',
    data: [
        ['date' => '2026-04-01', 'product' => 'Widget A', 'amount' => 15000],
        ['date' => '2026-04-02', 'product' => 'Widget B', 'amount' => 7500],
    ],
    outputFormat: 'pdf'
);

// Poll until complete
while (in_array($report['status'], ['pending', 'processing'])) {
    sleep(3);
    $report = $client->reports->getById($report['id']);
}
echo $report['output_url'];
```

### Webhooks

```php
$wh = $client->webhooks->create(
    url: 'https://yourapp.com/webhooks/prostack',
    events: ['payment.success', 'identity.verified']
);
$list = $client->webhooks->list();
$client->webhooks->delete($wh['id']);
```

---

## Webhook Verification

```php
// Plain PHP
$payload   = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PROSTACK_SIGNATURE'] ?? '';
$secret    = $_ENV['PROSTACK_WEBHOOK_SECRET'];

if (!ProStack::verifyWebhook($payload, $signature, $secret)) {
    http_response_code(400);
    exit('Invalid signature');
}

$event = ProStack::parseWebhookPayload($payload);

match ($event['event']) {
    'payment.success'   => handlePayment($event['data']),
    'identity.verified' => handleIdentity($event['data']),
    default             => null,
};

// Laravel
Route::post('/webhooks/prostack', function (Request $request) {
    $valid = ProStack::verifyWebhook(
        $request->getContent(),
        $request->header('X-ProStack-Signature', ''),
        config('services.prostack.webhook_secret')
    );
    abort_unless($valid, 400, 'Invalid signature');

    $event = $request->json()->all();
    // handle event...
    return response('OK');
});
```

---

## Error Handling

```php
use ProStackNG\Exceptions\{
    ProStackException,
    AuthenticationException,
    ValidationException,
    InsufficientBalanceException,
    RateLimitException,
    NetworkException
};

try {
    $result = $client->identity->verifyBvn('12345678901');

} catch (InsufficientBalanceException $e) {
    echo "Top up needed. Have ₦{$e->balance}, need ₦{$e->required}";

} catch (RateLimitException $e) {
    echo "Rate limited. Retry in {$e->retryAfter}s";
    sleep($e->retryAfter);

} catch (AuthenticationException $e) {
    echo "Invalid API key — check your ProStack dashboard";

} catch (ValidationException $e) {
    print_r($e->fields); // field-level errors

} catch (NetworkException $e) {
    echo "Connection failed: {$e->getMessage()}";

} catch (ProStackException $e) {
    echo "API error {$e->statusCode}: {$e->getMessage()}";
}
```

---

## Requirements

- PHP 8.0+
- `ext-json`
- `ext-curl`
- `guzzlehttp/guzzle` ^7.0

---

## License

MIT © [ProStack NG Technologies Ltd](https://prostackng.com.ng)

Built in Port Harcourt, Nigeria 🇳🇬
