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
<main class="admin-page">
    <nav class="navbar-custom">
        <a href="main_admin.php" class="navbar-brand">Painel Admin</a>

        <button class="navbar-toggle-btn" id="navToggle" aria-label="Abrir menu">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <div class="navbar-links" id="navLinks">
            <a href="dashboard.php">Dashboard</a>
            <a href="lista_ut.php">Utilizadores</a>
            <a href="lista_praia.php">Praias</a>
            <a href="lista_mat.php">Materiais</a>
            <a href="historico.php">Historico</a>
            <!--<a href="../include/logout.php">Sair</a>-->
        </div>
    </nav>

    <section class="admin-header">
        <div>
            <p class="admin-kicker">admin</p>
            <h1>Área de administração</h1>
        </div>
        <a class="btn-admin" href="../include/logout.php">Sair</a>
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

<script src="../../js/adminscript.js"></script>
</body>
</html>