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
    <title>Registar infantários</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../css/styleadmin.css">
</head>
<body>
<nav class="admin-topbar">
    <span class="admin-topbar-brand">Painel Admin</span>
    <a class="btn-admin" href="../../include/logout.php">Sair</a>
</nav>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="admin-sidebar-link" href="../dashboard.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="admin-sidebar-link active" href="inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
        <a class="admin-sidebar-link" href="inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="admin-sidebar-link" href="../lista_ut.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
        <a class="admin-sidebar-link" href="../lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link" href="../lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link" href="../historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="../pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="admin-sidebar-link" href="../comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
    </aside>

    <main class="admin-content">
        <div id="reg2">
        <?php $praias = $conn->query ("SELECT * from praias"); ?>
        <form method="POST" action="guarda.php">
            <input type="hidden" name="acao" value="registrar_infantarios">
            <p class="titulo-registo">Registar infantários</p>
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
                    <label for="criancas-infantario">N.º de crianças</label>
                    <input name = criancas id="criancas-infantario" type="number" min="0" required>
                </div>

                <div class="campo-registo">
                    <label for="educadores-infantario">N.º de educadores</label>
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
                        <option value="Dia todo">Dia todo</option>
                    </select>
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
</body>
</html>


