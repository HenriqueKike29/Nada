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
    <link rel="stylesheet" href="../../css/styleadmin.css">
</head>
<body>
<nav class="admin-topbar">
    <span class="admin-topbar-brand">Painel Admin</span>
    <a class="btn-admin" href="../include/logout.php">Sair</a>
</nav>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="admin-sidebar-link" href="dashboard.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="admin-sidebar-link" href="lista_ut.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
        <a class="admin-sidebar-link" href="lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link" href="lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link active" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="admin-sidebar-link" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
    </aside>

    <main class="admin-content">
        <section class="admin-header">
            <div>
                <p class="admin-kicker">admin</p>
                <h1>Dados</h1>
            </div>
        </section>

        <div class="pesquisas-grid pesquisas-grid-simple">
            <a class="pesquisa-card" href="pesquisa_curativos.php"><i class="fa-solid fa-kit-medical"></i><span>Curativos</span></a>
            <a class="pesquisa-card" href="pesquisa_infantarios.php"><i class="fa-solid fa-children"></i><span>Infantários</span></a>
            <a class="pesquisa-card" href="pesquisa_salvamentos.php"><i class="fa-solid fa-life-ring"></i><span>Salvamentos</span></a>
            <a class="pesquisa-card" href="pesquisa_praias.php"><i class="fa-solid fa-umbrella-beach"></i><span>Praias</span></a>
        </div>
    </main>
</div>
</body>
</html>