<?php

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
    | "polar"  : customers pay on Polar checkout. You need a Polar access token
    |            (or sandbox token), a webhook secret, and a Polar product ID
    |            for each plan cycle (set them in Admin -> Plans).
    | "manual" : the customer pays by bank transfer and an admin marks the
    |            order as paid.
    | "demo"   : the customer can pay instantly on the order page. Use this
    |            only for local testing.
    |
    */

    'payment_gateway' => env('BILLING_PAYMENT_GATEWAY', 'polar'),

    'bank_details' => [
        'bank_name' => env('BILLING_BANK_NAME', 'Your Bank Name'),
        'account_name' => env('BILLING_BANK_ACCOUNT_NAME', 'FreeNetly'),
        'account_number' => env('BILLING_BANK_ACCOUNT_NUMBER', '0000-0000-0000'),
        'instructions' => env('BILLING_BANK_INSTRUCTIONS', 'Send the exact amount and put the order number in the payment note.'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Polar (polar.sh)
    |--------------------------------------------------------------------------
    |
    | Create an Organization Access Token in Polar, and a webhook endpoint that
    | points to /webhooks/polar with the events "order.paid" and
    | "subscription.revoked".
    |
    */

    'polar' => [
        'access_token' => env('POLAR_ACCESS_TOKEN', ''),
        'webhook_secret' => env('POLAR_WEBHOOK_SECRET', ''),
        'environment' => env('POLAR_ENVIRONMENT', 'sandbox'),
        'api_url' => env('POLAR_ENVIRONMENT', 'sandbox') === 'production'
            ? 'https://api.polar.sh/v1'
            : 'https://sandbox-api.polar.sh/v1',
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
    | License keys
    |--------------------------------------------------------------------------
    */

    'license_prefix' => env('BILLING_LICENSE_PREFIX', 'FNET'),

];
