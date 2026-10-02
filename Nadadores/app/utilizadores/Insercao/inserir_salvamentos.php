<?php
require '../../include/db_connect.php';
include "../../include/session.php";
verificar_tipo_dentro(1);
$nomeUtilizador = $_SESSION['user']['nome'];
$praias = $conn->query("SELECT * from praias");
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilizadores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../css/styleutilizadores.css?v=20261001-12">
</head>
<body>
    <nav class="navbar navbar-utilizadores">
        <div class="container-fluid">
            <div class="identidade-painel">
                <img class="logo-painel" src="../../../imagens/images.jpg" alt="Logo">
                <span class="tipo-utilizador tipo-Utilizador">Utilizador</span>
            </div>
        </div>
    </nav>

    <div class="layout-utilizadores">
        <aside class="sidebar-utilizadores">
            <a class="sidebar-link" href="../main_utilizadores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
            <a class="sidebar-link" href="inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link active" href="inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
            <a class="sidebar-link" href="../historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="sidebar-link sidebar-logout" href="../../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-utilizadores">
            <div id="reg3">
            <form method="POST" action="guarda_ut.php">
                <input type="hidden" name="acao" value="registrar_salvamentos">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <p class="titulo-registo">Registar salvamentos</p>
                <div id="salvamentos_selecionados" class="formulario-registo">
                    <div class="campo-registo">
                        <label for="genero-curativo">Praia</label>
                        <select name="praia" id="genero-curativo" required>
                            <?php while ($row = $praias->fetch_assoc()) { ?>
                                <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="campo-registo">
                        <label for="genero-salvamento">Género</label>
                        <select name="genero" id="genero-salvamento" required>
                            <option value="M">M</option>
                            <option value="F">F</option>
                        </select>
                    </div>
                    <div class="campo-registo">
                        <label for="idade-salvamento">Idade</label>
                        <input name="idade" id="idade-salvamento" type="number" min="0" max="123" required>
                    </div>
                    <div class="campo-registo">
                        <label for="hora-salvamento">Hora</label>
                        <input name="hora" id="hora-salvamento" type="time" required>
                    </div>
                    <div class="campo-registo campo-completo">
                        <label for="descricao-salvamento">Breve descrição da ocorrência</label>
                        <input name="descricao" id="descricao-salvamento" type="text" required>
                    </div>
                    <button class="btn-registo" type="submit">Guardar</button>
                    <?php $flash = obter_flash(); if ($flash): ?>
                        <div class="alerta-<?= htmlspecialchars(classe_flash($flash['tipo']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['mensagem'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>
            </form>
            </div>
        </main>
    </div>
    <script src="../../../js/script.js"></script>
    <script src="../../../js/mobile-nav.js?v=20261001-9"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</body>
</html>
