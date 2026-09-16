<?php

function iniciarExportacaoExcel($filename, $titulo, $filtros, $colunas, $totalRegistos = null) {
    $formato = ($_GET['formato_exportacao'] ?? 'csv') === 'xls' ? 'xls' : 'csv';
    $filename = $formato === 'xls'
        ? preg_replace('/\.csv$/i', '.xls', $filename)
        : $filename;

    header($formato === 'xls'
        ? 'Content-Type: application/vnd.ms-excel; charset=UTF-8'
        : 'Content-Type: text/csv; charset=Windows-1252');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    $GLOBALS['formato_exportacao'] = $formato;

    if ($formato === 'xls') {
        $GLOBALS['output'] = fopen('php://output', 'w');
        fwrite($GLOBALS['output'], "\xEF\xBB\xBF");
        fwrite($GLOBALS['output'], '<!DOCTYPE html><html lang="pt-PT"><head><meta charset="UTF-8"><style>');
        fwrite($GLOBALS['output'], 'body{font-family:Arial,sans-serif;color:#243447}.folha{width:100%}.filtros-titulo{background:#dcecf7;color:#123b5d;font-size:13px;font-weight:bold;padding:9px}.filtros{border-collapse:collapse;margin-bottom:18px}.filtros th,.filtros td{border:1px solid #b9cbd8;padding:7px 10px}.filtros th{background:#eef5f9;text-align:left}.dados{border-collapse:collapse;width:100%}.dados th{background:#287c95;color:#fff;font-weight:bold;padding:9px;border:1px solid #1f667a}.dados td{padding:7px 9px;border:1px solid #cbd5dc}.dados tr:nth-child(even) td{background:#f4f8fa}.total td{background:#dcecf7;font-weight:bold}');
        fwrite($GLOBALS['output'], '</style></head><body><div class="folha"><div class="filtros-titulo">Filtros aplicados</div><table class="filtros"><tr><th>Filtro</th><th>Valor</th></tr>');
        foreach ($filtros as $nome => $valor) {
            fwrite($GLOBALS['output'], '<tr><td>' . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . '</td><td>' . htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8') . '</td></tr>');
        }
        if ($totalRegistos !== null) {
            fwrite($GLOBALS['output'], '<tr><td>Registos exportados</td><td>' . (int)$totalRegistos . '</td></tr>');
        }
        fwrite($GLOBALS['output'], '</table><table class="dados"><tr>');
        foreach ($colunas as $coluna) {
            fwrite($GLOBALS['output'], '<th>' . htmlspecialchars($coluna, ENT_QUOTES, 'UTF-8') . '</th>');
        }
        fwrite($GLOBALS['output'], '</tr>');
        return;
    }

    $GLOBALS['output'] = fopen('php://output', 'w');
    $output = $GLOBALS['output'];

    linhaCsvExcel($output, ['FILTROS APLICADOS']);
    linhaCsvExcel($output, ['Filtro', 'Valor']);
    foreach ($filtros as $nome => $valor) {
        linhaCsvExcel($output, [$nome, $valor]);
    }
    if ($totalRegistos !== null) {
        linhaCsvExcel($output, ['Registos exportados', $totalRegistos]);
    }
    linhaCsvExcel($output, []);
    linhaCsvExcel($output, $colunas);
}

function linhaCsvExcel($output, array $valores) {
    $temporario = fopen('php://temp', 'r+');
    fputcsv($temporario, $valores, ';');
    rewind($temporario);
    $linha = stream_get_contents($temporario);
    fclose($temporario);
    fwrite($output, iconv('UTF-8', 'Windows-1252//TRANSLIT', $linha));
}

function linhaExportacaoExcel($valores, $classe = '') {
    if (($GLOBALS['formato_exportacao'] ?? 'csv') === 'xls') {
        fwrite($GLOBALS['output'], '<tr' . ($classe ? ' class="' . htmlspecialchars($classe, ENT_QUOTES, 'UTF-8') . '"' : '') . '>');
        foreach ($valores as $valor) {
            fwrite($GLOBALS['output'], '<td>' . htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8') . '</td>');
        }
        fwrite($GLOBALS['output'], '</tr>');
        return;
    }

    linhaCsvExcel($GLOBALS['output'], $valores);
}

function finalizarExportacaoExcel() {
    if (($GLOBALS['formato_exportacao'] ?? 'csv') === 'xls') {
        fwrite($GLOBALS['output'], '</table></div></body></html>');
    }
    fclose($GLOBALS['output']);
    exit;
}
