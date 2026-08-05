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
        <a class="admin-sidebar-link" href="dashboard.php">Dashboard</a>
        <a class="admin-sidebar-link" href="insercao/inserir_curativos.php">Curativos</a>
        <a class="admin-sidebar-link" href="insercao/inserir_infantarios.php">Infantarios</a>
        <a class="admin-sidebar-link" href="insercao/inserir_salvamentos.php">Salvamentos</a>
        <a class="admin-sidebar-link" href="lista_ut.php">Utilizadores</a>
        <a class="admin-sidebar-link" href="lista_praia.php">Praias</a>
        <a class="admin-sidebar-link active" href="lista_mat.php">Materiais</a>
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
                <div class="admin-card-header">
                    <h2 class="admin-subtitle">Lista de Materiais</h2>
                    <form action="adicionar_mat.php" method="POST" class="admin-inline-form">
                        <input name="nome" type="text" placeholder="Nome do material" required>
                        <button type="submit" class="btn-admin">Adicionar</button>
                    </form>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <tbody>
                            <?php while($row = $materiais->fetch_assoc()) { ?>
                            <tr>
                                <td>
                                    <span class="mat-nome"><?= htmlspecialchars($row["Nome"]) ?></span>
                                    <input type="text" class="mat-nome-input" value="<?= htmlspecialchars($row["Nome"]) ?>" style="display:none;">
                                </td>
                                <td class="text-end">
                                    <form action="editar_mat.php" method="POST" class="d-inline mat-form">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($row["MateriaisID"]) ?>">
                                        <input type="hidden" name="nome" class="mat-nome-hidden">
                                        <button type="button" class="btn-admin btn-admin-sm btn-editar">Editar</button>
                                        <button type="submit" class="btn-admin btn-admin-sm btn-guardar" style="display:none;">Guardar</button>
                                    </form>
                                    <form action="eliminar_mat.php" method="POST" onsubmit="return confirm('Apagar este material?');" class="d-inline">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($row["MateriaisID"]) ?>">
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