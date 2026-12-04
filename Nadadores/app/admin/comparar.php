<?php
include "../include/session.php";
verificar_tipo([1, 3]);
require '../include/db_connect.php';
require '../include/ligacao_users.php';
require_once '../include/utilizadores_externos.php';

$ehGestor = (string)($_SESSION['role'] ?? '') === '1';

$tipos = [
    'todos' => 'Todos os registos',
    'curativos' => 'Curativos',
    'infantarios' => 'Infantários',
    'salvamentos' => 'Salvamentos'
];

$praias = [];
$nomesPraiasPorId = [];
$praiasResult = $conn->query("SELECT PraiaID, Nome FROM praias ORDER BY Nome");
if ($praiasResult) {
    while ($row = $praiasResult->fetch_assoc()) {
        $praiaId = (int)$row['PraiaID'];
        $nomePraia = trim((string)$row['Nome']);
        $praias[] = ['id' => $praiaId, 'nome' => $nomePraia];
        $nomesPraiasPorId[$praiaId] = $nomePraia;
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

$utilizadores = [];
foreach (carregarUtilizadoresExternos($bd_users) as $utilizador) {
    if ($utilizador['id'] > 0 && $utilizador['nome'] !== '') {
        $utilizadores[] = ['id' => $utilizador['id'], 'nome' => $utilizador['nome']];
    }
}
$utilizadoresMapeados = [];
foreach ($utilizadores as $utilizador) {
    $utilizadoresMapeados[(int)$utilizador['id']] = (string)$utilizador['nome'];
}

function filtroComparacao(string $prefixo): array {
    $tipoRecebido = $_GET[$prefixo . '_tipo'] ?? ['todos'];
    $tiposRecebidos = is_array($tipoRecebido) ? $tipoRecebido : [$tipoRecebido];
    $tiposValidos = array_values(array_unique(array_intersect(['todos', 'curativos', 'infantarios', 'salvamentos'], $tiposRecebidos)));
    $tiposIndividuais = ['curativos', 'infantarios', 'salvamentos'];
    $todosOsTiposSelecionados = count(array_intersect($tiposIndividuais, $tiposValidos)) === count($tiposIndividuais);
    $tiposSelecionados = in_array('todos', $tiposValidos, true) || !$tiposValidos || $todosOsTiposSelecionados
        ? ['todos']
        : $tiposValidos;
    $ano = preg_match('/^\d{4}$/', (string)($_GET[$prefixo . '_ano'] ?? '')) ? (int)$_GET[$prefixo . '_ano'] : '';
    $dataInicioRecebida = (string)($_GET[$prefixo . '_data_inicio'] ?? '');
    $dataFimRecebida = (string)($_GET[$prefixo . '_data_fim'] ?? '');
    $dataInicio = '';
    $dataFim = '';

    if ($ano !== '' && preg_match('/^(\d{2})\/(\d{2})$/', $dataInicioRecebida, $partesDataInicio)) {
        [$diaInicio, $mesInicio] = [(int)$partesDataInicio[1], (int)$partesDataInicio[2]];
        if (checkdate($mesInicio, $diaInicio, $ano)) {
            $dataInicio = sprintf('%04d-%02d-%02d', $ano, $mesInicio, $diaInicio);
        }
    }
    if ($ano !== '' && preg_match('/^(\d{2})\/(\d{2})$/', $dataFimRecebida, $partesDataFim)) {
        [$diaFim, $mesFim] = [(int)$partesDataFim[1], (int)$partesDataFim[2]];
        if (checkdate($mesFim, $diaFim, $ano)) {
            $dataFim = sprintf('%04d-%02d-%02d', $ano, $mesFim, $diaFim);
        }
    }
    if ($dataInicio !== '' && $dataFim !== '' && strtotime($dataFim) < strtotime($dataInicio)) {
        $dataFim = '';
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
        static fn($praia): int => is_string($praia) && ctype_digit($praia) ? (int)$praia : 0,
        $praiasSelecionadas
    ), static fn(int $praia): bool => $praia > 0));
    $utilizadorRecebido = (string)($_GET[$prefixo . '_utilizador'] ?? '');
    $utilizadorValido = $utilizadorRecebido !== '' && ctype_digit($utilizadorRecebido)
        ? (int)$utilizadorRecebido
        : '';

    return [
        'tipo' => $tiposSelecionados,
        'praia' => $praiasSelecionadas,
        'utilizador' => $utilizadorValido,
        'material' => $materiais,
        'material_operador' => $operadorQuantidade,
        'material_quantidade' => $quantidadeMaterial,
        'frequencia' => in_array($_GET[$prefixo . '_frequencia'] ?? '', ['', 'Diariamente', 'A cada 2 dias', 'A cada 3 dias', 'A cada 5 dias', 'semanal', 'A cada 2 semanas', 'Mensalmente'], true) ? (string)($_GET[$prefixo . '_frequencia'] ?? '') : '',
        'periodo' => in_array($_GET[$prefixo . '_periodo'] ?? '', ['', 'Manhã', 'Tarde', 'Final da tarde', 'Dia inteiro'], true) ? (string)($_GET[$prefixo . '_periodo'] ?? '') : '',
        'hora_periodo' => in_array($_GET[$prefixo . '_hora_periodo'] ?? '', ['', 'manha', 'tarde', 'final_tarde'], true) ? (string)($_GET[$prefixo . '_hora_periodo'] ?? '') : '',
        'genero' => in_array($_GET[$prefixo . '_genero'] ?? '', ['', 'M', 'F', 'O'], true) ? (string)($_GET[$prefixo . '_genero'] ?? '') : '',
        'idade' => in_array($_GET[$prefixo . '_idade'] ?? '', ['', 'crianca', 'jovem', 'adulto', 'idoso'], true) ? (string)($_GET[$prefixo . '_idade'] ?? '') : '',
        'ano' => $ano,
        'data_inicio' => $dataInicio,
        'data_fim' => $dataFim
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

function condicoesFiltroComparacao(string $tabela, array $filtro): array {
    $where = [];
    $params = [];
    $types = '';

    if ($filtro['praia']) {
        $placeholdersPraias = implode(',', array_fill(0, count($filtro['praia']), '?'));
        $where[] = "PraiaID IN ({$placeholdersPraias})";
        foreach ($filtro['praia'] as $praia) {
            $params[] = $praia;
            $types .= 'i';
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
    if ($filtro['utilizador'] !== '') {
        $where[] = $tabela . '.UtilizadorID = ?';
        $params[] = $filtro['utilizador'];
        $types .= 'i';
    }
    if ($filtro['ano'] !== '') {
        $where[] = 'YEAR(DataCriacao) = ?';
        $params[] = $filtro['ano'];
        $types .= 'i';
    }
    if ($filtro['data_inicio'] !== '') {
        $where[] = 'DataCriacao >= ?';
        $params[] = $filtro['data_inicio'] . ' 00:00:00';
        $types .= 's';
    }
    if ($filtro['data_fim'] !== '') {
        $where[] = 'DataCriacao <= ?';
        $params[] = $filtro['data_fim'] . ' 23:59:59';
        $types .= 's';
    }

    return [$where, $params, $types];
}

function contarTipo(mysqli $conn, string $tabela, array $filtro): array {
    [$where, $params, $types] = condicoesFiltroComparacao($tabela, $filtro);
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

function assinaturaRegistosComparacao(mysqli $conn, array $filtro): string {
    $tabelas = [
        'curativos' => ['tb_curativos', 'tb_curativosID'],
        'infantarios' => ['tb_infantarios', 'InfatarioID'],
        'salvamentos' => ['tb_salvamentos', 'SalvamentoID']
    ];
    $registos = [];

    foreach ($tabelas as $tipo => [$tabela, $colunaId]) {
        if (!in_array('todos', $filtro['tipo'], true) && !in_array($tipo, $filtro['tipo'], true)) {
            continue;
        }

        [$where, $params, $types] = condicoesFiltroComparacao($tabela, $filtro);
        $sql = "SELECT {$colunaId} FROM {$tabela}" . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Não foi possível verificar os registos das opções de comparação.');
        }
        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível verificar os registos das opções de comparação.');
        }

        $resultado = $stmt->get_result();
        while ($linha = $resultado->fetch_row()) {
            $registos[] = $tipo . ':' . (int)$linha[0];
        }
        $stmt->close();
    }

    sort($registos, SORT_STRING);
    return hash('sha256', json_encode($registos, JSON_THROW_ON_ERROR));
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
        $where[] = "{$tabela}.PraiaID IN ({$placeholdersPraias})";
        foreach ($filtro['praia'] as $praia) {
            $params[] = $praia;
            $types .= 'i';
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
    if ($filtro['utilizador'] !== '') {
        $where[] = $tabela . '.UtilizadorID = ?';
        $params[] = $filtro['utilizador'];
        $types .= 'i';
    }
    if ($filtro['ano'] !== '') {
        $where[] = 'YEAR(DataCriacao) = ?';
        $params[] = $filtro['ano'];
        $types .= 'i';
    }
    if ($filtro['data_inicio'] !== '') {
        $where[] = 'DataCriacao >= ?';
        $params[] = $filtro['data_inicio'] . ' 00:00:00';
        $types .= 's';
    }
    if ($filtro['data_fim'] !== '') {
        $where[] = 'DataCriacao <= ?';
        $params[] = $filtro['data_fim'] . ' 23:59:59';
        $types .= 's';
    }

    $sql = "SELECT p.Nome AS Praia, COUNT(*) AS total FROM {$tabela} JOIN praias p ON p.PraiaID = {$tabela}.PraiaID" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' GROUP BY p.PraiaID, p.Nome ORDER BY p.Nome';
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

$quantidadeOpcoes = (int)($_GET['opcoes'] ?? 1);
$quantidadeOpcoes = max(2, min(8, $quantidadeOpcoes));
$comparacaoSolicitada = ($_GET['comparar'] ?? '') === '1';
$exportacaoSolicitada = in_array($_GET['export'] ?? '', ['csv', 'excel'], true);
$validarComparacao = $comparacaoSolicitada || $exportacaoSolicitada;
$prefixos = [];
$filtrosComparacao = [];
$resumosComparacao = [];
$assinaturasRegistos = [];
for ($indice = 0; $indice < $quantidadeOpcoes; $indice++) {
    $prefixo = chr(97 + $indice);
    $prefixos[] = $prefixo;
    $filtrosComparacao[$prefixo] = filtroComparacao($prefixo);
    $resumosComparacao[$prefixo] = resumoComparacao($conn, $filtrosComparacao[$prefixo]);
    if ($validarComparacao) {
        $assinaturasRegistos[$prefixo] = assinaturaRegistosComparacao($conn, $filtrosComparacao[$prefixo]);
    }
}
$opcoesComRegistosIguais = [];
if ($validarComparacao) {
    for ($indice = 0; $indice < count($prefixos); $indice++) {
        for ($indiceSeguinte = $indice + 1; $indiceSeguinte < count($prefixos); $indiceSeguinte++) {
            $prefixo = $prefixos[$indice];
            $prefixoSeguinte = $prefixos[$indiceSeguinte];
            if ($assinaturasRegistos[$prefixo] === $assinaturasRegistos[$prefixoSeguinte]) {
                $opcoesComRegistosIguais[] = strtoupper($prefixo) . ' e ' . strtoupper($prefixoSeguinte);
            }
        }
    }
}
$totaisComparacao = array_column($resumosComparacao, 'total');
$diferenca = max($totaisComparacao) - min($totaisComparacao);

if ($exportacaoSolicitada) {
    if ($opcoesComRegistosIguais) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Exportação cancelada: ' . implode(', ', $opcoesComRegistosIguais) . ' contêm os mesmos registos.');
    }
    require '../include/export_excel.php';
    $filtrosExportacao = [];
    $resumosExportacao = [];
    $praiasExportacao = [];
    $periodosHorario = [
        'manha' => 'Manhã (06:00-12:00)',
        'tarde' => 'Tarde (12:00-18:00)',
        'final_tarde' => 'Final da tarde (18:00-21:00)'
    ];
    $gruposEtarios = [
        'crianca' => 'Criança (0-12)',
        'jovem' => 'Jovem (13-19)',
        'adulto' => 'Adulto (20-64)',
        'idoso' => 'Idoso (65+)'
    ];
    foreach ($prefixos as $prefixo) {
        $filtro = $filtrosComparacao[$prefixo];
        $nomesPraiasSelecionadas = array_map(
            static fn(int $praiaId): string => $nomesPraiasPorId[$praiaId] ?? (string)$praiaId,
            $filtro['praia']
        );
        $dataInicio = $filtro['data_inicio'] !== '' ? date('d/m/Y', strtotime($filtro['data_inicio'])) : 'Todas';
        $dataFim = $filtro['data_fim'] !== '' ? date('d/m/Y', strtotime($filtro['data_fim'])) : 'Todas';
        $filtrosExportacao[$prefixo] = [
            'Tipo' => rotuloTipos($filtro['tipo'], $tipos),
            'Praia' => $nomesPraiasSelecionadas ? implode(', ', $nomesPraiasSelecionadas) : 'Todas',
            'Utilizador' => $filtro['utilizador'] !== '' ? ($utilizadoresMapeados[$filtro['utilizador']] ?? 'Utilizador selecionado') : 'Todos',
            'Material' => $filtro['material'] ? implode(', ', $filtro['material']) : 'Todos',
            'Quantidade de material' => $filtro['material_quantidade'] !== ''
                ? $filtro['material_operador'] . ' ' . $filtro['material_quantidade']
                : 'Todas',
            'Frequência dos infantários' => $filtro['frequencia'] ?: 'Todas',
            'Período dos infantários' => $filtro['periodo'] ?: 'Todos',
            'Período horário' => $periodosHorario[$filtro['hora_periodo']] ?? 'Todos',
            'Género' => ['M' => 'Masculino', 'F' => 'Feminino'][$filtro['genero']] ?? 'Todos',
            'Grupo etário' => $gruposEtarios[$filtro['idade']] ?? 'Todos',
            'Ano' => $filtro['ano'] !== '' ? (string)$filtro['ano'] : 'Todos',
            'Data inicial' => $dataInicio,
            'Data final' => $dataFim
        ];
        $resumosExportacao[$prefixo] = $resumosComparacao[$prefixo];
        $praiasExportacao[$prefixo] = [];

        foreach (['curativos' => 'tb_curativos', 'infantarios' => 'tb_infantarios', 'salvamentos' => 'tb_salvamentos'] as $tipo => $tabela) {
            $tipoSelecionado = in_array('todos', $filtro['tipo'], true) || in_array($tipo, $filtro['tipo'], true);
            if (!$tipoSelecionado) {
                continue;
            }
            $contagemPraias = contarPorPraiaComparacao($conn, $filtro, $tabela);
            foreach ($contagemPraias as $praia => $total) {
                if (!isset($praiasExportacao[$prefixo][$praia])) {
                    $praiasExportacao[$prefixo][$praia] = ['curativos' => 0, 'infantarios' => 0, 'salvamentos' => 0];
                }
                $praiasExportacao[$prefixo][$praia][$tipo] = $total;
            }
        }
    }
    exportarComparacaoExcel($resumosExportacao, $praiasExportacao, $filtrosExportacao);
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
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261203-1">
    <?php else: ?>
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261203-1">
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
        <a class="sidebar-link" href="../gestores/painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="sidebar-link active" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="sidebar-link" href="../gestores/perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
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
        <a class="admin-sidebar-link" href="lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link" href="lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="admin-sidebar-link active" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="admin-sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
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
            <div class="comparacao-header-actions"><button type="button" class="comparacao-add" title="Adicionar opção" aria-label="Adicionar opção">+</button><span class="comparacao-add-label">Adicionar opção</span><a class="btn-filtro btn-filtro-limpar" href="comparar.php"><i class="fa-solid fa-rotate-left"></i>&nbsp; Limpar</a><?php if (!$comparacaoSolicitada || $opcoesComRegistosIguais): ?><button class="btn-admin btn-admin-export" type="button" disabled title="<?= $opcoesComRegistosIguais ? 'As opções selecionadas têm os mesmos registos' : 'Compare as opções antes de exportar' ?>"><i class="fa-solid fa-download"></i>&nbsp; Exportar</button><?php else: ?><a class="btn-admin btn-admin-export" href="comparar.php?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['comparar' => '1', 'export' => 'excel'])), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-download"></i>&nbsp; Exportar</a><?php endif; ?></div>
        </section>

        <form class="comparacao-filtros" id="comparacao-form" method="get">
            <input type="hidden" name="opcoes" id="comparacao-opcoes" value="<?= $quantidadeOpcoes ?>">
            <?php if ($comparacaoSolicitada && $opcoesComRegistosIguais): ?>
                <div class="alerta-aviso comparacao-aviso-registos-iguais" role="alert">
                    Não é possível comparar ou exportar opções com os mesmos registos. Opções iguais: <?= htmlspecialchars(implode(', ', $opcoesComRegistosIguais), ENT_QUOTES, 'UTF-8') ?>. Ajuste os filtros e tente novamente.
                </div>
            <?php endif; ?>
            <?php foreach ($prefixos as $indice => $prefixo): $filtroAtual = $filtrosComparacao[$prefixo]; $titulo = 'Opção ' . strtoupper($prefixo); ?>
            <section class="comparacao-filtro-card comparacao-filtro-<?= $prefixo ?><?= $indice < 2 ? ' is-expanded' : '' ?>" data-prefixo="<?= $prefixo ?>">
                <div class="comparacao-filtro-title">
                    <button type="button" class="comparacao-filtro-toggle" aria-expanded="<?= $indice < 2 ? 'true' : 'false' ?>" aria-controls="<?= $prefixo ?>_filtros" aria-label="Abrir ou fechar filtros da opção <?= strtoupper($prefixo) ?>">
                        <span><?= $indice + 1 ?></span><h2><?= $titulo ?></h2><i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </button>
                    <?php if ($indice > 1): ?><button type="button" class="comparacao-remove" title="Remover opção" aria-label="Remover opção">&times;</button><?php endif; ?>
                </div>
                <div class="comparacao-filtro-conteudo" id="<?= $prefixo ?>_filtros">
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
                                <?php foreach ($praias as $praia): ?><label class="comparacao-praia-opcao"><input type="checkbox" name="<?= $prefixo ?>_praia[]" value="<?= (int)$praia['id'] ?>" <?= in_array((int)$praia['id'], $filtroAtual['praia'], true) ? 'checked' : '' ?>><span><?= htmlspecialchars($praia['nome']) ?></span></label><?php endforeach; ?>
                            </span>
                        </div>
                    </details>
                </div>
                <div class="comparacao-filtro-campo">
                    <span class="comparacao-filtro-campo-titulo">Utilizador</span>
                    <details class="comparacao-utilizadores-menu">
                        <summary class="comparacao-utilizadores-resumo">Todos os utilizadores</summary>
                        <div class="comparacao-utilizadores-painel">
                            <input type="search" class="comparacao-utilizadores-pesquisa" placeholder="Procurar utilizador..." aria-label="Procurar utilizador">
                            <label class="comparacao-utilizador-opcao"><input type="radio" name="<?= $prefixo ?>_utilizador" value="" <?= $filtroAtual['utilizador'] === '' ? 'checked' : '' ?>><span>Todos os utilizadores</span></label>
                            <span class="comparacao-utilizadores">
                                <?php foreach ($utilizadores as $utilizador): ?>
                                    <label class="comparacao-utilizador-opcao"><input type="radio" name="<?= $prefixo ?>_utilizador" value="<?= $utilizador['id'] ?>" <?= $filtroAtual['utilizador'] !== '' && $filtroAtual['utilizador'] === $utilizador['id'] ? 'checked' : '' ?>><span><?= htmlspecialchars($utilizador['nome'], ENT_QUOTES, 'UTF-8') ?></span></label>
                                <?php endforeach; ?>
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
                        <select name="<?= $prefixo ?>_genero"><option value="">Todos</option><option value="M" <?= $filtroAtual['genero'] === 'M' ? 'selected' : '' ?>>Masculino</option><option value="F" <?= $filtroAtual['genero'] === 'F' ? 'selected' : '' ?>>Feminino</option><option value="O" <?= $filtroAtual['genero'] === 'O' ? 'selected' : '' ?>>Outro</option></select>
                    </label>
                    <label>Idade
                        <select name="<?= $prefixo ?>_idade"><option value="">Todas</option><option value="crianca" <?= $filtroAtual['idade'] === 'crianca' ? 'selected' : '' ?>>Criança (0-12)</option><option value="jovem" <?= $filtroAtual['idade'] === 'jovem' ? 'selected' : '' ?>>Jovem (13-19)</option><option value="adulto" <?= $filtroAtual['idade'] === 'adulto' ? 'selected' : '' ?>>Adulto (20-64)</option><option value="idoso" <?= $filtroAtual['idade'] === 'idoso' ? 'selected' : '' ?>>Idoso (65+)</option></select>
                    </label>
                </div>
                <div class="comparacao-filtro-row">
                    <label>Ano
                        <select name="<?= $prefixo ?>_ano"><option value="">Todos</option><?php foreach ($anos as $ano): ?><option value="<?= $ano ?>" <?= (string)$filtroAtual['ano'] === (string)$ano ? 'selected' : '' ?>><?= $ano ?></option><?php endforeach; ?></select>
                    </label>
                </div>
                <div class="comparacao-datas-row" hidden>
                    <div class="comparacao-datas-header">
                        <span class="comparacao-datas-icone"><i class="fa-solid fa-calendar-day"></i></span>
                        <div>
                            <span class="comparacao-datas-titulo">Intervalo de datas</span>
                            <small id="<?= $prefixo ?>_data_ajuda">Selecione datas dentro do ano escolhido.</small>
                        </div>
                    </div>
                    <div class="comparacao-filtro-row">
                        <label>
                            <span>Data inicial</span>
                            <input type="text" name="<?= $prefixo ?>_data_inicio" value="<?= htmlspecialchars($filtroAtual['data_inicio'] ? date('d/m', strtotime($filtroAtual['data_inicio'])) : '', ENT_QUOTES, 'UTF-8') ?>" placeholder="DD/MM" inputmode="numeric" maxlength="5" pattern="\d{2}/\d{2}" aria-describedby="<?= $prefixo ?>_data_ajuda">
                        </label>
                        <label>
                            <span>Data final</span>
                            <input type="text" name="<?= $prefixo ?>_data_fim" value="<?= htmlspecialchars($filtroAtual['data_fim'] ? date('d/m', strtotime($filtroAtual['data_fim'])) : '', ENT_QUOTES, 'UTF-8') ?>" placeholder="DD/MM" inputmode="numeric" maxlength="5" pattern="\d{2}/\d{2}" aria-describedby="<?= $prefixo ?>_data_ajuda">
                        </label>
                    </div>
                </div>
                </div>
            </section>
            <?php endforeach; ?>
            <button class="btn-admin comparacao-submit" type="submit" name="comparar" value="1"><i class="fa-solid fa-scale-balanced"></i>&nbsp; Comparar</button>
        </form>

        <?php if (!$comparacaoSolicitada): ?>
            <div class="comparacao-instrucoes" role="status">
                <span class="comparacao-instrucoes-icone" aria-hidden="true"><i class="fa-solid fa-sliders"></i></span>
                <div>
                    <strong>Prepare a sua comparação</strong>
                    <p>Configure os filtros de cada opção e clique em «Comparar» para ver os resultados lado a lado.</p>
                </div>
            </div>
        <?php elseif (!$opcoesComRegistosIguais): ?>
            <section class="comparacao-resultado">
                <div class="comparacao-resumo-head"><div><p class="admin-kicker">resultado</p><h2>Visão lado a lado</h2></div><strong class="comparacao-diferenca <?= $diferenca > 0 ? 'positivo' : 'negativo' ?>">Diferença máxima: <?= $diferenca ?> ocorrências</strong></div>
                <div class="comparacao-colunas">
                    <?php foreach ($prefixos as $prefixo): $resumo = $resumosComparacao[$prefixo]; ?><article class="comparacao-coluna comparacao-coluna-<?= $prefixo ?>"><h3>Opção <?= strtoupper($prefixo) ?></h3><div class="comparacao-total"><?= $resumo['total'] ?><small> ocorrências</small></div><div class="comparacao-linhas"><div><span><i class="fa-solid fa-kit-medical"></i> Curativos</span><strong><?= $resumo['curativos'] ?></strong></div><div><span><i class="fa-solid fa-boxes-stacked"></i> Material utilizado</span><strong><?= $resumo['materiais_total'] ?> <small>unidades</small></strong></div><div><span><i class="fa-solid fa-children"></i> Infantários</span><strong><?= $resumo['infantarios'] ?></strong></div><div><span><i class="fa-solid fa-life-ring"></i> Salvamentos</span><strong><?= $resumo['salvamentos'] ?></strong></div></div></article><?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>
</div>
<script>
    const comparacaoForm = document.getElementById('comparacao-form');
    const contadorOpcoes = document.getElementById('comparacao-opcoes');
    const letrasOpcoes = 'abcdefgh';
    let tentativaEnvio = false;

    comparacaoForm.addEventListener('toggle', (event) => {
        const menuAberto = event.target;
        if (!(menuAberto instanceof HTMLDetailsElement) || !menuAberto.open) return;

        const cartao = menuAberto.closest('.comparacao-filtro-card');
        if (!cartao) return;

        cartao.querySelectorAll('.comparacao-praias-menu[open], .comparacao-utilizadores-menu[open], .comparacao-materiais-menu[open]').forEach((menu) => {
            if (menu !== menuAberto) menu.open = false;
        });
    }, true);

    function atualizarControlosExpansao() {
        comparacaoForm.querySelectorAll('.comparacao-filtro-card').forEach((cartao) => {
            const toggle = cartao.querySelector('.comparacao-filtro-toggle');
            toggle.disabled = false;
            toggle.setAttribute('aria-expanded', cartao.classList.contains('is-expanded') ? 'true' : 'false');
        });
    }

    function atualizarOpcoes() {
        const cartoes = [...comparacaoForm.querySelectorAll('.comparacao-filtro-card')];
        contadorOpcoes.value = cartoes.length;
        cartoes.forEach((cartao, indice) => {
            const prefixo = letrasOpcoes[indice];
            cartao.dataset.prefixo = prefixo;
            cartao.classList.remove(...[...cartao.classList].filter((classe) => /^comparacao-filtro-[a-h]$/.test(classe)));
            cartao.classList.add(`comparacao-filtro-${prefixo}`);
            cartao.querySelector('.comparacao-filtro-title span').textContent = indice + 1;
            cartao.querySelector('.comparacao-filtro-title h2').textContent = `Opção ${prefixo.toUpperCase()}`;
            atualizarNomesCampos(cartao, prefixo);
            const painelFiltros = cartao.querySelector('.comparacao-filtro-conteudo');
            painelFiltros.id = `${prefixo}_filtros`;
            const toggle = cartao.querySelector('.comparacao-filtro-toggle');
            toggle.setAttribute('aria-controls', painelFiltros.id);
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
            atualizarResumoUtilizadores(cartao);
            atualizarResumoMateriais(cartao);
            validarDatas(cartao);
            toggle.setAttribute('aria-label', `Abrir ou fechar filtros da opção ${prefixo.toUpperCase()}`);
        });
        document.querySelector('.comparacao-add').disabled = cartoes.length >= 8;
        atualizarControlosExpansao();
    }

    function atualizarNomesCampos(cartao, prefixo) {
        cartao.querySelectorAll('select').forEach((campoInput) => {
            campoInput.name = `${prefixo}_${campoInput.name.replace(/^[a-z]_/, '')}`;
        });
        cartao.querySelectorAll('input[name$="_utilizador"]').forEach((campoInput) => {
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
        } else if (individuais.length > 0 && individuais.every((tipo) => tipo.checked)) {
            todos.checked = true;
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
        const frequenciaDisponivel = todosSelecionado || infantariosSelecionado;
        const apenasInfantarios = infantariosSelecionado && !todosSelecionado && !curativosSelecionado && !tipos.some((tipo) => tipo.value === 'salvamentos' && tipo.checked);

        materiais.forEach((material) => {
            material.disabled = !todosSelecionado && !curativosSelecionado;
            if (material.disabled) material.checked = false;
        });
        operadorQuantidade.disabled = (!todosSelecionado && !curativosSelecionado) || !quantidadePermitida;
        quantidadeMaterial.disabled = operadorQuantidade.disabled || operadorQuantidade.value === '';
        frequencia.disabled = !frequenciaDisponivel;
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

    function atualizarResumoUtilizadores(cartao) {
        const selecionado = cartao.querySelector('input[name$="_utilizador"]:checked');
        const resumo = cartao.querySelector('.comparacao-utilizadores-resumo');
        resumo.textContent = selecionado?.value
            ? selecionado.nextElementSibling.textContent
            : 'Todos os utilizadores';
    }

    function validarDatas(cartao) {
        const ano = cartao.querySelector('select[name$="_ano"]');
        const intervalo = cartao.querySelector('.comparacao-datas-row');
        const dataInicio = cartao.querySelector('input[name$="_data_inicio"]');
        const dataFim = cartao.querySelector('input[name$="_data_fim"]');
        const converterData = (valor, anoSelecionado) => {
            const partes = /^(\d{2})\/(\d{2})$/.exec(valor);
            if (!partes) return '';
            const [dia, mes] = partes.slice(1).map(Number);
            const anoNumero = Number(anoSelecionado);
            const anoBissexto = anoNumero % 4 === 0 && (anoNumero % 100 !== 0 || anoNumero % 400 === 0);
            const diasPorMes = [31, anoBissexto ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
            if (mes < 1 || mes > 12 || dia < 1 || dia > diasPorMes[mes - 1]) return '';
            return `${anoNumero}-${partes[2]}-${partes[1]}`;
        };

        const anoSelecionado = ano.value !== '';
        intervalo.hidden = !anoSelecionado;
        let datasValidas = true;
        [dataInicio, dataFim].forEach((campo) => {
            const valido = !campo.value || (anoSelecionado && converterData(campo.value, ano.value) !== '');
            campo.disabled = !anoSelecionado;
            campo.setCustomValidity(valido ? '' : 'Escolha uma data válida no formato DD/MM para o ano selecionado.');
            datasValidas = datasValidas && valido;
        });
        if (datasValidas && anoSelecionado && dataInicio.value && dataFim.value) {
            const inicio = converterData(dataInicio.value, ano.value);
            const fim = converterData(dataFim.value, ano.value);
            dataFim.setCustomValidity(fim >= inicio ? '' : 'A data final deve ser igual ou posterior à inicial.');
        }
    }

    document.querySelectorAll('.comparacao-filtro-card').forEach((cartao) => {
        atualizarTipos(cartao);
        atualizarFiltrosEspecificos(cartao);
        atualizarResumoPraias(cartao);
        atualizarResumoUtilizadores(cartao);
        atualizarResumoMateriais(cartao);
        validarDatas(cartao);
    });

    document.addEventListener('click', (event) => {
        const alternar = event.target.closest('.comparacao-filtro-toggle');
        const adicionar = event.target.closest('.comparacao-add');
        const remover = event.target.closest('.comparacao-remove');
        const limpar = event.target.closest('.btn-filtro-limpar');
        if (alternar) {
            const cartao = alternar.closest('.comparacao-filtro-card');
            const aberto = cartao.classList.toggle('is-expanded');
            alternar.setAttribute('aria-expanded', aberto ? 'true' : 'false');
        }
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
            atualizarNomesCampos(novo, letrasOpcoes[cartoes.length]);
            novo.querySelectorAll('select').forEach((select) => { select.selectedIndex = 0; });
            novo.querySelectorAll('input[name$="_tipo[]"]').forEach((checkbox, index) => { checkbox.checked = index === 0; });
            novo.querySelectorAll('input[name$="_material[]"], input[name$="_praia[]"]').forEach((checkbox) => { checkbox.checked = false; });
            novo.querySelectorAll('input[name$="_utilizador"]').forEach((radio, index) => { radio.checked = index === 0; });
            novo.querySelectorAll('.comparacao-praia-opcao.oculta, .comparacao-material-opcao.oculta').forEach((opcao) => { opcao.classList.remove('oculta'); });
            novo.querySelectorAll('.comparacao-praias-pesquisa').forEach((pesquisa) => { pesquisa.value = ''; });
            novo.querySelectorAll('.comparacao-praias-menu').forEach((menu) => { menu.open = false; });
            novo.querySelectorAll('.comparacao-utilizador-opcao.oculta').forEach((opcao) => { opcao.classList.remove('oculta'); });
            novo.querySelectorAll('.comparacao-utilizadores-pesquisa').forEach((pesquisa) => { pesquisa.value = ''; });
            novo.querySelectorAll('.comparacao-utilizadores-menu').forEach((menu) => { menu.open = false; });
            novo.querySelectorAll('.comparacao-materiais-pesquisa').forEach((pesquisa) => { pesquisa.value = ''; });
            novo.querySelectorAll('.comparacao-materiais-menu').forEach((menu) => { menu.open = false; });
            novo.classList.remove('is-expanded');
            novo.querySelector('.comparacao-filtro-toggle').setAttribute('aria-expanded', 'false');
            novo.querySelector('.comparacao-remove')?.remove();
            comparacaoForm.insertBefore(novo, document.querySelector('.comparacao-submit'));
            atualizarOpcoes();
        }
        if (remover) {
            const cartoes = comparacaoForm.querySelectorAll('.comparacao-filtro-card');
            if (cartoes.length <= 2) return;
            remover.closest('.comparacao-filtro-card').remove();
            atualizarOpcoes();
            const parametros = new URLSearchParams(new FormData(comparacaoForm));
            parametros.delete('comparar');
            parametros.delete('export');
            window.location.href = `comparar.php?${parametros.toString()}`;
        }
    });

    document.addEventListener('change', (event) => {
        if (event.target.matches('select[name$="_ano"]')) {
            validarDatas(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('select[name$="_material_operador"]')) {
            atualizarFiltrosEspecificos(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('input[name$="_material[]"]')) {
            atualizarFiltrosEspecificos(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('input[name$="_praia[]"]')) {
            atualizarResumoPraias(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('input[name$="_utilizador"]')) {
            atualizarResumoUtilizadores(event.target.closest('.comparacao-filtro-card'));
            event.target.closest('.comparacao-utilizadores-menu').open = false;
        }
        if (event.target.matches('input[name$="_material[]"]')) {
            atualizarResumoMateriais(event.target.closest('.comparacao-filtro-card'));
        }
        if (event.target.matches('input[name$="_data_inicio"], input[name$="_data_fim"]')) {
            validarDatas(event.target.closest('.comparacao-filtro-card'));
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
        if (event.target.matches('input[name$="_data_inicio"], input[name$="_data_fim"]')) {
            const numeros = event.target.value.replace(/\D/g, '').slice(0, 4);
            event.target.value = numeros.length > 2 ? `${numeros.slice(0, 2)}/${numeros.slice(2)}` : numeros;
            validarDatas(event.target.closest('.comparacao-filtro-card'));
        }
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
        const datasInvalidas = [...comparacaoForm.querySelectorAll('.comparacao-filtro-card')].some((cartao) => {
            const ano = cartao.querySelector('select[name$="_ano"]');
            const dataInicio = cartao.querySelector('input[name$="_data_inicio"]');
            const dataFim = cartao.querySelector('input[name$="_data_fim"]');
            return ano && ano.value !== '' && (
                (dataInicio && !dataInicio.validity.valid) ||
                (dataFim && !dataFim.validity.valid)
            );
        });
        if (quantidadeIncompleta || datasInvalidas) {
            event.preventDefault();
            atualizarValidadeQuantidades();
            return;
        }
        comparacaoForm.querySelectorAll('.comparacao-filtro-card').forEach((cartao, indice) => {
            atualizarNomesCampos(cartao, letrasOpcoes[indice]);
        });
    });

    atualizarControlosExpansao();
    window.addEventListener('resize', atualizarControlosExpansao);

    document.addEventListener('input', (event) => {
        if (event.target.matches('.comparacao-praias-pesquisa')) {
            const pesquisa = event.target.value.trim().toLowerCase();
            const painel = event.target.closest('.comparacao-praias-painel');
            painel.querySelectorAll('.comparacao-praia-opcao').forEach((opcao) => {
                opcao.classList.toggle('oculta', pesquisa !== '' && !opcao.textContent.toLowerCase().includes(pesquisa));
            });
            return;
        }
        if (event.target.matches('.comparacao-utilizadores-pesquisa')) {
            const pesquisa = event.target.value.trim().toLowerCase();
            const lista = event.target.closest('.comparacao-utilizadores-painel').querySelector('.comparacao-utilizadores');
            lista.querySelectorAll('.comparacao-utilizador-opcao').forEach((opcao) => {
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
