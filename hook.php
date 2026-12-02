<?php

declare(strict_types=1);

function plugin_ticketreports_install(): bool {
    global $DB;

    include_once(Plugin::getPhpDir('ticketreports') . '/inc/profile.class.php');

    if (isset($_SESSION['glpiactiveprofile']['id'])) {
        PluginTicketreportsProfile::createFirstAccess($_SESSION['glpiactiveprofile']['id']);
    }

    $iterator = $DB->request(['SELECT' => ['id'], 'FROM' => 'glpi_profiles']);
    foreach ($iterator as $prof) {
        PluginTicketreportsProfile::addDefaultProfileInfos($prof['id'], [
            'plugin_ticketreports_report' => 0,
        ]);
    }

    return true;
}

function plugin_ticketreports_uninstall(): bool {
    global $DB;

    $DB->delete('glpi_profilerights', [
        'name' => ['LIKE', 'plugin_ticketreports_%'],
    ]);

    include_once(Plugin::getPhpDir('ticketreports') . '/inc/profile.class.php');
    PluginTicketreportsProfile::removeRightsFromSession();

    return true;
}

