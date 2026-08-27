<?php
include "../include/session.php";
verificar_tipo(2);
$gestor = $_SESSION['user']['nome'];
require '../include/db_connect.php';

$totalCurativos   = (int)$conn->query("SELECT COUNT(*) as total FROM tb_curativos")->fetch_assoc()['total'];
$totalInfantarios = (int)$conn->query("SELECT COUNT(*) as total FROM tb_infantarios")->fetch_assoc()['total'];
$totalSalvamentos = (int)$conn->query("SELECT COUNT(*) as total FROM tb_salvamentos")->fetch_assoc()['total'];
$totalEventos     = $totalCurativos + $totalInfantarios + $totalSalvamentos;

$sqlPraias = "SELECT Praia, SUM(total) as total_eventos FROM (
    SELECT Praia, COUNT(*) as total FROM tb_curativos GROUP BY Praia
    UNION ALL
    SELECT Praia, COUNT(*) as total FROM tb_infantarios GROUP BY Praia
    UNION ALL
    SELECT Praia, COUNT(*) as total FROM tb_salvamentos GROUP BY Praia
) as uniao
GROUP BY Praia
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
    $sql = "SELECT gu.Nome as nome, COUNT(t.UtilizadorID) as total
            FROM gestores_utilizadores gu
            LEFT JOIN $tabela t ON t.UtilizadorID = gu.UtilizadorID
            GROUP BY gu.UtilizadorID, gu.Nome
            ORDER BY gu.Nome";
    $result = $conn->query($sql);
    $dados = [];
    while ($row = $result->fetch_assoc()) {
        $dados[$row['nome']] = (int)$row['total'];
    }
    return $dados;
}

$nadadorCurativos   = contarPorNadador($conn, 'tb_curativos');
$nadadorInfantarios = contarPorNadador($conn, 'tb_infantarios');
$nadadorSalvamentos = contarPorNadador($conn, 'tb_salvamentos');

$labelsNadadores = array_keys($nadadorCurativos);
$dadosCurativosNadador = array_values($nadadorCurativos);
$dadosInfantariosNadador = [];
$dadosSalvamentosNadador = [];
foreach ($labelsNadadores as $nome) {
    $dadosInfantariosNadador[] = $nadadorInfantarios[$nome] ?? 0;
    $dadosSalvamentosNadador[] = $nadadorSalvamentos[$nome] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/stylegestores.css">
</head>
<body>
    <nav class="navbar navbar-gestores">
        <div class="container-fluid">
            <span class="navbar-brand mb-0">Gestor: <?= htmlspecialchars($gestor) ?></span>
            <a class="btn btn-navbar" href="../include/logout.php">Sair</a>
        </div>
    </nav>

    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link active" href="main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Main</span></a>
            <a class="sidebar-link" href="Insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="Insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantarios</span></a>
            <a class="sidebar-link" href="Insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a> 
            <a class="sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Historico</span></a>
            <a class="sidebar-link" href="gestao_utilizadores.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
            <a class="sidebar-link" href="painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Painel de Dados</span></a>
        </aside>

        <main class="conteudo-gestores">
            <p class="texto-gestores">Dashboard</p>

            <div class="cards-dashboard">
                <div class="card-dashboard">
                    <div class="valor"><?= $totalEventos ?></div>
                    <div class="legenda">Total de eventos</div>
                </div>
                <div class="card-dashboard">
                    <div class="valor"><?= $totalCurativos ?></div>
                    <div class="legenda">Curativos</div>
                </div>
                <div class="card-dashboard">
                    <div class="valor"><?= $totalInfantarios ?></div>
                    <div class="legenda">Infantarios</div>
                </div>
                <div class="card-dashboard">
                    <div class="valor"><?= $totalSalvamentos ?></div>
                    <div class="legenda">Salvamentos</div>
                </div>
            </div>

            <div class="grafico-wrapper">
                <h3>Evolução nos últimos 30 dias</h3>
                <div class="grafico-canvas-container">
                    <canvas id="graficoTempo"></canvas>
                </div>
            </div>

            <div class="grafico-wrapper">
                <h3>Eventos por nadador</h3>
                <div class="grafico-canvas-container">
                    <canvas id="graficoNadador"></canvas>
                </div>
            </div>

            <div class="grafico-wrapper">
                <h3>Top 5 praias com mais atividade</h3>
                <div class="grafico-canvas-container">
                    <canvas id="graficoPraias"></canvas>
                </div>
            </div>
        </main>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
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

    new Chart(document.getElementById('graficoTempo'), {
        type: 'line',
        data: {
            labels: labelsDias,
            datasets: [
                {
                    label: 'Curativos',
                    data: dadosCurativosDias,
                    borderColor: '#e63946',
                    backgroundColor: 'rgba(230,57,70,0.15)',
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'Infantarios',
                    data: dadosInfantariosDias,
                    borderColor: '#457b9d',
                    backgroundColor: 'rgba(69,123,157,0.15)',
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'Salvamentos',
                    data: dadosSalvamentosDias,
                    borderColor: '#2a9d8f',
                    backgroundColor: 'rgba(42,157,143,0.15)',
                    tension: 0.3,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom' }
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
                    backgroundColor: '#e63946'
                },
                {
                    label: 'Infantarios',
                    data: dadosInfantariosNadador,
                    backgroundColor: '#457b9d'
                },
                {
                    label: 'Salvamentos',
                    data: dadosSalvamentosNadador,
                    backgroundColor: '#2a9d8f'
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
                backgroundColor: '#f4a261',
                borderRadius: 5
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
