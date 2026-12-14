<?php

declare(strict_types=1);

if (!defined('GLPI_ROOT')) {
    die('Acesso direto nao permitido.');
}

class PluginTicketreportsReport extends CommonGLPI {

    public static function getMenuName(): string {
        return __('Indicadores de Chamados', 'ticketreports');
    }

    public static function getMenuContent(): array {
        $menu = [];
        if (Session::haveRight('plugin_ticketreports_report', READ)) {
            $menu['title'] = self::getMenuName();
            $menu['page']  = '/plugins/ticketreports/front/report.php';
            $menu['icon']  = 'fas fa-chart-pie';
        }
        return $menu;
    }

    private static function buildWhereCriteria(array $filters): array {
        $gte = chr(62) . '=';
        $lte = chr(60) . '=';

        $where = [
            'glpi_tickets.is_deleted' => 0,
            ['glpi_tickets.date' => [$gte, $filters['start_date'] . ' 00:00:00']],
            ['glpi_tickets.date' => [$lte, $filters['end_date'] . ' 23:59:59']],
        ];

        if (function_exists('getEntitiesRestrictCriteria')) {
            $where += getEntitiesRestrictCriteria('glpi_tickets', '', '', true);
        } elseif (class_exists('DbUtils')) {
            $dbUtils = new DbUtils();
            $where += $dbUtils->getEntitiesRestrictCriteria('glpi_tickets', '', '', true);
        }

        $entIds = is_array($filters['entities_id'] ?? null) ? $filters['entities_id'] : [];
        if (!empty($entIds)) {
            if (!empty($filters['exclude_entities'])) {
                $where[] = ['NOT' => ['glpi_tickets.entities_id' => $entIds]];
            } else {
                $where['glpi_tickets.entities_id'] = $entIds;
            }
        }

        $status = (int)($filters['status'] ?? 0);
        if ($status !== 0) {
            $where['glpi_tickets.status'] = $status;
        }

        $type = (int)($filters['type'] ?? 0);
        if ($type !== 0) {
            $where['glpi_tickets.type'] = $type;
        }

        $catId = (int)($filters['category_id'] ?? 0);
        if ($catId !== 0) {
            $where['glpi_tickets.itilcategories_id'] = $catId;
        }

        $techId = (int)($filters['tech_id'] ?? 0);
        if ($techId !== 0) {
            $where['glpi_tickets_users.users_id'] = $techId;
            $where['glpi_tickets_users.type']     = CommonITILActor::ASSIGN;
        }

        $groupId = (int)($filters['group_id'] ?? 0);
        if ($groupId !== 0) {
            $where['glpi_groups_tickets.groups_id'] = $groupId;
            $where['glpi_groups_tickets.type']      = CommonITILActor::ASSIGN;
        }

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $cleanId = ltrim($search, '#');
            if (ctype_digit($cleanId)) {
                $where['glpi_tickets.id'] = (int)$cleanId;
            } else {
                $where[] = ['glpi_tickets.name' => ['LIKE', '%' . $search . '%']];
            }
        }

        return $where;
    }
    public static function getDashboardData(array $filters): array {
        global $DB;

        $where = self::buildWhereCriteria($filters);

        $criteria = [
            'SELECT' => [
                'glpi_tickets.id',
                'glpi_tickets.name AS title',
                'glpi_tickets.date AS open_date',
                'glpi_tickets.solvedate AS solve_date',
                'glpi_tickets.closedate AS close_date',
                'glpi_tickets.time_to_resolve AS due_date',
                'glpi_tickets.waiting_duration',
                'glpi_tickets.status',
                'glpi_tickets.type',
                'glpi_entities.completename AS entity_name',
                'glpi_itilcategories.completename AS category_name',
            ],
            'DISTINCT' => true,
            'FROM' => 'glpi_tickets',
            'LEFT JOIN' => [
                'glpi_entities' => [
                    'ON' => ['glpi_tickets' => 'entities_id', 'glpi_entities' => 'id']
                ],
                'glpi_itilcategories' => [
                    'ON' => ['glpi_tickets' => 'itilcategories_id', 'glpi_itilcategories' => 'id']
                ]
            ],
            'WHERE' => $where,
            'ORDER' => 'glpi_tickets.date DESC'
        ];

        if ((int)($filters['tech_id'] ?? 0) !== 0) {
            $criteria['INNER JOIN']['glpi_tickets_users'] = [
                'ON' => ['glpi_tickets' => 'id', 'glpi_tickets_users' => 'tickets_id']
            ];
        }

        if ((int)($filters['group_id'] ?? 0) !== 0) {
            $criteria['INNER JOIN']['glpi_groups_tickets'] = [
                'ON' => ['glpi_tickets' => 'id', 'glpi_groups_tickets' => 'tickets_id']
            ];
        }

        $iterator = $DB->request($criteria);
        $tickets          = [];
        $total            = 0;
        $solved           = 0;
        $open             = 0;
        $slaMet           = 0;
        $slaTotal         = 0;
        $totalSolveSec    = 0;
        $totalNetSolveSec = 0;

        $byStatus   = [];
        $byCategory = [];
        $byEntity   = [];
        $byMonth    = [];

        foreach ($iterator as $row) {
            $total++;

            $statusInt    = (int)$row['status'];
            $isSolved     = in_array($statusInt, [Ticket::SOLVED, Ticket::CLOSED], true);
            $waitSec      = (int)($row['waiting_duration'] ?? 0);
            $netHours     = 0.0;
            $effectiveSol = !empty($row['solve_date']) ? (string)$row['solve_date'] : (!empty($row['close_date']) ? (string)$row['close_date'] : '');

            if ($isSolved) {
                $solved++;
                if ($effectiveSol !== '') {
                    $openTs    = strtotime((string)$row['open_date']);
                    $solveTs   = strtotime($effectiveSol);
                    $diffSolve = $solveTs - $openTs;
                    if ($diffSolve === abs($diffSolve)) {
                        $totalSolveSec    += $diffSolve;
                        $netSec            = max(0, $diffSolve - $waitSec);
                        $totalNetSolveSec += $netSec;
                        $netHours          = round($netSec / 3600, 1);
                    }
                }
            } else {
                $open++;
            }

            $row['net_hours'] = $netHours;
            $tickets[]        = $row;

            if (!empty($row['due_date'])) {
                $slaTotal++;
                $compDate = $effectiveSol !== '' ? $effectiveSol : date('Y-m-d H:i:s');
                $dueTs    = strtotime((string)$row['due_date']);
                $compTs   = strtotime($compDate);
                $diffSla  = $dueTs - $compTs;
                if ($diffSla === abs($diffSla)) {
                    $slaMet++;
                }
            }

            $statusLabel = Ticket::getStatus($statusInt);
            $byStatus[$statusLabel] = ($byStatus[$statusLabel] ?? 0) + 1;

            $catLabel = $row['category_name'] ?? __('Sem Categoria', 'ticketreports');
            $byCategory[$catLabel] = ($byCategory[$catLabel] ?? 0) + 1;

            $entLabel = $row['entity_name'] ?? __('Raiz', 'ticketreports');
            $byEntity[$entLabel] = ($byEntity[$entLabel] ?? 0) + 1;

            $ym = substr((string)$row['open_date'], 0, 7);
            if (!isset($byMonth[$ym])) {
                $byMonth[$ym] = ['opened' => 0, 'solved' => 0];
            }
            $byMonth[$ym]['opened']++;

            if ($isSolved && $effectiveSol !== '') {
                $solveYm = substr($effectiveSol, 0, 7);
                if (!isset($byMonth[$solveYm])) {
                    $byMonth[$solveYm] = ['opened' => 0, 'solved' => 0];
                }
                $byMonth[$solveYm]['solved']++;
            }
        }
        arsort($byCategory);
        arsort($byEntity);
        ksort($byMonth);

        $mttrHours    = $solved !== 0 ? round(($totalSolveSec / $solved) / 3600, 1) : 0;
        $netMttrHours = $solved !== 0 ? round(($totalNetSolveSec / $solved) / 3600, 1) : 0;
        $slaPercent   = $slaTotal !== 0 ? round(($slaMet / $slaTotal) * 100, 1) : 100;
        $csat         = self::getSatisfactionMetrics($where, $filters);

        return [
            'tickets' => $tickets,
            'ranking' => self::getTechRanking($where),
            'kpis'    => [
                'total'          => $total,
                'open'           => $open,
                'solved'         => $solved,
                'mttr_hours'     => $mttrHours,
                'net_mttr_hours' => $netMttrHours,
                'sla_percent'    => $slaPercent,
                'csat_avg'       => $csat['avg'],
                'csat_count'     => $csat['count'],
            ],
            'charts'  => [
                'status'   => $byStatus,
                'category' => array_slice($byCategory, 0, 5, true),
                'entity'   => array_slice($byEntity, 0, 8, true),
                'timeline' => $byMonth,
            ]
        ];
    }

    private static function getSatisfactionMetrics(array $where, array $filters): array {
        global $DB;

        $criteria = [
            'SELECT' => [
                new QueryExpression('COUNT(`glpi_ticketsatisfactions`.`id`) AS `total_rated`'),
                new QueryExpression('AVG(`glpi_ticketsatisfactions`.`satisfaction`) AS `avg_rating`'),
            ],
            'FROM' => 'glpi_tickets',
            'INNER JOIN' => [
                'glpi_ticketsatisfactions' => [
                    'ON' => ['glpi_tickets' => 'id', 'glpi_ticketsatisfactions' => 'tickets_id']
                ]
            ],
            'WHERE' => array_merge($where, [
                ['glpi_ticketsatisfactions.satisfaction' => ['>', 0]]
            ])
        ];

        if ((int)($filters['tech_id'] ?? 0) !== 0) {
            $criteria['INNER JOIN']['glpi_tickets_users'] = [
                'ON' => ['glpi_tickets' => 'id', 'glpi_tickets_users' => 'tickets_id']
            ];
        }

        if ((int)($filters['group_id'] ?? 0) !== 0) {
            $criteria['INNER JOIN']['glpi_groups_tickets'] = [
                'ON' => ['glpi_tickets' => 'id', 'glpi_groups_tickets' => 'tickets_id']
            ];
        }

        $it  = $DB->request($criteria);
        $row = $it->current() ?: [];

        return [
            'avg'   => !empty($row['avg_rating']) ? round((float)$row['avg_rating'], 1) : 0.0,
            'count' => (int)($row['total_rated'] ?? 0),
        ];
    }

    public static function getTechRanking(array $where): array {
        global $DB;

        $solvedStatus = (int)Ticket::SOLVED;
        $closedStatus = (int)Ticket::CLOSED;

        $countExpr = new QueryExpression(
            'COUNT(DISTINCT `glpi_tickets`.`id`) AS `total_tickets`'
        );
        $solvedExpr = new QueryExpression(
            "SUM(CASE WHEN `glpi_tickets`.`status` IN ({$solvedStatus}, {$closedStatus}) THEN 1 ELSE 0 END) AS `solved_tickets`"
        );
        $avgExpr = new QueryExpression(
            'AVG(CASE WHEN COALESCE(`glpi_tickets`.`solvedate`, `glpi_tickets`.`closedate`) IS NOT NULL THEN GREATEST(0, TIMESTAMPDIFF(SECOND, `glpi_tickets`.`date`, COALESCE(`glpi_tickets`.`solvedate`, `glpi_tickets`.`closedate`)) - COALESCE(`glpi_tickets`.`waiting_duration`, 0)) ELSE NULL END) AS `avg_seconds`'
        );

        $criteria = [
            'SELECT' => [
                'glpi_users.id AS user_id',
                'glpi_users.name AS username',
                'glpi_users.realname',
                'glpi_users.firstname',
                $countExpr,
                $solvedExpr,
                $avgExpr
            ],
            'FROM' => 'glpi_tickets',
            'INNER JOIN' => [
                'glpi_tickets_users' => [
                    'ON' => ['glpi_tickets' => 'id', 'glpi_tickets_users' => 'tickets_id']
                ],
                'glpi_users' => [
                    'ON' => ['glpi_tickets_users' => 'users_id', 'glpi_users' => 'id']
                ]
            ],
            'WHERE' => array_merge($where, [
                'glpi_tickets_users.type' => CommonITILActor::ASSIGN
            ]),
            'GROUPBY' => ['glpi_users.id'],
            'ORDER'   => ['solved_tickets DESC', 'total_tickets DESC'],
            'LIMIT'   => 10
        ];

        $iterator = $DB->request($criteria);
        $ranking  = [];

        foreach ($iterator as $row) {
            $firstName   = (string)($row['firstname'] ?? '');
            $realName    = (string)($row['realname'] ?? '');
            $fullName    = trim($firstName . ' ' . $realName);
            $displayName = $fullName !== '' ? $fullName : (string)$row['username'];
            $totalT      = (int)$row['total_tickets'];
            $solvedT     = (int)$row['solved_tickets'];

            $ranking[] = [
                'name'       => $displayName,
                'total'      => $totalT,
                'solved'     => $solvedT,
                'mttr_hours' => !empty($row['avg_seconds']) ? round(((float)$row['avg_seconds']) / 3600, 1) : 0,
                'rate'       => $totalT !== 0 ? round(($solvedT / $totalT) * 100, 1) : 0
            ];
        }

        return $ranking;
    }

    public static function sanitizeCsvCell(string $value): string {
        if (preg_match('/^[=+\-@]/', $value)) {
            return "'" . $value;
        }
        return $value;
    }
}

