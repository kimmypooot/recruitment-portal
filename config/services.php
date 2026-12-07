<?php

return [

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

    // The IMIS portal that signs HR staff and board members in (ImisSsoController). Unset = off.
    'imis' => [
        'sso_url' => env('IMIS_SSO_URL'),
        // Origin that serves IMIS photos, allowed in img-src (e.g. https://imis.cscro8.com).
        'asset_origin' => env('IMIS_ASSET_ORIGIN'),
        // IMIS origin and bearer token for the vacant plantilla items and selection write-back
        // (IMIS RECRUITMENT_API_TOKEN). The origin defaults to the one serving sso_url. Token unset = off.
        'api_url' => env('IMIS_API_URL'),
        'api_token' => env('IMIS_API_TOKEN'),
        // This app's own host[:port], as registered in IMIS (SSO_HUB_HOSTS).
        'audience' => env('IMIS_SSO_AUDIENCE', parse_url((string) env('APP_URL'), PHP_URL_HOST).(parse_url((string) env('APP_URL'), PHP_URL_PORT) ? ':'.parse_url((string) env('APP_URL'), PHP_URL_PORT) : '')),
        // The key IMIS generated for this system's Executive Dashboard feed
        // (ImisSummaryController). Unset = the feed answers 404.
        'feed_key' => env('IMIS_FEED_KEY'),
        // Shared secret for IMIS → portal webhooks (plantilla.vacant, plantilla.filled, plantilla.abolished).
        // Set in IMIS webhook config. If unset, webhook endpoint is still accessible but no signature check.
        'webhook_secret' => env('IMIS_WEBHOOK_SECRET'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

];
