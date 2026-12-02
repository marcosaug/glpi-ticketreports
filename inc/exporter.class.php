<?php

declare(strict_types=1);

if (!defined('GLPI_ROOT')) {
    die('Acesso direto nao permitido.');
}

class PluginTicketreportsExporter {

    public static function exportToOds(array $tickets): void {
        if (!class_exists('ZipArchive')) {
            die('Extensao PHP ZipArchive nao esta habilitada no servidor.');
        }

        while (ob_get_level() !== 0) {
            ob_end_clean();
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'glpi_ods_');
        $zip = new ZipArchive();

        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            die('Erro ao criar arquivo temporario ODS.');
        }

        $zip->addFromString('mimetype', 'application/vnd.oasis.opendocument.spreadsheet');
        $zip->setCompressionName('mimetype', ZipArchive::CM_STORE);

        $manifest = '<?xml version="1.0" encoding="UTF-8"?>
        <manifest:manifest xmlns:manifest="urn:oasis:names:tc:opendocument:xmlns:manifest:1.0" manifest:version="1.2">
            <manifest:file-entry manifest:full-path="/" manifest:media-type="application/vnd.oasis.opendocument.spreadsheet"/>
            <manifest:file-entry manifest:full-path="content.xml" manifest:media-type="text/xml"/>
        </manifest:manifest>';
        $zip->addFromString('META-INF/manifest.xml', $manifest);

        $headers = ['ID', 'Entidade', 'Titulo', 'Tipo', 'Categoria', 'Status', 'Abertura', 'Solucao', 'Tempo Liquido (h)'];
        $rowsXml = self::buildOdsRow($headers);

        foreach ($tickets as $t) {
            $row = [
                (string)$t['id'],
                (string)($t['entity_name'] ?? 'Raiz'),
                (string)$t['title'],
                Ticket::getTicketTypeName((int)$t['type']),
                (string)($t['category_name'] ?? 'Sem categoria'),
                Ticket::getStatus((int)$t['status']),
                Html::convDateTime($t['open_date']),
                !empty($t['solve_date']) ? Html::convDateTime($t['solve_date']) : '-',
                number_format((float)($t['net_hours'] ?? 0), 1, ',', '')
            ];
            $rowsXml .= self::buildOdsRow($row);
        }

        $content = '<?xml version="1.0" encoding="UTF-8"?>
        <office:document-content xmlns:office="urn:oasis:names:tc:opendocument:xmlns:office:1.0"
            xmlns:table="urn:oasis:names:tc:opendocument:xmlns:table:1.0"
            xmlns:text="urn:oasis:names:tc:opendocument:xmlns:text:1.0" office:version="1.2">
            <office:body>
                <office:spreadsheet>
                    <table:table table:name="Relatorio_GLPI">' . $rowsXml . '</table:table>
                </office:spreadsheet>
            </office:body>
        </office:document-content>';

        $zip->addFromString('content.xml', $content);
        $zip->close();

        header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');
        header('Content-Disposition: attachment; filename="relatorio_chamados_' . date('Ymd_His') . '.ods"');
        header('Content-Length: ' . filesize($tmpFile));
        header('Pragma: no-cache');
        header('Expires: 0');

        readfile($tmpFile);
        unlink($tmpFile);
        exit;
    }

    private static function buildOdsRow(array $cells): string {
        $xml = '<table:table-row>';
        foreach ($cells as $cell) {
            $val = PluginTicketreportsReport::sanitizeCsvCell((string)$cell);
            $safeVal = htmlspecialchars($val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= '<table:table-cell office:value-type="string"><text:p>' . $safeVal . '</text:p></table:table-cell>';
        }
        $xml .= '</table:table-row>';
        return $xml;
    }
}

