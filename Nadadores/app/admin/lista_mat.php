<?php
require '../include/session.php';
verificar_tipo(3);
require '../include/db_connect.php';
$resultado = $conn->query("SELECT * FROM gestores_utilizadores");
$materiais = $conn->query ("SELECT * from materiais");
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
        <a class="admin-sidebar-link" href="dashboard.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="admin-sidebar-link" href="lista_ut.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
        <a class="admin-sidebar-link" href="lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link active" href="lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="admin-sidebar-link" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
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
                <div class="admin-card-header">
                    <h2 class="admin-subtitle">Lista de Materiais</h2>
                    <form action="adicionar_mat.php" method="POST" class="admin-inline-form">
                        <input name="nome" type="text" placeholder="Nome do material" required>
                        <button type="submit" class="btn-admin">Adicionar</button>
                    </form>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table admin-list-table admin-list-table-actions">
                        <tbody>
                            <?php while($row = $materiais->fetch_assoc()) { ?>
                            <tr>
                                <td>
                                    <span class="mat-nome"><?= htmlspecialchars($row["Nome"]) ?></span>
                                    <input type="text" class="mat-nome-input" value="<?= htmlspecialchars($row["Nome"]) ?>" style="display:none;">
                                </td>
                                <td class="text-end">
                                    <div class="admin-list-actions">
                                    <form action="editar_mat.php" method="POST" class="mat-form">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($row["MateriaisID"]) ?>">
                                        <input type="hidden" name="nome" class="mat-nome-hidden">
                                        <button type="button" class="btn-admin btn-admin-sm btn-editar">Editar</button>
                                        <button type="submit" class="btn-admin btn-admin-sm btn-guardar" style="display:none;">Guardar</button>
                                    </form>
                                    <form action="eliminar_mat.php" method="POST" onsubmit="return confirm('Apagar este material?');">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($row["MateriaisID"]) ?>">
                                        <button type="submit" class="btn-admin btn-admin-sm">Eliminar</button>
                                    </form>
                                    </div>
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


