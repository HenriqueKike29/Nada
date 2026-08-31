<?php

include "../include/session.php";
verificar_tipo(2);

require '../include/db_connect.php';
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
    $infantarioWhere[] = "Praia = ?";
    $infantarioParams[] = $praia;
    $infantarioTypes .= "s";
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
        Praia,
        Nome,
        Numero_kids,
        Numero_educadores,
        Frequência,
        Periodo,
        DataCriacao
    FROM tb_infantarios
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

// Função auxiliar para converter UTF-8 para ISO-8859-1
function toISO88591($text) {
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
}

header('Content-Type: text/csv; charset=ISO-8859-1');
header(
    'Content-Disposition: attachment; filename="infantarios_' .
    date('Y-m-d_H-i-s') .
    '.csv"'
);
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');


fputcsv($output, [
    toISO88591('Praia'),
    toISO88591('Nome'),
    toISO88591('Crianças'),
    toISO88591('Educadores'),
    toISO88591('Frequência'),
    toISO88591('Período'),
    toISO88591('Data de Criação')
], ';');


while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        toISO88591($row['Praia']),
        toISO88591($row['Nome']),
        toISO88591($row['Numero_kids']),
        toISO88591($row['Numero_educadores']),
        toISO88591($row['Frequência']),
        toISO88591($row['Periodo']),
        toISO88591($row['DataCriacao'])
    ], ';');
}

fclose($output);
exit;