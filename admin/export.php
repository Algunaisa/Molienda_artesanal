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

$filename = 'molienda-artesanal-analitica-' . $from->format('Y-m-d') . '_' . $to->format('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
if (!$output) {
    exit;
}

fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'Fecha',
    'Hora',
    'Tipo',
    'Página',
    'Sección',
    'Botón / etiqueta',
    'Detalle',
    'Fuente',
    'UTM Source',
    'UTM Medium',
    'UTM Campaign',
    'Dispositivo',
    'Visitante anónimo',
    'Referrer',
]);

$typeLabels = [
    'pageview' => 'Visita',
    'section_view' => 'Sección vista',
    'click' => 'Clic',
    'form_submit' => 'Formulario',
];

function analytics_csv_safe(mixed $value): string
{
    $text = (string) $value;
    if ($text !== '' && preg_match('/^[=+\-@]/', $text)) {
        return "'" . $text;
    }
    return $text;
}

foreach ($events as $event) {
    $ts = (int) ($event['ts'] ?? 0);
    $source = analytics_event_source($event);
    $row = [
        date('Y-m-d', $ts),
        date('H:i:s', $ts),
        $typeLabels[(string) ($event['type'] ?? '')] ?? (string) ($event['type'] ?? ''),
        (string) ($event['path'] ?? ''),
        (string) ($event['section'] ?? ''),
        (string) ($event['label'] ?? ''),
        (string) ($event['detail'] ?? ''),
        analytics_source_label($source),
        (string) ($event['utm_source'] ?? ''),
        (string) ($event['utm_medium'] ?? ''),
        (string) ($event['utm_campaign'] ?? ''),
        (string) ($event['device'] ?? ''),
        (string) ($event['visitor'] ?? ''),
        (string) ($event['referrer'] ?? ''),
    ];
    fputcsv($output, array_map('analytics_csv_safe', $row));
}

fclose($output);
exit;
