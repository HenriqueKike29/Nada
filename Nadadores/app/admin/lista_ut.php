<?php
require '../include/session.php';
verificar_tipo(3);
require '../include/db_connect.php';
$resultado = $conn->query("SELECT * FROM gestores_utilizadores");
$praias = $conn->query ("SELECT * from praias");
$carg = "";
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Gestores</title>
    <link rel="stylesheet" href="../../css/styleadmin.css">
</head>
<body>
<nav class="admin-topbar">
    <span class="admin-topbar-brand">Painel Admin</span>
    <a class="btn-admin" href="../include/logout.php">Sair</a>
</nav>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="admin-sidebar-link" href="dashboard.php">Dashboard</a>
        <a class="admin-sidebar-link" href="insercao/inserir_curativos.php">Curativos</a>
        <a class="admin-sidebar-link" href="insercao/inserir_infantarios.php">Infantarios</a>
        <a class="admin-sidebar-link" href="insercao/inserir_salvamentos.php">Salvamentos</a>
        <a class="admin-sidebar-link active" href="lista_ut.php">Utilizadores</a>
        <a class="admin-sidebar-link" href="lista_praia.php">Praias</a>
        <a class="admin-sidebar-link" href="lista_mat.php">Materiais</a>
        <a class="admin-sidebar-link" href="historico.php">Histórico</a>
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
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Cargo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $resultado->fetch_assoc()) {
                                if (htmlspecialchars($row["Cargo"])==1){
                                    $carg = "Utilizador";
                                }
                                else{
                                    $carg = "Gestor";
                                }?>
                            <tr>
                                <td><?= htmlspecialchars($row["Nome"]) ?></td>
                                <td><?= $carg ?></td>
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
</body>
</html>