<?php
include "../include/session.php";
verificar_tipo(3);
$gestor = $_SESSION['user']['nome'];
require '../include/db_connect.php';

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $parametrosExport = filtrar_parametros_url($_GET);
    $parametrosExport['formato_exportacao'] = ($_GET['formato_exportacao'] ?? 'xlsx') === 'csv' ? 'csv' : 'xlsx';
    header('Location: export_curativos.php?' . http_build_query($parametrosExport));
    exit;
}

$praiasResult = $conn->query("SELECT PraiaID, Nome FROM praias ORDER BY Nome");
$listaPraias = [];
if ($praiasResult) {
    while ($row = $praiasResult->fetch_assoc()) {
        $listaPraias[] = ['id' => (int)$row['PraiaID'], 'nome' => $row['Nome']];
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
$anoAtual = (int)date('Y');
if (!in_array($anoAtual, $listaAnos, true)) {
    array_unshift($listaAnos, $anoAtual);
}
$anoPadrao = (string)$anoAtual;
$filtroAnoCurativos = array_key_exists('c_ano', $_GET) ? (string)($_GET['c_ano'] ?? '') : $anoPadrao;
$filtroAnoInfantarios = array_key_exists('i_ano', $_GET) ? (string)($_GET['i_ano'] ?? '') : $anoPadrao;
$filtroAnoSalvamentos = array_key_exists('s_ano', $_GET) ? (string)($_GET['s_ano'] ?? '') : $anoPadrao;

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

$totalCurativos = (int)$conn->query("SELECT COUNT(*) AS total FROM tb_curativos")->fetch_assoc()['total'];
$totalInfantarios = (int)$conn->query("SELECT COUNT(*) AS total FROM tb_infantarios")->fetch_assoc()['total'];
$totalSalvamentos = (int)$conn->query("SELECT COUNT(*) AS total FROM tb_salvamentos")->fetch_assoc()['total'];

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
if ($ano = limparFiltro($filtroAnoCurativos)) {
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
    "SELECT p.Nome AS Praia, Genero, Idade, Hora, Resumo_incidente, DataCriacao FROM tb_curativos JOIN praias p ON p.PraiaID = tb_curativos.PraiaID {$whereCurativos} ORDER BY DataCriacao DESC, tb_curativosID DESC",
    $curativoParams,
    $curativoTypes
);
$curativosTotalFiltrados = $curativos ? $curativos->num_rows : 0;

$infantarioParams = [];
$infantarioTypes = '';
$infantarioWhere = [];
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
if ($ano = limparFiltro($filtroAnoInfantarios)) {
    $infantarioWhere[] = "YEAR(DataCriacao) = ?";
    $infantarioParams[] = (int)$ano;
    $infantarioTypes .= "i";
}
$whereInfantarios = $infantarioWhere ? "WHERE " . implode(" AND ", $infantarioWhere) : "";
$infantarios = executarConsulta(
    $conn,
    "SELECT p.Nome AS Praia, tb_infantarios.Nome, Numero_kids, Numero_educadores, Frequência, Periodo, DataCriacao FROM tb_infantarios JOIN praias p ON p.PraiaID = tb_infantarios.PraiaID {$whereInfantarios} ORDER BY DataCriacao DESC, InfatarioID DESC",
    $infantarioParams,
    $infantarioTypes
);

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
if ($ano = limparFiltro($filtroAnoSalvamentos)) {
    $salvamentoWhere[] = "YEAR(DataCriacao) = ?";
    $salvamentoParams[] = (int)$ano;
    $salvamentoTypes .= "i";
}
$whereSalvamentos = $salvamentoWhere ? "WHERE " . implode(" AND ", $salvamentoWhere) : "";
$salvamentos = executarConsulta(
    $conn,
    "SELECT p.Nome AS Praia, Genero, Idade, Hora, Breve_descricao, DataCriacao FROM tb_salvamentos JOIN praias p ON p.PraiaID = tb_salvamentos.PraiaID {$whereSalvamentos} ORDER BY DataCriacao DESC, SalvamentoID DESC",
    $salvamentoParams,
    $salvamentoTypes
);
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dados</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261105-5">
</head>
<body>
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
            <a class="admin-sidebar-link active" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
            <a class="admin-sidebar-link" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="admin-sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="admin-sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>
        <main class="admin-content pagina-pesquisas pesquisa-registos-page">
            <section class="admin-header">
                <div>
                    <p class="admin-kicker">admin</p>
                    <h1>Dados</h1>
                    <p class="admin-header-description">Consulte registos por tipo ou explore a informação das praias.</p>
                </div>
            </section>
            <div class="pesquisas-grid pesquisas-grid-simple">
                <a class="pesquisa-card" href="pesquisa_curativos.php">
                    <i class="fa-solid fa-kit-medical"></i>
                    <span class="pesquisa-card-texto">
                        <span>Curativos</span>
                        <span class="pesquisa-card-descricao">Consultar e filtrar registos de curativos.</span>
                    </span>
                </a>
                <a class="pesquisa-card" href="pesquisa_infantarios.php">
                    <i class="fa-solid fa-children"></i>
                    <span class="pesquisa-card-texto">
                        <span>Infantários</span>
                        <span class="pesquisa-card-descricao">Consultar registos e atividades dos infantários.</span>
                    </span>
                </a>
                <a class="pesquisa-card" href="pesquisa_salvamentos.php">
                    <i class="fa-solid fa-life-ring"></i>
                    <span class="pesquisa-card-texto">
                        <span>Salvamentos</span>
                        <span class="pesquisa-card-descricao">Consultar e filtrar ocorrências de salvamento.</span>
                    </span>
                </a>
                <a class="pesquisa-card" href="pesquisa_praias.php">
                    <i class="fa-solid fa-umbrella-beach"></i>
                    <span class="pesquisa-card-texto">
                        <span>Praias</span>
                        <span class="pesquisa-card-descricao">Consultar informação e registos por praia.</span>
                    </span>
                </a>
            </div>
            <div class="admin-card admin-data-card mt-4">
                <div class="admin-card-header admin-data-head admin-data-curativos">
                    <h2 class="admin-subtitle admin-data-title">Curativos</h2>
                    <div class="admin-data-total"><?= $totalCurativos ?></div>
                </div>
                <form class="painel-filtro-form" method="get" action="">
                        <select name="c_praia">
                            <option value="">Praia</option>
                            <?php foreach ($listaPraias as $praia): ?>
                                <option value="<?= (int)$praia['id'] ?>" <?= (($_GET['c_praia'] ?? '') === (string)$praia['id']) ? 'selected' : '' ?>><?= htmlspecialchars($praia['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="c_genero">
                            <option value="">Género</option>
                            <option value="M" <?= (($_GET['c_genero'] ?? '') === 'M') ? 'selected' : '' ?>>M</option>
                            <option value="F" <?= (($_GET['c_genero'] ?? '') === 'F') ? 'selected' : '' ?>>F</option>
                            <option value="O" <?= (($_GET['c_genero'] ?? '') === 'O') ? 'selected' : '' ?>>Outro</option>
                        </select>
                        <select name="c_idade_grupo">
                            <option value="">Grupo etário</option>
                            <option value="crianca" <?= (($_GET['c_idade_grupo'] ?? '') === 'crianca') ? 'selected' : '' ?>>Criança (0-12)</option>
                            <option value="jovem" <?= (($_GET['c_idade_grupo'] ?? '') === 'jovem') ? 'selected' : '' ?>>Jovem (13-19)</option>
                            <option value="adulto" <?= (($_GET['c_idade_grupo'] ?? '') === 'adulto') ? 'selected' : '' ?>>Adulto (20-64)</option>
                            <option value="idoso" <?= (($_GET['c_idade_grupo'] ?? '') === 'idoso') ? 'selected' : '' ?>>Idoso (65+)</option>
                        </select>
                        <select name="c_hora_periodo">
                            <option value="">Período</option>
                            <option value="manha" <?= (($_GET['c_hora_periodo'] ?? '') === 'manha') ? 'selected' : '' ?>>Manhã</option>
                            <option value="tarde" <?= (($_GET['c_hora_periodo'] ?? '') === 'tarde') ? 'selected' : '' ?>>Tarde</option>
                            <option value="final_tarde" <?= (($_GET['c_hora_periodo'] ?? '') === 'final_tarde') ? 'selected' : '' ?>>Final da tarde</option>
                        </select>
                        <select name="c_ano">
                            <option value="">Ano</option>
                            <?php foreach ($listaAnos as $ano): ?>
                                <option value="<?= $ano ?>" <?= $filtroAnoCurativos === (string)$ano ? 'selected' : '' ?>><?= $ano ?></option>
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
                            <button class="btn-filtro btn-exportar" type="submit" name="export" value="excel">
                                <i class="fa-solid fa-download me-2"></i><span class="texto-exportacao">Exportar Excel (XLSX)</span>
                            </button>
                            <select class="btn-filtro formato-exportacao" name="formato_exportacao" aria-label="Formato da exportação">
                                <option value="xlsx" selected>Excel (XLSX)</option>
                                <option value="csv">CSV</option>
                            </select>
                        </div>
                        <span class="total-filtrado total-filtrado-full">Total filtrado: <?= $curativosTotalFiltrados ?></span>
                    </form>
                    <div class="admin-table-wrap painel-dados-tabela-wrapper">
                        <div class="tabela-scroll">
                            <table class="admin-table painel-dados-table">
                                <thead><tr><th>Praia</th><th>G</th><th>Idade</th><th>Hora</th><th>Data</th></tr></thead>
                                <tbody>
                                <?php if ($curativos && $curativos->num_rows > 0): ?>
                                    <?php while ($row = $curativos->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['Praia']) ?></td>
                                            <td><?= htmlspecialchars($row['Genero']) ?></td>
                                            <td><?= htmlspecialchars($row['Idade']) ?></td>
                                            <td><?= htmlspecialchars($row['Hora']) ?></td>
                                            <td><?= htmlspecialchars(substr($row['DataCriacao'], 0, 10)) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted">Sem registos</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="../../js/script.js"></script>
    <script src="../../js/mobile-nav.js?v=20261001-9"></script>
    <script src="../../js/export-format-label.js?v=20261111-1"></script>
</body>
</html>