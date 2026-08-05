<?php
require '../../include/db_connect.php';
include "../../include/session.php";
verificar_tipo(3);
$nada = $_SESSION['user']['nome'];
$praias = $conn->query ("SELECT * from praias");
$materiais = $conn->query ("SELECT * from materiais");
$mat = $conn->query ("SELECT * from tb_material");

?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registar curativos</title>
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
        <a class="admin-sidebar-link active" href="inserir_curativos.php">Curativos</a>
        <a class="admin-sidebar-link" href="inserir_infantarios.php">Infantarios</a>
        <a class="admin-sidebar-link" href="inserir_salvamentos.php">Salvamentos</a>
        <a class="admin-sidebar-link" href="../lista_ut.php">Utilizadores</a>
        <a class="admin-sidebar-link" href="../lista_praia.php">Praias</a>
        <a class="admin-sidebar-link" href="../lista_mat.php">Materiais</a>
        <a class="admin-sidebar-link" href="../historico.php">Histórico</a>
    </aside>

    <main class="admin-content">
        <div id="reg1">
        <form method="POST" action="guarda.php">
            <input type="hidden" name="acao" value="registrar_curativos">
            <p class="titulo-registo">Registrar curativos</p>
            <div id="curativos_selecionados" class="formulario-registo">

                <div class="campo-registo">
                    <label for="genero-curativo">Praia</label>
                    <select name = praia id="genero-curativo" required>
                        <?php while($row = $praias->fetch_assoc()) { ?>
                            <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                        <?php } ?>
                    </select>
                </div>

                <div class="campo-registo">
                    <label for="genero-curativo">Genero</label>
                    <select name = genero id="genero-curativo" required>
                        <option value="M">M</option>
                        <option value="F">F</option>
                    </select>
                </div>

                <div class="campo-registo">
                    <label for="idade-curativo">Idade</label>
                    <input name = idade id="idade-curativo" type="number" min="1" max="123" required>
                </div>

                <div class="campo-registo">
                    <label for="hora-salvamento">Hora</label>
                    <input name = hora id="hora-curativo" type="time" required>
                </div>

                <div class="campo-registo campo-completo">
                    <label for="resumo-curativo">Resumo do incidente</label>
                    <input name = resumo id="resumo-curativo" type="text" required>
                </div>

                <input type="hidden" name="lista_materiais_json" id="lista_materiais_json" value="[]">
                <input type="hidden" name="lista_quantidades_json" id="lista_quantidades_json" value="[]">

                <div class="admin-card admin-card-materiais">
                    <div class="admin-card-header admin-card-header-material">
                        <div class="campo-registo">
                            <label for="material-curativo">Material utilizado</label>
                            <select name = material id="material-curativo" required>
                                <?php while($row = $materiais->fetch_assoc()) { ?>
                                <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="campo-registo campo-quantidade">
                            <label for="material_quantidade">Quantidade</label>
                            <input name="quantidade" type="number" id="material_quantidade" placeholder="quantidade" step="1" min="1">
                        </div>
                        <button type="button" class="btn-admin-add" onclick="listas()">Adicionar</button>
                    </div>

                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <tbody id="lista_materiais_corpo">
                            </tbody>
                        </table>
                    </div>
                </div>
                <input type="hidden" name="total_contador" id="total_contador" value="0">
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