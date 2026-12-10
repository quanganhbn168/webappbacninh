<?php

return [
    'postmark' => ['token' => env('POSTMARK_TOKEN')],
    // Admin dashboard: GA4 Data API and Search Console API, read-only, through one service
    // account added as Viewer on the GA4 property and as a user on the Search Console property.
    'google_analytics' => [
        'credentials' => env('GOOGLE_SERVICE_ACCOUNT_JSON', storage_path('app/private/google-service-account.json')),
        'ga4_property_id' => env('GA4_PROPERTY_ID'),
        // "sc-domain:example.vn" for a domain property, "https://example.vn/" for a URL prefix one.
        'gsc_site_url' => env('GSC_SITE_URL'),
    ],
    // Restricted Draft-First API bridge for the seo-content-factory pipeline.
    'seo_bridge' => [
        'token' => env('SEO_BRIDGE_TOKEN'),
        'default_author_id' => (int) env('SEO_BRIDGE_DEFAULT_AUTHOR_ID', 1),
        'allow_auto_publish' => filter_var(env('SEO_BRIDGE_ALLOW_AUTO_PUBLISH', false), FILTER_VALIDATE_BOOL),
    ],
    // Social sign-in: a provider's button only appears once its keys are set.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('APP_URL').'/auth/google/callback',
    ],
    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('APP_URL').'/auth/facebook/callback',
    ],
    'zalo' => [
        'client_id' => env('ZALO_CLIENT_ID'),
        'client_secret' => env('ZALO_CLIENT_SECRET'),
        'redirect' => env('APP_URL').'/auth/zalo/callback',
    ],
    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'resend' => ['key' => env('RESEND_KEY')],
    // New contact requests are pushed to this Telegram chat when both values are set.
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
    ],
    'slack' => ['notifications' => [
        'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
        'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
    ]],
    'payment' => ['default' => env('DEFAULT_PAYMENT_PROVIDER', 'vnpay')],
    'vnpay' => [
        'tmn_code' => env('VNPAY_TMN_CODE', ''), 'hash_secret' => env('VNPAY_HASH_SECRET', ''),
        'url' => env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
        'return_url' => env('VNPAY_RETURN_URL', '/payment/callback/vnpay'),
    ],
    'momo' => [
        'partner_code' => env('MOMO_PARTNER_CODE', ''), 'access_key' => env('MOMO_ACCESS_KEY', ''),
        'secret_key' => env('MOMO_SECRET_KEY', ''),
        'endpoint' => env('MOMO_ENDPOINT', 'https://test-payment.momo.vn/v2/gateway/api/create'),
    ],
    'sepay' => [
        'merchant_id' => env('SEPAY_MERCHANT_ID', ''), 'api_key' => env('SEPAY_API_KEY', ''),
        'endpoint' => env('SEPAY_ENDPOINT', 'https://my.sepay.vn/'),
    ],
    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID', ''), 'client_secret' => env('PAYPAL_CLIENT_SECRET', ''),
        'mode' => env('PAYPAL_MODE', 'sandbox'),
    ],
];
