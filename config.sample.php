<?php
/** Copy this file to config.php and fill in the values from Hostinger hPanel → Databases → MySQL Databases. */
return [
    'db' => ['host' => 'localhost', 'port' => 3306, 'name' => 'u123456789_emi', 'user' => 'u123456789_emi', 'pass' => 'CHANGE_ME'],
    'site_url'  => 'https://www.yourdomain.com',          // no trailing slash
    'mail_from' => 'no-reply@yourdomain.com',             // an address on your own domain (improves delivery)
    'timezone'  => 'Asia/Kolkata',
    'debug'     => false,                                 // true shows errors on screen (never leave on in production)
    'upload_max_mb' => 8,
    'turnstile' => ['site' => '', 'secret' => ''],        // optional Cloudflare Turnstile keys for spam protection
];
