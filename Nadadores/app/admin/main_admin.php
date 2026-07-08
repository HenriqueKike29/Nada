<?php
require '../include/session.php';
verificar_tipo(3);
require '../include/db_connect.php';
$resultado = $conn->query("SELECT * FROM gestores_utilizadores");
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Gestores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/styleadmin.css">
</head>
<body>
<main class="admin-page">
    <section class="admin-header">
        <div>
            <p class="admin-kicker">Área de administração</p>
            <h1>Lista de Gestores</h1>
        </div>
        <a class="btn btn-admin" href="../include/logout.php">Voltar</a>
    </section>

    <section class="admin-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Pass</th>
                        <th>Cargo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $resultado->fetch_assoc()) { ?>
                    <tr>
                        <td><?= htmlspecialchars($row["UtilizadorID"]) ?></td>
                        <td><?= htmlspecialchars($row["Nome"]) ?></td>
                        <td><?= htmlspecialchars($row["Pass"]) ?></td>
                        <td><?= htmlspecialchars($row["Cargo"]) ?></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
