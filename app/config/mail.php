<?php
/**
 * Mail Configuration
 * Garment Nazuli - Media Pembelajaran Tata Busana
 */

return [
    'host' => env('MAIL_HOST', 'smtp.gmail.com'),
    'port' => env('MAIL_PORT', 587),
    'username' => env('MAIL_USER', ''),
    'password' => env('MAIL_PASS', ''),
    'from_address' => env('MAIL_FROM', 'noreply@garmentnazuli.com'),
    'from_name' => env('MAIL_FROM_NAME', 'Garment Nazuli'),
    'encryption' => 'tls'
];
