<?php
include "../include/session.php";
verificar_tipo(2);
require '../include/db_connect.php';
$conn->set_charset("utf8mb4");

if (($_GET['export'] ?? '') !== 'excel') {
    header('Location: pesquisa_salvamentos.php');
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


$salvamentoParams = [];
$salvamentoTypes = '';
$salvamentoWhere = [];

if ($praia = limparFiltro($_GET['s_praia'] ?? null)) {
    $salvamentoWhere[] = "Praia = ?";
    $salvamentoParams[] = $praia;
    $salvamentoTypes .= "s";
}
if ($genero = limparFiltro($_GET['s_genero'] ?? null)) {
    $salvamentoWhere[] = "Genero = ?";
    $salvamentoParams[] = $genero;
    $salvamentoTypes .= "s";
}
if ($grupo = limparFiltro($_GET['s_idade_grupo'] ?? null)) {
    [$minIdade, $maxIdade] = idadeIntervaloFromGrupo($grupo);
    if ($minIdade !== null) {
        $salvamentoWhere[] = "Idade BETWEEN ? AND ?";
        $salvamentoParams[] = $minIdade;
        $salvamentoParams[] = $maxIdade;
        $salvamentoTypes .= "ii";
    }
}
if ($horaPeriodo = limparFiltro($_GET['s_hora_periodo'] ?? null)) {
    if ($horaPeriodo === 'manha') {
        $salvamentoWhere[] = "TIME(STR_TO_DATE(Hora, '%H:%i')) >= '06:00:00' AND TIME(STR_TO_DATE(Hora, '%H:%i')) < '12:00:00'";
    } elseif ($horaPeriodo === 'tarde') {
        $salvamentoWhere[] = "TIME(STR_TO_DATE(Hora, '%H:%i')) >= '12:00:00' AND TIME(STR_TO_DATE(Hora, '%H:%i')) < '18:00:00'";
    } elseif ($horaPeriodo === 'final_tarde') {
        $salvamentoWhere[] = "TIME(STR_TO_DATE(Hora, '%H:%i')) >= '18:00:00' AND TIME(STR_TO_DATE(Hora, '%H:%i')) < '21:00:00'";
    }
}
if ($ano = limparFiltro($_GET['s_ano'] ?? null)) {
    $salvamentoWhere[] = "YEAR(DataCriacao) = ?";
    $salvamentoParams[] = (int)$ano;
    $salvamentoTypes .= "i";
}
if ($mes = limparFiltro($_GET['s_mes'] ?? null)) {
    $salvamentoWhere[] = "MONTH(DataCriacao) = ?";
    $salvamentoParams[] = (int)$mes;
    $salvamentoTypes .= "i";
}

$whereSalvamentos = $salvamentoWhere ? "WHERE " . implode(" AND ", $salvamentoWhere) : "";

$sql = "
    SELECT 
        Praia,
        Genero,
        Idade,
        Hora,
        Breve_descricao,
        DataCriacao
    FROM tb_salvamentos
    {$whereSalvamentos}
    ORDER BY DataCriacao DESC, SalvamentoID DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Erro na preparação da consulta: " . $conn->error);
}

if (!empty($salvamentoParams)) {
    $stmt->bind_param($salvamentoTypes, ...$salvamentoParams);
}

$stmt->execute();
$result = $stmt->get_result();


function toISO88591($text) {
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
}

header('Content-Type: text/csv; charset=ISO-8859-1');
header(
    'Content-Disposition: attachment; filename="salvamentos_' .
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
    toISO88591('Breve Descrição'),
    toISO88591('Data de Criação')
], ';');

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        toISO88591($row['Praia']),
        toISO88591($row['Genero']),
        toISO88591($row['Idade']),
        toISO88591($row['Hora']),
        toISO88591($row['Breve_descricao']),
        toISO88591($row['DataCriacao'])
    ], ';');
}

fclose($output);
exit;
