<?php

declare(strict_types=1);

define('PLUGIN_TICKETREPORTS_VERSION', '1.1.0');
define('PLUGIN_TICKETREPORTS_MIN_GLPI', '10.0.0');

function plugin_init_ticketreports(): void {
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['ticketreports'] = true;

    Plugin::registerClass('PluginTicketreportsProfile', ['addtabon' => ['Profile']]);
    $PLUGIN_HOOKS['change_profile']['ticketreports'] = ['PluginTicketreportsProfile', 'initProfile'];

    if (Session::getLoginUserID()) {
        PluginTicketreportsProfile::initProfile();

        if (Session::haveRight('plugin_ticketreports_report', READ)) {
            $PLUGIN_HOOKS['menu_toadd']['ticketreports'] = [
                'tools' => 'PluginTicketreportsReport'
            ];
        }
    }
}

function plugin_version_ticketreports(): array {
    return [
        'name'           => __('Indicadores de Chamados', 'ticketreports'),
        'version'        => PLUGIN_TICKETREPORTS_VERSION,
        'author'         => 'Equipe Interna TI',
        'license'        => 'GPLv2+',
        'homepage'       => '',
        'requirements'   => [
            'glpi' => [
                'min' => PLUGIN_TICKETREPORTS_MIN_GLPI,
            ]
        ]
    ];
}

function plugin_ticketreports_check_prerequisites(): bool {
    return true;
}

function plugin_ticketreports_check_config(): bool {
    return true;
}

