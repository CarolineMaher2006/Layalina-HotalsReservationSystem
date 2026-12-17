<?php
use App\Core\Env;

return [
    'name'         => Env::get('APP_NAME', 'Layalina'),
    'env'          => Env::get('APP_ENV', 'production'),
    'debug'        => Env::bool('APP_DEBUG', false),
    'force_https'  => Env::bool('FORCE_HTTPS', false),
    'timezone'     => Env::get('APP_TIMEZONE', 'Africa/Cairo'),
    'hold_minutes' => (int)Env::get('HOLD_MINUTES', '10'),          // SRS DC12 / FR-5.11
    'session_idle_minutes' => (int)Env::get('SESSION_IDLE_MINUTES', '120'),
    'max_compare'  => 3,
    'upload_max_bytes' => 3 * 1024 * 1024,
    'upload_mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
];
