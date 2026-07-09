<?php
include "../include/session.php";
verificar_tipo(2);
$gestor = $_SESSION['user']['nome'];
require '../include/db_connect.php';
$ut = $conn->query("SELECT UtilizadorID, Nome FROM gestores_utilizadores WHERE Cargo = 1");
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestao de utilizadores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/stylegestores.css">
</head>
<body>
    <nav class="navbar navbar-gestores">
        <div class="container-fluid">
            <span class="navbar-brand mb-0">Gestor: <?= $gestor ?></span>
            <a class="btn btn-navbar" href="../include/logout.php">Sair</a>
        </div>
    </nav>

    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link" href="main_gestores.php">Main</a>
            <a class="sidebar-link active" href="gestao_utilizadores.php">Gestao de utilizadores</a>
            <a class="sidebar-link" href="estatisticas.php">Estatisticas</a>
        </aside>

        <main class="conteudo-gestores">
            <p class="texto-gestores">Gestao de utilizadores</p>

            <div class="tabela-gestores-wrapper">
                <h2 class="tabela-gestores-titulo">Lista de utilizadores</h2>
                <table class="table table-striped table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="linha-adicionar">
                            <td>Auto</td>
                            <td>
                                <input type="text" class="form-control form-control-sm" placeholder="Novo nome" aria-label="Novo utilizador">
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-adicionar">Adicionar</button>
                            </td>
                        </tr>
                        <?php if ($ut && $ut->num_rows > 0) { ?>
                            <?php while ($row = $ut->fetch_assoc()) { ?>
                                <tr>
                                    <td><?= $row["UtilizadorID"] ?></td>
                                    <td><?= htmlspecialchars($row["Nome"]) ?></td>
                                    <td class="acoes-gestores">
                                        <button type="button" class="btn btn-sm btn-editar">Editar</button>
                                        <button type="button" class="btn btn-sm btn-eliminar " onclick="ver_index()">Detalhes</button>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="3">Não existem utilizadores para mostrar.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            
            <div id="caixa_info">
                <p class="caixa-titulo">Ver informação</p>
            </div>
        </main>
    </div>
    
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="../../js/script.js"></script>
</body>
</html>
