<?php
include "../include/session.php";
verificar_tipo(3);
require '../include/db_connect.php';
require '../include/export_excel.php';
$conn->set_charset("utf8mb4");

if (($_GET['export'] ?? '') !== 'excel') {
    header('Location: pesquisa_salvamentos.php');
    exit;
}


function limparFiltro($valor) {
    $valor = trim((string)$valor);
    return $valor === '' ? null : $valor;
}

$salvamentoParams = [];
$salvamentoTypes = '';
$salvamentoWhere = [];

if ($praia = limparFiltro($_GET['s_praia'] ?? null)) {
    $salvamentoWhere[] = "tb_salvamentos.PraiaID = ?";
    $salvamentoParams[] = (int)$praia;
    $salvamentoTypes .= "i";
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
        p.Nome AS Praia,
        Genero,
        Idade,
        Hora,
        Breve_descricao,
        DataCriacao
    FROM tb_salvamentos
    JOIN praias p ON p.PraiaID = tb_salvamentos.PraiaID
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
    'salvamentos_' . date('Y-m-d_H-i-s') . '.csv',
    'Relatório de Salvamentos',
    $filtros,
    ['Praia', 'Género', 'Idade', 'Hora', 'Breve Descrição', 'Data de Criação'],
    $result->num_rows
);

while ($row = $result->fetch_assoc()) {
    $dataCriacao = substr($row['DataCriacao'], 0, 10);

    linhaExportacaoExcel([
        $row['Praia'],
        $row['Genero'],
        $row['Idade'],
        $row['Hora'],
        $row['Breve_descricao'],
        $dataCriacao
    ]);
}

finalizarExportacaoExcel();
