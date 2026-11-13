<?php
include "../include/session.php";
verificar_tipo(2);
$gestor = $_SESSION['user']['nome'];
require '../include/db_connect.php';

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
if ($ano = limparFiltro($_GET['c_ano'] ?? null)) {
    $curativoWhere[] = "YEAR(DataCriacao) = ?";
    $curativoParams[] = (int)$ano;
    $curativoTypes .= "i";
}
$whereCurativos = $curativoWhere ? "WHERE " . implode(" AND ", $curativoWhere) : "";
$curativos = executarConsulta( 
    $conn,
    "SELECT p.Nome AS Praia, Genero, Idade, Resumo_incidente, DataCriacao FROM tb_curativos JOIN praias p ON p.PraiaID = tb_curativos.PraiaID {$whereCurativos} ORDER BY DataCriacao DESC, tb_curativosID DESC",
    $curativoParams,
    $curativoTypes
);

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
if ($ano = limparFiltro($_GET['i_ano'] ?? null)) {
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
if ($ano = limparFiltro($_GET['s_ano'] ?? null)) {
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
    <link rel="stylesheet" href="../../css/stylegestores.css?v=20261016-3">
</head>
<body>
    <nav class="navbar navbar-gestores">
        <div class="container-fluid">
            <div class="identidade-painel">
                <img class="logo-painel" src="../../imagens/images.jpg" alt="Logo">
                <span class="tipo-utilizador tipo-Gestor">Gestor</span>
            </div>
        </div>
    </nav>
    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link" href="main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
            <a class="sidebar-link" href="insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link" href="insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
            <a class="sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
            <a class="sidebar-link active" href="painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
            <a class="sidebar-link" href="../admin/comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>
        <main class="conteudo-gestores painel-dados-page">
            <div class="painel-dados-content">
                <p class="texto-gestores">Dados</p>
                <p class="painel-dados-subtitulo">Consulte registos por tipo ou explore a informação das praias.</p>
                <div class="painel-dados-grid">
                    <a class="painel-link-card" href="pesquisa_curativos.php">
                        <i class="fa-solid fa-kit-medical painel-link-icone"></i>
                        <span class="painel-link-card-texto">
                            <span>Curativos</span>
                            <span class="painel-link-card-descricao">Consultar e filtrar registos de assistência.</span>
                        </span>
                    </a>
                    <a class="painel-link-card" href="pesquisa_infantarios.php">
                        <i class="fa-solid fa-children painel-link-icone"></i>
                        <span class="painel-link-card-texto">
                            <span>Infantários</span>
                            <span class="painel-link-card-descricao">Consultar registos e atividades dos infantários.</span>
                        </span>
                    </a>
                    <a class="painel-link-card" href="pesquisa_salvamentos.php">
                        <i class="fa-solid fa-life-ring painel-link-icone"></i>
                        <span class="painel-link-card-texto">
                            <span>Salvamentos</span>
                            <span class="painel-link-card-descricao">Consultar e filtrar ocorrências de salvamento.</span>
                        </span>
                    </a>
                    <a class="painel-link-card" href="pesquisa_praias.php">
                        <i class="fa-solid fa-umbrella-beach painel-link-icone"></i>
                        <span class="painel-link-card-texto">
                            <span>Praias</span>
                            <span class="painel-link-card-descricao">Consultar informação e registos por praia.</span>
                        </span>
                    </a>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="../../js/script.js"></script>
    <script src="../../js/mobile-nav.js?v=20261001-9"></script>
</body>
</html>