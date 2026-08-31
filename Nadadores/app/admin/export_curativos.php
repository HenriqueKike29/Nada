<?php
include "../include/session.php";
verificar_tipo(3);
require '../include/db_connect.php';
$conn->set_charset("utf8mb4");

if (($_GET['export'] ?? '') !== 'excel') {
    header('Location: pesquisa_curativos.php');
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
            return [13, 19];
        case 'adulto':
            return [20, 64];
        case 'idoso':
            return [65, 123];
        default:
            return [null, null];
    }
}


$curativoParams = [];
$curativoTypes = '';
$curativoWhere = [];

if ($praia = limparFiltro($_GET['c_praia'] ?? null)) {
    $curativoWhere[] = "Praia = ?";
    $curativoParams[] = $praia;
    $curativoTypes .= "s";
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
        Praia,
        Genero,
        Idade,
        Hora,
        Resumo_incidente,
        DataCriacao
    FROM tb_curativos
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


function toISO88591($text) {
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
}

header('Content-Type: text/csv; charset=ISO-8859-1');
header(
    'Content-Disposition: attachment; filename="curativos_' .
    date('Y-m-d_H-i-s') .
    '.csv"'
);
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

fputcsv($output, [
    toISO88591('Praia'),
    toISO88591('Género'),
    toISO88591('Idade'),
    toISO88591('Hora'),
    toISO88591('Resumo do Incidente'),
    toISO88591('Data de Criação')
], ';');

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        toISO88591($row['Praia']),
        toISO88591($row['Genero']),
        toISO88591($row['Idade']),
        toISO88591($row['Hora']),
        toISO88591($row['Resumo_incidente']),
        toISO88591($row['DataCriacao'])
    ], ';');
}

fclose($output);
exit;
