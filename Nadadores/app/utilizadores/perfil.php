<?php
require '../include/db_connect.php';
include "../include/session.php";
verificar_tipo(1);
$nomeUtilizador = $_SESSION['user']['nome'];
$id = $_SESSION['user']['id'];

$img = $conn->query("SELECT caminho from tb_imagem where UtilizadorID = $id");
$im = $img->fetch_assoc();
$nomeImagem = $im['caminho'] ?? 'default_avatar.png';

$totalCurativos   = (int)$conn->query("SELECT COUNT(*) as total FROM tb_curativos where UtilizadorID = $id")->fetch_assoc()['total'];
$totalInfantarios = (int)$conn->query("SELECT COUNT(*) as total FROM tb_infantarios where UtilizadorID = $id")->fetch_assoc()['total'];
$totalSalvamentos = (int)$conn->query("SELECT COUNT(*) as total FROM tb_salvamentos where UtilizadorID = $id")->fetch_assoc()['total'];
$totalEventos     = $totalCurativos + $totalInfantarios + $totalSalvamentos;
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilizadores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/styleutilizadores.css?v=20261001-12">
</head>
<body>
    <nav class="navbar navbar-utilizadores">
        <div class="container-fluid">
            <div class="identidade-painel">
                <img class="logo-painel" src="../../imagens/images.jpg" alt="Logo">
                <span class="tipo-utilizador tipo-Utilizador">Utilizador</span>
            </div>
        </div>
    </nav>

    <div class="layout-utilizadores">
        <aside class="sidebar-utilizadores">
            <a class="sidebar-link" href="main_utilizadores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
            <a class="sidebar-link" href="Insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="Insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link" href="Insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a> 
            <a class="sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-utilizadores perfil-conteudo">
            <div class="perfil-layout">

                <div class="caixa-perfil">
                    <div class="caixa-perfil-topo"></div>

                    <form action="upload.php" method="POST" enctype="multipart/form-data" class="foto-perfil-form">
                        <div class="foto-perfil-preview">
                            <img src="../../uploads/<?= htmlspecialchars($nomeImagem) ?>" alt="Foto de perfil">
                        </div>
                        <input type="file" name="imagem" id="input-imagem-perfil" accept="image/*" hidden>
                    </form>

                    <p class="nome-perfil"><?= htmlspecialchars($nomeUtilizador) ?></p>

                    <!--<button type="button" class="btn-alterar-imagem">Alterar imagem</button>-->
                </div>

                <div class="listas-perfil">
                    <div class="lista-perfil-caixa">
                        <p class="lista-perfil-titulo">Curativos</p>
                        <p class="lista-perfil-valor"><?= $totalCurativos ?></p>
                    </div>
                    <div class="lista-perfil-caixa">
                        <p class="lista-perfil-titulo">Infantários</p>
                        <p class="lista-perfil-valor"><?= $totalInfantarios ?></p>
                    </div>
                    <div class="lista-perfil-caixa">
                        <p class="lista-perfil-titulo">Salvamentos</p>
                        <p class="lista-perfil-valor"><?= $totalSalvamentos ?></p>
                    </div>
                </div>

            </div>

            <div class="cards-dashboard">
                <div class="card-dashboard">
                    <div class="valor"><?= $totalEventos ?></div>
                    <div class="legenda">Total de eventos</div>
                </div>
            </div>


        </main>
    </div>

    <script src="../../js/script.js"></script>
    <script src="../../js/mobile-nav.js?v=20261001-9"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>

