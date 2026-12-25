<?php
declare(strict_types=1);

define('BASE_DIR', dirname(__DIR__));
define('DATA_DIR', BASE_DIR . '/data');

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/analytics.php';

$configFile = BASE_DIR . '/config.local.php';
$GLOBALS['config'] = is_file($configFile) ? require $configFile : [];
if (!is_array($GLOBALS['config'])) {
    $GLOBALS['config'] = [];
}

$sessionName = (string) config('session_name', 'molienda_admin');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($sessionName);
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

date_default_timezone_set((string) config('timezone', 'America/Mexico_City'));

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}

if (!is_configured()) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('El panel de analítica aún no está configurado. Falta admin/config.local.php en el servidor.');
}
