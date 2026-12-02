<?php

declare(strict_types=1);

if (!defined('GLPI_ROOT')) {
    die('Acesso direto nao permitido.');
}

class PluginTicketreportsProfile extends Profile {

    public static $rightname = 'profile';

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
        if ($item->getType() === 'Profile' && $item->getField('interface') !== 'helpdesk') {
            return self::createTabEntry(__('Indicadores de Chamados', 'ticketreports'));
        }
        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
        if ($item->getType() === 'Profile') {
            $ID   = $item->getID();
            $prof = new self();

            self::addDefaultProfileInfos($ID, [
                'plugin_ticketreports_report' => 0,
            ]);

            $prof->showForm($ID);
        }
        return true;
    }

    public static function createFirstAccess($ID) {
        self::addDefaultProfileInfos($ID, [
            'plugin_ticketreports_report' => READ,
        ], true);
    }

    public static function addDefaultProfileInfos($profiles_id, $rights, $drop_existing = false) {
        $profileRight = new ProfileRight();
        $dbu          = new DbUtils();

        foreach ($rights as $right => $value) {
            $count = $dbu->countElementsInTable(
                'glpi_profilerights',
                ['profiles_id' => $profiles_id, 'name' => $right]
            );

            if ($count && $drop_existing) {
                $profileRight->deleteByCriteria([
                    'profiles_id' => $profiles_id,
                    'name'        => $right,
                ]);
                $count = 0;
            }

            if (!$count) {
                $profileRight->add([
                    'profiles_id' => $profiles_id,
                    'name'        => $right,
                    'rights'      => $value,
                ]);

                if (isset($_SESSION['glpiactiveprofile']['id']) && $_SESSION['glpiactiveprofile']['id'] == $profiles_id) {
                    $_SESSION['glpiactiveprofile'][$right] = $value;
                }
            }
        }
    }

    public function showForm($profiles_id = 0, array $options = []) {
        echo "<div class='firstbloc'>";
        $canedit = Session::haveRightsOr(self::$rightname, [CREATE, UPDATE, PURGE]);

        if ($canedit) {
            echo "<form method='post' action='" . $this->getFormURL() . "'>";
        }

        $profile = new Profile();
        $profile->getFromDB($profiles_id);

        $rights = [
            [
                'itemtype' => 'PluginTicketreportsReport',
                'label'    => __('Acessar e exportar indicadores de chamados', 'ticketreports'),
                'field'    => 'plugin_ticketreports_report',
                'rights'   => [READ => __('Leitura', 'ticketreports')],
            ],
        ];

        $profile->displayRightsChoiceMatrix($rights, [
            'canedit'       => $canedit,
            'default_class' => 'tab_bg_2',
            'title'         => __('Permissões - Indicadores de Chamados', 'ticketreports'),
        ]);

        if ($canedit) {
            echo "<div class='center'>";
            echo Html::hidden('id', ['value' => $profiles_id]);
            echo Html::submit(_sx('button', 'Save'), ['name' => 'update', 'class' => 'btn btn-primary mt-2']);
            echo "</div>\n";
            Html::closeForm();
        }

        echo "</div>";
    }

    public static function initProfile() {
        global $DB;

        if (!isset($_SESSION['glpiactiveprofile']['id'])) {
            return;
        }

        $iterator = $DB->request([
            'FROM'  => 'glpi_profilerights',
            'WHERE' => [
                'profiles_id' => $_SESSION['glpiactiveprofile']['id'],
                'name'        => ['LIKE', 'plugin_ticketreports_%'],
            ],
        ]);

        foreach ($iterator as $prof) {
            $_SESSION['glpiactiveprofile'][$prof['name']] = $prof['rights'];
        }
    }

    public static function removeRightsFromSession() {
        if (isset($_SESSION['glpiactiveprofile']['plugin_ticketreports_report'])) {
            unset($_SESSION['glpiactiveprofile']['plugin_ticketreports_report']);
        }
    }
}

