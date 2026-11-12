<?php

include "../include/session.php";
verificar_tipo(3);

require '../include/db_connect.php';
require '../include/export_excel.php';
$conn->set_charset("utf8mb4");

if (($_GET['export'] ?? '') !== 'excel') {
    header('Location: pesquisa_infantarios.php');
    exit;
}



$infantarioParams = [];
$infantarioTypes = '';
$infantarioWhere = [];

function limparFiltro($valor) {
    $valor = trim((string)$valor);
    return $valor === '' ? null : $valor;
}


if ($praia = limparFiltro($_GET['i_praia'] ?? null)) {
    $infantarioWhere[] = "tb_infantarios.PraiaID = ?";
    $infantarioParams[] = (int)$praia;
    $infantarioTypes .= "i";
}


if ($periodo = limparFiltro($_GET['i_periodo'] ?? null)) {
    $infantarioWhere[] = "Periodo = ?";
    $infantarioParams[] = $periodo;
    $infantarioTypes .= "s";
}


if ($ano = limparFiltro($_GET['i_ano'] ?? null)) {
    $infantarioWhere[] = "YEAR(DataCriacao) = ?";
    $infantarioParams[] = (int)$ano;
    $infantarioTypes .= "i";
}


if ($mes = limparFiltro($_GET['i_mes'] ?? null)) {
    $infantarioWhere[] = "MONTH(DataCriacao) = ?";
    $infantarioParams[] = (int)$mes;
    $infantarioTypes .= "i";
}

$whereInfantarios = $infantarioWhere
    ? "WHERE " . implode(" AND ", $infantarioWhere)
    : "";


$sql = "
    SELECT 
        p.Nome AS Praia,
        tb_infantarios.Nome,
        Numero_kids,
        Numero_educadores,
        Frequência,
        Periodo,
        DataCriacao
    FROM tb_infantarios
    JOIN praias p ON p.PraiaID = tb_infantarios.PraiaID
    {$whereInfantarios}
    ORDER BY DataCriacao DESC, InfatarioID DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Erro na preparação da consulta: " . $conn->error);
}

if (!empty($infantarioParams)) {
    $stmt->bind_param($infantarioTypes, ...$infantarioParams);
}

$stmt->execute();

$result = $stmt->get_result();

$mesLabel = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];
$filtros = [
    'Praia' => $praia ?? 'Todas',
    'Período' => $periodo ?? 'Todos',
    'Ano' => $ano ?? 'Todos',
    'Mês' => $mesLabel[(int)($mes ?? 0)] ?? 'Todos'
];

iniciarExportacaoExcel(
    'infantarios_' . date('Y-m-d_H-i-s') . '.csv',
    'Relatório de Infantários',
    $filtros,
    ['Praia', 'Nome', 'Crianças', 'Educadores', 'Frequência', 'Período', 'Data de Criação'],
    $result->num_rows
);


while ($row = $result->fetch_assoc()) {
    $dataCriacao = substr($row['DataCriacao'], 0, 10);

    linhaExportacaoExcel([
        $row['Praia'],
        $row['Nome'],
        $row['Numero_kids'],
        $row['Numero_educadores'],
        $row['Frequência'],
        $row['Periodo'],
        $dataCriacao
    ]);
}

finalizarExportacaoExcel();