<?php

declare(strict_types=1);

if (!defined('GLPI_ROOT')) {
    die('Acesso direto nao permitido.');
}

$startBr   = date('d/m/Y', strtotime($filters['start_date']));
$endBr     = date('d/m/Y', strtotime($filters['end_date']));
$isMultiYr = date('Y', strtotime($filters['start_date'])) !== date('Y', strtotime($filters['end_date']));

$monthShort = array_combine(
    ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'],
    ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez']
);

$monthNames = array_combine(
    ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'],
    ['Janeiro', 'Fevereiro', 'Marco', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro']
);

$entitySummary  = array();
$monthlySummary = array();
$matrixData     = array();
$matrixTotals   = array_fill_keys(array_keys($monthShort), 0);
$matrixGrandTot = 0;

foreach ($tickets as $t) {
    $isInc = ((int)$t['type'] === Ticket::INCIDENT_TYPE);
    $isSol = in_array((int)$t['status'], [Ticket::SOLVED, Ticket::CLOSED], true);
    $ent   = $t['entity_name'] ?? 'Raiz';
    $ym    = substr((string)$t['open_date'], 0, 7);
    $mOnly = substr((string)$t['open_date'], 5, 2);

    if (!isset($entitySummary[$ent])) {
        $entitySummary[$ent] = array_fill_keys(['total', 'incidents', 'requests', 'open', 'solved'], 0);
    }
    $entitySummary[$ent]['total']++;
    if ($isInc) {
        $entitySummary[$ent]['incidents']++;
    } else {
        $entitySummary[$ent]['requests']++;
    }
    if ($isSol) {
        $entitySummary[$ent]['solved']++;
    } else {
        $entitySummary[$ent]['open']++;
    }

    if (!isset($monthlySummary[$ym])) {
        $monthlySummary[$ym] = array_fill_keys(['total', 'incidents', 'requests', 'open', 'solved'], 0);
    }
    $monthlySummary[$ym]['total']++;
    if ($isInc) {
        $monthlySummary[$ym]['incidents']++;
    } else {
        $monthlySummary[$ym]['requests']++;
    }
    if ($isSol) {
        $monthlySummary[$ym]['solved']++;
    } else {
        $monthlySummary[$ym]['open']++;
    }

    if (!isset($matrixData[$ent])) {
        $matrixData[$ent] = array_fill_keys(array_keys($monthShort), 0);
        $matrixData[$ent]['total'] = 0;
    }
    if (isset($matrixData[$ent][$mOnly])) {
        $matrixData[$ent][$mOnly]++;
        $matrixTotals[$mOnly]++;
    }
    $matrixData[$ent]['total']++;
    $matrixGrandTot++;
}

arsort($entitySummary);
ksort($monthlySummary);
uasort($matrixData, static function ($a, $b) {
    return $b['total'] - $a['total'];
});

$totInt    = (int)$kpis['total'];
$solInt    = (int)$kpis['solved'];
$slaDiff   = (float)$kpis['sla_percent'] - 80.0;
$slaColor  = ($slaDiff === abs($slaDiff)) ? 'success' : 'danger';
$netMttr   = $kpis['net_mttr_hours'] ?? $kpis['mttr_hours'];
$solRate   = $totInt !== 0 ? round(($solInt / $totInt) * 100, 1) : 0;
$csatAvg   = (float)($kpis['csat_avg'] ?? 0);
$csatCount = (int)($kpis['csat_count'] ?? 0);
$csatVal   = $csatCount !== 0 ? number_format($csatAvg, 1, ',', '.') . ' / 5' : 'N/A';
$csatSub   = $csatCount !== 0 ? $csatCount . ' avaliacoes' : 'Sem avaliacoes';
$metaLbl   = 'Meta: ' . chr(62) . '= 80%';

$kpiCards = [
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Total no Periodo', $totInt, 'Chamados abertos', 'primary', 'fa-ticket-alt']),
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Em Aberto / Fila', (int)$kpis['open'], 'Aguardando solucao', 'warning', 'fa-hourglass-half']),
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Solucionados / Fechados', $solInt, $solRate . '% resolvidos', 'success', 'fa-check-circle']),
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Tempo Medio (MTTR)', $netMttr . 'h', 'Bruto: ' . $kpis['mttr_hours'] . 'h', 'info', 'fa-stopwatch']),
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Cumprimento de SLA', $kpis['sla_percent'] . '%', $metaLbl, $slaColor, 'fa-bullseye']),
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Satisfacao (CSAT)', $csatVal, $csatSub, 'purple', 'fa-star']),
];
echo '<style>';
echo '.print-only-header { display: none; }';
echo '@media print {';
echo '@page { size: A4 landscape; margin: 8mm; }';
echo '.no-print, #header, #footer, .navbar, .breadcrumb, form, .debug-bar, #debug-panel { display: none !important; }';
echo '.print-only-header { display: block !important; border-bottom: 2px solid #206bc4; padding-bottom: 6px; margin-bottom: 10px; }';
echo 'body, .page, .page-wrapper, .container-xl, .container-fluid { background: #fff !important; width: 100% !important; max-width: 100% !important; padding: 0 !important; margin: 0 !important; }';
echo '.card { border: 1px solid #bbb !important; box-shadow: none !important; margin-bottom: 10px !important; break-inside: auto !important; }';
echo '.card-header { padding: 4px 8px !important; background: #f4f6fa !important; }';
echo '.card-body { padding: 6px 8px !important; }';
echo '.kpi-row-print, .chart-card-print { break-inside: avoid !important; }';
echo '.table-responsive { max-height: none !important; overflow: visible !important; }';
echo '.extra-print-row { display: table-row !important; }';
echo '.print-hide-filtered { display: none !important; }';
echo 'table { font-size: 8.5pt !important; width: 100% !important; border-collapse: collapse !important; }';
echo 'thead { display: table-header-group !important; }';
echo 'tfoot { display: table-row-group !important; }';
echo 'tr { break-inside: avoid !important; }';
echo 'th, td { padding: 2px 4px !important; }';
echo '}';
echo '</style>';

echo '<div class="print-only-header"><div class="d-flex justify-content-between align-items-center">';
echo '<div><h3 class="mb-0">Relatorio Gerencial de Chamados - GLPI</h3>';
echo '<small class="text-muted">Periodo: ' . $startBr . ' a ' . $endBr . ' | Total: ' . $totInt . ' chamados</small></div>';
echo '<div class="text-end small text-muted">Emitido em: ' . date('d/m/Y H:i') . '</div></div></div>';

echo '<div class="alert alert-info d-flex justify-content-between align-items-center mb-3 py-2 no-print">';
echo '<div><strong>Periodo Analisado:</strong> ' . $startBr . ' ate ' . $endBr . '</div>';
echo '<div><span class="badge bg-primary text-white">' . $totInt . ' chamados registrados</span></div></div>';

if ($sections['kpis']) {
    echo '<div class="row row-cards mb-3 kpi-row-print">';
    foreach ($kpiCards as $card) {
        echo '<div class="col-sm-6 col-md-4 col-lg"><div class="card card-sm shadow-sm"><div class="card-body py-2 px-3"><div class="row align-items-center">';
        echo '<div class="col-auto"><span class="bg-' . $card['color'] . ' text-white avatar avatar-sm"><i class="fas ' . $card['icon'] . '"></i></span></div>';
        echo '<div class="col"><div class="text-muted small fw-bold">' . $card['title'] . '</div>';
        echo '<div class="h3 mb-0">' . $card['value'] . '</div>';
        echo '<div class="text-muted" style="font-size: 11px;">' . $card['sub'] . '</div></div>';
        echo '</div></div></div></div>';
    }
    echo '</div>';
}

if ($sections['matrix']) {
    echo '<div class="card mb-3 shadow-sm"><div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2"><div>';
    echo '<h4 class="card-title mb-0"><i class="fas fa-table text-primary me-2"></i>Matriz Mensal por Entidade (' . $startBr . ' a ' . $endBr . ')</h4>';
    if ($isMultiYr) {
        echo '<small class="text-warning"><i class="fas fa-info-circle me-1"></i>Periodo cruza multiplos anos: os valores mensais estao consolidados por mes.</small>';
    }
    echo '</div><input type="text" class="form-control form-control-sm no-print js-table-search" data-target="#table-matrix" placeholder="Filtrar entidade..." style="max-width: 220px;"></div>';
    echo '<div class="table-responsive"><table id="table-matrix" class="table table-vcenter table-bordered table-sm card-table text-center"><thead class="bg-light"><tr><th class="text-start">Entidade</th>';
    foreach ($monthShort as $mLabel) {
        echo '<th>' . $mLabel . '</th>';
    }
    echo '<th class="bg-primary-lt fw-bold">Total</th></tr></thead><tbody>';
    if (empty($matrixData)) {
        echo '<tr><td colspan="14" class="text-center text-muted py-2">Nenhum registro no periodo.</td></tr>';
    } else {
        foreach (array_keys($matrixData) as $entName) {
            $mRow = $matrixData[$entName];
            echo '<tr><td class="text-start fw-bold text-nowrap">' . htmlspecialchars((string)$entName, ENT_QUOTES, 'UTF-8') . '</td>';
            foreach (array_keys($monthShort) as $mKey) {
                $val = (int)$mRow[$mKey];
                $cls = $val !== 0 ? 'fw-bold text-dark' : 'text-muted';
                echo '<td class="' . $cls . '">' . $val . '</td>';
            }
            echo '<td class="fw-bold bg-primary-lt">' . (int)$mRow['total'] . '</td></tr>';
        }
    }
    echo '</tbody>';
    if (!empty($matrixData)) {
        echo '<tfoot class="bg-light fw-bold"><tr><td class="text-start">TOTAL GERAL</td>';
        foreach (array_keys($monthShort) as $mKey) {
            echo '<td>' . (int)$matrixTotals[$mKey] . '</td>';
        }
        echo '<td class="bg-primary text-white">' . (int)$matrixGrandTot . '</td></tr></tfoot>';
    }
    echo '</table></div></div>';
}
if ($sections['summary']) {
    echo '<div class="row mb-3"><div class="col-lg-6 mb-3"><div class="card h-100 shadow-sm">';
    echo '<div class="card-header py-2"><h4 class="card-title mb-0"><i class="fas fa-calendar-alt text-primary me-2"></i>Evolucao Mensal</h4></div>';
    echo '<div class="table-responsive"><table class="table table-vcenter table-sm card-table"><thead><tr>';
    echo '<th>Mes/Ano</th><th class="text-center">Total</th><th class="text-center">Inc.</th><th class="text-center">Req.</th><th class="text-center">Soluc.</th><th>%</th>';
    echo '</tr></thead><tbody>';
    if (empty($monthlySummary)) {
        echo '<tr><td colspan="6" class="text-center text-muted py-2">Sem dados.</td></tr>';
    } else {
        foreach (array_keys($monthlySummary) as $ymKey) {
            $mSt   = $monthlySummary[$ymKey];
            $parts = explode('-', (string)$ymKey);
            $mNum  = $parts[1] ?? '01';
            $yNum  = $parts[0] ?? '';
            $label = ($monthNames[$mNum] ?? $mNum) . '/' . $yNum;
            $pct   = $mSt['total'] !== 0 ? round(($mSt['solved'] / $mSt['total']) * 100, 1) : 0;
            echo '<tr><td class="fw-bold">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td class="text-center"><span class="badge bg-primary text-white">' . (int)$mSt['total'] . '</span></td>';
            echo '<td class="text-center">' . (int)$mSt['incidents'] . '</td>';
            echo '<td class="text-center">' . (int)$mSt['requests'] . '</td>';
            echo '<td class="text-center text-success fw-bold">' . (int)$mSt['solved'] . '</td>';
            echo '<td class="small">' . $pct . '%</td></tr>';
        }
    }
    echo '</tbody></table></div></div></div>';

    echo '<div class="col-lg-6 mb-3"><div class="card h-100 shadow-sm">';
    echo '<div class="card-header py-2"><h4 class="card-title mb-0"><i class="fas fa-building text-primary me-2"></i>Resumo por Entidade</h4></div>';
    echo '<div class="table-responsive" style="max-height: 360px; overflow-y: auto;"><table class="table table-vcenter table-sm card-table"><thead><tr>';
    echo '<th>Entidade</th><th class="text-center">Total</th><th class="text-center">Inc.</th><th class="text-center">Req.</th><th class="text-center">Soluc.</th><th>%</th>';
    echo '</tr></thead><tbody>';
    if (empty($entitySummary)) {
        echo '<tr><td colspan="6" class="text-center text-muted py-2">Sem dados.</td></tr>';
    } else {
        foreach (array_keys($entitySummary) as $entName) {
            $st  = $entitySummary[$entName];
            $pct = $st['total'] !== 0 ? round(($st['solved'] / $st['total']) * 100, 1) : 0;
            echo '<tr><td class="fw-bold">' . htmlspecialchars((string)$entName, ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td class="text-center"><span class="badge bg-primary text-white">' . (int)$st['total'] . '</span></td>';
            echo '<td class="text-center">' . (int)$st['incidents'] . '</td>';
            echo '<td class="text-center">' . (int)$st['requests'] . '</td>';
            echo '<td class="text-center text-success fw-bold">' . (int)$st['solved'] . '</td>';
            echo '<td class="small">' . $pct . '%</td></tr>';
        }
    }
    echo '</tbody></table></div></div></div></div>';
}

if ($sections['charts']) {
    echo '<div class="row mb-3">';
    echo '<div class="col-lg-8 mb-3"><div class="card h-100 shadow-sm chart-card-print"><div class="card-header py-2"><h4 class="card-title mb-0">Evolucao Mensal de Chamados</h4></div><div class="card-body"><div id="chartTimeline" style="width: 100%; height: 250px;"></div></div></div></div>';
    echo '<div class="col-lg-4 mb-3"><div class="card h-100 shadow-sm chart-card-print"><div class="card-header py-2"><h4 class="card-title mb-0">Distribuicao por Status</h4></div><div class="card-body"><div id="chartStatus" style="width: 100%; height: 250px;"></div></div></div></div>';
    echo '<div class="col-lg-6 mb-3"><div class="card h-100 shadow-sm chart-card-print"><div class="card-header py-2"><h4 class="card-title mb-0">Top 5 Categorias</h4></div><div class="card-body"><div id="chartCategory" style="width: 100%; height: 240px;"></div></div></div></div>';
    echo '<div class="col-lg-6 mb-3"><div class="card h-100 shadow-sm chart-card-print"><div class="card-header py-2"><h4 class="card-title mb-0">Chamados por Entidade</h4></div><div class="card-body"><div id="chartEntity" style="width: 100%; height: 240px;"></div></div></div></div>';
    echo '</div>';
}

if ($sections['ranking']) {
    echo '<div class="card mb-3 shadow-sm"><div class="card-header py-2"><h4 class="card-title mb-0"><i class="fas fa-trophy text-warning me-2"></i>Top 10 Tecnicos Solucionadores</h4></div>';
    echo '<div class="table-responsive"><table class="table table-vcenter table-sm card-table"><thead><tr>';
    echo '<th style="width: 50px;">Pos.</th><th>Tecnico</th><th>Atribuidos</th><th>Solucionados</th><th>Taxa</th><th>MTTR Liquido</th>';
    echo '</tr></thead><tbody>';
    if (empty($data['ranking'])) {
        echo '<tr><td colspan="6" class="text-center text-muted py-2">Nenhum tecnico atribuido no periodo.</td></tr>';
    } else {
        $pos = 1;
        foreach ($data['ranking'] as $tech) {
            echo '<tr><td><strong>#' . ($pos++) . '</strong></td>';
            echo '<td>' . htmlspecialchars((string)$tech['name'], ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . (int)$tech['total'] . '</td>';
            echo '<td><span class="badge bg-success text-white">' . (int)$tech['solved'] . '</span></td>';
            echo '<td>' . $tech['rate'] . '%</td>';
            echo '<td>' . $tech['mttr_hours'] . 'h</td></tr>';
        }
    }
    echo '</tbody></table></div></div>';
}

if ($sections['details']) {
    $totCount = count($tickets);
    $visCount = min(100, $totCount);
    echo '<div class="card shadow-sm"><div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">';
    echo '<h4 class="card-title mb-0">Detalhamento de Chamados (exibindo ' . $visCount . ' de ' . $totCount . ' na tela; todos no PDF/CSV/ODS)</h4>';
    echo '<input type="text" class="form-control form-control-sm no-print js-table-search" data-target="#table-details" placeholder="Filtrar na tabela..." style="max-width: 220px;">';
    echo '</div><div class="table-responsive" style="max-height: 450px; overflow-y: auto;">';
    echo '<table id="table-details" class="table table-vcenter table-striped table-sm card-table" style="font-size: 11px;"><thead class="sticky-top bg-white"><tr>';
    echo '<th>ID</th><th>Entidade</th><th>Titulo</th><th>Tipo</th><th>Categoria</th><th>Status</th><th>Abertura</th><th>Solucao</th><th>T. Liq.</th>';
    echo '</tr></thead><tbody>';
    if (empty($tickets)) {
        echo '<tr><td colspan="9" class="text-center text-muted py-3">Nenhum chamado encontrado.</td></tr>';
    } else {
        $rowIdx = 0;
        foreach ($tickets as $t) {
            $rowIdx++;
            $extraCls  = $rowIdx !== $visCount && $rowIdx === max(101, $rowIdx) ? 'extra-print-row d-none' : '';
            $tid       = (int)$t['id'];
            $statusInt = (int)$t['status'];
            $typeInt   = (int)$t['type'];
            $safeUrl   = htmlspecialchars(Ticket::getFormURLWithID($tid), ENT_QUOTES, 'UTF-8');
            $safeEnt   = htmlspecialchars(mb_strimwidth((string)($t['entity_name'] ?? 'Raiz'), 0, 26, '...'), ENT_QUOTES, 'UTF-8');
            $safeTit   = htmlspecialchars(mb_strimwidth((string)$t['title'], 0, 46, '...'), ENT_QUOTES, 'UTF-8');
            $safeType  = htmlspecialchars(Ticket::getTicketTypeName($typeInt), ENT_QUOTES, 'UTF-8');
            $safeCat   = htmlspecialchars(mb_strimwidth((string)($t['category_name'] ?? '-'), 0, 26, '...'), ENT_QUOTES, 'UTF-8');
            $safeSt    = htmlspecialchars(Ticket::getStatus($statusInt), ENT_QUOTES, 'UTF-8');
            $openDt    = date('d/m/Y H:i', strtotime((string)$t['open_date']));
            $solveDt   = !empty($t['solve_date']) ? date('d/m/Y H:i', strtotime((string)$t['solve_date'])) : (!empty($t['close_date']) ? date('d/m/Y H:i', strtotime((string)$t['close_date'])) : '-');
            $netH      = !empty($t['net_hours']) ? number_format((float)$t['net_hours'], 1, ',', '') . 'h' : '-';

            $typeCls   = ($typeInt === Ticket::INCIDENT_TYPE) ? 'bg-red-lt text-red' : 'bg-blue-lt text-blue';
            $stCls     = in_array($statusInt, [Ticket::SOLVED, Ticket::CLOSED], true) ? 'bg-green-lt text-green' : (($statusInt === Ticket::WAITING) ? 'bg-yellow-lt text-yellow' : 'bg-azure-lt text-azure');

            echo '<tr class="' . $extraCls . '">';
            echo '<td class="text-nowrap"><a href="' . $safeUrl . '" target="_blank">#' . $tid . '</a></td>';
            echo '<td class="text-nowrap">' . $safeEnt . '</td>';
            echo '<td>' . $safeTit . '</td>';
            echo '<td class="text-nowrap"><span class="badge ' . $typeCls . '">' . $safeType . '</span></td>';
            echo '<td class="text-nowrap">' . $safeCat . '</td>';
            echo '<td class="text-nowrap"><span class="badge ' . $stCls . '">' . $safeSt . '</span></td>';
            echo '<td class="text-nowrap">' . $openDt . '</td>';
            echo '<td class="text-nowrap">' . $solveDt . '</td>';
            echo '<td class="text-nowrap text-muted">' . $netH . '</td></tr>';
        }
    }
    echo '</tbody></table></div></div>';
}

