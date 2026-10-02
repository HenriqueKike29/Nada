<?php
require '../../include/db_connect.php';
include "../../include/session.php";
verificar_tipo_dentro(3);
$nada = $_SESSION['user']['nome'];
$praias = $conn->query ("SELECT * from praias");
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registar salvamentos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../css/styleadmin.css?v=20261001-12">
</head>
<body>
<nav class="admin-topbar">
    <div class="identidade-painel">
        <img class="logo-painel" src="../../../imagens/images.jpg" alt="Logo">
        <span class="tipo-utilizador tipo-Admin">Admin</span>
    </div>
</nav>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="admin-sidebar-link" href="../dashboard.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="admin-sidebar-link" href="inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
        <a class="admin-sidebar-link active" href="inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="admin-sidebar-link" href="../lista_ut.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
        <a class="admin-sidebar-link" href="../lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link" href="../lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link" href="../historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="../pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="admin-sidebar-link" href="../comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="admin-sidebar-link sidebar-logout" href="../../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
    </aside>

    <main class="admin-content">
        <div id="reg3">
        <?php $praias = $conn->query ("SELECT * from praias"); ?>
        <form method="POST" action="guarda.php">
            <input type="hidden" name="acao" value="registrar_salvamentos">
            <p class="titulo-registo">Registar salvamentos</p>
            <div id="salvamentos_selecionados" class="formulario-registo">
                <div class="campo-registo">
                    <label for="genero-curativo">Praia</label>
                    <select name = praia id="genero-curativo" required>
                        <?php while($row = $praias->fetch_assoc()) { ?>
                            <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                        <?php } ?>
                    </select>
                </div>                    
                <div class="campo-registo">
                    <label for="genero-salvamento">Género</label>
                    <select name = genero id="genero-salvamento" required>
                        <option value="M">M</option>
                        <option value="F">F</option>
                    </select>
                </div>

                <div class="campo-registo">
                    <label for="idade-salvamento">Idade</label>
                    <input name = idade id="idade-salvamento" type="number" min="0" max="123" required>
                </div>

                <div class="campo-registo">
                    <label for="hora-salvamento">Hora</label>
                    <input name = hora id="hora-salvamento" type="time" required>
                </div>

                <div class="campo-registo campo-completo">
                    <label for="descricao-salvamento">Breve descrição da ocorrência</label>
                    <input name = descricao id="descricao-salvamento" type="text" required>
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
</body>
</html>


