<?php
require '../../include/db_connect.php';
include "../../include/session.php";
verificar_tipo_dentro(2);
$nada = $_SESSION['user']['nome'];
$praias = $conn->query ("SELECT * from praias");
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilizadores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../../css/styleutilizadores.css">
    <link rel="stylesheet" href="../../../css/stylegestores.css">
</head>
<body>
    <nav class="navbar navbar-gestores">
        <div class="container-fluid">
            <span class="navbar-brand mb-0">Painel Gestor</span>
            <a class="btn btn-navbar" href="../../include/logout.php">Sair</a>
        </div>
    </nav>

    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link" href="../main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
            <a class="sidebar-link" href="inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link active" href="inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
            <a class="sidebar-link" href="../historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
            <a class="sidebar-link" href="../gestao_utilizadores.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
            <a class="sidebar-link" href="../painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
            <a class="sidebar-link" href="../../admin/comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        </aside>

        <main class="conteudo-gestores">
            <div id= "reg3" >
            <?php $praias = $conn->query ("SELECT * from praias"); ?>
            <form method="POST" action="guarda.php">
                <input type="hidden" name="acao" value="registrar_salvamentos">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
