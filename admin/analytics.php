<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$days = (int) ($_GET['days'] ?? 30);
if (!in_array($days, [7, 30, 90], true)) {
    $days = 30;
}

$to = new DateTimeImmutable('today 23:59:59');
$from = (new DateTimeImmutable('today'))->sub(new DateInterval('P' . ($days - 1) . 'D'))->setTime(0, 0, 0);

$events = analytics_read_events($from, $to);
$summary = analytics_summary($events);
$daily = analytics_daily($events, $days);
$topButtons = analytics_breakdown($events, 'click', 'label', 10);
$pages = analytics_breakdown($events, 'pageview', 'path', 8);
$devices = analytics_breakdown($events, 'pageview', 'device', 4);
$sources = analytics_source_breakdown($events, 8);
$campaigns = analytics_campaign_breakdown($events, 6);
$returningVisitors = analytics_visitor_summary($events, 10);
$sections = analytics_sections($events);

$baseUrl = rtrim((string) config('public_base_url', 'https://molienda-artesanal.nerisatech.com'), '/') . '/';
$campaignLinks = [
    [
        'channel' => 'Instagram',
        'type' => 'Red social',
        'campaign' => 'instagram_bio',
        'params' => ['utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'instagram_bio'],
    ],
    [
        'channel' => 'Facebook',
        'type' => 'Red social',
        'campaign' => 'facebook',
        'params' => ['utm_source' => 'facebook', 'utm_medium' => 'social', 'utm_campaign' => 'facebook'],
    ],
    [
        'channel' => 'TikTok',
        'type' => 'Red social',
        'campaign' => 'tiktok',
        'params' => ['utm_source' => 'tiktok', 'utm_medium' => 'social', 'utm_campaign' => 'tiktok'],
    ],
    [
        'channel' => 'WhatsApp',
        'type' => 'Mensajería',
        'campaign' => 'whatsapp',
        'params' => ['utm_source' => 'whatsapp', 'utm_medium' => 'social', 'utm_campaign' => 'whatsapp'],
    ],
    [
        'channel' => 'QR en bazares',
        'type' => 'Código QR impreso',
        'campaign' => 'bazar_qr',
        'params' => ['utm_source' => 'qr', 'utm_medium' => 'bazar', 'utm_campaign' => 'bazar_qr'],
    ],
    [
        'channel' => 'NFC',
        'type' => 'Tarjeta o sticker NFC',
        'campaign' => 'tarjeta_nfc',
        'params' => ['utm_source' => 'nfc', 'utm_medium' => 'physical', 'utm_campaign' => 'tarjeta_nfc'],
    ],
    [
        'channel' => 'Google',
        'type' => 'Búsqueda',
        'campaign' => 'google_business',
        'params' => ['utm_source' => 'google', 'utm_medium' => 'organic', 'utm_campaign' => 'google_business'],
    ],
    [
        'channel' => 'Email',
        'type' => 'Correo',
        'campaign' => 'newsletter',
        'params' => ['utm_source' => 'email', 'utm_medium' => 'email', 'utm_campaign' => 'newsletter'],
    ],
];
foreach ($campaignLinks as &$campaignLink) {
    $campaignLink['url'] = $baseUrl . '?' . http_build_query($campaignLink['params']);
}
unset($campaignLink);

$maxDaily = 1;
foreach ($daily as $row) {
    $maxDaily = max($maxDaily, (int) $row['pageviews']);
}
$maxButton = max(1, (int) ($topButtons[0]['count'] ?? 1));
$maxDevice = max(1, (int) ($devices[0]['count'] ?? 1));
$maxSource = max(1, (int) ($sources[0]['count'] ?? 1));
$maxCampaign = max(1, (int) ($campaigns[0]['count'] ?? 1));

$rangeLabels = [7 => 'Últimos 7 días', 30 => 'Últimos 30 días', 90 => 'Últimos 90 días'];

$pageTitle = 'Analítica';
$active = 'analytics';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <span class="eyebrow">Panel de administración</span>
        <h1>Analítica del sitio</h1>
        <p>Visitas, interacción con botones y mapa de calor por sección. Datos anónimos y sin cookies de publicidad.</p>
    </div>
    <div class="page-actions analytics-actions">
        <a class="btn btn-sm btn-outline" href="export.php?days=<?= (int) $days ?>">Exportar CSV</a>
        <div class="range-tabs" aria-label="Rango de fechas">
            <?php foreach ($rangeLabels as $value => $label): ?>
                <a class="range-link<?= $days === $value ? ' active' : '' ?>" href="analytics.php?days=<?= (int) $value ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php if (!$events): ?>
    <div class="flash flash-info">
        Aún no hay datos en este rango. Visita el sitio público para empezar a registrar visitas e interacciones.
    </div>
<?php endif; ?>

<div class="stats-grid stats-grid-5">
    <div class="stat-card stat-visits">
        <span>Visitas</span>
        <strong><?= e(analytics_number($summary['pageviews'])) ?></strong>
        <small><?= e($rangeLabels[$days]) ?></small>
    </div>
    <div class="stat-card stat-visitors">
        <span>Visitantes únicos</span>
        <strong><?= e(analytics_number($summary['visitors'])) ?></strong>
        <small>identificador anónimo</small>
    </div>
    <div class="stat-card stat-clicks">
        <span>Clics en botones</span>
        <strong><?= e(analytics_number($summary['clicks'])) ?></strong>
        <small>enlaces y llamados a la acción</small>
    </div>
    <div class="stat-card stat-social">
        <span>Clics en redes y contacto</span>
        <strong><?= e(analytics_number($summary['social_clicks'])) ?></strong>
        <small>Instagram, Facebook, TikTok, WhatsApp…</small>
    </div>
    <div class="stat-card stat-returning">
        <span>Visitantes que regresaron</span>
        <strong><?= e(analytics_number($summary['returning'])) ?></strong>
        <small>2 o más días distintos</small>
    </div>
</div>

<div class="panel analytics-panel">
    <div class="panel-head">
        <div>
            <h2>Visitas por día</h2>
            <p><?= e($rangeLabels[$days]) ?> · máximo <?= e(analytics_number($maxDaily)) ?> visitas en un día</p>
        </div>
        <div class="chart-legend"><span class="legend-dot"></span> Visitas</div>
    </div>
    <div class="chart" role="img" aria-label="Gráfica de visitas por día de los <?= e($rangeLabels[$days]) ?>">
        <?php foreach ($daily as $index => $row): ?>
            <?php $views = (int) $row['pageviews']; $height = $maxDaily > 0 ? (int) round(($views / $maxDaily) * 100) : 0; ?>
            <div class="chart-bar" title="<?= e(date('d/m/Y', strtotime($row['date']))) ?>: <?= $views ?> visitas, <?= (int) $row['clicks'] ?> clics">
                <div class="chart-fill<?= $views === 0 ? ' chart-fill--empty' : '' ?>" style="height:<?= $height ?>%"></div>
                <span class="chart-label"><?= ($index % 5 === 0 || $index === count($daily) - 1) ? e(date('d/m', strtotime($row['date']))) : '' ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="analytics-grid">
    <div class="panel analytics-panel">
        <div class="panel-head">
            <div>
                <h2>Botones más usados</h2>
                <p>Clics registrados en enlaces, tarjetas de redes y llamados a la acción.</p>
            </div>
        </div>
        <?php if ($topButtons): ?>
            <div class="bar-list">
                <?php foreach ($topButtons as $row): ?>
                    <?php $pct = (int) round(((int) $row['count'] / $maxButton) * 100); ?>
                    <div class="bar-row">
                        <div class="bar-meta">
                            <span><?= e(analytics_human_label($row['label'])) ?></span>
                            <strong><?= e(analytics_number($row['count'])) ?></strong>
                        </div>
                        <div class="bar-track"><span class="bar-fill" style="width:<?= $pct ?>%"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted panel-empty">Todavía no hay clics registrados.</p>
        <?php endif; ?>
    </div>

    <div class="panel analytics-panel">
        <div class="panel-head">
            <div>
                <h2>Páginas y dispositivos</h2>
                <p>Vistas por página y tipo de dispositivo con el que te visitan.</p>
            </div>
        </div>
        <?php if ($pages): ?>
            <div class="table-wrap">
                <table class="mini-table">
                    <thead><tr><th>Página</th><th>Visitas</th></tr></thead>
                    <tbody>
                        <?php foreach ($pages as $row): ?>
                            <tr>
                                <td><code><?= e($row['label']) ?></code></td>
                                <td><strong><?= e(analytics_number($row['count'])) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted panel-empty">Todavía no hay visitas registradas.</p>
        <?php endif; ?>

        <div class="panel-subhead">
            <h3>Dispositivos</h3>
        </div>
        <?php if ($devices): ?>
            <div class="bar-list">
                <?php foreach ($devices as $row): ?>
                    <?php $pct = (int) round(((int) $row['count'] / $maxDevice) * 100); ?>
                    <div class="bar-row">
                        <div class="bar-meta">
                            <span><?= e(analytics_device_label($row['label'])) ?></span>
                            <strong><?= e(analytics_number($row['count'])) ?></strong>
                        </div>
                        <div class="bar-track"><span class="bar-fill bar-fill--pine" style="width:<?= $pct ?>%"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted panel-empty">Sin datos de dispositivos todavía.</p>
        <?php endif; ?>
    </div>
</div>

<div class="analytics-grid">
    <div class="panel analytics-panel">
        <div class="panel-head">
            <div>
                <h2>Fuentes de tráfico</h2>
                <p>De dónde llegan las visitas: redes sociales, búsqueda, QR de bazares o directo.</p>
            </div>
        </div>
        <?php if ($sources): ?>
            <div class="bar-list">
                <?php foreach ($sources as $row): ?>
                    <?php $pct = (int) round(((int) $row['count'] / $maxSource) * 100); ?>
                    <div class="bar-row">
                        <div class="bar-meta">
                            <span><?= e($row['label']) ?></span>
                            <strong><?= e(analytics_number($row['count'])) ?></strong>
                        </div>
                        <div class="bar-track"><span class="bar-fill" style="width:<?= $pct ?>%"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted panel-empty">Todavía no hay visitas con fuente registrada.</p>
        <?php endif; ?>

        <div class="panel-subhead">
            <h3>Campañas UTM</h3>
        </div>
        <?php if ($campaigns): ?>
            <div class="bar-list">
                <?php foreach ($campaigns as $row): ?>
                    <?php $pct = (int) round(((int) $row['count'] / $maxCampaign) * 100); ?>
                    <div class="bar-row">
                        <div class="bar-meta">
                            <span><?= e($row['label']) ?></span>
                            <strong><?= e(analytics_number($row['count'])) ?></strong>
                        </div>
                        <div class="bar-track"><span class="bar-fill" style="width:<?= $pct ?>%"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted panel-empty">Sin campañas UTM todavía.</p>
        <?php endif; ?>

        <p class="analytics-note">
            Los enlaces completos para cada canal están en la sección <strong>Datos para medir campañas</strong>, al final de la página.
        </p>
    </div>

    <div class="panel analytics-panel">
        <div class="panel-head">
            <div>
                <h2>Visitantes recurrentes</h2>
                <p>Visitantes anónimos que regresaron en dos o más días del rango.</p>
            </div>
        </div>
        <?php if ($returningVisitors): ?>
            <div class="table-wrap">
                <table class="mini-table">
                    <thead><tr><th>Visitante</th><th>Días</th><th>Visitas</th><th>Última visita</th><th>Fuente</th></tr></thead>
                    <tbody>
                        <?php foreach ($returningVisitors as $visitor): ?>
                            <tr>
                                <td><code>V-<?= e(substr($visitor['id'], 0, 8)) ?>…</code></td>
                                <td><?= (int) $visitor['days'] ?></td>
                                <td><?= e(analytics_number($visitor['pageviews'])) ?></td>
                                <td><?= e(date('d/m/Y H:i', (int) $visitor['last'])) ?></td>
                                <td><?= e($visitor['source_label']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="analytics-note">Identificador aleatorio del navegador. No contiene datos personales.</p>
        <?php else: ?>
            <p class="muted panel-empty">Todavía no hay visitantes que hayan regresado en este rango.</p>
        <?php endif; ?>
    </div>
</div>

<div class="panel analytics-panel">
    <div class="panel-head">
        <div>
            <h2>Mapa de calor por sección</h2>
            <p>La intensidad combina vistas de sección y clics. Las secciones más doradas concentran más interacción.</p>
        </div>
        <div class="heat-legend"><span>Menos</span><i></i><span>Más</span></div>
    </div>

    <?php if ($sections): ?>
        <div class="heat-map">
            <?php foreach ($sections as $section): ?>
                <div class="heat-row" style="background:<?= e(analytics_heat_color((int) $section['heat'])) ?>">
                    <div class="heat-name">
                        <strong><?= e($section['label']) ?></strong>
                        <small><?= e($section['name']) ?></small>
                    </div>
                    <div class="heat-metrics">
                        <span><?= e(analytics_number($section['views'])) ?> vistas</span>
                        <span><?= e(analytics_number($section['clicks'])) ?> clics</span>
                        <?php if ($section['forms'] > 0): ?><span><?= e(analytics_number($section['forms'])) ?> formularios</span><?php endif; ?>
                    </div>
                    <div class="heat-bar"><span style="width:<?= (int) $section['heat'] ?>%"></span></div>
                    <strong class="heat-score"><?= (int) $section['heat'] ?>%</strong>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="muted panel-empty">Todavía no hay interacción por sección.</p>
    <?php endif; ?>

    <p class="analytics-note">
        Datos anónimos de <?= e($rangeLabels[$days]) ?>. No se guardan direcciones IP ni cookies de analítica;
        el visitante se identifica con un identificador aleatorio del navegador.
    </p>
</div>

<div class="campaign-data-section">
    <div class="campaign-data-head">
        <span class="eyebrow">Datos técnicos</span>
        <h2>Datos para medir campañas</h2>
        <p>Usa estos enlaces completos en la biografía de Instagram, publicaciones, códigos QR de tus bazares o correos. El botón Copiar guarda la URL con sus parámetros UTM.</p>
    </div>
    <div class="panel analytics-panel">
        <div class="table-wrap">
            <table class="mini-table campaign-table">
                <thead>
                    <tr>
                        <th>Canal</th>
                        <th>Campaña</th>
                        <th>Enlace completo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($campaignLinks as $campaignLink): ?>
                        <tr>
                            <td>
                                <strong><?= e($campaignLink['channel']) ?></strong>
                                <small><?= e($campaignLink['type']) ?></small>
                            </td>
                            <td><code><?= e($campaignLink['campaign']) ?></code></td>
                            <td>
                                <a class="campaign-url" href="<?= e($campaignLink['url']) ?>" target="_blank" rel="noopener"><?= e($campaignLink['url']) ?></a>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline copy-btn" data-copy="<?= e($campaignLink['url']) ?>">Copiar</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="analytics-note">
            Pega el enlace en la biografía, la publicación, el código QR del bazar o tu correo. No cambies los parámetros UTM.
        </p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
