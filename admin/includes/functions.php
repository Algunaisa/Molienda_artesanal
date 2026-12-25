<?php
declare(strict_types=1);

function config(string $key, mixed $default = null): mixed
{
    return $GLOBALS['config'][$key] ?? $default;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function ensure_dir(string $path): void
{
    if (!is_dir($path)) {
        @mkdir($path, 0775, true);
    }
}

function is_configured(): bool
{
    return trim((string) config('admin_pass_hash', '')) !== '';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($flashes) ? $flashes : [];
}

function brand_mark_svg(): string
{
    $petal = '<path d="M0-2.4C-2.6-5-2.9-8.2 0-11.4 2.9-8.2 2.6-5 0-2.4Z"/>';
    $svg = '<svg viewBox="0 0 24 24" aria-hidden="true"><g transform="translate(12 12)" fill="currentColor">';
    foreach ([0, 45, 90, 135, 180, 225, 270, 315] as $angle) {
        $svg .= $angle === 0 ? $petal : '<g transform="rotate(' . $angle . ')">' . $petal . '</g>';
    }
    return $svg . '<circle r="1.35"/></g></svg>';
}
