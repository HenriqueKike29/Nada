
<?php
include "../include/session.php";
verificar_tipo(3);
require '../include/db_connect.php';
require '../include/export_excel.php';
$conn->set_charset("utf8mb4");

if (($_GET['export'] ?? '') !== 'excel') {
    header('Location: pesquisa_praias.php');
    exit;
}


function limparFiltro($valor) {
    $valor = trim((string)$valor);
    return $valor === '' ? null : $valor;
}

function executarConsulta($conn, $sql, $params = [], $types = '') {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}


$praiasResult = $conn->query("SELECT Nome FROM Praias ORDER BY Nome");
$listaPraias = [];
if ($praiasResult) {
    while ($row = $praiasResult->fetch_assoc()) {
        $listaPraias[] = $row['Nome'];
    }
}

$curativoParams = [];
$curativoTypes = '';
$infantarioParams = [];
$infantarioTypes = '';
$salvamentoParams = [];
$salvamentoTypes = '';

$curativoWhere = [];
$infantarioWhere = [];
$salvamentoWhere = [];

if ($ano = limparFiltro($_GET['ano'] ?? null)) {
    $curativoWhere[] = "YEAR(DataCriacao) = ?";
    $curativoParams[] = (int)$ano;
    $curativoTypes .= "i";
    
    $infantarioWhere[] = "YEAR(DataCriacao) = ?";
    $infantarioParams[] = (int)$ano;
    $infantarioTypes .= "i";
    
    $salvamentoWhere[] = "YEAR(DataCriacao) = ?";
    $salvamentoParams[] = (int)$ano;
    $salvamentoTypes .= "i";
}

if ($mes = limparFiltro($_GET['mes'] ?? null)) {
    $curativoWhere[] = "MONTH(DataCriacao) = ?";
    $curativoParams[] = (int)$mes;
    $curativoTypes .= "i";
    
    $infantarioWhere[] = "MONTH(DataCriacao) = ?";
    $infantarioParams[] = (int)$mes;
    $infantarioTypes .= "i";
    
    $salvamentoWhere[] = "MONTH(DataCriacao) = ?";
    $salvamentoParams[] = (int)$mes;
    $salvamentoTypes .= "i";
}

if ($grupo = limparFiltro($_GET['idade_grupo'] ?? null)) {
    [$minIdade, $maxIdade] = idadeIntervaloFromGrupo($grupo);
    if ($minIdade !== null) {
        $curativoWhere[] = "Idade BETWEEN ? AND ?";
        $curativoParams[] = $minIdade;
        $curativoParams[] = $maxIdade;
        $curativoTypes .= "ii";
        
        $salvamentoWhere[] = "Idade BETWEEN ? AND ?";
        $salvamentoParams[] = $minIdade;
        $salvamentoParams[] = $maxIdade;
        $salvamentoTypes .= "ii";
    }
}

if ($genero = limparFiltro($_GET['genero'] ?? null)) {
    $curativoWhere[] = "Genero = ?";
    $curativoParams[] = $genero;
    $curativoTypes .= "s";
    
    $salvamentoWhere[] = "Genero = ?";
    $salvamentoParams[] = $genero;
    $salvamentoTypes .= "s";
}

$whereCurativos = $curativoWhere ? "WHERE " . implode(" AND ", $curativoWhere) : "";
$curativos = executarConsulta(
    $conn,
    "SELECT p.Nome AS Praia, COUNT(*) as total FROM tb_curativos JOIN praias p ON p.PraiaID = tb_curativos.PraiaID {$whereCurativos} GROUP BY p.PraiaID, p.Nome",
    $curativoParams,
    $curativoTypes
);

$whereInfantarios = $infantarioWhere ? "WHERE " . implode(" AND ", $infantarioWhere) : "";
$infantarios = executarConsulta(
    $conn,
    "SELECT p.Nome AS Praia, COUNT(*) as total FROM tb_infantarios JOIN praias p ON p.PraiaID = tb_infantarios.PraiaID {$whereInfantarios} GROUP BY p.PraiaID, p.Nome",
    $infantarioParams,
    $infantarioTypes
);

$whereSalvamentos = $salvamentoWhere ? "WHERE " . implode(" AND ", $salvamentoWhere) : "";
$salvamentos = executarConsulta(
    $conn,
    "SELECT p.Nome AS Praia, COUNT(*) as total FROM tb_salvamentos JOIN praias p ON p.PraiaID = tb_salvamentos.PraiaID {$whereSalvamentos} GROUP BY p.PraiaID, p.Nome",
    $salvamentoParams,
    $salvamentoTypes
);

// Organiza dados
$curativosData = [];
if ($curativos) {
    while ($row = $curativos->fetch_assoc()) {
        $curativosData[$row['Praia']] = $row['total'];
    }
}

$infantariosData = [];
if ($infantarios) {
    while ($row = $infantarios->fetch_assoc()) {
        $infantariosData[$row['Praia']] = $row['total'];
    }
}

$salvamentosData = [];
if ($salvamentos) {
    while ($row = $salvamentos->fetch_assoc()) {
        $salvamentosData[$row['Praia']] = $row['total'];
    }
}


$grupoLabel = [
    'crianca' => 'Criança (0-12)',
    'jovem' => 'Jovem (13-19)',
    'adulto' => 'Adulto (20-64)',
    'idoso' => 'Idoso (65+)'
];
$mesLabel = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];
$filtros = [
    'Ano' => $ano ?? 'Todos',
    'Mês' => $mesLabel[(int)($mes ?? 0)] ?? 'Todos',
    'Grupo etário' => $grupoLabel[$grupo ?? ''] ?? ($grupo ?? 'Todos'),
    'Género' => $genero ?? 'Todos'
];

$totalPraiasExportadas = 0;
foreach ($listaPraias as $praia) {
    $total = ($curativosData[$praia] ?? 0)
        + ($infantariosData[$praia] ?? 0)
        + ($salvamentosData[$praia] ?? 0);
    if ($total > 0) {
        $totalPraiasExportadas++;
    }
}

iniciarExportacaoExcel(
    'resumo_praias_' . date('Y-m-d_H-i-s') . '.csv',
    'Resumo de Ocorrências por Praia',
    $filtros,
    ['Praia', 'Curativos', 'Infantários', 'Salvamentos', 'Total'],
    $totalPraiasExportadas
);

$totalCurativosGeral = 0;
$totalInfantariosGeral = 0;
$totalSalvamentosGeral = 0;
$totalGeral = 0;

foreach ($listaPraias as $praia) {
    $curativos = $curativosData[$praia] ?? 0;
    $infantarios = $infantariosData[$praia] ?? 0;
    $salvamentos = $salvamentosData[$praia] ?? 0;
    $total = $curativos + $infantarios + $salvamentos;
    
    
    if ($total > 0) {
        linhaExportacaoExcel([
            $praia,
            $curativos,
            $infantarios,
            $salvamentos,
            $total
        ]);
        
        $totalCurativosGeral += $curativos;
        $totalInfantariosGeral += $infantarios;
        $totalSalvamentosGeral += $salvamentos;
        $totalGeral += $total;
    }
}


linhaExportacaoExcel([
    'TOTAL',
    $totalCurativosGeral,
    $totalInfantariosGeral,
    $totalSalvamentosGeral,
    $totalGeral
], 'total');

finalizarExportacaoExcel();
