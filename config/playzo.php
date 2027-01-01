<?php

return [
    'languages' => ['ar', 'en', 'zh', 'hi', 'es', 'fr', 'bn', 'pt', 'ru', 'ur', 'id', 'de'],
    'stun' => env('PLAYZO_STUN_URL', 'stun:stun.l.google.com:19302'),
    'turn_url' => env('PLAYZO_TURN_URL'),
    'turn_secret' => env('PLAYZO_TURN_SECRET', ''),
    'gamepix_sid' => env('GAMEPIX_SID'),
    'notice_timezone' => env('PLAYZO_NOTICE_TIMEZONE', 'Asia/Amman'),
    'test_otp' => env('PLAYZO_TEST_OTP', in_array(env('APP_ENV'), ['local', 'testing'], true)),
    'send_test_email' => env('PLAYZO_SEND_TEST_EMAIL', false),
    'demo_email' => env('PLAYZO_DEMO_EMAIL'),
    'credit_usd_micros' => (int) env('PLAYZO_CREDIT_USD_MICROS', 1000),
    'max_session_seconds' => 3600,
];
