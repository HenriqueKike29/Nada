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
            <span class="navbar-brand mb-0">Gestor</span>
            <a class="btn btn-navbar" href="../include/logout.php">Sair</a>
        </div>
    </nav>

    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link" href="main_gestores.php">Main</a>
            <a class="sidebar-link" href="Insercao/inserir_curativos.php">Curativos</a>
            <a class="sidebar-link" href="Insercao/inserir_infantarios.php">Infantarios</a>
            <a class="sidebar-link" href="Insercao/inserir_salvamentos.php">Salvamentos</a> 
            <a class="sidebar-link" href="historico.php">Historico</a>
            <a class="sidebar-link" href="gestao_utilizadores.php">Utilizadores</a>
            <a class="sidebar-link active" href="painel_dados.php">Painel de Dados</a>
        </aside>

        <main class="conteudo-gestores">
            
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="../../js/script.js"></script>
</body>
</html>
