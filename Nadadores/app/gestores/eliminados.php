<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_tipo(1);

$registosEliminados = obterRegistosEliminados($conn);
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registos eliminados</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/stylegestores.css?v=20261016-11">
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
            <a class="sidebar-link active" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
            <a class="sidebar-link" href="painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
            <a class="sidebar-link" href="../admin/comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
            <a class="sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
            <a class="sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-gestores historico-page">
            <section class="gestores-eliminados-header">
                <div>
                    <p class="gestores-historico-kicker">gestores</p>
                    <h1>Eliminados recentemente</h1>
                    <p>Recupere aqui os registos eliminados nos últimos 3 dias.</p>
                </div>
            </section>
            <?php $flash = obter_flash(); if ($flash): ?>
                <div class="alerta-<?= htmlspecialchars(classe_flash($flash['tipo']), ENT_QUOTES, 'UTF-8') ?>" role="<?= $flash['tipo'] === 'success' ? 'status' : 'alert' ?>" aria-live="<?= $flash['tipo'] === 'success' ? 'polite' : 'assertive' ?>"><?= htmlspecialchars($flash['mensagem'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <section class="gestores-eliminados-card">
                <?= renderizarRegistosEliminados($registosEliminados, 'restaurar.php') ?>
                <?php if (!$registosEliminados): ?>
                    <div class="item-historico-vazio">Não existem registos eliminados que possam ser recuperados.</div>
                <?php endif; ?>
                <p class="eliminados-voltar"><a class="btn-vista" href="historico.php">Voltar ao histórico</a></p>
            </section>
        </main>
    </div>
    <script src="../../js/mobile-nav.js?v=20261001-9"></script>
</body>
</html>
