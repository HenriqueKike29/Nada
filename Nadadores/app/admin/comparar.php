<?php
include "../include/session.php";
verificar_tipo([2, 3]);
require '../include/db_connect.php';

$ehGestor = (string)($_SESSION['role'] ?? '') === '2';

$tipos = [
    'todos' => 'Todos os registos',
    'curativos' => 'Curativos',
    'infantarios' => 'Infantários',
    'salvamentos' => 'Salvamentos'
];

$praias = [];
$praiasResult = $conn->query("SELECT Nome FROM Praias ORDER BY Nome");
if ($praiasResult) {
    while ($row = $praiasResult->fetch_assoc()) {
        $praias[] = trim((string)$row['Nome']);
    }
}

$anos = [];
$anosResult = $conn->query("SELECT DISTINCT YEAR(DataCriacao) AS ano FROM tb_curativos UNION SELECT DISTINCT YEAR(DataCriacao) FROM tb_infantarios UNION SELECT DISTINCT YEAR(DataCriacao) FROM tb_salvamentos ORDER BY ano DESC");
if ($anosResult) {
    while ($row = $anosResult->fetch_assoc()) {
        if (!empty($row['ano'])) {
            $anos[] = (int)$row['ano'];
        }
    }
}

$materiais = [];
$materiaisResult = $conn->query("SELECT Nome FROM materiais ORDER BY Nome");
if ($materiaisResult) {
    while ($row = $materiaisResult->fetch_assoc()) {
        $materiais[] = $row['Nome'];
    }
}

function filtroComparacao(string $prefixo): array {
    $tipoRecebido = $_GET[$prefixo . '_tipo'] ?? ['todos'];
    $tiposRecebidos = is_array($tipoRecebido) ? $tipoRecebido : [$tipoRecebido];
    $tiposValidos = array_values(array_intersect(['todos', 'curativos', 'infantarios', 'salvamentos'], $tiposRecebidos));
    $tiposSelecionados = in_array('todos', $tiposValidos, true) || !$tiposValidos ? ['todos'] : $tiposValidos;
    $mesRecebido = (string)($_GET[$prefixo . '_mes'] ?? '');
    $mes = ctype_digit($mesRecebido) && (int)$mesRecebido >= 1 && (int)$mesRecebido <= 12 ? (int)$mesRecebido : '';
    $diaInicioRecebido = (string)($_GET[$prefixo . '_dia_inicio'] ?? '');
    $diaFimRecebido = (string)($_GET[$prefixo . '_dia_fim'] ?? '');
    $diaInicio = $mes !== '' && ctype_digit($diaInicioRecebido) && (int)$diaInicioRecebido >= 1 && (int)$diaInicioRecebido <= 31 ? (int)$diaInicioRecebido : '';
    $diaFim = $mes !== '' && ctype_digit($diaFimRecebido) && (int)$diaFimRecebido >= 1 && (int)$diaFimRecebido <= 31 ? (int)$diaFimRecebido : '';
    if ($diaInicio !== '' && $diaFim !== '' && $diaFim <= $diaInicio) {
        $diaFim = '';
    }
    $materialRecebido = $_GET[$prefixo . '_material'] ?? [];
    $materiais = is_array($materialRecebido) ? $materialRecebido : [$materialRecebido];
    $materiais = array_values(array_filter(array_map(
        static fn($material): string => is_string($material) ? trim($material) : '',
        $materiais
    )));
    $operadorQuantidadeRecebido = (string)($_GET[$prefixo . '_material_operador'] ?? '');
    $operadoresQuantidadeValidos = ['', '>', '<', '='];
    $operadorQuantidade = count($materiais) === 1 && in_array($operadorQuantidadeRecebido, $operadoresQuantidadeValidos, true)
        ? $operadorQuantidadeRecebido
        : '';
    $quantidadeMaterialRecebida = (string)($_GET[$prefixo . '_material_quantidade'] ?? '');
    $quantidadeMaterial = count($materiais) === 1 && ctype_digit($quantidadeMaterialRecebida) && (int)$quantidadeMaterialRecebida >= 1
        ? (int)$quantidadeMaterialRecebida
        : '';
    if ($quantidadeMaterial === '' || $operadorQuantidade === '') {
        $operadorQuantidade = '';
        $quantidadeMaterial = '';
    }
    $praiaRecebida = $_GET[$prefixo . '_praia'] ?? [];
    $praiasSelecionadas = is_array($praiaRecebida) ? $praiaRecebida : [$praiaRecebida];
    $praiasSelecionadas = array_values(array_filter(array_map(
        static fn($praia): string => is_string($praia) ? trim($praia) : '',
        $praiasSelecionadas
    )));

    return [
        'tipo' => $tiposSelecionados,
        'praia' => $praiasSelecionadas,
        'material' => $materiais,
        'material_operador' => $operadorQuantidade,
        'material_quantidade' => $quantidadeMaterial,
        'frequencia' => in_array($_GET[$prefixo . '_frequencia'] ?? '', ['', 'Diariamente', 'A cada 2 dias', 'A cada 3 dias', 'A cada 5 dias', 'semanal', 'A cada 2 semanas', 'Mensalmente'], true) ? (string)($_GET[$prefixo . '_frequencia'] ?? '') : '',
        'periodo' => in_array($_GET[$prefixo . '_periodo'] ?? '', ['', 'Manhã', 'Tarde', 'Final da tarde', 'Dia inteiro'], true) ? (string)($_GET[$prefixo . '_periodo'] ?? '') : '',
        'hora_periodo' => in_array($_GET[$prefixo . '_hora_periodo'] ?? '', ['', 'manha', 'tarde', 'final_tarde'], true) ? (string)($_GET[$prefixo . '_hora_periodo'] ?? '') : '',
        'genero' => in_array($_GET[$prefixo . '_genero'] ?? '', ['', 'M', 'F'], true) ? (string)($_GET[$prefixo . '_genero'] ?? '') : '',
        'idade' => in_array($_GET[$prefixo . '_idade'] ?? '', ['', 'crianca', 'jovem', 'adulto', 'idoso'], true) ? (string)($_GET[$prefixo . '_idade'] ?? '') : '',
        'ano' => preg_match('/^\d{4}$/', (string)($_GET[$prefixo . '_ano'] ?? '')) ? (int)$_GET[$prefixo . '_ano'] : '',
        'mes' => $mes,
        'dia_inicio' => $diaInicio,
        'dia_fim' => $diaFim
    ];
}

function intervaloIdade(string $grupo): array {
    return match ($grupo) {
        'crianca' => [0, 12],
        'jovem' => [13, 19],
        'adulto' => [20, 64],
        'idoso' => [65, 999],
        default => [null, null]
    };
}

function contarTipo(mysqli $conn, string $tabela, array $filtro): array {
    $where = [];
    $params = [];
    $types = '';

    if ($filtro['praia']) {
        $placeholdersPraias = implode(',', array_fill(0, count($filtro['praia']), '?'));
        $where[] = "Praia IN ({$placeholdersPraias})";
        foreach ($filtro['praia'] as $praia) {
            $params[] = $praia;
            $types .= 's';
        }
    }
    if ($filtro['genero'] !== '' && $tabela !== 'tb_infantarios') {
        $where[] = 'Genero = ?';
        $params[] = $filtro['genero'];
        $types .= 's';
    }
    if ($filtro['idade'] !== '' && $tabela !== 'tb_infantarios') {
        [$min, $max] = intervaloIdade($filtro['idade']);
        $where[] = 'Idade BETWEEN ? AND ?';
        $params[] = $min;
        $params[] = $max;
        $types .= 'ii';
    }
    if ($filtro['frequencia'] !== '' && $tabela === 'tb_infantarios') {
        $where[] = 'Frequência = ?';
        $params[] = $filtro['frequencia'];
        $types .= 's';
    }
    if ($filtro['material'] && $tabela === 'tb_curativos') {
        $condicaoQuantidade = $filtro['material_quantidade'] !== ''
            ? " AND tm.Quantidade {$filtro['material_operador']} ?"
            : '';
        $placeholders = implode(',', array_fill(0, count($filtro['material']), '?'));
        $where[] = "EXISTS (SELECT 1 FROM tb_material tm WHERE tm.tb_curativosID = tb_curativos.tb_curativosID AND tm.material IN ({$placeholders}){$condicaoQuantidade})";
        foreach ($filtro['material'] as $material) {
            $params[] = $material;
            $types .= 's';
        }
        if ($filtro['material_quantidade'] !== '') {
            $params[] = $filtro['material_quantidade'];
            $types .= 'i';
        }
    }
    if ($filtro['periodo'] !== '' && $tabela === 'tb_infantarios') {
        $where[] = 'Periodo = ?';
        $params[] = $filtro['periodo'];
        $types .= 's';
    }
    if ($filtro['hora_periodo'] !== '' && in_array($tabela, ['tb_curativos', 'tb_salvamentos'], true)) {
        $intervalosHora = [
            'manha' => ['06:00:00', '12:00:00'],
            'tarde' => ['12:00:00', '18:00:00'],
            'final_tarde' => ['18:00:00', '21:00:00']
        ];
        [$horaInicio, $horaFim] = $intervalosHora[$filtro['hora_periodo']];
        $where[] = "TIME(STR_TO_DATE(Hora, '%H:%i')) >= ? AND TIME(STR_TO_DATE(Hora, '%H:%i')) < ?";
        $params[] = $horaInicio;
        $params[] = $horaFim;
        $types .= 'ss';
    }
    if ($filtro['ano'] !== '') {
        $where[] = 'YEAR(DataCriacao) = ?';
        $params[] = $filtro['ano'];
        $types .= 'i';
    }
    if ($filtro['mes'] !== '') {
        $where[] = 'MONTH(DataCriacao) = ?';
        $params[] = (int)$filtro['mes'];
        $types .= 'i';
    }
    if ($filtro['dia_inicio'] !== '') {
        $where[] = 'DAY(DataCriacao) >= ?';
        $params[] = (int)$filtro['dia_inicio'];
        $types .= 'i';
    }
    if ($filtro['dia_fim'] !== '') {
        $where[] = 'DAY(DataCriacao) <= ?';
        $params[] = (int)$filtro['dia_fim'];
        $types .= 'i';
    }

    $sql = "SELECT COUNT(*) AS total FROM {$tabela}" . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return ['total' => 0, 'materiais_total' => 0];
    }
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $resultado = $stmt->get_result()->fetch_assoc();
    $materiaisTotal = 0;
    if ($tabela === 'tb_curativos') {
        $materiaisWhere = $where;
        $materiaisParams = $params;
        $materiaisTypes = $types;
        if ($filtro['material']) {
            $placeholdersMateriaisTotal = implode(',', array_fill(0, count($filtro['material']), '?'));
            $materiaisWhere[] = "tm_total.material IN ({$placeholdersMateriaisTotal})";
            foreach ($filtro['material'] as $material) {
                $materiaisParams[] = $material;
                $materiaisTypes .= 's';
            }
            if ($filtro['material_quantidade'] !== '') {
                $materiaisWhere[] = "tm_total.Quantidade {$filtro['material_operador']} ?";
                $materiaisParams[] = $filtro['material_quantidade'];
                $materiaisTypes .= 'i';
            }
        }
        $materiaisSql = "SELECT COALESCE(SUM(tm_total.Quantidade), 0) AS materiais_total FROM tb_curativos INNER JOIN tb_material tm_total ON tm_total.tb_curativosID = tb_curativos.tb_curativosID" . ($materiaisWhere ? ' WHERE ' . implode(' AND ', $materiaisWhere) : '');
        $materiaisStmt = $conn->prepare($materiaisSql);
        if ($materiaisStmt) {
            if ($materiaisParams) {
                $materiaisStmt->bind_param($materiaisTypes, ...$materiaisParams);
            }
            $materiaisStmt->execute();
            $materiaisTotal = (int)$materiaisStmt->get_result()->fetch_assoc()['materiais_total'];
        }
    }
    return [
        'total' => (int)$resultado['total'],
        'materiais_total' => $materiaisTotal
    ];
}

function resumoComparacao(mysqli $conn, array $filtro): array {
    $totais = [];
    $materiaisTotal = 0;
    foreach (['curativos' => 'tb_curativos', 'infantarios' => 'tb_infantarios', 'salvamentos' => 'tb_salvamentos'] as $tipo => $tabela) {
        if (in_array('todos', $filtro['tipo'], true) || in_array($tipo, $filtro['tipo'], true)) {
            $resultado = contarTipo($conn, $tabela, $filtro);
            $totais[$tipo] = $resultado['total'];
            $materiaisTotal += $resultado['materiais_total'];
        } else {
            $totais[$tipo] = 0;
        }
    }
    $totais['total'] = array_sum($totais);
    $totais['materiais_total'] = $materiaisTotal;
    return $totais;
}

function contarPorPraiaComparacao(mysqli $conn, array $filtro, string $tabela): array {
    $where = [];
    $params = [];
    $types = '';

    if ($filtro['praia']) {
        $placeholdersPraias = implode(',', array_fill(0, count($filtro['praia']), '?'));
        $where[] = "Praia IN ({$placeholdersPraias})";
        foreach ($filtro['praia'] as $praia) {
            $params[] = $praia;
            $types .= 's';
        }
    }
    if ($filtro['genero'] !== '' && $tabela !== 'tb_infantarios') {
        $where[] = 'Genero = ?';
        $params[] = $filtro['genero'];
        $types .= 's';
    }
    if ($filtro['idade'] !== '' && $tabela !== 'tb_infantarios') {
        [$min, $max] = intervaloIdade($filtro['idade']);
        $where[] = 'Idade BETWEEN ? AND ?';
        $params[] = $min;
        $params[] = $max;
        $types .= 'ii';
    }
    if ($filtro['frequencia'] !== '' && $tabela === 'tb_infantarios') {
        $where[] = 'Frequência = ?';
        $params[] = $filtro['frequencia'];
        $types .= 's';
    }
    if ($filtro['material'] && $tabela === 'tb_curativos') {
        $condicaoQuantidade = $filtro['material_quantidade'] !== ''
            ? " AND tm.Quantidade {$filtro['material_operador']} ?"
            : '';
        $placeholders = implode(',', array_fill(0, count($filtro['material']), '?'));
        $where[] = "EXISTS (SELECT 1 FROM tb_material tm WHERE tm.tb_curativosID = tb_curativos.tb_curativosID AND tm.material IN ({$placeholders}){$condicaoQuantidade})";
        foreach ($filtro['material'] as $material) {
            $params[] = $material;
            $types .= 's';
        }
        if ($filtro['material_quantidade'] !== '') {
            $params[] = $filtro['material_quantidade'];
            $types .= 'i';
        }
    }
    if ($filtro['periodo'] !== '' && $tabela === 'tb_infantarios') {
        $where[] = 'Periodo = ?';
        $params[] = $filtro['periodo'];
        $types .= 's';
    }
    if ($filtro['hora_periodo'] !== '' && in_array($tabela, ['tb_curativos', 'tb_salvamentos'], true)) {
        $intervalosHora = [
            'manha' => ['06:00:00', '12:00:00'],
            'tarde' => ['12:00:00', '18:00:00'],
            'final_tarde' => ['18:00:00', '21:00:00']
        ];
        [$horaInicio, $horaFim] = $intervalosHora[$filtro['hora_periodo']];
        $where[] = "TIME(STR_TO_DATE(Hora, '%H:%i')) >= ? AND TIME(STR_TO_DATE(Hora, '%H:%i')) < ?";
        $params[] = $horaInicio;
        $params[] = $horaFim;
        $types .= 'ss';
    }
    if ($filtro['ano'] !== '') {
        $where[] = 'YEAR(DataCriacao) = ?';
        $params[] = $filtro['ano'];
        $types .= 'i';
    }
    if ($filtro['mes'] !== '') {
        $where[] = 'MONTH(DataCriacao) = ?';
        $params[] = (int)$filtro['mes'];
        $types .= 'i';
    }
    if ($filtro['dia_inicio'] !== '') {
        $where[] = 'DAY(DataCriacao) >= ?';
        $params[] = (int)$filtro['dia_inicio'];
        $types .= 'i';
    }
    if ($filtro['dia_fim'] !== '') {
        $where[] = 'DAY(DataCriacao) <= ?';
        $params[] = (int)$filtro['dia_fim'];
        $types .= 'i';
    }

    $sql = "SELECT Praia, COUNT(*) AS total FROM {$tabela}" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' GROUP BY Praia ORDER BY Praia';
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return [];
    }
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $resultado = $stmt->get_result();

    $contagem = [];
    while ($linha = $resultado->fetch_assoc()) {
        $praia = (string)($linha['Praia'] ?? '');
        if ($praia !== '') {
            $contagem[$praia] = (int)$linha['total'];
        }
    }

    return $contagem;
}

function rotuloTipos(array $selecionados, array $tipos): string {
    if (in_array('todos', $selecionados, true)) {
        return $tipos['todos'];
    }
    return implode(', ', array_map(static fn(string $tipo): string => $tipos[$tipo], $selecionados));
}

$quantidadeOpcoes = (int)($_GET['opcoes'] ?? 2);
$quantidadeOpcoes = max(2, min(8, $quantidadeOpcoes));
$prefixos = [];
$filtrosComparacao = [];
$resumosComparacao = [];
for ($indice = 0; $indice < $quantidadeOpcoes; $indice++) {
    $prefixo = chr(97 + $indice);
    $prefixos[] = $prefixo;
    $filtrosComparacao[$prefixo] = filtroComparacao($prefixo);
    $resumosComparacao[$prefixo] = resumoComparacao($conn, $filtrosComparacao[$prefixo]);
}
$totaisComparacao = array_column($resumosComparacao, 'total');
$diferenca = max($totaisComparacao) - min($totaisComparacao);

if (($_GET['export'] ?? '') === 'csv') {
    require '../include/export_excel.php';
    $filtrosExportacao = [];
    foreach ($prefixos as $prefixo) {
        $filtro = $filtrosComparacao[$prefixo];
        $nomeOpcao = 'Opção ' . strtoupper($prefixo);
        $filtrosExportacao[$nomeOpcao . ' - Tipo'] = rotuloTipos($filtro['tipo'], $tipos);
        $filtrosExportacao[$nomeOpcao . ' - Praia'] = $filtro['praia'] ? implode(', ', $filtro['praia']) : 'Todas';
        $filtrosExportacao[$nomeOpcao . ' - Material'] = $filtro['material'] ? implode(', ', $filtro['material']) : 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Quantidade material'] = $filtro['material_quantidade'] !== ''
            ? $filtro['material_operador'] . ' ' . $filtro['material_quantidade']
            : 'Todas';
        $filtrosExportacao[$nomeOpcao . ' - Frequência infantários'] = $filtro['frequencia'] ?: 'Todas';
        $filtrosExportacao[$nomeOpcao . ' - Período infantários'] = $filtro['periodo'] ?: 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Período horário'] = $filtro['hora_periodo'] ?: 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Ano'] = $filtro['ano'] ?: 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Mês'] = $filtro['mes'] ?: 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Dia inicial'] = $filtro['dia_inicio'] ?: 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Dia final'] = $filtro['dia_fim'] ?: 'Todos';
    }
    iniciarExportacaoExcel('comparacao_' . date('Y-m-d_H-i-s') . '.csv', 'Comparação de Dados', $filtrosExportacao, ['Cenário', 'Curativos', 'Unidades de material', 'Infantários', 'Salvamentos', 'Total'], count($prefixos));
    linhaExportacaoExcel([]);
    foreach ($prefixos as $indice => $prefixo) {
        $resumo = $resumosComparacao[$prefixo];
        linhaExportacaoExcel(['Opção ' . strtoupper($prefixo), $resumo['curativos'], $resumo['materiais_total'], $resumo['infantarios'], $resumo['salvamentos'], $resumo['total']]);

        $totalPorPraia = [];
        foreach (['curativos' => 'tb_curativos', 'infantarios' => 'tb_infantarios', 'salvamentos' => 'tb_salvamentos'] as $tipo => $tabela) {
            $tipoSelecionado = in_array('todos', $filtrosComparacao[$prefixo]['tipo'], true) || in_array($tipo, $filtrosComparacao[$prefixo]['tipo'], true);
            if (!$tipoSelecionado) {
                continue;
            }
            $contagemPraias = contarPorPraiaComparacao($conn, $filtrosComparacao[$prefixo], $tabela);
            foreach ($contagemPraias as $praia => $total) {
                if (!isset($totalPorPraia[$praia])) {
                    $totalPorPraia[$praia] = ['curativos' => 0, 'infantarios' => 0, 'salvamentos' => 0];
                }
                $totalPorPraia[$praia][$tipo] = $total;
            }
        }

        if ($totalPorPraia) {
            ksort($totalPorPraia);
            linhaExportacaoExcel(['Resumo por praia', 'Curativos', 'Infantários', 'Salvamentos']);
            foreach ($totalPorPraia as $praia => $totais) {
                linhaExportacaoExcel([$praia, $totais['curativos'], $totais['infantarios'], $totais['salvamentos']]);
            }
        }

        if ($indice < count($prefixos) - 1) {
            linhaExportacaoExcel([]);
        }
    }
    finalizarExportacaoExcel();
    exit;
}

function valorFiltro(array $filtro, string $chave): string {
    return htmlspecialchars((string)($filtro[$chave] ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comparar dados</title>
    <?php if ($ehGestor): ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/stylegestores.css?v=20261001-12">
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261001-12">
    <?php else: ?>
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261001-12">
    <?php endif; ?>
</head>
<body>
<?php if ($ehGestor): ?>
<nav class="navbar navbar-gestores">
    <div class="container-fluid">
        <div class="identidade-painel">
            <img class="logo-painel" src="../../imagens/images.jpg" alt="Logo">
            <span class="tipo-utilizador tipo-Gestor">Gestor</span>
        </div>
    </div>
</nav>
<div class="layout-gestores">
    <aside class="sidebar-gestores">
        <a class="sidebar-link" href="../gestores/main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="sidebar-link" href="../gestores/insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="sidebar-link" href="../gestores/insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
        <a class="sidebar-link" href="../gestores/insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="sidebar-link" href="../gestores/historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="sidebar-link" href="../gestores/gestao_utilizadores.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
        <a class="sidebar-link" href="../gestores/painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="sidebar-link active" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
    </aside>
<?php else: ?>
<nav class="admin-topbar">
    <div class="identidade-painel">
        <img class="logo-painel" src="../../imagens/images.jpg" alt="Logo">
        <span class="tipo-utilizador tipo-Admin">Admin</span>
    </div>
</nav>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="admin-sidebar-link" href="dashboard.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="admin-sidebar-link" href="lista_ut.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
        <a class="admin-sidebar-link" href="lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link" href="lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="admin-sidebar-link active" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="admin-sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
    </aside>
<?php endif; ?>
    <main class="<?= $ehGestor ? 'admin-content conteudo-gestores pagina-comparar' : 'admin-content pagina-comparar' ?>">
        <section class="admin-header">
            <div>
                <p class="admin-kicker">análise</p>
                <h1>Comparar dados</h1>
                <p class="admin-header-description">Cria dois cenários e vê a diferença entre eles.</p>
            </div>
            <div class="comparacao-header-actions"><button type="button" class="comparacao-add" title="Adicionar opção" aria-label="Adicionar opção">+</button><span class="comparacao-add-label">Adicionar opção</span><a class="btn-filtro btn-filtro-limpar" href="comparar.php"><i class="fa-solid fa-rotate-left"></i>&nbsp; Limpar</a><a class="btn-admin btn-admin-export" href="comparar.php?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['export' => 'csv'])), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-download"></i>&nbsp; Exportar</a></div>
        </section>

        <form class="comparacao-filtros" id="comparacao-form" method="get">
            <input type="hidden" name="opcoes" id="comparacao-opcoes" value="<?= $quantidadeOpcoes ?>">
            <?php foreach ($prefixos as $indice => $prefixo): $filtroAtual = $filtrosComparacao[$prefixo]; $titulo = 'Opção ' . strtoupper($prefixo); ?>
            <section class="comparacao-filtro-card comparacao-filtro-<?= $prefixo ?>" data-prefixo="<?= $prefixo ?>">
                <div class="comparacao-filtro-title"><span><?= $indice + 1 ?></span><h2><?= $titulo ?></h2><?php if ($indice > 1): ?><button type="button" class="comparacao-remove" title="Remover opção" aria-label="Remover opção">&times;</button><?php endif; ?></div>
                <div class="comparacao-filtro-label">Tipo de ocorrência
                    <span class="comparacao-tipos">
                        <?php foreach ($tipos as $valor => $nome): ?><label class="comparacao-tipo-opcao"><input type="checkbox" name="<?= $prefixo ?>_tipo[]" value="<?= $valor ?>" <?= in_array($valor, $filtroAtual['tipo'], true) ? 'checked' : '' ?>><span><?= $nome ?></span></label><?php endforeach; ?>
                    </span>
                </div>
                <div class="comparacao-filtro-campo">
                    <span class="comparacao-filtro-campo-titulo">Praias</span>
                    <details class="comparacao-praias-menu">
                        <summary class="comparacao-praias-resumo">Todas as praias</summary>
                        <div class="comparacao-praias-painel">
                            <input type="search" class="comparacao-praias-pesquisa" placeholder="Procurar praia..." aria-label="Procurar praia">
                            <span class="comparacao-praias">
                                <?php foreach ($praias as $praia): ?><label class="comparacao-praia-opcao"><input type="checkbox" name="<?= $prefixo ?>_praia[]" value="<?= htmlspecialchars($praia, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($praia, $filtroAtual['praia'], true) ? 'checked' : '' ?>><span><?= htmlspecialchars($praia) ?></span></label><?php endforeach; ?>
                            </span>
                        </div>
                    </details>
                </div>
                <div class="comparacao-filtro-campo">
                    <span class="comparacao-filtro-campo-titulo">Material utilizado</span>
                    <details class="comparacao-materiais-menu">
                        <summary class="comparacao-materiais-resumo">Todos os materiais</summary>
                        <div class="comparacao-materiais-painel">
                            <input type="search" class="comparacao-materiais-pesquisa" placeholder="Procurar material..." aria-label="Procurar material">
                            <span class="comparacao-materiais">
                                <?php foreach ($materiais as $material): ?><label class="comparacao-material-opcao"><input type="checkbox" name="<?= $prefixo ?>_material[]" value="<?= htmlspecialchars($material, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($material, $filtroAtual['material'], true) ? 'checked' : '' ?>><span><?= htmlspecialchars($material) ?></span></label><?php endforeach; ?>
                            </span>
                        </div>
                    </details>
                </div>
                <div class="comparacao-filtro-campo">
                    <span class="comparacao-filtro-campo-titulo">Quantidade do material</span>
                    <div class="comparacao-filtro-row comparacao-quantidade-controles">
                        <label class="comparacao-quantidade-operador">
                            <span class="visually-hidden">Operador da quantidade</span>
                            <select name="<?= $prefixo ?>_material_operador" aria-label="Operador da quantidade">
                                <option value="">Qualquer quantidade</option>
                                <option value=">" <?= $filtroAtual['material_operador'] === '>' ? 'selected' : '' ?>>Maior que</option>
                                <option value="<" <?= $filtroAtual['material_operador'] === '<' ? 'selected' : '' ?>>Menor que</option>
                                <option value="=" <?= $filtroAtual['material_operador'] === '=' ? 'selected' : '' ?>>Igual a</option>
                            </select>
                        </label>
                        <label class="comparacao-quantidade-valor">
                            <span class="visually-hidden">Quantidade</span>
                            <input type="number" name="<?= $prefixo ?>_material_quantidade" min="1" step="1" value="<?= $filtroAtual['material_quantidade'] !== '' ? (int)$filtroAtual['material_quantidade'] : '' ?>" placeholder="Quantidade" aria-label="Quantidade do material">
                        </label>
                    </div>
                    <span class="comparacao-quantidade-feedback" aria-live="polite" hidden>Indique a quantidade para comparar.</span>
                </div>
                <label>Frequência dos infantários
                    <select name="<?= $prefixo ?>_frequencia">
                        <option value="">Todas as frequências</option>
                        <?php foreach (['Diariamente', 'A cada 2 dias', 'A cada 3 dias', 'A cada 5 dias', 'semanal', 'A cada 2 semanas', 'Mensalmente'] as $frequencia): ?><option value="<?= $frequencia ?>" <?= $filtroAtual['frequencia'] === $frequencia ? 'selected' : '' ?>><?= $frequencia === 'semanal' ? 'A cada semana' : $frequencia ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Período dos infantários
                    <select name="<?= $prefixo ?>_periodo">
                        <option value="">Todos os períodos</option>
                        <?php foreach (['Manhã', 'Tarde', 'Final da tarde', 'Dia inteiro'] as $periodo): ?><option value="<?= $periodo ?>" <?= $filtroAtual['periodo'] === $periodo ? 'selected' : '' ?>><?= $periodo ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Período horário
                    <select name="<?= $prefixo ?>_hora_periodo">
                        <option value="">Todos os horários</option>
                        <option value="manha" <?= $filtroAtual['hora_periodo'] === 'manha' ? 'selected' : '' ?>>Manhã (06:00-12:00)</option>
                        <option value="tarde" <?= $filtroAtual['hora_periodo'] === 'tarde' ? 'selected' : '' ?>>Tarde (12:00-18:00)</option>
                        <option value="final_tarde" <?= $filtroAtual['hora_periodo'] === 'final_tarde' ? 'selected' : '' ?>>Final da tarde (18:00-21:00)</option>
                    </select>
                </label>
                <div class="comparacao-filtro-row">
                    <label>Género
                        <select name="<?= $prefixo ?>_genero"><option value="">Todos</option><option value="M" <?= $filtroAtual['genero'] === 'M' ? 'selected' : '' ?>>Masculino</option><option value="F" <?= $filtroAtual['genero'] === 'F' ? 'selected' : '' ?>>Feminino</option></select>
                    </label>
                    <label>Idade
                        <select name="<?= $prefixo ?>_idade"><option value="">Todas</option><option value="crianca" <?= $filtroAtual['idade'] === 'crianca' ? 'selected' : '' ?>>Criança (0-12)</option><option value="jovem" <?= $filtroAtual['idade'] === 'jovem' ? 'selected' : '' ?>>Jovem (13-19)</option><option value="adulto" <?= $filtroAtual['idade'] === 'adulto' ? 'selected' : '' ?>>Adulto (20-64)</option><option value="idoso" <?= $filtroAtual['idade'] === 'idoso' ? 'selected' : '' ?>>Idoso (65+)</option></select>
                    </label>
                </div>
                <div class="comparacao-filtro-row">
                    <label>Ano
                        <select name="<?= $prefixo ?>_ano"><option value="">Todos</option><?php foreach ($anos as $ano): ?><option value="<?= $ano ?>" <?= (string)$filtroAtual['ano'] === (string)$ano ? 'selected' : '' ?>><?= $ano ?></option><?php endforeach; ?></select>
                    </label>
                    <label>Mês
                        <select name="<?= $prefixo ?>_mes"><option value="">Todos</option><?php for ($mes = 1; $mes <= 12; $mes++): ?><option value="<?= $mes ?>" <?= (string)$filtroAtual['mes'] === (string)$mes ? 'selected' : '' ?>><?= str_pad((string)$mes, 2, '0', STR_PAD_LEFT) ?></option><?php endfor; ?></select>
                    </label>
                </div>
                <div class="comparacao-dias-row" <?= $filtroAtual['mes'] === '' ? 'hidden' : '' ?>>
                    <span class="comparacao-dias-titulo">Período dentro do mês</span>
                    <div class="comparacao-filtro-row">
                    <label>Dia inicial
                        <select name="<?= $prefixo ?>_dia_inicio"><option value="">Desde o início</option><?php for ($dia = 1; $dia <= 31; $dia++): ?><option value="<?= $dia ?>" <?= (string)$filtroAtual['dia_inicio'] === (string)$dia ? 'selected' : '' ?>><?= str_pad((string)$dia, 2, '0', STR_PAD_LEFT) ?></option><?php endfor; ?></select>
                    </label>
                    <label>Dia final
                        <select name="<?= $prefixo ?>_dia_fim"><option value="">Até ao fim</option><?php for ($dia = 1; $dia <= 31; $dia++): ?><option value="<?= $dia ?>" <?= (string)$filtroAtual['dia_fim'] === (string)$dia ? 'selected' : '' ?>><?= str_pad((string)$dia, 2, '0', STR_PAD_LEFT) ?></option><?php endfor; ?></select>
                    </label>
                    </div>
                </div>
            </section>
            <?php endforeach; ?>
            <button class="btn-admin comparacao-submit" type="submit"><i class="fa-solid fa-scale-balanced"></i>&nbsp; Comparar</button>
        </form>

        <section class="comparacao-resultado">
            <div class="comparacao-resumo-head"><div><p class="admin-kicker">resultado</p><h2>Visão lado a lado</h2></div><strong class="comparacao-diferenca <?= $diferenca > 0 ? 'positivo' : 'negativo' ?>">Diferença máxima: <?= $diferenca ?> ocorrências</strong></div>
            <div class="comparacao-colunas">
                <?php foreach ($prefixos as $prefixo): $resumo = $resumosComparacao[$prefixo]; ?><article class="comparacao-coluna comparacao-coluna-<?= $prefixo ?>"><h3>Opção <?= strtoupper($prefixo) ?></h3><div class="comparacao-total"><?= $resumo['total'] ?><small> ocorrências</small></div><div class="comparacao-linhas"><div><span><i class="fa-solid fa-kit-medical"></i> Curativos</span><strong><?= $resumo['curativos'] ?></strong></div><div><span><i class="fa-solid fa-boxes-stacked"></i> Material utilizado</span><strong><?= $resumo['materiais_total'] ?> <small>unidades</small></strong></div><div><span><i class="fa-solid fa-children"></i> Infantários</span><strong><?= $resumo['infantarios'] ?></strong></div><div><span><i class="fa-solid fa-life-ring"></i> Salvamentos</span><strong><?= $resumo['salvamentos'] ?></strong></div></div></article><?php endforeach; ?>
            </div>
        </section>
    </main>
</div>
<script>
    const comparacaoForm = document.getElementById('comparacao-form');
    const contadorOpcoes = document.getElementById('comparacao-opcoes');
    const letrasOpcoes = 'abcdefgh';
    let tentativaEnvio = false;

    function atualizarOpcoes() {
        const cartoes = [...comparacaoForm.querySelectorAll('.comparacao-filtro-card')];
        contadorOpcoes.value = cartoes.length;
        cartoes.forEach((cartao, indice) => {
            const prefixo = letrasOpcoes[indice];
            cartao.dataset.prefixo = prefixo;
            cartao.className = `comparacao-filtro-card comparacao-filtro-${prefixo}`;
            cartao.querySelector('.comparacao-filtro-title span').textContent = indice + 1;
            cartao.querySelector('.comparacao-filtro-title h2').textContent = `Opção ${prefixo.toUpperCase()}`;
            atualizarNomesCampos(cartao, prefixo);
            const titulo = cartao.querySelector('.comparacao-filtro-title');
            const remover = titulo.querySelector('.comparacao-remove');
            if (indice > 1 && !remover) {
                const botaoRemover = document.createElement('button');
                botaoRemover.type = 'button';
                botaoRemover.className = 'comparacao-remove';
                botaoRemover.title = 'Remover opção';
                botaoRemover.setAttribute('aria-label', 'Remover opção');
                botaoRemover.textContent = '×';
                titulo.appendChild(botaoRemover);
            } 
            atualizarTipos(cartao);
            atualizarFiltrosEspecificos(cartao);
            atualizarResumoPraias(cartao);
            atualizarResumoMateriais(cartao);
            atualizarIntervaloDias(cartao);
        });
        document.querySelector('.comparacao-add').disabled = cartoes.length >= 8;
    }

    function atualizarNomesCampos(cartao, prefixo) {
        cartao.querySelectorAll('select').forEach((campoInput) => {
            campoInput.name = `${prefixo}_${campoInput.name.replace(/^[a-z]_/, '')}`;
        });
        cartao.querySelectorAll('input[name$="_material_quantidade"]').forEach((campoInput) => {
            campoInput.name = `${prefixo}_material_quantidade`;
        });
        cartao.querySelectorAll('input[name$="_tipo[]"], input[name$="_material[]"], input[name$="_praia[]"]').forEach((campoInput) => {
            campoInput.name = `${prefixo}_${campoInput.name.replace(/^[a-z]_/, '')}`;
        });
    }

    function atualizarTipos(cartao) {
        const tipos = [...cartao.querySelectorAll('input[name$="_tipo[]"]')];
        const todos = tipos.find((tipo) => tipo.value === 'todos');
        const individuais = tipos.filter((tipo) => tipo.value !== 'todos');
        if (!todos) return;

        if (todos.checked) {
            individuais.forEach((tipo) => { tipo.checked = false; });
        }
    }

    function atualizarFiltrosEspecificos(cartao) {
        const tipos = [...cartao.querySelectorAll('input[name$="_tipo[]"]')];
        const todosSelecionado = tipos.some((tipo) => tipo.value === 'todos' && tipo.checked);
        const curativosSelecionado = tipos.some((tipo) => tipo.value === 'curativos' && tipo.checked);
        const infantariosSelecionado = tipos.some((tipo) => tipo.value === 'infantarios' && tipo.checked);
        const materiais = [...cartao.querySelectorAll('input[name$="_material[]"]')];
        const operadorQuantidade = cartao.querySelector('select[name$="_material_operador"]');
        const quantidadeMaterial = cartao.querySelector('input[name$="_material_quantidade"]');
        const frequencia = cartao.querySelector('select[name$="_frequencia"]');
        const periodo = cartao.querySelector('select[name$="_periodo"]');
        const genero = cartao.querySelector('select[name$="_genero"]');
        const idade = cartao.querySelector('select[name$="_idade"]');
        const materiaisSelecionados = materiais.filter((material) => material.checked);
        const quantidadePermitida = materiaisSelecionados.length === 1;
        const apenasInfantarios = infantariosSelecionado && !todosSelecionado && !curativosSelecionado && !tipos.some((tipo) => tipo.value === 'salvamentos' && tipo.checked);

        materiais.forEach((material) => {
            material.disabled = !todosSelecionado && !curativosSelecionado;
            if (material.disabled) material.checked = false;
        });
        operadorQuantidade.disabled = (!todosSelecionado && !curativosSelecionado) || !quantidadePermitida;
        quantidadeMaterial.disabled = operadorQuantidade.disabled || operadorQuantidade.value === '';
        frequencia.disabled = !apenasInfantarios;
        periodo.disabled = !todosSelecionado && !infantariosSelecionado;
        genero.disabled = apenasInfantarios;
        idade.disabled = apenasInfantarios;

        if (quantidadeMaterial.disabled) quantidadeMaterial.value = '';
        if (operadorQuantidade.disabled) operadorQuantidade.value = '';
        if (frequencia.disabled) frequencia.value = '';
        if (periodo.disabled) periodo.value = '';
        if (genero.disabled) genero.value = '';
        if (idade.disabled) idade.value = '';
        atualizarValidadeQuantidades();
    }

    function atualizarValidadeQuantidades() {
        const cartoes = [...comparacaoForm.querySelectorAll('.comparacao-filtro-card')];
        cartoes.forEach((cartao) => {
            const operador = cartao.querySelector('select[name$="_material_operador"]');
            const quantidade = cartao.querySelector('input[name$="_material_quantidade"]');
            const feedback = cartao.querySelector('.comparacao-quantidade-feedback');
            const incompleto = operador && quantidade && !operador.disabled && operador.value !== '' && quantidade.value === '';
            const mostrarFeedback = tentativaEnvio && incompleto;
            cartao.querySelector('.comparacao-quantidade-controles')?.classList.toggle('comparacao-quantidade-invalida', mostrarFeedback);
            if (feedback) feedback.hidden = !mostrarFeedback;
        });
    }

    function atualizarResumoPraias(cartao) {
        const praias = [...cartao.querySelectorAll('input[name$="_praia[]"]')];
        const resumo = cartao.querySelector('.comparacao-praias-resumo');
        const selecionadas = praias.filter((praia) => praia.checked).length;
        resumo.textContent = selecionadas === 0 ? 'Todas as praias' : `${selecionadas} praia${selecionadas === 1 ? '' : 's'} selecionada${selecionadas === 1 ? '' : 's'}`;
    }

    function atualizarResumoMateriais(cartao) {
        const materiais = [...cartao.querySelectorAll('input[name$="_material[]"]')];
        const resumo = cartao.querySelector('.comparacao-materiais-resumo');
        const selecionados = materiais.filter((material) => material.checked).length;
        resumo.textContent = selecionados === 0 ? 'Todos os materiais' : `${selecionados} material${selecionados === 1 ? '' : 'is'} selecionado${selecionados === 1 ? '' : 's'}`;
    }

    function atualizarIntervaloDias(cartao) {
        const mes = cartao.querySelector('select[name$="_mes"]');
        const intervalo = cartao.querySelector('.comparacao-dias-row');
        const diaInicio = cartao.querySelector('select[name$="_dia_inicio"]');
        const diaFim = cartao.querySelector('select[name$="_dia_fim"]');
        const dias = intervalo.querySelectorAll('select');
        const mesSelecionado = mes.value !== '';

        intervalo.hidden = !mesSelecionado;
        dias.forEach((dia) => { dia.disabled = !mesSelecionado; });
        atualizarDiasFinais(diaInicio, diaFim, mesSelecionado);
    }

    function atualizarDiasFinais(diaInicio, diaFim, ativo = true) {
        const inicio = Number(diaInicio.value || 0);
        [...diaFim.options].forEach((opcao) => {
            const dia = Number(opcao.value || 0);
            opcao.disabled = !ativo || (dia > 0 && dia <= inicio);
        });

        if (diaFim.value !== '' && Number(diaFim.value) <= inicio) {
            diaFim.value = '';
        }
    }

    document.querySelectorAll('.comparacao-filtro-card').forEach((cartao) => {
        atualizarTipos(cartao);
        atualizarFiltrosEspecificos(cartao);
        atualizarResumoPraias(cartao);
        atualizarResumoMateriais(cartao);
        atualizarIntervaloDias(cartao);
    });

    document.addEventListener('click', (event) => {
        const adicionar = event.target.closest('.comparacao-add');
        const remover = event.target.closest('.comparacao-remove');
        const limpar = event.target.closest('.btn-filtro-limpar');
        if (limpar) {
            tentativaEnvio = false;
            comparacaoForm.querySelectorAll('.comparacao-quantidade-controles').forEach((controles) => {
                controles.classList.remove('comparacao-quantidade-invalida');
            });
            comparacaoForm.querySelectorAll('.comparacao-quantidade-feedback').forEach((feedback) => {
                feedback.hidden = true;
            });
        }
        if (adicionar) {
            const cartoes = comparacaoForm.querySelectorAll('.comparacao-filtro-card');
            if (cartoes.length >= 8) return;
            const novo = cartoes[cartoes.length - 1].cloneNode(true);
            novo.querySelectorAll('select').forEach((select) => { select.selectedIndex = 0; });
            novo.querySelectorAll('input[name$="_tipo[]"]').forEach((checkbox, index) => { checkbox.checked = index === 0; });
            novo.querySelectorAll('input[name$="_material[]"], input[name$="_praia[]"]').forEach((checkbox) => { checkbox.checked = false; });
            novo.querySelectorAll('.comparacao-praia-opcao.oculta, .comparacao-material-opcao.oculta').forEach((opcao) => { opcao.classList.remove('oculta'); });
            novo.querySelectorAll('.comparacao-praias-pesquisa').forEach((pesquisa) => { pesquisa.value = ''; });
            novo.querySelectorAll('.comparacao-praias-menu').forEach((menu) => { menu.open = false; });
            novo.querySelectorAll('.comparacao-materiais-pesquisa').forEach((pesquisa) => { pesquisa.value = ''; });
            novo.querySelectorAll('.comparacao-materiais-menu').forEach((menu) => { menu.open = false; });
            novo.querySelector('.comparacao-remove')?.remove();
            comparacaoForm.insertBefore(novo, document.querySelector('.comparacao-submit'));
            atualizarOpcoes();
        }
        if (remover) {
            const cartoes = comparacaoForm.querySelectorAll('.comparacao-filtro-card');
            if (cartoes.length <= 2) return;
            remover.closest('.comparacao-filtro-card').remove();
            atualizarOpcoes();
        }
    });

    document.addEventListener('change', (event) => {
        if (event.target.matches('select[name$="_material_operador"]')) {
            atualizarFiltrosEspecificos(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('select[name$="_mes"]')) {
            atualizarIntervaloDias(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('input[name$="_material[]"]')) {
            atualizarFiltrosEspecificos(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('input[name$="_praia[]"]')) {
            atualizarResumoPraias(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('input[name$="_material[]"]')) {
            atualizarResumoMateriais(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('select[name$="_dia_inicio"]')) {
            const cartao = event.target.closest('.comparacao-filtro-card');
            atualizarDiasFinais(
                event.target,
                cartao.querySelector('select[name$="_dia_fim"]'),
                cartao.querySelector('select[name$="_mes"]').value !== ''
            );
        }
        if (event.target.matches('input[name$="_tipo[]"]')) {
            const cartao = event.target.closest('.comparacao-filtro-card');
            const todos = cartao.querySelector('input[value="todos"]');
            if (event.target.value !== 'todos' && event.target.checked) {
                todos.checked = false;
            }
            atualizarTipos(cartao);
            atualizarFiltrosEspecificos(cartao);
        }
    });

    comparacaoForm.addEventListener('input', (event) => {
        if (event.target.matches('input[name$="_material_quantidade"]')) {
            atualizarValidadeQuantidades();
        }
    });

    comparacaoForm.addEventListener('submit', (event) => {
        tentativaEnvio = true;
        const quantidadeIncompleta = [...comparacaoForm.querySelectorAll('.comparacao-filtro-card')].some((cartao) => {
            const operador = cartao.querySelector('select[name$="_material_operador"]');
            const quantidade = cartao.querySelector('input[name$="_material_quantidade"]');
            return operador && quantidade && operador.value !== '' && quantidade.value === '';
        });
        if (quantidadeIncompleta) {
            event.preventDefault();
            atualizarValidadeQuantidades();
            return;
        }
        comparacaoForm.querySelectorAll('.comparacao-filtro-card').forEach((cartao, indice) => {
            atualizarNomesCampos(cartao, letrasOpcoes[indice]);
        });
    });

    document.addEventListener('input', (event) => {
        if (event.target.matches('.comparacao-praias-pesquisa')) {
            const pesquisa = event.target.value.trim().toLowerCase();
            const painel = event.target.closest('.comparacao-praias-painel');
            painel.querySelectorAll('.comparacao-praia-opcao').forEach((opcao) => {
                opcao.classList.toggle('oculta', pesquisa !== '' && !opcao.textContent.toLowerCase().includes(pesquisa));
            });
            return;
        }
        if (!event.target.matches('.comparacao-materiais-pesquisa')) return;
        const pesquisa = event.target.value.trim().toLowerCase();
        const painel = event.target.closest('.comparacao-materiais-painel');
        painel.querySelectorAll('.comparacao-material-opcao').forEach((opcao) => {
            opcao.classList.toggle('oculta', pesquisa !== '' && !opcao.textContent.toLowerCase().includes(pesquisa));
        });
    });
</script>
<script src="../../js/mobile-nav.js?v=20261001-9"></script>
</body>
</html>
