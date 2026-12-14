<?php

declare(strict_types=1);

include('../../../inc/includes.php');

Session::checkRight('plugin_ticketreports_report', READ);

$parseDate = static function (?string $input, string $default): string {
    if (empty($input)) {
        return $default;
    }
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $input, $m)) {
        if (checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }
        return $default;
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $input, $m)) {
        if (checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            return $input;
        }
        return $default;
    }
    return $default;
};

$defaultStart = date('Y-01-01');
$defaultEnd   = date('Y-12-31');

$rawEntities = $_GET['entities_id'] ?? [];
if (!is_array($rawEntities)) {
    $rawEntities = ($rawEntities !== '' && (int)$rawEntities !== -1) ? [(int)$rawEntities] : [];
} else {
    $rawEntities = array_values(array_filter(array_map('intval', $rawEntities), static function ($v) {
        return $v !== -1 && $v !== 0;
    }));
}

$filters = [
    'start_date'       => $parseDate($_GET['start_date'] ?? null, $defaultStart),
    'end_date'         => $parseDate($_GET['end_date'] ?? null, $defaultEnd),
    'entities_id'      => $rawEntities,
    'exclude_entities' => isset($_GET['exclude_entities']) ? 1 : 0,
    'status'           => isset($_GET['status']) ? (int)$_GET['status'] : 0,
    'type'             => isset($_GET['type']) ? (int)$_GET['type'] : 0,
    'category_id'      => isset($_GET['itilcategories_id']) ? (int)$_GET['itilcategories_id'] : 0,
    'tech_id'          => isset($_GET['users_id_tech']) ? (int)$_GET['users_id_tech'] : 0,
    'group_id'         => isset($_GET['groups_id_tech']) ? (int)$_GET['groups_id_tech'] : 0,
    'search'           => trim((string)($_GET['search'] ?? '')),
];

$hasSubmitted = isset($_GET['submitted']);
$sections = [
    'kpis'    => !$hasSubmitted || isset($_GET['sec_kpis']),
    'matrix'  => !$hasSubmitted || isset($_GET['sec_matrix']),
    'summary' => !$hasSubmitted || isset($_GET['sec_summary']),
    'charts'  => !$hasSubmitted || isset($_GET['sec_charts']),
    'ranking' => !$hasSubmitted || isset($_GET['sec_ranking']),
    'details' => isset($_GET['sec_details']),
];

$data    = PluginTicketreportsReport::getDashboardData($filters);
$tickets = $data['tickets'];
$kpis    = $data['kpis'];

// Exportacao CSV limpa
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level() !== 0) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="relatorio_chamados_' . date('Ymd_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($output, ['ID', 'Entidade', 'Titulo', 'Tipo', 'Categoria', 'Status', 'Abertura', 'Solucao', 'Tempo Liquido (h)'], ';');

    foreach ($tickets as $t) {
        fputcsv($output, [
            $t['id'],
            PluginTicketreportsReport::sanitizeCsvCell($t['entity_name'] ?? 'Raiz'),
            PluginTicketreportsReport::sanitizeCsvCell($t['title']),
            Ticket::getTicketTypeName((int)$t['type']),
            PluginTicketreportsReport::sanitizeCsvCell($t['category_name'] ?? 'Sem categoria'),
            Ticket::getStatus((int)$t['status']),
            Html::convDateTime($t['open_date']),
            $t['solve_date'] ? Html::convDateTime($t['solve_date']) : '-',
            number_format((float)($t['net_hours'] ?? 0), 1, ',', '')
        ], ';');
    }
    fclose($output);
    exit;
}

// Exportacao Planilha ODF (.ods) limpa
if (isset($_GET['export']) && $_GET['export'] === 'ods') {
    while (ob_get_level() !== 0) {
        ob_end_clean();
    }
    include_once(Plugin::getPhpDir('ticketreports') . '/inc/exporter.class.php');
    PluginTicketreportsExporter::exportToOds($tickets);
}

global $CFG_GLPI;
$pluginUrl = $CFG_GLPI['root_doc'] . '/plugins/ticketreports/front/report.php';

Html::header(__('Indicadores de Chamados', 'ticketreports'), $pluginUrl, 'tools', 'PluginTicketreportsReport');

echo Html::script('lib/echarts.min.js');
echo Html::script('plugins/ticketreports/js/charts.js');

$safeJson = htmlspecialchars(json_encode($data['charts']), ENT_QUOTES, 'UTF-8');
echo "<div id='ticketreports-chart-data' data-charts='{$safeJson}' style='display:none;'></div>";

include(Plugin::getPhpDir('ticketreports') . '/inc/view_filters.php');
include(Plugin::getPhpDir('ticketreports') . '/inc/view_dashboard.php');

Html::footer();

