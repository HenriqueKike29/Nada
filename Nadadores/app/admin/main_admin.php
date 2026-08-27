<?php
require '../include/session.php';
verificar_tipo(3);
require '../include/db_connect.php';
$resultado = $conn->query("SELECT * FROM gestores_utilizadores");
$praias = $conn->query ("SELECT * from praias");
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
        <a class="admin-sidebar-link" href="dashboard.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="lista_ut.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
        <a class="admin-sidebar-link" href="lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link" href="lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Painel de Dados</span></a>
    </aside>

    <main class="admin-content">
    <section class="admin-header">
        <div>
            <p class="admin-kicker">admin</p>
            <h1>Área de administração</h1>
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

        <div>
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-subtitle">Lista de Praias</h2>
                    <form action="adicionar.php" method="POST" class="admin-inline-form">
                        <input name="nome" type="text" placeholder="Nome da praia" required>
                        <button type="submit" class="btn-admin">Adicionar</button>
                    </form>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <tbody>
                            <?php while($row = $praias->fetch_assoc()) { ?>
                            <tr>
                                <td><?= htmlspecialchars($row["Nome"]) ?></td>
                                <td class="text-end">
                                    <form action="eliminar.php" method="POST" onsubmit="return confirm('Apagar esta praia?');" class="d-inline">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($row["PraiaID"]) ?>">
                                        <button type="submit" class="btn-admin btn-admin-sm">Eliminar</button>
                                    </form>
                                </td>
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

