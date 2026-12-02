<?php

declare(strict_types=1);

if (!defined('GLPI_ROOT')) {
    die('Acesso direto nao permitido.');
}

$startBr = date('d/m/Y', strtotime($filters['start_date']));
$endBr   = date('d/m/Y', strtotime($filters['end_date']));

$monthShort = array_combine(
    ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'],
    ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez']
);

$monthNames = array_combine(
    ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'],
    ['Janeiro', 'Fevereiro', 'Marco', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro']
);

$entitySummary  = [];
$monthlySummary = [];
$matrixData     = [];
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

$slaDiff   = (float)$kpis['sla_percent'] - 80.0;
$slaColor  = ($slaDiff === abs($slaDiff)) ? 'success' : 'danger';
$netMttr   = $kpis['net_mttr_hours'] ?? $kpis['mttr_hours'];
$solRate   = $kpis['total'] > 0 ? round(($kpis['solved'] / $kpis['total']) * 100, 1) : 0;
$csatAvg   = (float)($kpis['csat_avg'] ?? 0);
$csatCount = (int)($kpis['csat_count'] ?? 0);
$csatVal   = $csatCount > 0 ? number_format($csatAvg, 1, ',', '.') . ' / 5' : 'N/A';
$csatSub   = $csatCount > 0 ? $csatCount . ' avaliacoes' : 'Sem avaliacoes';

$kpiCards = [
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Total no Periodo', $kpis['total'], 'Chamados abertos', 'primary', 'fa-ticket-alt']),
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Em Aberto / Fila', $kpis['open'], 'Aguardando solucao', 'warning', 'fa-hourglass-half']),
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Solucionados / Fechados', $kpis['solved'], $solRate . '% resolvidos', 'success', 'fa-check-circle']),
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Tempo Medio (MTTR)', $netMttr . 'h', 'Bruto: ' . $kpis['mttr_hours'] . 'h', 'info', 'fa-stopwatch']),
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Cumprimento de SLA', $kpis['sla_percent'] . '%', 'Meta: >= 80%', $slaColor, 'fa-bullseye']),
    array_combine(['title', 'value', 'sub', 'color', 'icon'], ['Satisfacao (CSAT)', $csatVal, $csatSub, 'purple', 'fa-star']),
];
?>

<style>
.print-only-header { display: none; }
@media print {
    @page { size: A4 landscape; margin: 8mm; }
    .no-print, #header, #footer, .navbar, .breadcrumb, form, .debug-bar, #debug-panel { display: none !important; }
    .print-only-header { display: block !important; border-bottom: 2px solid #206bc4; padding-bottom: 6px; margin-bottom: 10px; }
    body, .page, .page-wrapper, .container-xl, .container-fluid {
        background: #fff !important;
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .card {
        border: 1px solid #bbb !important;
        box-shadow: none !important;
        margin-bottom: 10px !important;
        break-inside: auto !important;
    }
    .card-header { padding: 4px 8px !important; background: #f4f6fa !important; }
    .card-body { padding: 6px 8px !important; }
    .kpi-row-print, .chart-card-print { break-inside: avoid !important; }
    .table-responsive { max-height: none !important; overflow: visible !important; }
    .extra-print-row { display: table-row !important; }
    .print-hide-filtered { display: none !important; }
    table { font-size: 8.5pt !important; width: 100% !important; border-collapse: collapse !important; }
    thead { display: table-header-group !important; }
    tfoot { display: table-row-group !important; }
    tr { break-inside: avoid !important; }
    th, td { padding: 2px 4px !important; }
}
</style>

<div class="print-only-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3 class="mb-0">Relatorio Gerencial de Chamados - GLPI</h3>
            <small class="text-muted">Periodo: <?php echo $startBr; ?> a <?php echo $endBr; ?> | Total: <?php echo (int)$kpis['total']; ?> chamados</small>
        </div>
        <div class="text-end small text-muted">
            Emitido em: <?php echo date('d/m/Y H:i'); ?>
        </div>
    </div>
</div>

<div class="alert alert-info d-flex justify-content-between align-items-center mb-3 py-2 no-print">
    <div><strong>Periodo Analisado:</strong> <?php echo $startBr; ?> ate <?php echo $endBr; ?></div>
    <div><span class="badge bg-primary text-white"><?php echo (int)$kpis['total']; ?> chamados registrados</span></div>
</div>

<?php if ($sections['kpis']) { ?>
<div class="row row-cards mb-3 kpi-row-print">
    <?php foreach ($kpiCards as $card) { ?>
        <div class="col-sm-6 col-md-4 col-lg">
            <div class="card card-sm shadow-sm">
                <div class="card-body py-2 px-3">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <span class="bg-<?php echo $card['color']; ?> text-white avatar avatar-sm">
                                <i class="fas <?php echo $card['icon']; ?>"></i>
                            </span>
                        </div>
                        <div class="col">
                            <div class="text-muted small fw-bold"><?php echo $card['title']; ?></div>
                            <div class="h3 mb-0"><?php echo $card['value']; ?></div>
                            <div class="text-muted" style="font-size: 11px;"><?php echo $card['sub']; ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>
</div>
<?php } ?>
<?php if ($sections['matrix']) { ?>
<div class="card mb-3 shadow-sm">
    <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h4 class="card-title mb-0">
            <i class="fas fa-table text-primary me-2"></i>Matriz Mensal por Entidade (<?php echo $startBr; ?> a <?php echo $endBr; ?>)
        </h4>
        <input type="text" class="form-control form-control-sm no-print js-table-search" data-target="#table-matrix"
               placeholder="Filtrar entidade..." style="max-width: 220px;">
    </div>
    <div class="table-responsive">
        <table id="table-matrix" class="table table-vcenter table-bordered table-sm card-table text-center">
            <thead class="bg-light">
                <tr>
                    <th class="text-start">Entidade</th>
                    <?php foreach ($monthShort as $mLabel) { ?>
                        <th><?php echo $mLabel; ?></th>
                    <?php } ?>
                    <th class="bg-primary-lt fw-bold">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($matrixData)) { ?>
                    <tr>
                        <td colspan="14" class="text-center text-muted py-2">Nenhum registro no periodo.</td>
                    </tr>
                <?php } else { ?>
                    <?php foreach (array_keys($matrixData) as $entName) { ?>
                        <?php $mRow = $matrixData[$entName]; ?>
                        <tr>
                            <td class="text-start fw-bold text-nowrap"><?php echo htmlspecialchars((string)$entName, ENT_QUOTES, 'UTF-8'); ?></td>
                            <?php foreach (array_keys($monthShort) as $mKey) { ?>
                                <?php $val = (int)$mRow[$mKey]; ?>
                                <td class="<?php echo $val > 0 ? 'fw-bold text-dark' : 'text-muted'; ?>"><?php echo $val; ?></td>
                            <?php } ?>
                            <td class="fw-bold bg-primary-lt"><?php echo (int)$mRow['total']; ?></td>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
            <?php if (!empty($matrixData)) { ?>
            <tfoot class="bg-light fw-bold">
                <tr>
                    <td class="text-start">TOTAL GERAL</td>
                    <?php foreach (array_keys($monthShort) as $mKey) { ?>
                        <td><?php echo (int)$matrixTotals[$mKey]; ?></td>
                    <?php } ?>
                    <td class="bg-primary text-white"><?php echo (int)$matrixGrandTot; ?></td>
                </tr>
            </tfoot>
            <?php } ?>
        </table>
    </div>
</div>
<?php } ?>
<?php if ($sections['summary']) { ?>
<div class="row mb-3">
    <div class="col-lg-6 mb-3">
        <div class="card h-100 shadow-sm">
            <div class="card-header py-2">
                <h4 class="card-title mb-0"><i class="fas fa-calendar-alt text-primary me-2"></i>Evolucao Mensal</h4>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter table-sm card-table">
                    <thead>
                        <tr>
                            <th>Mes/Ano</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Inc.</th>
                            <th class="text-center">Req.</th>
                            <th class="text-center">Soluc.</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($monthlySummary)) { ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-2">Sem dados.</td>
                            </tr>
                        <?php } else { ?>
                            <?php foreach (array_keys($monthlySummary) as $ymKey) { ?>
                                <?php
                                $mSt   = $monthlySummary[$ymKey];
                                $parts = explode('-', (string)$ymKey);
                                $mNum  = $parts[1] ?? '01';
                                $yNum  = $parts[0] ?? '';
                                $label = ($monthNames[$mNum] ?? $mNum) . '/' . $yNum;
                                $pct   = $mSt['total'] !== 0 ? round(($mSt['solved'] / $mSt['total']) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-center"><span class="badge bg-primary text-white"><?php echo (int)$mSt['total']; ?></span></td>
                                    <td class="text-center"><?php echo (int)$mSt['incidents']; ?></td>
                                    <td class="text-center"><?php echo (int)$mSt['requests']; ?></td>
                                    <td class="text-center text-success fw-bold"><?php echo (int)$mSt['solved']; ?></td>
                                    <td class="small"><?php echo $pct; ?>%</td>
                                </tr>
                            <?php } ?>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-3">
        <div class="card h-100 shadow-sm">
            <div class="card-header py-2">
                <h4 class="card-title mb-0"><i class="fas fa-building text-primary me-2"></i>Resumo por Entidade</h4>
            </div>
            <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                <table class="table table-vcenter table-sm card-table">
                    <thead>
                        <tr>
                            <th>Entidade</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Inc.</th>
                            <th class="text-center">Req.</th>
                            <th class="text-center">Soluc.</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($entitySummary)) { ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-2">Sem dados.</td>
                            </tr>
                        <?php } else { ?>
                            <?php foreach (array_keys($entitySummary) as $entName) { ?>
                                <?php
                                $st  = $entitySummary[$entName];
                                $pct = $st['total'] !== 0 ? round(($st['solved'] / $st['total']) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars((string)$entName, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-center"><span class="badge bg-primary text-white"><?php echo (int)$st['total']; ?></span></td>
                                    <td class="text-center"><?php echo (int)$st['incidents']; ?></td>
                                    <td class="text-center"><?php echo (int)$st['requests']; ?></td>
                                    <td class="text-center text-success fw-bold"><?php echo (int)$st['solved']; ?></td>
                                    <td class="small"><?php echo $pct; ?>%</td>
                                </tr>
                            <?php } ?>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php } ?>
<?php if ($sections['charts']) { ?>
<div class="row mb-3">
    <div class="col-lg-8 mb-3">
        <div class="card h-100 shadow-sm chart-card-print">
            <div class="card-header py-2"><h4 class="card-title mb-0">Evolucao Mensal de Chamados</h4></div>
            <div class="card-body"><div id="chartTimeline" style="width: 100%; height: 250px;"></div></div>
        </div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="card h-100 shadow-sm chart-card-print">
            <div class="card-header py-2"><h4 class="card-title mb-0">Distribuicao por Status</h4></div>
            <div class="card-body"><div id="chartStatus" style="width: 100%; height: 250px;"></div></div>
        </div>
    </div>
    <div class="col-lg-6 mb-3">
        <div class="card h-100 shadow-sm chart-card-print">
            <div class="card-header py-2"><h4 class="card-title mb-0">Top 5 Categorias</h4></div>
            <div class="card-body"><div id="chartCategory" style="width: 100%; height: 240px;"></div></div>
        </div>
    </div>
    <div class="col-lg-6 mb-3">
        <div class="card h-100 shadow-sm chart-card-print">
            <div class="card-header py-2"><h4 class="card-title mb-0">Chamados por Entidade</h4></div>
            <div class="card-body"><div id="chartEntity" style="width: 100%; height: 240px;"></div></div>
        </div>
    </div>
</div>
<?php } ?>

<?php if ($sections['ranking']) { ?>
<div class="card mb-3 shadow-sm">
    <div class="card-header py-2">
        <h4 class="card-title mb-0"><i class="fas fa-trophy text-warning me-2"></i>Top 10 Tecnicos Solucionadores</h4>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter table-sm card-table">
            <thead>
                <tr>
                    <th style="width: 50px;">Pos.</th>
                    <th>Tecnico</th>
                    <th>Atribuidos</th>
                    <th>Solucionados</th>
                    <th>Taxa</th>
                    <th>MTTR Liquido</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($data['ranking'])) { ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-2">Nenhum tecnico atribuido no periodo.</td>
                    </tr>
                <?php } else { ?>
                    <?php $pos = 1; ?>
                    <?php foreach ($data['ranking'] as $tech) { ?>
                        <tr>
                            <td><strong>#<?php echo $pos++; ?></strong></td>
                            <td><?php echo htmlspecialchars((string)$tech['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo (int)$tech['total']; ?></td>
                            <td><span class="badge bg-success text-white"><?php echo (int)$tech['solved']; ?></span></td>
                            <td><?php echo $tech['rate']; ?>%</td>
                            <td><?php echo $tech['mttr_hours']; ?>h</td>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php } ?>

<?php if ($sections['details']) { ?>
<div class="card shadow-sm">
    <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h4 class="card-title mb-0">
            Detalhamento de Chamados (exibindo <?php echo min(100, count($tickets)); ?> de <?php echo count($tickets); ?> na tela; todos no PDF/CSV/ODS)
        </h4>
        <input type="text" class="form-control form-control-sm no-print js-table-search" data-target="#table-details"
               placeholder="Filtrar na tabela..." style="max-width: 220px;">
    </div>
    <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
        <table id="table-details" class="table table-vcenter table-striped table-sm card-table" style="font-size: 11px;">
            <thead class="sticky-top bg-white">
                <tr>
                    <th>ID</th>
                    <th>Entidade</th>
                    <th>Titulo</th>
                    <th>Tipo</th>
                    <th>Categoria</th>
                    <th>Status</th>
                    <th>Abertura</th>
                    <th>Solucao</th>
                    <th>T. Liq.</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tickets)) { ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-3">Nenhum chamado encontrado.</td>
                    </tr>
                <?php } else { ?>
                    <?php $rowIdx = 0; ?>
                    <?php foreach ($tickets as $t) { ?>
                        <?php
                        $rowIdx++;
                        $extraCls  = ($rowIdx > 100) ? 'extra-print-row d-none' : '';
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
                        $solveDt   = $t['solve_date'] ? date('d/m/Y H:i', strtotime((string)$t['solve_date'])) : '-';
                        $netH      = !empty($t['net_hours']) ? number_format((float)$t['net_hours'], 1, ',', '') . 'h' : '-';

                        $typeCls   = ($typeInt === Ticket::INCIDENT_TYPE) ? 'bg-red-lt text-red' : 'bg-blue-lt text-blue';
                        $stCls     = in_array($statusInt, [Ticket::SOLVED, Ticket::CLOSED], true) ? 'bg-green-lt text-green' : (($statusInt === Ticket::WAITING) ? 'bg-yellow-lt text-yellow' : 'bg-azure-lt text-azure');
                        ?>
                        <tr class="<?php echo $extraCls; ?>">
                            <td class="text-nowrap"><a href="<?php echo $safeUrl; ?>" target="_blank">#<?php echo $tid; ?></a></td>
                            <td class="text-nowrap"><?php echo $safeEnt; ?></td>
                            <td><?php echo $safeTit; ?></td>
                            <td class="text-nowrap"><span class="badge <?php echo $typeCls; ?>"><?php echo $safeType; ?></span></td>
                            <td class="text-nowrap"><?php echo $safeCat; ?></td>
                            <td class="text-nowrap"><span class="badge <?php echo $stCls; ?>"><?php echo $safeSt; ?></span></td>
                            <td class="text-nowrap"><?php echo $openDt; ?></td>
                            <td class="text-nowrap"><?php echo $solveDt; ?></td>
                            <td class="text-nowrap text-muted"><?php echo $netH; ?></td>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php } ?>
			
<script>
(function () {
    function bindTableSearch() {
        var inputs = document.querySelectorAll('.js-table-search');
        inputs.forEach(function (input) {
            input.addEventListener('keyup', function () {
                var term = this.value.toLowerCase().trim();
                var targetSelector = this.getAttribute('data-target');
                var table = document.querySelector(targetSelector);
                if (!table) return;

                var rows = table.querySelectorAll('tbody tr');
                rows.forEach(function (tr) {
                    var isExtra = tr.classList.contains('extra-print-row');

                    if (term === '') {
                        tr.style.removeProperty('display');
                        tr.classList.remove('print-hide-filtered');
                        if (isExtra) {
                            tr.classList.add('d-none');
                        }
                        return;
                    }

                    var text = (tr.innerText || tr.textContent || '').toLowerCase();
                    if (text.indexOf(term) !== -1) {
                        tr.classList.remove('d-none', 'print-hide-filtered');
                        tr.style.removeProperty('display');
                    } else {
                        tr.style.setProperty('display', 'none', 'important');
                        tr.classList.add('print-hide-filtered');
                    }
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindTableSearch);
    } else {
        bindTableSearch();
    }
})();
</script>

