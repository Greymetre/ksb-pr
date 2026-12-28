<?php

return [

    'plivo' => [
        'auth_id' => env('PLIVO_AUTH_ID'),
        'auth_token' => env('PLIVO_AUTH_TOKEN'),
        'from_number' => env('PLIVO_FROM_NUMBER'),
        'answer_url' => env('PLIVO_ANSWER_URL'),
        'status_url' => env('PLIVO_STATUS_URL'),
        'recording_url' => env('PLIVO_RECORDING_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'exotel' => [
        'sid' => env('EXOTEL_SID'),
        'api_key' => env('EXOTEL_API_KEY'),
        'token' => env('EXOTEL_TOKEN'),
        'virtual_number' => env('EXOTEL_VIRTUAL_NUMBER'),
    ],

    'sap' => [
        'api_key' => env('SAP_API_KEY'),
        'enforce' => env('SAP_API_KEY_ENFORCE', false),
    ],

    // FieldKonnect -> Odoo pull (JSON-RPC /json-call). See odoo-integration-docs/README.md
    'odoo' => [
        'url' => env('ODOO_URL'),
        'db' => env('ODOO_DB'),
        'login' => env('ODOO_LOGIN'),
        'dev_key' => env('ODOO_DEV_KEY'),
        // test | live: which mode pulled requests are logged under on Sync Overview
        'mode' => env('ODOO_MODE', 'test'),
        'timeout' => env('ODOO_TIMEOUT', 60),
        // FieldKonnect -> Odoo expense push (odoo:push-expenses). Off until Odoo is ready.
        'expense_push' => env('ODOO_EXPENSE_PUSH', false),
        // Only expenses dated on or after this day (YYYY-MM-DD) are pushed; 1 Jan 2027 as agreed with Odoo
        'expense_push_from' => env('ODOO_EXPENSE_PUSH_FROM', '2027-01-01'),
        // FieldKonnect -> Odoo sale order push (odoo:push-orders): approved primary orders only. Off until switched on.
        'order_push' => env('ODOO_ORDER_PUSH', false),
        // Only orders dated on or after this day (YYYY-MM-DD) are pushed; 1 Jan 2027 as agreed with Odoo
        'order_push_from' => env('ODOO_ORDER_PUSH_FROM', '2027-01-01'),
    ],

    'google' => [
        'maps_api_key' => 'AIzaSyAVSDwHbKULnZa93kYpYINTqX4eaWy9q18',
    ],

];
