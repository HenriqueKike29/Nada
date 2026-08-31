<?php
include "../include/session.php";
verificar_tipo(2);
$gestor = $_SESSION['user']['nome'];
require '../include/db_connect.php';

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Location: export_curativos.php?' . http_build_query($_GET));
    exit;
}

$praiasResult = $conn->query("SELECT Nome FROM Praias ORDER BY Nome");
$listaPraias = [];
if ($praiasResult) {
    while ($row = $praiasResult->fetch_assoc()) {
        $listaPraias[] = $row['Nome'];
    }
}

$anosResult = $conn->query("
    SELECT DISTINCT YEAR(DataCriacao) AS ano FROM tb_curativos
    UNION
    SELECT DISTINCT YEAR(DataCriacao) AS ano FROM tb_infantarios
    UNION
    SELECT DISTINCT YEAR(DataCriacao) AS ano FROM tb_salvamentos
    ORDER BY ano DESC
");
$listaAnos = [];
if ($anosResult) {
    while ($row = $anosResult->fetch_assoc()) {
        if (!empty($row['ano'])) {
            $listaAnos[] = (int)$row['ano'];
        }
    }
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

$totalCurativos = (int)$conn->query("SELECT COUNT(*) AS total FROM tb_curativos")->fetch_assoc()['total'];
$totalInfantarios = (int)$conn->query("SELECT COUNT(*) AS total FROM tb_infantarios")->fetch_assoc()['total'];
$totalSalvamentos = (int)$conn->query("SELECT COUNT(*) AS total FROM tb_salvamentos")->fetch_assoc()['total'];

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
$curativos = executarConsulta(
    $conn,
    "SELECT Praia, Genero, Idade, Hora, Resumo_incidente, DataCriacao FROM tb_curativos {$whereCurativos} ORDER BY DataCriacao DESC, tb_curativosID DESC",
    $curativoParams,
    $curativoTypes
);
$curativosTotalFiltrados = $curativos ? $curativos->num_rows : 0;

$infantarioParams = [];
$infantarioTypes = '';
$infantarioWhere = [];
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
$whereInfantarios = $infantarioWhere ? "WHERE " . implode(" AND ", $infantarioWhere) : "";
$infantarios = executarConsulta(
    $conn,
    "SELECT Praia, Nome, Numero_kids, Numero_educadores, Frequência, Periodo, DataCriacao FROM tb_infantarios {$whereInfantarios} ORDER BY DataCriacao DESC, InfatarioID DESC",
    $infantarioParams,
    $infantarioTypes
);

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
$whereSalvamentos = $salvamentoWhere ? "WHERE " . implode(" AND ", $salvamentoWhere) : "";
$salvamentos = executarConsulta(
    $conn,
    "SELECT Praia, Genero, Idade, Hora, Breve_descricao, DataCriacao FROM tb_salvamentos {$whereSalvamentos} ORDER BY DataCriacao DESC, SalvamentoID DESC",
    $salvamentoParams,
    $salvamentoTypes
);
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Dados</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/stylegestores.css">
</head>
<body>
    <nav class="navbar navbar-gestores">
        <div class="container-fluid">
            <span class="navbar-brand mb-0">Gestor</span>
            <a class="btn btn-navbar" href="../include/logout.php">Sair</a>
        </div>
    </nav>
    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link" href="main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Main</span></a>
            <a class="sidebar-link" href="Insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="Insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantarios</span></a>
            <a class="sidebar-link" href="Insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
            <a class="sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Historico</span></a>
            <a class="sidebar-link" href="gestao_utilizadores.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
            <a class="sidebar-link active" href="painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Painel de Dados</span></a>
        </aside>
        <main class="conteudo-gestores painel-dados-page">
            <div class="painel-dados-content">
            <p class="texto-gestores">Painel de Dados</p>
            <div class="painel-dados-grid">
                <a class="painel-link-card" href="pesquisa_curativos.php">
                    <i class="fa-solid fa-kit-medical painel-link-icone"></i>
                    <span>Curativos</span>
                </a>
                <a class="painel-link-card" href="pesquisa_infantarios.php">
                    <i class="fa-solid fa-children painel-link-icone"></i>
                    <span>Infantários</span>
                </a>
                <a class="painel-link-card" href="pesquisa_salvamentos.php">
                    <i class="fa-solid fa-life-ring painel-link-icone"></i>
                    <span>Salvamentos</span>
                </a>
                <a class="painel-link-card" href="pesquisa_praias.php">
                    <i class="fa-solid fa-umbrella-beach painel-link-icone"></i>
                    <span>Praias</span>
                </a>
            </div>
            <div class="painel-dados-grid">
                <section class="painel-dados-card">
                    <div class="painel-dados-head painel-curativos">
                        <h3 class="painel-dados-titulo">Curativos</h3>
                        <div class="painel-dados-total"><?= $totalCurativos ?></div>
                    </div>
                    <form class="painel-filtro-form" method="get" action="">
                        <select name="c_praia">
                            <option value="">Praia</option>
                            <?php foreach ($listaPraias as $nomePraia): ?>
                                <option value="<?= htmlspecialchars($nomePraia) ?>" <?= (($_GET['c_praia'] ?? '') === $nomePraia) ? 'selected' : '' ?>><?= htmlspecialchars($nomePraia) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="c_genero">
                            <option value="">Genero</option>
                            <option value="M" <?= (($_GET['c_genero'] ?? '') === 'M') ? 'selected' : '' ?>>M</option>
                            <option value="F" <?= (($_GET['c_genero'] ?? '') === 'F') ? 'selected' : '' ?>>F</option>
                        </select>
                        <select name="c_idade_grupo">
                            <option value="">Grupo etario</option>
                            <option value="crianca" <?= (($_GET['c_idade_grupo'] ?? '') === 'crianca') ? 'selected' : '' ?>>Crianca (0-12)</option>
                            <option value="jovem" <?= (($_GET['c_idade_grupo'] ?? '') === 'jovem') ? 'selected' : '' ?>>Jovem (13-19)</option>
                            <option value="adulto" <?= (($_GET['c_idade_grupo'] ?? '') === 'adulto') ? 'selected' : '' ?>>Adulto (20-64)</option>
                            <option value="idoso" <?= (($_GET['c_idade_grupo'] ?? '') === 'idoso') ? 'selected' : '' ?>>Idoso (65+)</option>
                        </select>
                        <select name="c_hora_periodo">
                            <option value="">Periodo</option>
                            <option value="manha" <?= (($_GET['c_hora_periodo'] ?? '') === 'manha') ? 'selected' : '' ?>>Manha</option>
                            <option value="tarde" <?= (($_GET['c_hora_periodo'] ?? '') === 'tarde') ? 'selected' : '' ?>>Tarde</option>
                            <option value="final_tarde" <?= (($_GET['c_hora_periodo'] ?? '') === 'final_tarde') ? 'selected' : '' ?>>Final da tarde</option>
                        </select>
                        <select name="c_ano">
                            <option value="">Ano</option>
                            <?php foreach ($listaAnos as $ano): ?>
                                <option value="<?= $ano ?>" <?= (string)($_GET['c_ano'] ?? '') === (string)$ano ? 'selected' : '' ?>><?= $ano ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="c_mes">
                            <option value="">Mês</option>
                            <option value="1" <?= (($_GET['c_mes'] ?? '') === '1') ? 'selected' : '' ?>>Janeiro</option>
                            <option value="2" <?= (($_GET['c_mes'] ?? '') === '2') ? 'selected' : '' ?>>Fevereiro</option>
                            <option value="3" <?= (($_GET['c_mes'] ?? '') === '3') ? 'selected' : '' ?>>Março</option>
                            <option value="4" <?= (($_GET['c_mes'] ?? '') === '4') ? 'selected' : '' ?>>Abril</option>
                            <option value="5" <?= (($_GET['c_mes'] ?? '') === '5') ? 'selected' : '' ?>>Maio</option>
                            <option value="6" <?= (($_GET['c_mes'] ?? '') === '6') ? 'selected' : '' ?>>Junho</option>
                            <option value="7" <?= (($_GET['c_mes'] ?? '') === '7') ? 'selected' : '' ?>>Julho</option>
                            <option value="8" <?= (($_GET['c_mes'] ?? '') === '8') ? 'selected' : '' ?>>Agosto</option>
                            <option value="9" <?= (($_GET['c_mes'] ?? '') === '9') ? 'selected' : '' ?>>Setembro</option>
                            <option value="10" <?= (($_GET['c_mes'] ?? '') === '10') ? 'selected' : '' ?>>Outubro</option>
                            <option value="11" <?= (($_GET['c_mes'] ?? '') === '11') ? 'selected' : '' ?>>Novembro</option>
                            <option value="12" <?= (($_GET['c_mes'] ?? '') === '12') ? 'selected' : '' ?>>Dezembro</option>
                        </select>
                        <div class="painel-filtro-acoes">
                            <button class="btn-filtro" type="submit">Pesquisar</button>
                            <a class="btn-filtro btn-filtro-limpar" href="pesquisa_curativos.php">Limpar</a>
                            <button class="btn-filtro" type="submit" name="export" value="excel" style="background-color: #28a745;">
                                <i class="fa-solid fa-download me-2"></i>Exportar Excel
                            </button>                               
                        </div>
                        <span class="total-filtrado" style="grid-column: 1 / -1; width: 100%; text-align: center;">Total filtrado: <?= $curativosTotalFiltrados ?></span>
                    </form>
                    <div class="tabela-gestores-wrapper painel-dados-tabela-wrapper">
                        <div class="tabela-scroll">
                            <table class="table mb-0 painel-dados-table">
                                <thead><tr><th>Praia</th><th>G</th><th>Idade</th><th>Hora</th></tr></thead>
                                <tbody>
                                <?php if ($curativos && $curativos->num_rows > 0): ?>
                                    <?php while ($row = $curativos->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['Praia']) ?></td>
                                            <td><?= htmlspecialchars($row['Genero']) ?></td>
                                            <td><?= htmlspecialchars($row['Idade']) ?></td>
                                            <td><?= htmlspecialchars($row['Hora']) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-muted">Sem registos</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="../../js/script.js"></script>
</body>
</html>