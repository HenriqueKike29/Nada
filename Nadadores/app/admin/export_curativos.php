<?php
include "../include/session.php";
verificar_tipo(3);
require '../include/db_connect.php';
require '../include/export_excel.php';
$conn->set_charset("utf8mb4");

if (($_GET['export'] ?? '') !== 'excel') {
    header('Location: pesquisa_curativos.php');
    exit;
}


function limparFiltro($valor) {
    $valor = trim((string)$valor);
    return $valor === '' ? null : $valor;
}

$curativoParams = [];
$curativoTypes = '';
$curativoWhere = [];

if ($praia = limparFiltro($_GET['c_praia'] ?? null)) {
    $curativoWhere[] = "tb_curativos.PraiaID = ?";
    $curativoParams[] = (int)$praia;
    $curativoTypes .= "i";
}
if ($genero = limparFiltro($_GET['c_genero'] ?? null)) {
    $curativoWhere[] = "Genero = ?";
    $curativoParams[] = $genero;
    $curativoTypes .= "s";
}
if ($grupo = limparFiltro($_GET['c_idade_grupo'] ?? null)) {
    [$minIdade, $maxIdade] = idadeIntervaloFromGrupo($grupo);
    if ($minIdade !== null) {
        $curativoWhere[] = "Idade BETWEEN ? AND ?";
        $curativoParams[] = $minIdade;
        $curativoParams[] = $maxIdade;
        $curativoTypes .= "ii";
    }
}
if ($horaPeriodo = limparFiltro($_GET['c_hora_periodo'] ?? null)) {
    if ($horaPeriodo === 'manha') {
        $curativoWhere[] = "TIME(STR_TO_DATE(Hora, '%H:%i')) >= '06:00:00' AND TIME(STR_TO_DATE(Hora, '%H:%i')) < '12:00:00'";
    } elseif ($horaPeriodo === 'tarde') {
        $curativoWhere[] = "TIME(STR_TO_DATE(Hora, '%H:%i')) >= '12:00:00' AND TIME(STR_TO_DATE(Hora, '%H:%i')) < '18:00:00'";
    } elseif ($horaPeriodo === 'final_tarde') {
        $curativoWhere[] = "TIME(STR_TO_DATE(Hora, '%H:%i')) >= '18:00:00' AND TIME(STR_TO_DATE(Hora, '%H:%i')) < '21:00:00'";
    }
}
if ($ano = limparFiltro($_GET['c_ano'] ?? null)) {
    $curativoWhere[] = "YEAR(DataCriacao) = ?";
    $curativoParams[] = (int)$ano;
    $curativoTypes .= "i";
}
if ($mes = limparFiltro($_GET['c_mes'] ?? null)) {
    $curativoWhere[] = "MONTH(DataCriacao) = ?";
    $curativoParams[] = (int)$mes;
    $curativoTypes .= "i";
}

$whereCurativos = $curativoWhere ? "WHERE " . implode(" AND ", $curativoWhere) : "";

$sql = "
    SELECT 
        p.Nome AS Praia,
        Genero,
        Idade,
        Hora,
        Resumo_incidente,
        DataCriacao
    FROM tb_curativos
    JOIN praias p ON p.PraiaID = tb_curativos.PraiaID
    {$whereCurativos}
    ORDER BY DataCriacao DESC, tb_curativosID DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Erro na preparação da consulta: " . $conn->error);
}

if (!empty($curativoParams)) {
    $stmt->bind_param($curativoTypes, ...$curativoParams);
}

$stmt->execute();
$result = $stmt->get_result();


$grupoLabel = [
    'crianca' => 'Criança (0-12)',
    'jovem' => 'Jovem (13-19)',
    'adulto' => 'Adulto (20-64)',
    'idoso' => 'Idoso (65+)'
];
$horaLabel = [
    'manha' => 'Manhã (06:00-12:00)',
    'tarde' => 'Tarde (12:00-18:00)',
    'final_tarde' => 'Final da tarde (18:00-21:00)'
];
$mesLabel = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];
$filtros = [
    'Praia' => $praia ?? 'Todas',
    'Género' => $genero ?? 'Todos',
    'Grupo etário' => $grupoLabel[$grupo ?? ''] ?? ($grupo ?? 'Todos'),
    'Período horário' => $horaLabel[$horaPeriodo ?? ''] ?? ($horaPeriodo ?? 'Todos'),
    'Ano' => $ano ?? 'Todos',
    'Mês' => $mesLabel[(int)($mes ?? 0)] ?? 'Todos'
];

iniciarExportacaoExcel(
    'curativos_' . date('Y-m-d_H-i-s') . '.csv',
    'Relatório de Curativos',
    $filtros,
    ['Praia', 'Género', 'Idade', 'Hora', 'Resumo do Incidente', 'Data de Criação'],
    $result->num_rows
);

while ($row = $result->fetch_assoc()) {
    $dataCriacao = substr($row['DataCriacao'], 0, 10);

    linhaExportacaoExcel([
        $row['Praia'],
        $row['Genero'],
        $row['Idade'],
        $row['Hora'],
        $row['Resumo_incidente'],
        $dataCriacao
    ]);
}

finalizarExportacaoExcel();
