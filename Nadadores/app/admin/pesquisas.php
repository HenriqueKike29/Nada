<?php
include "../include/session.php";
verificar_tipo(3);
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dados</title>
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261016-3">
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

    <main class="admin-content pagina-pesquisas">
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
                    <span class="pesquisa-card-descricao">Consultar e filtrar registos de assistência.</span>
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
    </main>
</div>
<script src="../../js/mobile-nav.js?v=20261001-9"></script>
</body>
</html>