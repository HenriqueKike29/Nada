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

function exportarComparacaoExcel(array $resumos, array $praiasPorOpcao, array $filtrosPorOpcao): void
{
    $dataExportacao = new \DateTimeImmutable();
    $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        falharExportacaoComparacao(
            'A exportação XLSX não está configurada. Execute "composer install" na pasta principal do projeto.'
        );
    }
    $extensoesEmFalta = array_values(array_filter(
        ['gd', 'zip'],
        static fn(string $extensao): bool => !extension_loaded($extensao)
    ));
    if ($extensoesEmFalta) {
        falharExportacaoComparacao(
            'A exportação XLSX requer as extensões PHP ' . implode(' e ', $extensoesEmFalta)
            . '. Ative-as no php.ini e reinicie o Apache.'
        );
    }
    require_once $autoload;

    $opcoes = array_keys($resumos);
    if (count($opcoes) < 2) {
        http_response_code(400);
        exit('A exportação da comparação requer pelo menos duas opções.');
    }

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $spreadsheet->getProperties()->setTitle('Comparação de registos');
    $metricas = [
        'curativos' => 'Curativos',
        'materiais_total' => 'Unidades de material',
        'infantarios' => 'Infantários',
        'salvamentos' => 'Salvamentos',
        'total' => 'Total'
    ];

    $folha = $spreadsheet->getActiveSheet()->setTitle('Comparação');
    $cabecalho = ['Indicador', 'Opção ' . strtoupper($opcoes[0])];
    foreach (array_slice($opcoes, 1) as $opcao) {
        $cabecalho[] = 'Opção ' . strtoupper($opcao);
    }
    $folha->fromArray($cabecalho, null, 'A1');

    $linha = 2;
    foreach ($metricas as $chave => $nome) {
        $folha->setCellValue("A{$linha}", $nome);
        $folha->setCellValue('B' . $linha, (int)($resumos[$opcoes[0]][$chave] ?? 0));
        foreach (array_slice($opcoes, 1) as $indice => $opcao) {
            $colunaOpcao = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($indice + 3);
            $folha->setCellValue($colunaOpcao . $linha, (int)($resumos[$opcao][$chave] ?? 0));
        }
        $linha++;
    }
    formatarFolhaComparacao($folha, count($cabecalho), $linha - 1);

    $folha = $spreadsheet->createSheet()->setTitle('Por praia');
    $cabecalho = ['Praia'];
    foreach (['curativos' => 'Curativos', 'infantarios' => 'Infantários', 'salvamentos' => 'Salvamentos'] as $metrica => $nome) {
        foreach ($opcoes as $opcao) {
            $cabecalho[] = $nome . ' (' . strtoupper($opcao) . ')';
        }
    }
    $folha->fromArray($cabecalho, null, 'A1');

    $praias = [];
    foreach ($opcoes as $opcao) {
        $praias = array_merge($praias, array_keys($praiasPorOpcao[$opcao] ?? []));
    }
    $praias = array_values(array_unique($praias));
    sort($praias, SORT_NATURAL | SORT_FLAG_CASE);

    $linha = 2;
    foreach ($praias as $praia) {
        $valores = [$praia];
        foreach (['curativos', 'infantarios', 'salvamentos'] as $metrica) {
            foreach ($opcoes as $opcao) {
                $valores[] = (int)($praiasPorOpcao[$opcao][$praia][$metrica] ?? 0);
            }
        }
        $folha->fromArray($valores, null, "A{$linha}");
        $linha++;
    }
    formatarFolhaComparacao($folha, count($cabecalho), $linha - 1);

    $folha = $spreadsheet->createSheet()->setTitle('Filtros');
    $cabecalho = array_merge(['Filtro'], array_map(
        static fn(string $opcao): string => 'Opção ' . strtoupper($opcao),
        $opcoes
    ));
    $folha->fromArray($cabecalho, null, 'A1');

    $linha = 2;
    $valoresDataExportacao = ['Data de exportação'];
    foreach ($opcoes as $_opcao) {
        $valoresDataExportacao[] = $dataExportacao->format('d/m/Y H:i:s');
    }
    $folha->fromArray($valoresDataExportacao, null, "A{$linha}");

    $nomesFiltros = [];
    foreach ($opcoes as $opcao) {
        $nomesFiltros = array_merge($nomesFiltros, array_keys($filtrosPorOpcao[$opcao] ?? []));
    }
    $nomesFiltros = array_values(array_unique($nomesFiltros));
    $linha++;
    foreach ($nomesFiltros as $nomeFiltro) {
        $valores = [$nomeFiltro];
        foreach ($opcoes as $opcao) {
            $valores[] = (string)($filtrosPorOpcao[$opcao][$nomeFiltro] ?? '');
        }
        $folha->fromArray($valores, null, "A{$linha}");
        $linha++;
    }
    formatarFolhaComparacao($folha, count($cabecalho), $linha - 1, false);

    for ($linhaFiltro = 2; $linhaFiltro < $linha; $linhaFiltro++) {
        $valorBase = $folha->getCell('B' . $linhaFiltro)->getValue();
        foreach (array_slice($opcoes, 1) as $indice => $_opcao) {
            $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($indice + 3);
            if ($valorBase !== $folha->getCell($coluna . $linhaFiltro)->getValue()) {
                $folha->getStyle('A' . $linhaFiltro . ':' . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($cabecalho)) . $linhaFiltro)
                    ->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('FFF2CC');
                break;
            }
        }
    }

    $spreadsheet->setActiveSheetIndex(0);
    while (ob_get_level() > 0) {
        if (!ob_end_clean()) {
            throw new RuntimeException('Não foi possível limpar o buffer de saída antes da exportação XLSX.');
        }
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="comparacao_' . $dataExportacao->format('Y-m-d_H-i-s') . '.xlsx"');
    header('Cache-Control: max-age=0');
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
    $spreadsheet->disconnectWorksheets();
    exit;
}

function falharExportacaoComparacao(string $mensagem): void
{
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($mensagem);
}

function formatarFolhaComparacao(
    \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $folha,
    int $ultimaColuna,
    int $ultimaLinha,
    bool $centrar = true
): void {
    $letraUltimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ultimaColuna);
    $cabecalho = "A1:{$letraUltimaColuna}1";
    $folha->getStyle($cabecalho)->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
        'alignment' => [
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
        ]
    ]);

    $ultimaLinha = max(1, $ultimaLinha);
    $intervalo = "A1:{$letraUltimaColuna}{$ultimaLinha}";
    $folha->getStyle($intervalo)->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
        ->getColor()->setRGB('D0D0D0');
    if ($centrar && $ultimaLinha > 1) {
        $folha->getStyle("B2:{$letraUltimaColuna}{$ultimaLinha}")
            ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    }
    for ($linha = 2; $linha <= $ultimaLinha; $linha += 2) {
        $folha->getStyle("A{$linha}:{$letraUltimaColuna}{$linha}")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('EAF1F8');
    }
    for ($coluna = 1; $coluna <= $ultimaColuna; $coluna++) {
        $letra = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($coluna);
        $folha->getColumnDimension($letra)->setAutoSize(true);
    }
    $folha->getRowDimension(1)->setRowHeight(22);
    $folha->freezePane('A2');
    $folha->setAutoFilter($cabecalho);
}
