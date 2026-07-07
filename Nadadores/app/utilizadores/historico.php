<?php
require '../include/db_connect.php';
include "../include/session.php";
verificar_tipo(1);
$nada = $_SESSION['user']['nome'];
$id = $_SESSION['user']['id'];

$data = new DateTime();
$cur = $conn->query("SELECT * from tb_curativos where UtilizadorID = $id");
$inf = $conn->query("SELECT * from tb_infantarios where UtilizadorID = $id");
$sal = $conn->query("SELECT * from tb_salvamentos where UtilizadorID = $id");

?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilizadores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/styleutilizadores.css?v=2">
</head>
<body>
    <nav class="navbar navbar-utilizadores">
        <div class="container-fluid">
            <span class="navbar-brand mb-0">Nadador:  <?= $nada ?></span>
            <a class="btn btn-navbar" href="../include/logout.php">Sair</a>
        </div>
    </nav>

    <div class="layout-utilizadores">
        <aside class="sidebar-utilizadores">
            <a class="sidebar-link" href="main_utilizadores.php">Main</a>
            <a class="sidebar-link active" href="historico.php">Historico</a>
        </aside>

        <main class="conteudo-utilizadores">
            <p class="texto-historico">Ultimas 24 horas</p>
            <?php
            while ($row = $cur->fetch_assoc()){
                $dataCriacao = new DateTime($row['DataCriacao']);
                $dataCriacao->modify('+1 day');
                $txt = $row['Resumo_incidente'];
                if ($dataCriacao > $data){
                    echo "Curativo -> " .$txt ."<br>";
                }
            }
            while ($row = $inf->fetch_assoc()){
                $dataCriacao = new DateTime($row['DataCriacao']);
                $dataCriacao->modify('+1 day');
                $txt = $row['Nome'];
                if ($dataCriacao > $data){
                    echo "Infantario -> " .$txt ."<br>";
                }
            }
            while ($row = $sal->fetch_assoc()){
                $dataCriacao = new DateTime($row['DataCriacao']);
                $dataCriacao->modify('+1 day');
                $txt = $row['Breve_descricao'];
                if ($dataCriacao > $data){
                    echo "Salvamento -> " .$txt ."<br>";
                }
            }
            ?>
        </main>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
