<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Safaricom Daraja M-Pesa
    |--------------------------------------------------------------------------
    |
    | Supports:
    | 1. STK Push payments.
    | 2. Direct Paybill C2B payments.
    | 3. Direct Buy Goods Till C2B payments.
    |
    | Keep sandbox enabled during development.
    |
    */

    'mpesa' => [

        /*
        |--------------------------------------------------------------------------
        | Environment and API Credentials
        |--------------------------------------------------------------------------
        */

        'environment' => env('MPESA_ENVIRONMENT', 'sandbox'),

        'consumer_key' => env('MPESA_CONSUMER_KEY'),

        'consumer_secret' => env('MPESA_CONSUMER_SECRET'),

        /*
        |--------------------------------------------------------------------------
        | Business Shortcodes
        |--------------------------------------------------------------------------
        */

        // General/default shortcode.
        'shortcode' => env('MPESA_SHORTCODE'),

        // Paybill shortcode.
        'paybill_shortcode' => env(
            'MPESA_PAYBILL_SHORTCODE',
            env('MPESA_SHORTCODE')
        ),

        // Buy Goods Till shortcode.
        'till_shortcode' => env('MPESA_TILL_SHORTCODE'),

        /*
        |--------------------------------------------------------------------------
        | STK Push Passkeys
        |--------------------------------------------------------------------------
        */

        // General/default passkey.
        'passkey' => env('MPESA_PASSKEY'),

        // Paybill STK Push passkey.
        'paybill_passkey' => env(
            'MPESA_PAYBILL_PASSKEY',
            env('MPESA_PASSKEY')
        ),

        // Till STK Push passkey.
        'till_passkey' => env('MPESA_TILL_PASSKEY'),

        /*
        |--------------------------------------------------------------------------
        | STK Push Transaction Settings
        |--------------------------------------------------------------------------
        */

        'transaction_type' => env(
            'MPESA_TRANSACTION_TYPE',
            'CustomerPayBillOnline'
        ),

        'callback_url' => env('MPESA_CALLBACK_URL'),

        'account_reference' => env(
            'MPESA_ACCOUNT_REFERENCE',
            'DIETERAI'
        ),

        'transaction_description' => env(
            'MPESA_TRANSACTION_DESCRIPTION',
            'Pharmacy Payment'
        ),

        'timeout' => (int) env('MPESA_TIMEOUT', 30),

        /*
        |--------------------------------------------------------------------------
        | General C2B Callback Settings
        |--------------------------------------------------------------------------
        */

        'c2b_validation_url' => env(
            'MPESA_C2B_VALIDATION_URL'
        ),

        'c2b_confirmation_url' => env(
            'MPESA_C2B_CONFIRMATION_URL'
        ),

        'c2b_response_type' => env(
            'MPESA_C2B_RESPONSE_TYPE',
            'Completed'
        ),

        /*
        |--------------------------------------------------------------------------
        | Paybill C2B Callbacks
        |--------------------------------------------------------------------------
        */

        'paybill_validation_url' => env(
            'MPESA_PAYBILL_VALIDATION_URL',
            env('MPESA_C2B_VALIDATION_URL')
        ),

        'paybill_confirmation_url' => env(
            'MPESA_PAYBILL_CONFIRMATION_URL',
            env('MPESA_C2B_CONFIRMATION_URL')
        ),

        /*
        |--------------------------------------------------------------------------
        | Till C2B Callbacks
        |--------------------------------------------------------------------------
        */

        'till_validation_url' => env(
            'MPESA_TILL_VALIDATION_URL',
            env('MPESA_C2B_VALIDATION_URL')
        ),

        'till_confirmation_url' => env(
            'MPESA_TILL_CONFIRMATION_URL',
            env('MPESA_C2B_CONFIRMATION_URL')
        ),

    ],

];
