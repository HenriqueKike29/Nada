<?php
require '../include/db_connect.php';
include "../include/session.php";

verificar_tipo(2);

$nomeUtilizador = $_SESSION['user']['nome'];
$id = (int) $_SESSION['user']['id'];

$totalCurativos   = (int)$conn->query("SELECT COUNT(*) as total FROM tb_curativos where UtilizadorID = $id")->fetch_assoc()['total'];
$totalInfantarios = (int)$conn->query("SELECT COUNT(*) as total FROM tb_infantarios where UtilizadorID = $id")->fetch_assoc()['total'];
$totalSalvamentos = (int)$conn->query("SELECT COUNT(*) as total FROM tb_salvamentos where UtilizadorID = $id")->fetch_assoc()['total'];
$totalEventos     = $totalCurativos + $totalInfantarios + $totalSalvamentos;

$hoje = new DateTimeImmutable('today');
$dataInicio = new DateTimeImmutable($hoje->format('Y') . '-01-01');
$fimAno = new DateTimeImmutable($hoje->format('Y') . '-12-31');
$inicioGrelha = $dataInicio->modify('-' . $dataInicio->format('w') . ' days');
$inicioSql = $dataInicio->format('Y-m-d');
$fimSql = $hoje->format('Y-m-d');

$stmtAtividade = $conn->prepare("
    SELECT atividade.dia, COUNT(*) AS total
    FROM (
        SELECT DATE(DataCriacao) AS dia
        FROM tb_curativos
        WHERE UtilizadorID = ? AND DataCriacao >= ? AND DataCriacao < DATE_ADD(?, INTERVAL 1 DAY)
        UNION ALL
        SELECT DATE(DataCriacao) AS dia
        FROM tb_infantarios
        WHERE UtilizadorID = ? AND DataCriacao >= ? AND DataCriacao < DATE_ADD(?, INTERVAL 1 DAY)
        UNION ALL
        SELECT DATE(DataCriacao) AS dia
        FROM tb_salvamentos
        WHERE UtilizadorID = ? AND DataCriacao >= ? AND DataCriacao < DATE_ADD(?, INTERVAL 1 DAY)
    ) AS atividade
    GROUP BY atividade.dia
");
$stmtAtividade->bind_param(
    "issississ",
    $id, $inicioSql, $fimSql,
    $id, $inicioSql, $fimSql,
    $id, $inicioSql, $fimSql
);
$stmtAtividade->execute();
$resultadoAtividade = $stmtAtividade->get_result();
$atividadePorDia = [];
while ($registo = $resultadoAtividade->fetch_assoc()) {
    $atividadePorDia[$registo['dia']] = (int) $registo['total'];
}

$meses = [1 => 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
$semanas = [];
$mesesGrelha = [];
$totalAtividadeAno = 0;
$cursorSemana = $inicioGrelha;
while ($cursorSemana <= $fimAno) {
    $indiceSemana = count($semanas);
    $semanas[$indiceSemana] = [];
    for ($diaSemana = 0; $diaSemana < 7; $diaSemana++) {
        $data = $cursorSemana->modify('+' . $diaSemana . ' days');
        $dataFormatada = $data->format('Y-m-d');
        $estaNoAno = $data >= $dataInicio && $data <= $fimAno;
        $estaNoPeriodo = $estaNoAno && $data <= $hoje;
        $totalDia = $estaNoPeriodo ? ($atividadePorDia[$dataFormatada] ?? 0) : 0;
        $semanas[$indiceSemana][] = [
            'data' => $dataFormatada,
            'total' => $totalDia,
            'visivel' => $estaNoPeriodo
        ];
        $totalAtividadeAno += $totalDia;

        if ($estaNoAno && !isset($mesesGrelha[$indiceSemana]) && ($data->format('d') === '01' || $indiceSemana === 0)) {
            $mesesGrelha[$indiceSemana] = $meses[(int) $data->format('n')];
        }
    }
    $cursorSemana = $cursorSemana->modify('+7 days');
}
$maxAtividadeDia = $atividadePorDia ? max($atividadePorDia) : 0;
$rotuloAtividade = $totalAtividadeAno === 1 ? 'atividade' : 'atividades';
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil do utilizador</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/styleutilizadores.css?v=20261001-12">
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261112-2">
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
            <a class="sidebar-link" href="main_utilizadores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
            <a class="sidebar-link" href="Insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="Insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link" href="Insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a> 
            <a class="sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
            <a class="sidebar-link active" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
            <a class="sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-utilizadores admin-content perfil-painel">
            <section class="admin-header">
                <div>
                    <p class="admin-kicker">Utilizador</p>
                    <h1>Perfil</h1>
                </div>
            </section>

            <section class="perfil-painel-conta">
                <div>
                    <p class="perfil-painel-etiqueta">Conta de utilizador</p>
                    <h2><?= htmlspecialchars($nomeUtilizador, ENT_QUOTES, 'UTF-8') ?></h2>
                </div>
            </section>

            <section class="perfil-painel-estatisticas" aria-label="Totais de eventos">
                <article class="perfil-painel-estatistica">
                    <p>Curativos</p>
                    <strong><?= $totalCurativos ?></strong>
                </article>
                <article class="perfil-painel-estatistica">
                    <p>Infantários</p>
                    <strong><?= $totalInfantarios ?></strong>
                </article>
                <article class="perfil-painel-estatistica">
                    <p>Salvamentos</p>
                    <strong><?= $totalSalvamentos ?></strong>
                </article>
                <article class="perfil-painel-estatistica perfil-painel-estatistica-total">
                    <p>Total de eventos</p>
                    <strong><?= $totalEventos ?></strong>
                </article>
            </section>

            <section class="perfil-atividade">
                <div class="perfil-atividade-cabecalho">
                    <div>
                        <p class="perfil-painel-etiqueta">Atividade do ano</p>
                        <h2><?= $totalAtividadeAno ?> <?= $rotuloAtividade ?></h2>
                    </div>
                    <span>Registos criados</span>
                </div>

                <div class="perfil-atividade-scroll">
                    <div class="perfil-atividade-grelha" role="img" aria-label="Calendário com a atividade diária de registos em <?= $hoje->format('Y') ?>">
                        <div class="perfil-atividade-meses" style="grid-template-columns: repeat(<?= count($semanas) ?>, 11px)">
                            <?php foreach ($mesesGrelha as $indiceSemana => $mes): ?>
                                <span style="grid-column: <?= $indiceSemana + 1 ?> / span 1"><?= htmlspecialchars($mes, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="perfil-atividade-dias-semana" aria-hidden="true">
                            <span>dom</span><span>seg</span><span>ter</span><span>qua</span><span>qui</span><span>sex</span><span>sáb</span>
                        </div>
                        <div class="perfil-atividade-semanas">
                            <?php foreach ($semanas as $semana): ?>
                                <div class="perfil-atividade-semana">
                                    <?php foreach ($semana as $dia): ?>
                                        <?php
                                        $nivel = $dia['total'] > 0 && $maxAtividadeDia > 0
                                            ? (int) ceil(($dia['total'] / $maxAtividadeDia) * 4)
                                            : 0;
                                        $dataLegivel = (new DateTimeImmutable($dia['data']))->format('d/m/Y');
                                        $descricaoDia = $dia['total'] . ' ' . ($dia['total'] === 1 ? 'registo' : 'registos') . ' em ' . $dataLegivel;
                                        ?>
                                        <?php if ($dia['visivel']): ?>
                                            <span class="perfil-atividade-dia perfil-atividade-nivel-<?= $nivel ?>" title="<?= htmlspecialchars($descricaoDia, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($descricaoDia, ENT_QUOTES, 'UTF-8') ?>"></span>
                                        <?php else: ?>
                                            <span class="perfil-atividade-dia perfil-atividade-vazio" aria-hidden="true"></span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="perfil-atividade-legenda" aria-label="Escala de atividade">
                    <span>Menos</span>
                    <span class="perfil-atividade-dia perfil-atividade-nivel-0" aria-hidden="true"></span>
                    <span class="perfil-atividade-dia perfil-atividade-nivel-1" aria-hidden="true"></span>
                    <span class="perfil-atividade-dia perfil-atividade-nivel-2" aria-hidden="true"></span>
                    <span class="perfil-atividade-dia perfil-atividade-nivel-3" aria-hidden="true"></span>
                    <span class="perfil-atividade-dia perfil-atividade-nivel-4" aria-hidden="true"></span>
                    <span>Mais</span>
                </div>
            </section>
        </main>
    </div>

    <script src="../../js/script.js"></script>
    <script src="../../js/mobile-nav.js?v=20261001-9"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
