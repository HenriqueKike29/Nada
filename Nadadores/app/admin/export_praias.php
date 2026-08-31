
<?php
include "../include/session.php";
verificar_tipo(3);
require '../include/db_connect.php';
$conn->set_charset("utf8mb4");

if (($_GET['export'] ?? '') !== 'excel') {
    header('Location: pesquisa_praias.php');
    exit;
}


function limparFiltro($valor) {
    $valor = trim((string)$valor);
    return $valor === '' ? null : $valor;
}

function idadeIntervaloFromGrupo($grupo) {
    switch ($grupo) {
        case 'crianca':
            return [0, 12];
        case 'jovem':
            return [13, 24];
        case 'adulto':
            return [25, 64];
        case 'idoso':
            return [65, 123];
        default:
            return [null, null];
    }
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

$whereCurativos = $curativoWhere ? "WHERE " . implode(" AND ", $curativoWhere) : "";
$curativos = executarConsulta(
    $conn,
    "SELECT Praia, COUNT(*) as total FROM tb_curativos {$whereCurativos} GROUP BY Praia",
    $curativoParams,
    $curativoTypes
);

$whereInfantarios = $infantarioWhere ? "WHERE " . implode(" AND ", $infantarioWhere) : "";
$infantarios = executarConsulta(
    $conn,
    "SELECT Praia, COUNT(*) as total FROM tb_infantarios {$whereInfantarios} GROUP BY Praia",
    $infantarioParams,
    $infantarioTypes
);

$whereSalvamentos = $salvamentoWhere ? "WHERE " . implode(" AND ", $salvamentoWhere) : "";
$salvamentos = executarConsulta(
    $conn,
    "SELECT Praia, COUNT(*) as total FROM tb_salvamentos {$whereSalvamentos} GROUP BY Praia",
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


function toISO88591($text) {
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
}

header('Content-Type: text/csv; charset=ISO-8859-1');
header(
    'Content-Disposition: attachment; filename="resumo_praias_' .
    date('Y-m-d_H-i-s') .
    '.csv"'
);
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

fputcsv($output, [
    toISO88591('Praia'),
    toISO88591('Curativos'),
    toISO88591('Infantários'),
    toISO88591('Salvamentos'),
    toISO88591('Total')
], ';');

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
        fputcsv($output, [
            toISO88591($praia),
            $curativos,
            $infantarios,
            $salvamentos,
            $total
        ], ';');
        
        $totalCurativosGeral += $curativos;
        $totalInfantariosGeral += $infantarios;
        $totalSalvamentosGeral += $salvamentos;
        $totalGeral += $total;
    }
}


fputcsv($output, [
    toISO88591('TOTAL'),
    $totalCurativosGeral,
    $totalInfantariosGeral,
    $totalSalvamentosGeral,
    $totalGeral
], ';');

fclose($output);
exit;
