<?php
declare(strict_types=1);

/* =========================================================
   Analítica anónima de Molienda Artesanal
   - Eventos append-only en data/analytics/events-YYYY-MM.jsonl
   - Sin IPs ni cookies: identificador aleatorio del navegador
   - Lectura y agregación para el panel (analytics.php)
   ========================================================= */

function analytics_dir(): string
{
    $dir = DATA_DIR . '/analytics';
    ensure_dir($dir);
    return $dir;
}

function analytics_salt(): string
{
    $file = analytics_dir() . '/salt.txt';
    if (!is_file($file)) {
        @file_put_contents($file, bin2hex(random_bytes(24)), LOCK_EX);
    }
    return trim((string) @file_get_contents($file));
}

function analytics_visitor_hash(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    return substr(hash('sha256', $ip . '|' . $ua . '|' . date('Y-m-d') . '|' . analytics_salt()), 0, 24);
}

function analytics_store_event(array $event): bool
{
    $file = analytics_dir() . '/events-' . date('Y-m') . '.jsonl';
    $line = json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($line === false) {
        return false;
    }
    $handle = @fopen($file, 'ab');
    if (!$handle) {
        return false;
    }
    $ok = false;
    if (flock($handle, LOCK_EX)) {
        $ok = fwrite($handle, $line . "\n") !== false;
        fflush($handle);
        flock($handle, LOCK_UN);
    }
    fclose($handle);
    return $ok;
}

function analytics_cleanup(): void
{
    $cutoff = (new DateTimeImmutable('first day of -6 months'))->format('Y-m');
    $files = glob(analytics_dir() . '/events-*.jsonl') ?: [];
    foreach ($files as $file) {
        if (preg_match('/events-(\d{4}-\d{2})\.jsonl$/', $file, $match) && $match[1] < $cutoff) {
            @unlink($file);
        }
    }
}

function analytics_read_events(DateTimeImmutable $from, DateTimeImmutable $to): array
{
    analytics_cleanup();
    $events = [];
    $cursor = $from->modify('first day of this month');
    $last = $to->modify('first day of this month');
    $fromTs = $from->getTimestamp();
    $toTs = $to->getTimestamp();

    while ($cursor <= $last) {
        $file = analytics_dir() . '/events-' . $cursor->format('Y-m') . '.jsonl';
        if (is_file($file)) {
            $handle = @fopen($file, 'rb');
            if ($handle) {
                while (($line = fgets($handle)) !== false) {
                    $decoded = json_decode(trim($line), true);
                    if (!is_array($decoded)) {
                        continue;
                    }
                    $ts = (int) ($decoded['ts'] ?? 0);
                    if ($ts >= $fromTs && $ts <= $toTs) {
                        $events[] = $decoded;
                    }
                }
                fclose($handle);
            }
        }
        $cursor = $cursor->modify('+1 month');
    }

    usort($events, static fn ($a, $b) => ((int) ($a['ts'] ?? 0)) <=> ((int) ($b['ts'] ?? 0)));
    return $events;
}

function analytics_is_social_click(string $label): bool
{
    $label = strtolower(trim($label));
    if ($label === '') {
        return false;
    }
    if (in_array($label, ['instagram', 'facebook', 'tiktok', 'whatsapp'], true)) {
        return true;
    }
    return (bool) preg_match('/^(social_|contacto_(instagram|whatsapp|email)$|footer_(instagram|facebook|tiktok|whatsapp)$)/', $label);
}

function analytics_summary(array $events): array
{
    $pageviews = 0;
    $clicks = 0;
    $socialClicks = 0;
    $forms = 0;
    $sectionViews = 0;
    $visitors = [];

    foreach ($events as $event) {
        $type = (string) ($event['type'] ?? '');
        if ($type === 'pageview') {
            $pageviews++;
            $visitor = (string) ($event['visitor'] ?? '');
            if ($visitor !== '') {
                $visitors[$visitor] = true;
            }
        } elseif ($type === 'click') {
            $clicks++;
            if (analytics_is_social_click((string) ($event['label'] ?? ''))) {
                $socialClicks++;
            }
        } elseif ($type === 'form_submit') {
            $forms++;
        } elseif ($type === 'section_view') {
            $sectionViews++;
        }
    }

    return [
        'pageviews' => $pageviews,
        'visitors' => count($visitors),
        'clicks' => $clicks,
        'social_clicks' => $socialClicks,
        'forms' => $forms,
        'section_views' => $sectionViews,
        'returning' => analytics_returning_visitors($events),
    ];
}

function analytics_daily(array $events, int $days): array
{
    $start = (new DateTimeImmutable('today'))->sub(new DateInterval('P' . max(1, $days - 1) . 'D'));
    $daily = [];
    for ($i = 0; $i < $days; $i++) {
        $date = $start->add(new DateInterval('P' . $i . 'D'))->format('Y-m-d');
        $daily[$date] = ['date' => $date, 'pageviews' => 0, 'clicks' => 0, 'visitors' => []];
    }

    foreach ($events as $event) {
        $date = date('Y-m-d', (int) ($event['ts'] ?? 0));
        if (!isset($daily[$date])) {
            continue;
        }
        $type = (string) ($event['type'] ?? '');
        if ($type === 'pageview') {
            $daily[$date]['pageviews']++;
            $visitor = (string) ($event['visitor'] ?? '');
            if ($visitor !== '') {
                $daily[$date]['visitors'][$visitor] = true;
            }
        } elseif ($type === 'click') {
            $daily[$date]['clicks']++;
        }
    }

    foreach ($daily as &$row) {
        $row['visitors'] = count($row['visitors']);
    }
    unset($row);

    return array_values($daily);
}

function analytics_breakdown(array $events, string $type, string $field, int $limit = 10): array
{
    $counts = [];
    foreach ($events as $event) {
        if ((string) ($event['type'] ?? '') !== $type) {
            continue;
        }
        $value = trim((string) ($event[$field] ?? ''));
        if ($value === '') {
            continue;
        }
        $counts[$value] = ($counts[$value] ?? 0) + 1;
    }
    arsort($counts);
    $result = [];
    foreach (array_slice($counts, 0, $limit, true) as $label => $count) {
        $result[] = ['label' => $label, 'count' => $count];
    }
    return $result;
}

function analytics_source_slug(string $value): string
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

function analytics_classify_source(string $utmSource, string $referrer): string
{
    $source = analytics_source_slug($utmSource);
    if ($source !== '') {
        return $source;
    }
    $host = strtolower(trim($referrer));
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

function analytics_event_source(array $event): string
{
    $source = analytics_source_slug((string) ($event['source'] ?? ''));
    if ($source === '') {
        $source = analytics_classify_source(
            (string) ($event['utm_source'] ?? ''),
            (string) ($event['referrer'] ?? '')
        );
    }
    return $source;
}

function analytics_source_label(string $source): string
{
    $labels = [
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'tiktok' => 'TikTok',
        'x' => 'X / Twitter',
        'linkedin' => 'LinkedIn',
        'youtube' => 'YouTube',
        'pinterest' => 'Pinterest',
        'whatsapp' => 'WhatsApp',
        'google' => 'Google',
        'nfc' => 'NFC',
        'qr' => 'QR / Bazar',
        'email' => 'Email',
        'directo' => 'Directo',
    ];
    if (isset($labels[$source])) {
        return $labels[$source];
    }
    return str_contains($source, '.') ? $source : ucfirst($source);
}

function analytics_source_breakdown(array $events, int $limit = 10): array
{
    $counts = [];
    foreach ($events as $event) {
        if ((string) ($event['type'] ?? '') !== 'pageview') {
            continue;
        }
        $source = analytics_event_source($event);
        if ($source === '') {
            $source = 'directo';
        }
        $counts[$source] = ($counts[$source] ?? 0) + 1;
    }
    arsort($counts);
    $result = [];
    foreach (array_slice($counts, 0, $limit, true) as $source => $count) {
        $result[] = ['source' => $source, 'label' => analytics_source_label($source), 'count' => $count];
    }
    return $result;
}

function analytics_campaign_breakdown(array $events, int $limit = 10): array
{
    $counts = [];
    foreach ($events as $event) {
        if ((string) ($event['type'] ?? '') !== 'pageview') {
            continue;
        }
        $campaign = trim((string) ($event['utm_campaign'] ?? ''));
        if ($campaign === '') {
            continue;
        }
        $counts[$campaign] = ($counts[$campaign] ?? 0) + 1;
    }
    arsort($counts);
    $result = [];
    foreach (array_slice($counts, 0, $limit, true) as $campaign => $count) {
        $result[] = ['label' => $campaign, 'count' => $count];
    }
    return $result;
}

function analytics_returning_visitors(array $events): int
{
    $days = [];
    foreach ($events as $event) {
        if ((string) ($event['type'] ?? '') !== 'pageview') {
            continue;
        }
        $visitor = (string) ($event['visitor'] ?? '');
        if ($visitor === '') {
            continue;
        }
        $date = date('Y-m-d', (int) ($event['ts'] ?? 0));
        $days[$visitor][$date] = true;
    }
    $returning = 0;
    foreach ($days as $visitorDays) {
        if (count($visitorDays) >= 2) {
            $returning++;
        }
    }
    return $returning;
}

function analytics_visitor_summary(array $events, int $limit = 10): array
{
    $visitors = [];
    foreach ($events as $event) {
        if ((string) ($event['type'] ?? '') !== 'pageview') {
            continue;
        }
        $id = (string) ($event['visitor'] ?? '');
        if ($id === '') {
            continue;
        }
        $ts = (int) ($event['ts'] ?? 0);
        if (!isset($visitors[$id])) {
            $visitors[$id] = [
                'id' => $id,
                'pageviews' => 0,
                'days' => [],
                'first' => $ts,
                'last' => $ts,
                'source' => analytics_event_source($event),
            ];
        }
        $visitors[$id]['pageviews']++;
        $visitors[$id]['days'][date('Y-m-d', $ts)] = true;
        $visitors[$id]['first'] = min($visitors[$id]['first'], $ts);
        $visitors[$id]['last'] = max($visitors[$id]['last'], $ts);
    }

    $rows = [];
    foreach ($visitors as $visitor) {
        if (count($visitor['days']) < 2) {
            continue;
        }
        $visitor['days'] = count($visitor['days']);
        $visitor['source_label'] = analytics_source_label($visitor['source']);
        $rows[] = $visitor;
    }

    usort($rows, static function ($a, $b) {
        if ($a['days'] === $b['days']) {
            return $b['pageviews'] <=> $a['pageviews'];
        }
        return $b['days'] <=> $a['days'];
    });

    return array_slice($rows, 0, $limit);
}

function analytics_section_label(string $name): string
{
    $labels = [
        'header' => 'Encabezado y menú',
        'inicio' => 'Portada (hero)',
        'redes' => 'Redes sociales',
        'temporada' => 'La temporada',
        'oficio' => 'Nuestro oficio',
        'bazares' => 'Bazares',
        'contacto' => 'Contacto',
        'footer' => 'Footer',
        'flotante' => 'Botón volver arriba',
        'global' => 'General',
    ];
    if (isset($labels[$name])) {
        return $labels[$name];
    }
    return ucwords(str_replace(['_', '-'], ' ', $name));
}

function analytics_section_order(string $name): int
{
    $order = [
        'header' => 0,
        'inicio' => 1,
        'redes' => 2,
        'temporada' => 3,
        'oficio' => 4,
        'bazares' => 5,
        'contacto' => 6,
        'footer' => 90,
        'flotante' => 91,
        'global' => 92,
    ];
    return $order[$name] ?? 50;
}

function analytics_sections(array $events): array
{
    $sections = [];
    foreach ($events as $event) {
        $name = trim((string) ($event['section'] ?? ''));
        if ($name === '') {
            continue;
        }
        $type = (string) ($event['type'] ?? '');
        if (!in_array($type, ['section_view', 'click', 'form_submit'], true)) {
            continue;
        }
        if (!isset($sections[$name])) {
            $sections[$name] = [
                'name' => $name,
                'label' => analytics_section_label($name),
                'views' => 0,
                'clicks' => 0,
                'forms' => 0,
                'score' => 0,
                'heat' => 0,
            ];
        }
        if ($type === 'section_view') {
            $sections[$name]['views']++;
        } elseif ($type === 'click') {
            $sections[$name]['clicks']++;
        } elseif ($type === 'form_submit') {
            $sections[$name]['forms']++;
        }
    }

    $max = 0;
    foreach ($sections as &$section) {
        $section['score'] = $section['views'] + ($section['clicks'] * 2) + ($section['forms'] * 2);
        $max = max($max, $section['score']);
    }
    unset($section);

    foreach ($sections as &$section) {
        $section['heat'] = $max > 0 ? (int) round(($section['score'] / $max) * 100) : 0;
    }
    unset($section);

    uksort($sections, static function ($a, $b) {
        $orderA = analytics_section_order((string) $a);
        $orderB = analytics_section_order((string) $b);
        if ($orderA === $orderB) {
            return strcmp((string) $a, (string) $b);
        }
        return $orderA <=> $orderB;
    });

    return array_values($sections);
}

function analytics_heat_color(int $heat): string
{
    $alpha = 0.10 + (max(0, min(100, $heat)) / 100) * 0.55;
    return 'rgba(224, 162, 58, ' . round($alpha, 2) . ')';
}

function analytics_number(int|float $value): string
{
    return number_format($value, 0, '.', ',');
}

function analytics_click_labels(): array
{
    return [
        'header_inicio' => 'Menú · Logo / Inicio',
        'footer_inicio' => 'Footer · Logo / Inicio',
        'header_siguenos' => 'Menú · Síguenos',
        'menu_siguenos' => 'Menú móvil · Síguenos',
        'hero_siguenos' => 'Portada · Síguenos en redes',
        'hero_ver_temporada' => 'Portada · Ver la temporada',
        'social_instagram' => 'Tarjeta · Instagram',
        'social_facebook' => 'Tarjeta · Facebook',
        'social_tiktok' => 'Tarjeta · TikTok',
        'social_whatsapp' => 'Tarjeta · WhatsApp',
        'social_bazares' => 'Tarjeta · Agenda de bazares',
        'bazares_ver_instagram' => 'Bazares · Ver fechas en Instagram',
        'bazares_enterarme_instagram' => 'Bazares · Enterarme por Instagram',
        'bazar_ver_mapa' => 'Bazares · Ver ubicación',
        'contacto_instagram' => 'Contacto · Instagram',
        'contacto_whatsapp' => 'Contacto · WhatsApp',
        'contacto_email' => 'Contacto · Correo',
        'footer_instagram' => 'Footer · Instagram',
        'footer_facebook' => 'Footer · Facebook',
        'footer_tiktok' => 'Footer · TikTok',
        'footer_whatsapp' => 'Footer · WhatsApp',
        'volver_arriba' => 'Volver arriba',
        'nav_redes' => 'Navegación · Redes',
        'nav_temporada' => 'Navegación · Temporada',
        'nav_oficio' => 'Navegación · Oficio',
        'nav_bazares' => 'Navegación · Bazares',
        'nav_contacto' => 'Navegación · Contacto',
        'externo_nerisatech_com' => 'Enlace externo · NerisaTech',
    ];
}

function analytics_human_label(string $label): string
{
    $key = strtolower(trim($label));
    $map = analytics_click_labels();
    if (isset($map[$key])) {
        return $map[$key];
    }
    $label = str_replace(['_', '-'], ' ', $key);
    return ucwords(trim($label));
}

function analytics_device_label(string $device): string
{
    $labels = ['mobile' => 'Móvil', 'tablet' => 'Tableta', 'desktop' => 'Escritorio'];
    return $labels[$device] ?? ucfirst($device);
}
