<?php
require '../include/session.php';
verificar_tipo(3);
require '../include/db_connect.php';
require '../include/ligacao_users.php';
require_once '../include/utilizadores_externos.php';
$utilizadores = carregarUtilizadoresExternos($bd_users);
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Gestores</title>
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261001-12">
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
        <a class="admin-sidebar-link" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="admin-sidebar-link" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="admin-sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="admin-sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
    </aside>

<main class="admin-content">
    <section class="admin-header">
        <div>
            <p class="admin-kicker">admin</p>
        </div>
    </section>

    <section class="admin-columns">
        <div>
            <div class="admin-card">
                <h2 class="admin-subtitle">Lista de Utilizadores</h2>
                <div class="admin-table-wrap">
                    <table class="admin-table admin-list-table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Cargo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($utilizadores as $row) {
                                $cargos = $row['cargos'] ? implode(', ', $row['cargos']) : 'Sem cargo'; ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($cargos, ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
    </main>
</div>

<script src="../../js/adminscript.js"></script>
<script src="../../js/mobile-nav.js?v=20261001-9"></script>
</body>
</html>

