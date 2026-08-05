<?php
require '../../include/db_connect.php';
include "../../include/session.php";
verificar_tipo(3);
$nada = $_SESSION['user']['nome'];
$praias = $conn->query ("SELECT * from praias");
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registar salvamentos</title>
    <link rel="stylesheet" href="../../../css/styleadmin.css">
</head>
<body>
<nav class="admin-topbar">
    <span class="admin-topbar-brand">Painel Admin</span>
    <a class="btn-admin" href="../../include/logout.php">Sair</a>
</nav>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="admin-sidebar-link" href="../dashboard.php">Dashboard</a>
        <a class="admin-sidebar-link" href="inserir_curativos.php">Curativos</a>
        <a class="admin-sidebar-link" href="inserir_infantarios.php">Infantarios</a>
        <a class="admin-sidebar-link active" href="inserir_salvamentos.php">Salvamentos</a>
        <a class="admin-sidebar-link" href="../lista_ut.php">Utilizadores</a>
        <a class="admin-sidebar-link" href="../lista_praia.php">Praias</a>
        <a class="admin-sidebar-link" href="../lista_mat.php">Materiais</a>
        <a class="admin-sidebar-link" href="../historico.php">Histórico</a>
    </aside>

    <main class="admin-content">
        <div id="reg3">
        <?php $praias = $conn->query ("SELECT * from praias"); ?>
        <form method="POST" action="guarda.php">
            <input type="hidden" name="acao" value="registrar_salvamentos">
            <p class="titulo-registo">Registrar salvamentos</p>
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
                    <label for="genero-salvamento">Genero</label>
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
                    <label for="descricao-salvamento">Breve descricao da ocorrencia</label>
                    <input name = descricao id="descricao-salvamento" type="text" required>
                </div>

                <button class="btn-registo" type="submit">Guardar</button>
                <?php if (isset($_SESSION['mensagem'])) { ?>
                    <div class="alerta-sucesso"><?= $_SESSION['mensagem'] ?></div>
                    <?php unset($_SESSION['mensagem']); ?>
                <?php } ?>                    
            </div>
        </form>
        </div>
    </main>
</div>

<script src="../../../js/script.js"></script>
</body>
</html>