<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', false),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'clinic_name' => env('CLINIC_NAME', 'عيادة د. كود'),
        'clinic_location_url' => env('CLINIC_LOCATION_URL', ''),
        'auto_send_prescription' => (bool) env('WHATSAPP_AUTO_SEND_PRESCRIPTION', false),
        'language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'ar'),
        'templates' => [
            'booking_confirmation' => env('WHATSAPP_TEMPLATE_BOOKING_CONFIRMATION', 'booking_confirmation'),
            'appointment_reminder' => env('WHATSAPP_TEMPLATE_APPOINTMENT_REMINDER', 'appointment_reminder'),
            'queue_turn_alert' => env('WHATSAPP_TEMPLATE_QUEUE_TURN_ALERT', 'queue_turn_alert'),
            'prescription_ready' => env('WHATSAPP_TEMPLATE_PRESCRIPTION_READY', 'prescription_ready'),
        ],
    ],

    'waiting_room' => [
        'token' => env('WAITING_ROOM_TOKEN'),
        'privacy_mode' => env('WAITING_ROOM_PRIVACY_MODE', 'short_name'),
    ],

];
