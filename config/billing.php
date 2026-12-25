<?php

$legacyEnvironment = env('POLAR_ENVIRONMENT', 'sandbox') === 'production' ? 'live' : 'sandbox';
$legacyToken = (string) env('POLAR_ACCESS_TOKEN', '');
$legacySecret = (string) env('POLAR_WEBHOOK_SECRET', '');

return [

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    */

    'currency' => env('BILLING_CURRENCY', 'USD'),

    /*
    |--------------------------------------------------------------------------
    | Payment gateway
    |--------------------------------------------------------------------------
    |
    | "polar_sandbox" : customers pay on Polar sandbox checkout (test mode).
    | "polar_live"    : customers pay on Polar live checkout (real payments).
    |
    | Each mode has its own access token, webhook secret and product IDs.
    | Set the product IDs in Admin -> Plans.
    |
    */

    'payment_gateway' => env('BILLING_PAYMENT_GATEWAY', 'polar_sandbox'),

    /*
    |--------------------------------------------------------------------------
    | Polar (polar.sh)
    |--------------------------------------------------------------------------
    |
    | Create an Organization Access Token in Polar for each environment, and a
    | webhook endpoint that points to /webhooks/polar with the events
    | "order.paid", "order.refunded", "refund.updated", "subscription.updated",
    | "subscription.canceled", "subscription.uncanceled" and "subscription.revoked".
    |
    */

    'polar' => [
        'sandbox' => [
            'access_token' => env('POLAR_SANDBOX_ACCESS_TOKEN', $legacyEnvironment === 'sandbox' ? $legacyToken : ''),
            'webhook_secret' => env('POLAR_SANDBOX_WEBHOOK_SECRET', $legacyEnvironment === 'sandbox' ? $legacySecret : ''),
            'api_url' => 'https://sandbox-api.polar.sh/v1',
        ],
        'live' => [
            'access_token' => env('POLAR_LIVE_ACCESS_TOKEN', $legacyEnvironment === 'live' ? $legacyToken : ''),
            'webhook_secret' => env('POLAR_LIVE_WEBHOOK_SECRET', $legacyEnvironment === 'live' ? $legacySecret : ''),
            'api_url' => 'https://api.polar.sh/v1',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Code updates
    |--------------------------------------------------------------------------
    |
    | Read-only token for the private update source. Admin -> Settings can save
    | it in the database. That value overrides this one. /install.php uses it.
    |
    */

    'update_token' => env('UPDATE_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Deployment
    |--------------------------------------------------------------------------
    |
    | Token for POST /deploy/run. The GitHub Actions deploy workflow calls this
    | URL to unpack vendor.zip, run migrations and clear caches.
    |
    */

    'deploy_token' => env('DEPLOY_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Email notifications
    |--------------------------------------------------------------------------
    |
    | Admin inbox for new support tickets and customer replies. Empty uses
    | support@freenetly.com.
    |
    */

    'notification_email' => env('BILLING_NOTIFICATION_EMAIL', ''),

    /*
    |--------------------------------------------------------------------------
    | License keys
    |--------------------------------------------------------------------------
    */

    'license_prefix' => env('BILLING_LICENSE_PREFIX', 'FNET'),

    /*
    |--------------------------------------------------------------------------
    | Community and review links
    |--------------------------------------------------------------------------
    |
    | Product Hunt and Trustpilot links shown on the website. Change them with
    | PRODUCTHUNT_URL and TRUSTPILOT_URL when the FreeNetly pages are live.
    |
    */

    'producthunt_url' => env('PRODUCTHUNT_URL', 'https://www.producthunt.com/products/freenetly'),
    'trustpilot_url' => env('TRUSTPILOT_URL', 'https://www.trustpilot.com/review/freenetly.com'),

];
