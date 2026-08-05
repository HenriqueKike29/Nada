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
    <title>Registar infantarios</title>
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
        <a class="admin-sidebar-link active" href="inserir_infantarios.php">Infantarios</a>
        <a class="admin-sidebar-link" href="inserir_salvamentos.php">Salvamentos</a>
        <a class="admin-sidebar-link" href="../lista_ut.php">Utilizadores</a>
        <a class="admin-sidebar-link" href="../lista_praia.php">Praias</a>
        <a class="admin-sidebar-link" href="../lista_mat.php">Materiais</a>
        <a class="admin-sidebar-link" href="../historico.php">Histórico</a>
    </aside>

    <main class="admin-content">
        <div id="reg2">
        <?php $praias = $conn->query ("SELECT * from praias"); ?>
        <form method="POST" action="guarda.php">
            <input type="hidden" name="acao" value="registrar_infantarios">
            <p class="titulo-registo">Registrar infantarios</p>
            <div id="infantarios_selecionados" class="formulario-registo">
                <div class="campo-registo">
                    <label for="genero-curativo">Praia</label>
                    <select name = praia id="genero-curativo" required>
                        <?php while($row = $praias->fetch_assoc()) { ?>
                            <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                        <?php } ?>
                    </select>
                </div>                    
                <div class="campo-registo">
                    <label for="nome-infantario">Nome</label>
                    <input name = nome id="nome-infantario" type="text" required>
                </div>

                <div class="campo-registo">
                    <label for="criancas-infantario">N de criancas</label>
                    <input name = criancas id="criancas-infantario" type="number" min="0" required>
                </div>

                <div class="campo-registo">
                    <label for="educadores-infantario">N de Educadores</label>
                    <input name = educadores id="educadores-infantario" type="number" min="0" required>
                </div>

                <div class="campo-registo">
                    <label for="frequencia-infantario">Frequência</label>
                    <select name = frequencia id="frequencia-infantario" required>
                        <option value="Diariamente">Diariamente</option>
                        <option value="A cada 2 dias">A cada 2 dias</option>
                        <option value="A cada 3 dias">A cada 3 dias</option>
                        <option value="A cada 5 dias">A cada 5 dias</option>
                        <option value="semanal">A cada semana</option>
                        <option value="A cada 2 semanas">A cada 2 semanas</option>
                        <option value="Mensalmente">Mensalmente</option>
                    </select>
                </div>

                <div class="campo-registo">
                    <label for="periodo-infantario">Período</label>
                    <select name="periodo" id="periodo-infantario" required>
                        <option value="Manhã">Manhã</option>
                        <option value="Tarde">Tarde</option>
                        <option value="Final da tarde">Final da tarde</option>
                    </select>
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