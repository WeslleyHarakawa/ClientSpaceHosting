<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Invoice payments through PayPal's REST API, with the keys saved in Settings > Payments. */
class PayPal
{
    public static function configured(): bool
    {
        return Setting::get('paypal_client_id') && Setting::get('paypal_secret');
    }

    /** Keys saved and the gateway switched on: clients see the button. */
    public static function enabled(): bool
    {
        return Setting::get('paypal_enabled', '0') === '1' && self::configured();
    }

    public static function canPay(Invoice $invoice): bool
    {
        return $invoice->status === 'unpaid' && (float) $invoice->total > 0 && self::enabled();
    }

    private static function api(): PendingRequest
    {
        $base = Setting::get('paypal_mode', 'live') === 'sandbox' ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
        $token = Http::asForm()->timeout(20)
            ->withBasicAuth((string) Setting::get('paypal_client_id'), (string) Setting::get('paypal_secret'))
            ->post($base.'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        if (! $token->successful() || ! $token->json('access_token')) {
            throw new RuntimeException('PayPal refused the API keys ('.$token->status().').');
        }

        return Http::timeout(20)->withToken($token->json('access_token'))->baseUrl($base)->acceptJson();
    }

    /** Currencies PayPal takes only without decimals. */
    private const WHOLE = ['HUF', 'JPY', 'TWD'];

    /** The total as PayPal wants it; what cannot carry cents is rounded up, so the invoice is always covered. */
    public static function amount(Invoice $invoice): string
    {
        return in_array($invoice->currency, self::WHOLE, true)
            ? (string) (int) ceil(round((float) $invoice->total, 2))
            : number_format((float) $invoice->total, 2, '.', '');
    }

    /** Creates the PayPal order and returns the address where the client approves it. */
    public static function checkout(Invoice $invoice, string $return, string $cancel): string
    {
        $response = self::api()->post('/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => (string) $invoice->id,
                'description' => $invoice->number,
                'amount' => ['currency_code' => $invoice->currency, 'value' => self::amount($invoice)],
            ]],
            'application_context' => ['return_url' => $return, 'cancel_url' => $cancel, 'shipping_preference' => 'NO_SHIPPING', 'user_action' => 'PAY_NOW'],
        ]);
        foreach ((array) $response->json('links') as $link) {
            if (in_array($link['rel'] ?? '', ['approve', 'payer-action'], true)) {
                return $link['href'];
            }
        }
        throw new RuntimeException('PayPal did not create the order ('.$response->status().').');
    }

    /** Takes the money of an order the client approved. */
    public static function capture(string $orderId): bool
    {
        if (! preg_match('/^[A-Za-z0-9]{5,40}$/', $orderId)) {
            return false;
        }
        $response = self::api()->withBody('{}', 'application/json')->post('/v2/checkout/orders/'.$orderId.'/capture');

        return $response->successful() && self::settle((array) $response->json('purchase_units.0.payments.captures.0'));
    }

    /**
     * How an order really stands, asked to PayPal when the capture did not say it was paid: a capture that already
     * happened is settled here, and one that PayPal still holds is not a failed payment.
     */
    public static function pending(string $orderId): bool
    {
        if (! preg_match('/^[A-Za-z0-9]{5,40}$/', $orderId)) {
            return false;
        }
        $capture = (array) self::api()->get('/v2/checkout/orders/'.$orderId)->json('purchase_units.0.payments.captures.0');
        self::settle($capture);

        return ($capture['status'] ?? '') === 'PENDING';
    }

    /** Marks the invoice of a completed capture as paid, when amount and currency match. */
    public static function settle(array $capture): bool
    {
        $invoice = Invoice::find((int) ($capture['custom_id'] ?? 0));
        if (! $invoice || ($capture['status'] ?? '') !== 'COMPLETED'
            || ($capture['amount']['currency_code'] ?? '') !== $invoice->currency
            || (float) ($capture['amount']['value'] ?? 0) + 0.001 < (float) $invoice->total) {
            return false;
        }

        return $invoice->paidOnline('PayPal', $capture['id'] ?? null);
    }

    /** PayPal itself says whether a webhook came from it. */
    public static function genuine(Request $request): bool
    {
        $webhook = (string) Setting::get('paypal_webhook_id', '');
        $event = json_decode($request->getContent());
        if ($webhook === '' || ! is_object($event) || ! self::configured()) {
            return false;
        }

        return self::api()->post('/v1/notifications/verify-webhook-signature', [
            'auth_algo' => $request->header('PAYPAL-AUTH-ALGO'),
            'cert_url' => $request->header('PAYPAL-CERT-URL'),
            'transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'),
            'transmission_sig' => $request->header('PAYPAL-TRANSMISSION-SIG'),
            'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
            'webhook_id' => $webhook,
            'webhook_event' => $event,
        ])->json('verification_status') === 'SUCCESS';
    }

    /** Finds or creates the webhook of this panel and remembers its id. */
    public static function registerWebhook(string $url): bool
    {
        $api = self::api();
        $id = collect((array) $api->get('/v1/notifications/webhooks')->json('webhooks'))->firstWhere('url', $url)['id'] ?? null;
        $id ??= $api->post('/v1/notifications/webhooks', ['url' => $url, 'event_types' => [
            ['name' => 'CHECKOUT.ORDER.APPROVED'], ['name' => 'PAYMENT.CAPTURE.COMPLETED'],
        ]])->json('id');
        Setting::set('paypal_webhook_id', (string) $id);

        return (bool) $id;
    }
}
