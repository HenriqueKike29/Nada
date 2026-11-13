<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_tipo(3);

$registosEliminados = obterRegistosEliminados($conn);
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registos eliminados</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261016-5">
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
            <a class="admin-sidebar-link active" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
            <a class="admin-sidebar-link" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
            <a class="admin-sidebar-link" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
            <a class="admin-sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
            <a class="admin-sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="admin-content historico-page">
            <section class="admin-header">
                <div>
                    <p class="admin-kicker">admin</p>
                    <h1>Eliminados recentemente</h1>
                    <p class="admin-header-description">Recupere aqui os registos eliminados nos últimos 3 dias.</p>
                </div>
            </section>
            <?php $flash = obter_flash(); if ($flash): ?>
                <div class="alerta-<?= htmlspecialchars(classe_flash($flash['tipo']), ENT_QUOTES, 'UTF-8') ?>" role="<?= $flash['tipo'] === 'success' ? 'status' : 'alert' ?>" aria-live="<?= $flash['tipo'] === 'success' ? 'polite' : 'assertive' ?>"><?= htmlspecialchars($flash['mensagem'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <div class="admin-card">
                <?= renderizarRegistosEliminados($registosEliminados, 'restaurar.php') ?>
                <?php if (!$registosEliminados): ?>
                    <div class="item-historico-vazio">Não existem registos eliminados que possam ser recuperados.</div>
                <?php endif; ?>
                <p><a class="btn-vista" href="historico.php">Voltar ao histórico</a></p>
            </div>
        </main>
    </div>
</body>
</html>
