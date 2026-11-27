<?php
include "../include/session.php";
verificar_tipo(3);
$gestor = $_SESSION['user']['nome'];
require '../include/db_connect.php';
require '../include/ligacao_users.php';
require_once '../include/utilizadores_externos.php';

$periodoDashboard = $_GET['periodo'] ?? 'total';
if (!in_array($periodoDashboard, ['total', 'ano', 'mes', 'semana'], true)) {
    $periodoDashboard = 'total';
}

$inicioPeriodo = null;
$fimPeriodo = null;
$hojePeriodo = new DateTimeImmutable('today');
switch ($periodoDashboard) {
    case 'ano':
        $inicioPeriodo = $hojePeriodo->setDate((int) $hojePeriodo->format('Y'), 1, 1);
        $fimPeriodo = $inicioPeriodo->modify('+1 year');
        break;
    case 'mes':
        $inicioPeriodo = $hojePeriodo->modify('first day of this month');
        $fimPeriodo = $inicioPeriodo->modify('+1 month');
        break;
    case 'semana':
        $diasDesdeSegunda = (int) $hojePeriodo->format('N') - 1;
        $inicioPeriodo = $hojePeriodo->modify('-' . $diasDesdeSegunda . ' days');
        $fimPeriodo = $inicioPeriodo->modify('+1 week');
        break;
}

function contarEventosDashboard($conn, $tabela, $inicioPeriodo, $fimPeriodo) {
    $sql = "SELECT COUNT(*) AS total FROM $tabela";
    if ($inicioPeriodo !== null) {
        $stmt = $conn->prepare($sql . " WHERE DataCriacao >= ? AND DataCriacao < ?");
        $inicioSql = $inicioPeriodo->format('Y-m-d');
        $fimSql = $fimPeriodo->format('Y-m-d');
        $stmt->bind_param("ss", $inicioSql, $fimSql);
        $stmt->execute();
        $resultado = $stmt->get_result();
    } else {
        $resultado = $conn->query($sql);
    }

    return (int) $resultado->fetch_assoc()['total'];
}

$nomesUtilizadoresPorId = [];
foreach (carregarUtilizadoresExternos($bd_users) as $utilizadorExterno) {
    $nomesUtilizadoresPorId[(int)$utilizadorExterno['id']] = $utilizadorExterno['nome'];
}

$totalCurativos   = contarEventosDashboard($conn, 'tb_curativos', $inicioPeriodo, $fimPeriodo);
$totalInfantarios = contarEventosDashboard($conn, 'tb_infantarios', $inicioPeriodo, $fimPeriodo);
$totalSalvamentos = contarEventosDashboard($conn, 'tb_salvamentos', $inicioPeriodo, $fimPeriodo);
$totalEventos     = $totalCurativos + $totalInfantarios + $totalSalvamentos;
$dataHoje = (new DateTime())->format('d/m/Y');
$percentagemCurativos = $totalEventos ? round(($totalCurativos / $totalEventos) * 100) : 0;
$percentagemInfantarios = $totalEventos ? round(($totalInfantarios / $totalEventos) * 100) : 0;
$percentagemSalvamentos = $totalEventos ? round(($totalSalvamentos / $totalEventos) * 100) : 0;

$sqlPraias = "SELECT praias.Nome AS Praia, SUM(total) as total_eventos FROM (
    SELECT PraiaID, COUNT(*) as total FROM tb_curativos GROUP BY PraiaID
    UNION ALL
    SELECT PraiaID, COUNT(*) as total FROM tb_infantarios GROUP BY PraiaID
    UNION ALL
    SELECT PraiaID, COUNT(*) as total FROM tb_salvamentos GROUP BY PraiaID
) as uniao
JOIN praias ON praias.PraiaID = uniao.PraiaID
GROUP BY praias.PraiaID, praias.Nome
ORDER BY total_eventos DESC
LIMIT 5";

$resultPraias = $conn->query($sqlPraias);
$labelsPraias = [];
$dadosPraias = [];

while ($row = $resultPraias->fetch_assoc()) {
    $labelsPraias[] = $row['Praia'];
    $dadosPraias[]   = (int)$row['total_eventos'];
}

function contarPorDia($conn, $tabela) {
    $sql = "SELECT DATE(DataCriacao) as dia, COUNT(*) as total 
            FROM $tabela 
            WHERE DataCriacao >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) 
            GROUP BY dia";
    $result = $conn->query($sql);
    $dados = [];
    while ($row = $result->fetch_assoc()) {
        $dados[$row['dia']] = (int)$row['total'];
    }
    return $dados;
}

$diasCurativos   = contarPorDia($conn, 'tb_curativos');
$diasInfantarios = contarPorDia($conn, 'tb_infantarios');
$diasSalvamentos = contarPorDia($conn, 'tb_salvamentos');

$labelsDias = [];
$dadosCurativosDias = [];
$dadosInfantariosDias = [];
$dadosSalvamentosDias = [];

$cursor = new DateTime('-29 days');
$fim = new DateTime();
while ($cursor <= $fim) {
    $chave = $cursor->format('Y-m-d');
    $labelsDias[] = $cursor->format('d/m');
    $dadosCurativosDias[]   = $diasCurativos[$chave]   ?? 0;
    $dadosInfantariosDias[] = $diasInfantarios[$chave] ?? 0;
    $dadosSalvamentosDias[] = $diasSalvamentos[$chave] ?? 0;
    $cursor->modify('+1 day');
}

function contarPorNadador($conn, $tabela) {
    $sql = "SELECT UtilizadorID AS id, COUNT(*) AS total
            FROM $tabela
            WHERE UtilizadorID IS NOT NULL
            GROUP BY UtilizadorID";
    $result = $conn->query($sql);
    $dados = [];
    while ($row = $result->fetch_assoc()) {
        $dados[(int)$row['id']] = (int)$row['total'];
    }
    return $dados;
}

$nadadorCurativos   = contarPorNadador($conn, 'tb_curativos');
$nadadorInfantarios = contarPorNadador($conn, 'tb_infantarios');
$nadadorSalvamentos = contarPorNadador($conn, 'tb_salvamentos');

$totaisNadadores = [];
foreach (array_unique(array_merge(
    array_keys($nadadorCurativos),
    array_keys($nadadorInfantarios),
    array_keys($nadadorSalvamentos)
)) as $utilizadorId) {
    $totaisNadadores[$utilizadorId] = ($nadadorCurativos[$utilizadorId] ?? 0)
        + ($nadadorInfantarios[$utilizadorId] ?? 0)
        + ($nadadorSalvamentos[$utilizadorId] ?? 0);
}
arsort($totaisNadadores);
$idsNadadores = array_slice(array_keys($totaisNadadores), 0, 5);
$labelsNadadores = [];
$dadosCurativosNadador = [];
$dadosInfantariosNadador = [];
$dadosSalvamentosNadador = [];
foreach ($idsNadadores as $utilizadorId) {
    $labelsNadadores[] = $nomesUtilizadoresPorId[$utilizadorId] ?? 'Utilizador externo #' . $utilizadorId;
    $dadosCurativosNadador[] = $nadadorCurativos[$utilizadorId] ?? 0;
    $dadosInfantariosNadador[] = $nadadorInfantarios[$utilizadorId] ?? 0;
    $dadosSalvamentosNadador[] = $nadadorSalvamentos[$utilizadorId] ?? 0;
}

$linhasDias = [];
$totaisPorDia = [];
foreach ($labelsDias as $indice => $dia) {
    $totalDia = $dadosCurativosDias[$indice] + $dadosInfantariosDias[$indice] + $dadosSalvamentosDias[$indice];
    $totaisPorDia[] = $totalDia;
    $linhasDias[] = [
        $dia,
        $dadosCurativosDias[$indice],
        $dadosInfantariosDias[$indice],
        $dadosSalvamentosDias[$indice],
        $totalDia
    ];
}
$totalEventosPeriodo = array_sum($totaisPorDia);
$indiceDiaMaisMovimentado = $totaisPorDia ? array_search(max($totaisPorDia), $totaisPorDia, true) : false;
$resumoTempo = $totalEventosPeriodo === 0
    ? 'Não foram registadas ocorrências nos últimos 30 dias.'
    : 'Nos últimos 30 dias foram registadas ' . $totalEventosPeriodo . ' ocorrências. O dia com mais atividade foi ' . $labelsDias[$indiceDiaMaisMovimentado] . ', com ' . $totaisPorDia[$indiceDiaMaisMovimentado] . '.';

$linhasNadadores = [];
foreach ($labelsNadadores as $indice => $nome) {
    $linhasNadadores[] = [
        $nome,
        $dadosCurativosNadador[$indice],
        $dadosInfantariosNadador[$indice],
        $dadosSalvamentosNadador[$indice],
        $dadosCurativosNadador[$indice] + $dadosInfantariosNadador[$indice] + $dadosSalvamentosNadador[$indice]
    ];
}
$totalTopoNadadores = $linhasNadadores ? $linhasNadadores[0][4] : 0;
$resumoNadadores = !$linhasNadadores
    ? 'Não existem dados de atividade por nadador para apresentar.'
    : ($totalTopoNadadores === 0
        ? 'Os nadadores apresentados ainda não têm ocorrências registadas.'
        : 'Entre os cinco nadadores apresentados, ' . $linhasNadadores[0][0] . ' tem o maior total, com ' . $totalTopoNadadores . ' ocorrências.');

$linhasPraias = [];
foreach ($labelsPraias as $indice => $praia) {
    $linhasPraias[] = [$praia, $dadosPraias[$indice]];
}
$resumoPraias = !$linhasPraias
    ? 'Não existem ocorrências registadas nas praias.'
    : 'A praia com mais atividade é ' . $linhasPraias[0][0] . ', com ' . $linhasPraias[0][1] . ' ocorrências. A tabela apresenta até cinco praias.';

require_once '../include/dashboard_acessibilidade.php';
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261127-1">
</head>
<body class="dashboard-page">
<nav class="admin-topbar">
    <div class="identidade-painel">
        <img class="logo-painel" src="../../imagens/images.jpg" alt="Logo">
        <span class="tipo-utilizador tipo-Admin">Admin</span>
    </div>
</nav>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="admin-sidebar-link active" href="dashboard.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="admin-sidebar-link" href="lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link" href="lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="admin-sidebar-link" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="admin-sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="admin-sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
    </aside>

    <main class="admin-content">
    <section class="dashboard-hero">
        <div>
            <p class="dashboard-eyebrow"><span></span> Centro de controlo</p>
            <h1>Bom dia, <?= htmlspecialchars($gestor) ?>.</h1>
            <p class="dashboard-intro">Acompanhe a atividade das equipas e intervenha rapidamente quando for preciso.</p>
        </div>
        <div class="dashboard-hero-meta">
            <span><i class="fa-regular fa-calendar"></i> Hoje <strong><?= $dataHoje ?></strong></span>
            <a href="pesquisas.php">Ver dados <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </section>
    <section class="admin-header dashboard-title">
        <div>
            <p class="admin-kicker">admin</p>
            <h1>Dashboard</h1>
        </div>
    </section>

    <form method="get" class="dashboard-period-filter">
        <label for="dashboard-periodo">Período</label>
        <select id="dashboard-periodo" name="periodo">
            <option value="total" <?= $periodoDashboard === 'total' ? 'selected' : '' ?>>Total</option>
            <option value="ano" <?= $periodoDashboard === 'ano' ? 'selected' : '' ?>>Este ano</option>
            <option value="mes" <?= $periodoDashboard === 'mes' ? 'selected' : '' ?>>Este mês</option>
            <option value="semana" <?= $periodoDashboard === 'semana' ? 'selected' : '' ?>>Esta semana</option>
        </select>
        <button type="submit">Aplicar</button>
    </form>

    <div class="cards-dashboard">
        <div class="card-dashboard card-total">
            <div class="card-dashboard-top"><i class="fa-solid fa-chart-line"></i><span>Registo total</span></div>
            <div class="valor"><?= $totalEventos ?></div>
            <div class="legenda">Total de eventos</div>
        </div>
        <div class="card-dashboard card-curativos">
            <div class="card-dashboard-top"><i class="fa-solid fa-kit-medical"></i><span><?= $percentagemCurativos ?>% do total</span></div>
            <div class="valor"><?= $totalCurativos ?></div>
            <div class="legenda">Curativos</div>
        </div>
        <div class="card-dashboard card-infantarios">
            <div class="card-dashboard-top"><i class="fa-solid fa-children"></i><span><?= $percentagemInfantarios ?>% do total</span></div>
            <div class="valor"><?= $totalInfantarios ?></div>
            <div class="legenda">Infantários</div>
        </div>
        <div class="card-dashboard card-salvamentos">
            <div class="card-dashboard-top"><i class="fa-solid fa-life-ring"></i><span><?= $percentagemSalvamentos ?>% do total</span></div>
            <div class="valor"><?= $totalSalvamentos ?></div>
            <div class="legenda">Salvamentos</div>
        </div>
    </div>

    <section class="dashboard-quick-actions">
        <div><p>Acesso rápido</p><h2>Registar uma nova ocorrência</h2></div>
        <nav>
            <a href="insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical"></i> Curativo</a>
            <a href="insercao/inserir_infantarios.php"><i class="fa-solid fa-children"></i> Infantário</a>
            <a href="insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring"></i> Salvamento</a>
        </nav>
    </section>

    <div class="grafico-wrapper grafico-tempo">
        <h3>Evolução nos últimos 30 dias</h3>
        <p class="grafico-resumo" id="resumo-grafico-tempo"><?= htmlspecialchars($resumoTempo, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="grafico-canvas-container">
            <canvas id="graficoTempo" role="img" aria-label="Gráfico da evolução das ocorrências nos últimos 30 dias" aria-describedby="resumo-grafico-tempo">Consulte também os dados em tabela nesta secção.</canvas>
        </div>
        <?php renderizarTabelaAlternativaGrafico('Ocorrências por dia nos últimos 30 dias', ['Data', 'Curativos', 'Infantários', 'Salvamentos', 'Total'], $linhasDias); ?>
    </div>

    <div class="grafico-wrapper grafico-nadadores">
        <h3>Eventos por nadador (Top 5)</h3>
        <p class="grafico-resumo" id="resumo-grafico-nadadores"><?= htmlspecialchars($resumoNadadores, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="grafico-canvas-container">
            <canvas id="graficoNadador" role="img" aria-label="Gráfico do total de eventos por nadador, entre os cinco com mais atividade" aria-describedby="resumo-grafico-nadadores">Consulte também os dados em tabela nesta secção.</canvas>
        </div>
        <?php renderizarTabelaAlternativaGrafico('Eventos por nadador e tipo de ocorrência', ['Nadador', 'Curativos', 'Infantários', 'Salvamentos', 'Total'], $linhasNadadores); ?>
    </div>

    <div class="grafico-wrapper grafico-praias">
        <h3>Top 5 praias com mais atividade</h3>
        <p class="grafico-resumo" id="resumo-grafico-praias"><?= htmlspecialchars($resumoPraias, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="grafico-canvas-container">
            <canvas id="graficoPraias" role="img" aria-label="Gráfico das cinco praias com mais ocorrências" aria-describedby="resumo-grafico-praias">Consulte também os dados em tabela nesta secção.</canvas>
        </div>
        <?php renderizarTabelaAlternativaGrafico('Ocorrências nas praias com mais atividade', ['Praia', 'Ocorrências'], $linhasPraias); ?>
    </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="../../js/adminscript.js"></script>
<script src="../../js/mobile-nav.js?v=20261001-9"></script>
<script>
    const labelsDias = <?= json_encode($labelsDias) ?>;
    const dadosCurativosDias = <?= json_encode($dadosCurativosDias) ?>;
    const dadosInfantariosDias = <?= json_encode($dadosInfantariosDias) ?>;
    const dadosSalvamentosDias = <?= json_encode($dadosSalvamentosDias) ?>;

    const labelsNadadores = <?= json_encode($labelsNadadores) ?>;
    const dadosCurativosNadador = <?= json_encode($dadosCurativosNadador) ?>;
    const dadosInfantariosNadador = <?= json_encode($dadosInfantariosNadador) ?>;
    const dadosSalvamentosNadador = <?= json_encode($dadosSalvamentosNadador) ?>;

    const labelsPraias = <?= json_encode($labelsPraias) ?>;
    const dadosPraias = <?= json_encode($dadosPraias) ?>;

    Chart.defaults.devicePixelRatio = Math.min(window.devicePixelRatio || 1, 2);
    Chart.defaults.font.family = 'Manrope, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#607887';
    Chart.defaults.scale.grid.color = 'rgba(60, 90, 105, 0.10)';
    Chart.defaults.scale.border.display = false;
    Chart.defaults.scale.ticks.padding = 8;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.pointStyle = 'circle';
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
    Chart.defaults.plugins.legend.labels.padding = 18;
    Chart.defaults.plugins.tooltip.backgroundColor = '#17324d';
    Chart.defaults.plugins.tooltip.titleFont = { size: 12, weight: '700' };
    Chart.defaults.plugins.tooltip.bodyFont = { size: 12 };
    Chart.defaults.plugins.tooltip.padding = 12;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;

    new Chart(document.getElementById('graficoTempo'), {
        type: 'line',
        data: {
            labels: labelsDias,
            datasets: [
                {
                    label: 'Curativos',
                    data: dadosCurativosDias,
                    borderColor: '#e63946',
                    backgroundColor: 'rgba(230,57,70,0.08)',
                    borderWidth: 2.5,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    pointHitRadius: 12,
                    pointBackgroundColor: '#ffffff',
                    pointBorderWidth: 2,
                    tension: 0.35,
                    fill: true
                },
                {
                    label: 'Infantários',
                    data: dadosInfantariosDias,
                    borderColor: '#457b9d',
                    backgroundColor: 'rgba(69,123,157,0.08)',
                    borderDash: [7, 4],
                    borderWidth: 2.5,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    pointHitRadius: 12,
                    pointBackgroundColor: '#ffffff',
                    pointBorderWidth: 2,
                    tension: 0.35,
                    fill: true
                },
                {
                    label: 'Salvamentos',
                    data: dadosSalvamentosDias,
                    borderColor: '#2a9d8f',
                    backgroundColor: 'rgba(42,157,143,0.08)',
                    borderDash: [2, 3],
                    borderWidth: 2.5,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    pointHitRadius: 12,
                    pointBackgroundColor: '#ffffff',
                    pointBorderWidth: 2,
                    tension: 0.35,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: false, boxWidth: 32 }
                }
            },
            scales: {
                x: { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } },
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            }
        }
    });

    new Chart(document.getElementById('graficoNadador'), {
        type: 'bar',
        data: {
            labels: labelsNadadores,
            datasets: [
                {
                    label: 'Curativos',
                    data: dadosCurativosNadador,
                    backgroundColor: '#e63946',
                    maxBarThickness: 32
                },
                {
                    label: 'Infantários',
                    data: dadosInfantariosNadador,
                    backgroundColor: '#457b9d',
                    maxBarThickness: 32
                },
                {
                    label: 'Salvamentos',
                    data: dadosSalvamentosNadador,
                    backgroundColor: '#2a9d8f',
                    maxBarThickness: 32
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            },
            scales: {
                x: { stacked: true, ticks: { maxRotation: 45, minRotation: 0 } },
                y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } }
            }
        }
    });

    new Chart(document.getElementById('graficoPraias'), {
        type: 'bar',
        data: {
            labels: labelsPraias,
            datasets: [{
                label: 'Total de Ocorrências',
                data: dadosPraias,
                backgroundColor: ['#177e89', '#2a9d8f', '#e9c46a', '#f4a261', '#e76f51'],
                borderRadius: 6,
                borderSkipped: false,
                maxBarThickness: 28
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: { beginAtZero: true, ticks: { stepSize: 1 } },
                y: { ticks: { font: { weight: 'bold' } } }
            }
        }
    });
</script>
</body>
</html>
