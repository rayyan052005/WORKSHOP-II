<?php
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * UniFood Email Delivery Configuration
 * Production (Railway / Render): set SMTP_USER, SMTP_PASS, SMTP_FROM_EMAIL in Environment Variables.
 * Local (Laragon): falls back to gitignored mail_config.local.php so secrets are never pushed to GitHub.
 */
$localSecrets = is_file(__DIR__ . '/mail_config.local.php') ? (include __DIR__ . '/mail_config.local.php') : [];

return [
    'smtp_host'  => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
    'smtp_port'  => (int)(getenv('SMTP_PORT') ?: 587),
    'smtp_user'  => getenv('SMTP_USER') ?: 'rayyan.anuar@gmail.com',
    'smtp_pass'  => getenv('SMTP_PASS') ?: ($localSecrets['smtp_pass'] ?? ''),
    'from_email' => getenv('SMTP_FROM_EMAIL') ?: 'rayyan.anuar@gmail.com',
    'from_name'  => getenv('SMTP_FROM_NAME') ?: 'UniFood Campus Verification',
];
