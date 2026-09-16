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
        $praias[] = $row['Nome'];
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
    $quantidadeMaterialRecebida = $_GET[$prefixo . '_material_quantidade'] ?? '';
    $quantidadeMaterial = count($materiais) === 1 && in_array($quantidadeMaterialRecebida, ['', '1', '2-3', '4+'], true)
        ? (string)$quantidadeMaterialRecebida
        : '';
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
        'material_quantidade' => $quantidadeMaterial,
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
    if ($filtro['material'] && $tabela === 'tb_curativos') {
        $condicaoQuantidade = match ($filtro['material_quantidade']) {
            '1' => ' AND tm.Quantidade = 1',
            '2-3' => ' AND tm.Quantidade BETWEEN 2 AND 3',
            '4+' => ' AND tm.Quantidade >= 4',
            default => ''
        };
        $placeholders = implode(',', array_fill(0, count($filtro['material']), '?'));
        $where[] = "EXISTS (SELECT 1 FROM tb_material tm WHERE tm.tb_curativosID = tb_curativos.tb_curativosID AND tm.material IN ({$placeholders}){$condicaoQuantidade})";
        foreach ($filtro['material'] as $material) {
            $params[] = $material;
            $types .= 's';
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
            $condicaoQuantidadeTotal = match ($filtro['material_quantidade']) {
                '1' => ' AND tm_total.Quantidade = 1',
                '2-3' => ' AND tm_total.Quantidade BETWEEN 2 AND 3',
                '4+' => ' AND tm_total.Quantidade >= 4',
                default => ''
            };
            $materiaisWhere[] = '1 = 1' . $condicaoQuantidadeTotal;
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
        $filtrosExportacao[$nomeOpcao . ' - Quantidade material'] = $filtro['material_quantidade'] ?: 'Todas';
        $filtrosExportacao[$nomeOpcao . ' - Período infantários'] = $filtro['periodo'] ?: 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Período horário'] = $filtro['hora_periodo'] ?: 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Ano'] = $filtro['ano'] ?: 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Mês'] = $filtro['mes'] ?: 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Dia inicial'] = $filtro['dia_inicio'] ?: 'Todos';
        $filtrosExportacao[$nomeOpcao . ' - Dia final'] = $filtro['dia_fim'] ?: 'Todos';
    }
    iniciarExportacaoExcel('comparacao_' . date('Y-m-d_H-i-s') . '.csv', 'Comparação de Dados', $filtrosExportacao, ['Cenário', 'Curativos', 'Unidades de material', 'Infantários', 'Salvamentos', 'Total'], count($prefixos));
    foreach ($prefixos as $prefixo) {
        $resumo = $resumosComparacao[$prefixo];
        linhaExportacaoExcel(['Opção ' . strtoupper($prefixo), $resumo['curativos'], $resumo['materiais_total'], $resumo['infantarios'], $resumo['salvamentos'], $resumo['total']]);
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
    <link rel="stylesheet" href="../../css/styleadmin.css">
</head>
<body>
<nav class="admin-topbar">
    <span class="admin-topbar-brand"><?= $ehGestor ? 'Painel Gestor' : 'Painel Admin' ?></span>
    <a class="btn-admin" href="../include/logout.php">Sair</a>
</nav>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <?php if ($ehGestor): ?>
        <a class="admin-sidebar-link" href="../gestores/main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="../gestores/insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="admin-sidebar-link" href="../gestores/insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
        <a class="admin-sidebar-link" href="../gestores/insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="admin-sidebar-link" href="../gestores/historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="../gestores/gestao_utilizadores.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
        <a class="admin-sidebar-link" href="../gestores/painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <?php else: ?>
        <a class="admin-sidebar-link" href="dashboard.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="admin-sidebar-link" href="lista_ut.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
        <a class="admin-sidebar-link" href="lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link" href="lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <?php endif; ?>
        <a class="admin-sidebar-link active" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
    </aside>
    <main class="admin-content pagina-comparar">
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
                    <span class="comparacao-materiais">
                        <?php foreach ($materiais as $material): ?><label class="comparacao-material-opcao"><input type="checkbox" name="<?= $prefixo ?>_material[]" value="<?= htmlspecialchars($material, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($material, $filtroAtual['material'], true) ? 'checked' : '' ?>><span><?= htmlspecialchars($material) ?></span></label><?php endforeach; ?>
                    </span>
                </div>
                <label>Quantidade do material
                    <select name="<?= $prefixo ?>_material_quantidade">
                        <option value="">Qualquer quantidade</option>
                        <option value="1" <?= $filtroAtual['material_quantidade'] === '1' ? 'selected' : '' ?>>1 unidade</option>
                        <option value="2-3" <?= $filtroAtual['material_quantidade'] === '2-3' ? 'selected' : '' ?>>2 a 3 unidades</option>
                        <option value="4+" <?= $filtroAtual['material_quantidade'] === '4+' ? 'selected' : '' ?>>Mais de 3 unidades</option>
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

    function atualizarOpcoes() {
        const cartoes = [...comparacaoForm.querySelectorAll('.comparacao-filtro-card')];
        contadorOpcoes.value = cartoes.length;
        cartoes.forEach((cartao, indice) => {
            const prefixo = letrasOpcoes[indice];
            cartao.dataset.prefixo = prefixo;
            cartao.className = `comparacao-filtro-card comparacao-filtro-${prefixo}`;
            cartao.querySelector('.comparacao-filtro-title span').textContent = indice + 1;
            cartao.querySelector('.comparacao-filtro-title h2').textContent = `Opção ${prefixo.toUpperCase()}`;
            cartao.querySelectorAll('select, input[name$="_tipo[]"], input[name$="_material[]"], input[name$="_praia[]"]').forEach((campoInput) => {
                const nomeCampo = campoInput.name.substring(2);
                campoInput.name = `${prefixo}_${nomeCampo}`;
            });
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
            atualizarIntervaloDias(cartao);
        });
        document.querySelector('.comparacao-add').disabled = cartoes.length >= 8;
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
        const quantidadeMaterial = cartao.querySelector('select[name$="_material_quantidade"]');
        const periodo = cartao.querySelector('select[name$="_periodo"]');
        const genero = cartao.querySelector('select[name$="_genero"]');
        const materiaisSelecionados = materiais.filter((material) => material.checked);
        const quantidadePermitida = materiaisSelecionados.length === 1;
        const apenasInfantarios = infantariosSelecionado && !todosSelecionado && !curativosSelecionado && !tipos.some((tipo) => tipo.value === 'salvamentos' && tipo.checked);

        materiais.forEach((material) => {
            material.disabled = !todosSelecionado && !curativosSelecionado;
            if (material.disabled) material.checked = false;
        });
        quantidadeMaterial.disabled = (!todosSelecionado && !curativosSelecionado) || !quantidadePermitida;
        periodo.disabled = !todosSelecionado && !infantariosSelecionado;
        genero.disabled = apenasInfantarios;

        if (quantidadeMaterial.disabled) quantidadeMaterial.value = '';
        if (periodo.disabled) periodo.value = '';
        if (genero.disabled) genero.value = '';
    }

    function atualizarResumoPraias(cartao) {
        const praias = [...cartao.querySelectorAll('input[name$="_praia[]"]')];
        const resumo = cartao.querySelector('.comparacao-praias-resumo');
        const selecionadas = praias.filter((praia) => praia.checked).length;
        resumo.textContent = selecionadas === 0 ? 'Todas as praias' : `${selecionadas} praia${selecionadas === 1 ? '' : 's'} selecionada${selecionadas === 1 ? '' : 's'}`;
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
        atualizarIntervaloDias(cartao);
    });

    document.addEventListener('click', (event) => {
        const adicionar = event.target.closest('.comparacao-add');
        const remover = event.target.closest('.comparacao-remove');
        if (adicionar) {
            const cartoes = comparacaoForm.querySelectorAll('.comparacao-filtro-card');
            if (cartoes.length >= 8) return;
            const novo = cartoes[cartoes.length - 1].cloneNode(true);
            novo.querySelectorAll('select').forEach((select) => { select.selectedIndex = 0; });
            novo.querySelectorAll('input[name$="_tipo[]"]').forEach((checkbox, index) => { checkbox.checked = index === 0; });
            novo.querySelectorAll('input[name$="_material[]"], input[name$="_praia[]"]').forEach((checkbox) => { checkbox.checked = false; });
            novo.querySelectorAll('.comparacao-praias-pesquisa').forEach((pesquisa) => { pesquisa.value = ''; });
            novo.querySelectorAll('.comparacao-praias-menu').forEach((menu) => { menu.open = false; });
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
        if (event.target.matches('select[name$="_mes"]')) {
            atualizarIntervaloDias(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('input[name$="_material[]"]')) {
            atualizarFiltrosEspecificos(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('input[name$="_praia[]"]')) {
            atualizarResumoPraias(event.target.closest('.comparacao-filtro-card'));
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

    document.addEventListener('input', (event) => {
        if (!event.target.matches('.comparacao-praias-pesquisa')) return;
        const pesquisa = event.target.value.trim().toLowerCase();
        const painel = event.target.closest('.comparacao-praias-painel');
        painel.querySelectorAll('.comparacao-praia-opcao').forEach((opcao) => {
            opcao.classList.toggle('oculta', pesquisa !== '' && !opcao.textContent.toLowerCase().includes(pesquisa));
        });
    });
</script>
</body>
</html>
