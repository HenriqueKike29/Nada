<?php
require '../include/db_connect.php';
include "../include/session.php";

verificar_tipo(2);

$utilizadorID = $_SESSION['user']['id'];
$nomeUtilizador = $_SESSION['user']['nome'];
$utilizadorID = (int) $utilizadorID;

$periodoDashboard = $_GET['periodo'] ?? 'total';
if (!in_array($periodoDashboard, ['total', 'ano', 'mes', 'dia'], true)) {
    $periodoDashboard = 'total';
}

$hojePeriodo = new DateTimeImmutable('today');
$inicioPeriodo = null;
$fimPeriodo = null;
switch ($periodoDashboard) {
    case 'ano':
        $inicioPeriodo = $hojePeriodo->setDate((int) $hojePeriodo->format('Y'), 1, 1);
        $fimPeriodo = $hojePeriodo->modify('+1 day');
        break;
    case 'mes':
        $inicioPeriodo = $hojePeriodo->modify('first day of this month');
        $fimPeriodo = $hojePeriodo->modify('+1 day');
        break;
    case 'dia':
        $inicioPeriodo = $hojePeriodo;
        $fimPeriodo = $hojePeriodo->modify('+1 day');
        break;
}

function contarEventosUtilizadorDashboard($conn, $tabela, $utilizadorID, $inicioPeriodo, $fimPeriodo) {
    $sql = "SELECT COUNT(*) AS total FROM {$tabela} WHERE UtilizadorID = ?";
    if ($inicioPeriodo !== null) {
        $sql .= " AND DataCriacao >= ? AND DataCriacao < ?";
        $stmt = $conn->prepare($sql);
        $inicioSql = $inicioPeriodo->format('Y-m-d');
        $fimSql = $fimPeriodo->format('Y-m-d');
        $stmt->bind_param('iss', $utilizadorID, $inicioSql, $fimSql);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $utilizadorID);
    }
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_assoc()['total'];
}

$total_curativos = contarEventosUtilizadorDashboard($conn, 'tb_curativos', $utilizadorID, $inicioPeriodo, $fimPeriodo);
$total_salvamentos = contarEventosUtilizadorDashboard($conn, 'tb_salvamentos', $utilizadorID, $inicioPeriodo, $fimPeriodo);
$total_infantarios = contarEventosUtilizadorDashboard($conn, 'tb_infantarios', $utilizadorID, $inicioPeriodo, $fimPeriodo);

$total_geral = $total_curativos + $total_salvamentos + $total_infantarios;

$filtroDataSql = $inicioPeriodo !== null
    ? ' AND DataCriacao >= ? AND DataCriacao < ?'
    : '';
$stmt = $conn->prepare("
    SELECT Genero, COUNT(*) as qtd FROM (
        SELECT Genero FROM tb_curativos WHERE UtilizadorID = ?{$filtroDataSql}
        UNION ALL
        SELECT Genero FROM tb_salvamentos WHERE UtilizadorID = ?{$filtroDataSql}
    ) as generos GROUP BY Genero
");
if ($inicioPeriodo !== null) {
    $inicioSql = $inicioPeriodo->format('Y-m-d');
    $fimSql = $fimPeriodo->format('Y-m-d');
    $stmt->bind_param('ississ', $utilizadorID, $inicioSql, $fimSql, $utilizadorID, $inicioSql, $fimSql);
} else {
    $stmt->bind_param('ii', $utilizadorID, $utilizadorID);
}
$stmt->execute();
$res_genero = $stmt->get_result();

$genero_m = 0;
$genero_f = 0;
$genero_o = 0;
while ($row = $res_genero->fetch_assoc()) {
    if ($row['Genero'] === 'M') $genero_m = $row['qtd'];
    if ($row['Genero'] === 'F') $genero_f = $row['qtd'];
    if ($row['Genero'] === 'O') $genero_o = $row['qtd'];
}

$stmt = $conn->prepare("
    SELECT praias.Nome AS Praia, COUNT(*) as contagem FROM (
        SELECT PraiaID FROM tb_curativos WHERE UtilizadorID = ?{$filtroDataSql}
        UNION ALL
        SELECT PraiaID FROM tb_salvamentos WHERE UtilizadorID = ?{$filtroDataSql}
        UNION ALL
        SELECT PraiaID FROM tb_infantarios WHERE UtilizadorID = ?{$filtroDataSql}
    ) as todas_praias 
    JOIN praias ON praias.PraiaID = todas_praias.PraiaID
    GROUP BY praias.PraiaID, praias.Nome
    ORDER BY contagem DESC 
    LIMIT 1
");
if ($inicioPeriodo !== null) {
    $inicioSql = $inicioPeriodo->format('Y-m-d');
    $fimSql = $fimPeriodo->format('Y-m-d');
    $stmt->bind_param('issississ', $utilizadorID, $inicioSql, $fimSql, $utilizadorID, $inicioSql, $fimSql, $utilizadorID, $inicioSql, $fimSql);
} else {
    $stmt->bind_param('iii', $utilizadorID, $utilizadorID, $utilizadorID);
}
$stmt->execute();
$res_praia = $stmt->get_result()->fetch_assoc();
$praia_frequente = $res_praia['Praia'] ?? 'Nenhum registo';
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Geral - Gestão Summer</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/styleutilizadores.css?v=20261203-1">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <nav class="navbar navbar-utilizadores">
        <div class="container-fluid">
            <div class="identidade-painel">
                <img class="logo-painel" src="../../imagens/images.jpg" alt="Logo">
                <span class="tipo-utilizador tipo-Utilizador">Utilizador</span>
            </div>
        </div>
    </nav>

    <div class="layout-utilizadores">
        <aside class="sidebar-utilizadores">
            <a class="sidebar-link active" href="main_utilizadores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
            <a class="sidebar-link" href="Insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="Insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link" href="Insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a> 
            <a class="sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
            <a class="sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-utilizadores">
            <div class="dashboard-header d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div>
                    <h2 class="m-0 fw-bold"><i class="fa-solid fa-chart-line me-2"></i> Painel Geral de Desempenho</h2>
                </div>
                <div class="bg-white bg-opacity-10 px-3 py-2 rounded-3 border border-white border-opacity-25">
                    <small class="d-block text-uppercase fw-bold dashboard-badge-title">Praia com Mais Ocorrências</small>
                    <span class="fs-5 fw-bold"><i class="fa-solid fa-umbrella-beach me-1"></i> <?php echo htmlspecialchars($praia_frequente); ?></span>
                </div>
            </div>

            <form method="get" class="dashboard-period-filter">
                <label for="periodo-dashboard">Período</label>
                <select id="periodo-dashboard" name="periodo">
                    <option value="total" <?= $periodoDashboard === 'total' ? 'selected' : '' ?>>Total</option>
                    <option value="ano" <?= $periodoDashboard === 'ano' ? 'selected' : '' ?>>Este ano</option>
                    <option value="mes" <?= $periodoDashboard === 'mes' ? 'selected' : '' ?>>Este mês</option>
                    <option value="dia" <?= $periodoDashboard === 'dia' ? 'selected' : '' ?>>Hoje</option>
                </select>
                <button type="submit">Aplicar</button>
            </form>

            <div class="row g-3 mb-3">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card-metric d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Total Intervenções</div>
                            <div class="fs-2 fw-bold text-dark mt-1"><?php echo $total_geral; ?></div>
                        </div>
                        <div class="metric-icon bg-primary bg-opacity-10 text-primary">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card-metric d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Curativos</div>
                            <div class="fs-2 fw-bold text-dark mt-1"><?php echo $total_curativos; ?></div>
                        </div>
                        <div class="metric-icon bg-info bg-opacity-10 text-info">
                            <i class="fa-solid fa-kit-medical"></i>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card-metric d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Infantários</div>
                            <div class="fs-2 fw-bold text-dark mt-1"><?php echo $total_infantarios; ?></div>
                        </div>
                        <div class="metric-icon bg-warning bg-opacity-10 text-warning">
                            <i class="fa-solid fa-children"></i>
                        </div>
                    </div>
                </div>                

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card-metric d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Salvamentos</div>
                            <div class="fs-2 fw-bold text-dark mt-1"><?php echo $total_salvamentos; ?></div>
                        </div>
                        <div class="metric-icon bg-danger bg-opacity-10 text-danger">
                            <i class="fa-solid fa-life-ring"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-2 mb-4">
                <div class="col-12 col-md-4">
                    <a href="Insercao/inserir_curativos.php" class="quick-action-btn justify-content-center text-center w-100">
                        <i class="fa-solid fa-plus-circle fs-5 text-info"></i>
                        <span>Adicionar Curativo</span>
                    </a>
                </div>
                <div class="col-12 col-md-4">
                    <a href="Insercao/inserir_infantarios.php" class="quick-action-btn justify-content-center text-center w-100">
                        <i class="fa-solid fa-plus-circle fs-5 text-warning"></i>
                        <span>Adicionar Infantário</span>
                    </a>
                </div>
                <div class="col-12 col-md-4">
                    <a href="Insercao/inserir_salvamentos.php" class="quick-action-btn justify-content-center text-center w-100">
                        <i class="fa-solid fa-plus-circle fs-5 text-danger"></i>
                        <span>Adicionar Salvamento</span>
                    </a>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-12 col-lg-6">
                    <div class="chart-card">
                        <h5 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-pie-chart me-2"></i> Distribuição por Tipo de Ocorrência</h5>
                        <div class="chart-container">
                            <canvas id="chartTipos"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="chart-card">
                        <h5 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-users me-2"></i> Pessoas Assistidas por Género</h5>
                        <div class="chart-container">
                            <canvas id="chartGenero"></canvas>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <script>
        const ctxTipos = document.getElementById('chartTipos').getContext('2d');
        new Chart(ctxTipos, {
            type: 'doughnut',
            data: {
                labels: ['Curativos', 'Infantários', 'Salvamentos'],
                datasets: [{
                    data: [<?php echo $total_curativos; ?>, <?php echo $total_infantarios; ?>, <?php echo $total_salvamentos; ?>],
                    backgroundColor: ['#8ecae6', '#ffb703', '#e63946'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });

        const ctxGenero = document.getElementById('chartGenero').getContext('2d');
        new Chart(ctxGenero, {
            type: 'bar',
            data: {
                labels: ['Masculino (M)', 'Feminino (F)', 'Outro (O)'],
                datasets: [{
                    label: 'Nº de Pessoas',
                    data: [<?php echo $genero_m; ?>, <?php echo $genero_f; ?>, <?php echo $genero_o; ?>],
                    backgroundColor: ['#22577a', '#f72585', '#7c3aed'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    </script>
    <script src="../../js/mobile-nav.js?v=20261001-9"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>