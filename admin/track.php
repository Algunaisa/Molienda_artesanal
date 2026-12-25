<?php
declare(strict_types=1);

/**
 * Endpoint público de analítica anónima.
 * Recibe eventos del navegador (sendBeacon / fetch) y los guarda como JSONL.
 * No guarda direcciones IP ni datos personales.
 */

define('BASE_DIR', __DIR__);
define('DATA_DIR', BASE_DIR . '/data');

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/analytics.php';

$allowedOrigins = [
    'https://molienda-artesanal.nerisatech.com',
];
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit;
}

function track_clean(mixed $value, int $max = 100): string
{
    $text = trim((string) $value);
    $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text) ?? '';
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max, 'UTF-8');
    }
    return substr($text, 0, $max);
}

function track_source_slug(string $value): string
{
    $value = strtolower(trim($value));
    if ($value === '') {
        return '';
    }
    $map = [
        'ig' => 'instagram',
        'insta' => 'instagram',
        'instagram' => 'instagram',
        'fb' => 'facebook',
        'facebook' => 'facebook',
        'meta' => 'facebook',
        'tiktok' => 'tiktok',
        'tw' => 'x',
        'twitter' => 'x',
        'x' => 'x',
        'linkedin' => 'linkedin',
        'yt' => 'youtube',
        'youtube' => 'youtube',
        'pinterest' => 'pinterest',
        'whatsapp' => 'whatsapp',
        'wa' => 'whatsapp',
        'nfc' => 'nfc',
        'qr' => 'qr',
        'bazar' => 'qr',
        'google' => 'google',
        'email' => 'email',
        'newsletter' => 'email',
        'direct' => 'directo',
        'directo' => 'directo',
    ];
    return $map[$value] ?? $value;
}

function track_classify_source(string $utmSource, string $referrerHost): string
{
    if ($utmSource !== '') {
        return track_source_slug($utmSource);
    }
    $host = strtolower(trim($referrerHost));
    if ($host === '' || str_contains($host, 'molienda-artesanal.nerisatech.com') || str_contains($host, 'nerisatech.com')) {
        return 'directo';
    }
    if (str_contains($host, 'instagram')) return 'instagram';
    if (str_contains($host, 'facebook') || str_contains($host, 'fb.com')) return 'facebook';
    if (str_contains($host, 'tiktok')) return 'tiktok';
    if ($host === 't.co' || str_contains($host, 'twitter') || $host === 'x.com') return 'x';
    if (str_contains($host, 'linkedin')) return 'linkedin';
    if (str_contains($host, 'youtube') || str_contains($host, 'youtu.be')) return 'youtube';
    if (str_contains($host, 'pinterest')) return 'pinterest';
    if (str_contains($host, 'wa.me') || str_contains($host, 'whatsapp')) return 'whatsapp';
    if (str_contains($host, 'google')) return 'google';
    return $host;
}

function track_rate_allowed(): bool
{
    $file = analytics_dir() . '/rate.json';
    $key = substr(hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown')), 0, 24);
    $minute = date('Y-m-d-H-i');

    $handle = @fopen($file, 'c+');
    if (!$handle) {
        return true;
    }
    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return true;
    }

    $raw = stream_get_contents($handle);
    $data = json_decode($raw ?: '{}', true);
    if (!is_array($data)) {
        $data = [];
    }

    foreach ($data as $k => $entry) {
        if (!is_array($entry) || ($entry['minute'] ?? '') !== $minute) {
            unset($data[$k]);
        }
    }

    $entry = $data[$key] ?? ['minute' => $minute, 'count' => 0];
    $entry['count'] = (int) ($entry['count'] ?? 0) + 1;
    $entry['minute'] = $minute;
    $data[$key] = $entry;

    rewind($handle);
    ftruncate($handle, 0);
    fwrite($handle, json_encode($data, JSON_UNESCAPED_UNICODE));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    return $entry['count'] <= 120;
}

if (!track_rate_allowed()) {
    http_response_code(204);
    exit;
}

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 4096) {
    http_response_code(204);
    exit;
}

$payload = json_decode($raw, true);
if (!is_array($payload)) {
    http_response_code(204);
    exit;
}

$type = (string) ($payload['type'] ?? '');
if (!in_array($type, ['pageview', 'section_view', 'click', 'form_submit'], true)) {
    http_response_code(204);
    exit;
}

$path = track_clean($payload['path'] ?? '/', 180);
if ($path === '' || $path[0] !== '/') {
    $path = '/';
}

$referrer = '';
if (!empty($payload['referrer'])) {
    $host = parse_url((string) $payload['referrer'], PHP_URL_HOST);
    if (is_string($host) && $host !== '') {
        $referrer = track_clean($host, 100);
    }
}

$device = (string) ($payload['device'] ?? 'desktop');
if (!in_array($device, ['mobile', 'tablet', 'desktop'], true)) {
    $device = 'desktop';
}

$visitorId = strtolower(trim((string) ($payload['visitor_id'] ?? '')));
$visitor = preg_match('/^[a-f0-9]{32}$/', $visitorId) ? $visitorId : analytics_visitor_hash();

$utmSource = track_clean($payload['utm_source'] ?? '', 80);
$utmMedium = track_clean($payload['utm_medium'] ?? '', 80);
$utmCampaign = track_clean($payload['utm_campaign'] ?? '', 120);
$clientSource = track_clean($payload['source'] ?? '', 100);
$source = track_classify_source($clientSource !== '' ? $clientSource : $utmSource, $referrer);

$event = [
    'ts' => time(),
    'type' => $type,
    'path' => $path,
    'section' => track_clean($payload['section'] ?? '', 80),
    'label' => track_clean($payload['label'] ?? '', 100),
    'detail' => track_clean($payload['detail'] ?? '', 120),
    'visitor' => $visitor,
    'device' => $device,
    'referrer' => $referrer,
    'source' => $source,
    'utm_source' => $utmSource,
    'utm_medium' => $utmMedium,
    'utm_campaign' => $utmCampaign,
];

analytics_store_event($event);
if (random_int(1, 100) === 1) {
    analytics_cleanup();
}
http_response_code(204);
