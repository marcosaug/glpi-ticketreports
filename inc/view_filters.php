<?php

declare(strict_types=1);

if (!defined('GLPI_ROOT')) {
    die('Acesso direto nao permitido.');
}

global $CFG_GLPI;
$actionUrl = htmlspecialchars($CFG_GLPI['root_doc'] . '/plugins/ticketreports/front/report.php', ENT_QUOTES, 'UTF-8');

$yr           = date('Y');
$prevYr       = (string)((int)$yr - 1);
$urlLast7Days = "{$actionUrl}?start_date=" . date('d/m/Y', strtotime('-7 days')) . "&end_date=" . date('d/m/Y');
$urlThisMonth = "{$actionUrl}?start_date=" . date('01/m/Y') . "&end_date=" . date('t/m/Y');
$urlLastMonth = "{$actionUrl}?start_date=" . date('01/m/Y', strtotime('first day of last month')) . "&end_date=" . date('t/m/Y', strtotime('last day of last month'));
$urlThisYear  = "{$actionUrl}?start_date=01/01/{$yr}&end_date=31/12/{$yr}";
$urlPrevYear  = "{$actionUrl}?start_date=01/01/{$prevYr}&end_date=31/12/{$prevYr}";
?>

<div class="card mb-4 no-print shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <h3 class="card-title mb-0">
            <i class="fas fa-sliders-h me-2 text-primary"></i>Filtros e Periodo do Relatorio
        </h3>
        <div class="btn-group btn-group-sm flex-wrap" role="group">
            <a href="<?php echo $urlLast7Days; ?>" class="btn btn-outline-secondary">Ultimos 7 dias</a>
            <a href="<?php echo $urlThisMonth; ?>" class="btn btn-outline-primary">Mes Atual</a>
            <a href="<?php echo $urlLastMonth; ?>" class="btn btn-outline-secondary">Mes Passado</a>
            <a href="<?php echo $urlThisYear; ?>" class="btn btn-outline-primary">Ano Atual (01/01 a 31/12/<?php echo $yr; ?>)</a>
            <a href="<?php echo $urlPrevYear; ?>" class="btn btn-outline-secondary">Ano Anterior (<?php echo $prevYr; ?>)</a>
        </div>
    </div>

    <div class="card-body py-3">
        <form method="GET" action="<?php echo $actionUrl; ?>" class="row g-2">
            <input type="hidden" name="submitted" value="1">

            <div class="col-md-3">
                <label class="form-label fw-bold mb-1">Data Inicial (DD/MM/AAAA)</label>
                <?php
                Html::showDateField('start_date', [
                    'value'   => $filters['start_date'],
                    'display' => true
                ]);
                ?>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-bold mb-1">Data Final (DD/MM/AAAA)</label>
                <?php
                Html::showDateField('end_date', [
                    'value'   => $filters['end_date'],
                    'display' => true
                ]);
                ?>
            </div>

            <div class="col-md-6">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label fw-bold mb-0">Entidades (selecione uma ou mais)</label>
                    <label class="form-check form-check-inline mb-0 small text-danger" title="Se marcado, o relatorio trara todas as entidades EXCETO as selecionadas">
                        <input class="form-check-input" type="checkbox" name="exclude_entities" value="1"<?php echo !empty($filters['exclude_entities']) ? ' checked' : ''; ?>>
                        <span class="form-check-label fw-bold">Excluir selecionadas</span>
                    </label>
                </div>
                <?php
                global $DB;
                $activeEnts = $_SESSION['glpiactiveentities'] ?? [];
                $entOptions = [];
                if (!empty($activeEnts)) {
                    $itEnt = $DB->request([
                        'SELECT' => ['id', 'completename'],
                        'FROM'   => 'glpi_entities',
                        'WHERE'  => ['id' => $activeEnts],
                        'ORDER'  => ['completename ASC']
                    ]);
                    foreach ($itEnt as $er) {
                        $entOptions[(int)$er['id']] = $er['completename'];
                    }
                }
                Dropdown::showFromArray('entities_id', $entOptions, [
                    'values'   => $filters['entities_id'],
                    'multiple' => true,
                    'width'    => '100%',
                    'display'  => true
                ]);
                ?>
            </div>


            <div class="col-md-3">
                <label class="form-label fw-bold mb-1">Tipo de Chamado</label>
                <select name="type" class="form-select">
                    <option value="0"<?php echo $filters['type'] === 0 ? ' selected' : ''; ?>>Ambos (Incidente e Requisicao)</option>
                    <option value="<?php echo Ticket::INCIDENT_TYPE; ?>"<?php echo $filters['type'] === Ticket::INCIDENT_TYPE ? ' selected' : ''; ?>>Somente Incidente</option>
                    <option value="<?php echo Ticket::DEMAND_TYPE; ?>"<?php echo $filters['type'] === Ticket::DEMAND_TYPE ? ' selected' : ''; ?>>Somente Requisicao</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-bold mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="0">Todos os Status</option>
                    <?php foreach (Ticket::getAllStatusArray() as $key => $label): ?>
                        <?php $sel = ($filters['status'] === (int)$key) ? ' selected' : ''; ?>
                        <option value="<?php echo (int)$key; ?>"<?php echo $sel; ?>>
                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-bold mb-1">Categoria</label>
                <?php
                ITILCategory::dropdown([
                    'name'    => 'itilcategories_id',
                    'value'   => $filters['category_id'],
                    'display' => true
                ]);
                ?>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-bold mb-1">Tecnico Atribuido</label>
                <?php
                User::dropdown([
                    'name'    => 'users_id_tech',
                    'value'   => $filters['tech_id'],
                    'right'   => 'own_ticket',
                    'display' => true
                ]);
                ?>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-bold mb-1">Grupo Tecnico Atribuido</label>
                <?php
                Group::dropdown([
                    'name'      => 'groups_id_tech',
                    'value'     => $filters['group_id'] ?? 0,
                    'condition' => ['is_assign' => 1],
                    'display'   => true
                ]);
                ?>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-bold mb-1">Buscar por Titulo ou #ID</label>
                <input type="text" name="search" class="form-control" placeholder="Ex: impressora, internet ou 47545"
                       value="<?php echo htmlspecialchars($filters['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="col-12 mt-2 pt-2 border-top">
                <label class="form-label fw-bold mb-1">
                    <i class="fas fa-check-square me-1 text-primary"></i>Secoes para Exibir e Exportar no PDF:
                </label>
                <div class="d-flex flex-wrap gap-3">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="sec_kpis" value="1"<?php echo $sections['kpis'] ? ' checked' : ''; ?>>
                        <span class="form-check-label">Cards de KPIs</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="sec_matrix" value="1"<?php echo $sections['matrix'] ? ' checked' : ''; ?>>
                        <span class="form-check-label">Matriz Anual (Entidade x Mes)</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="sec_summary" value="1"<?php echo $sections['summary'] ? ' checked' : ''; ?>>
                        <span class="form-check-label">Resumos Mensal e por Entidade</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="sec_charts" value="1"<?php echo $sections['charts'] ? ' checked' : ''; ?>>
                        <span class="form-check-label">Graficos Visuais</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="sec_ranking" value="1"<?php echo $sections['ranking'] ? ' checked' : ''; ?>>
                        <span class="form-check-label">Ranking de Tecnicos</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="sec_details" value="1"<?php echo $sections['details'] ? ' checked' : ''; ?>>
                        <span class="form-check-label">Detalhamento Individual de Chamados</span>
                    </label>
                </div>
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-end gap-2 mt-2 pt-2 border-top">
                <a href="<?php echo $actionUrl; ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-undo me-1"></i> Resetar
                </a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fas fa-chart-line me-1"></i> Gerar Relatorio
                </button>
                <button type="submit" name="export" value="csv" class="btn btn-success js-export-btn">
                    <i class="fas fa-file-csv me-1"></i> CSV
                </button>
                <button type="submit" name="export" value="ods" class="btn btn-info text-white js-export-btn">
                    <i class="fas fa-file-excel me-1"></i> Planilha ODF (.ods)
                </button>
                <button type="button" onclick="window.print()" class="btn btn-danger">
                    <i class="fas fa-file-pdf me-1"></i> Salvar PDF / Imprimir
                </button>
            </div>

        </form>
    </div>
</div>

