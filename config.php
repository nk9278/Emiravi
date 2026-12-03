<?php
/** EMI — live configuration (Hostinger). Keep this file private; never commit it to GitHub. */
$__host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$__https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
return [
    'db' => ['host' => 'localhost', 'port' => 3306, 'name' => 'u750810714_EMIupload', 'user' => 'u750810714_EMIupload', 'pass' => 'sHPh37w+U?0'],
    'site_url'  => ($__https ? 'https://' : 'http://') . $__host,   // auto-detects your domain
    'mail_from' => 'no-reply@' . preg_replace('/^www\./', '', preg_replace('/:\d+$/', '', $__host)),
    'timezone'  => 'Asia/Kolkata',
    'debug'     => false,
    'upload_max_mb' => 8,
    'turnstile' => ['site' => '', 'secret' => ''],
];
