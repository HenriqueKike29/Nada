<?php
require '../../include/db_connect.php';
include "../../include/session.php";
verificar_tipo_dentro(2);
$nomeUtilizador = $_SESSION['user']['nome'];
$praias = $conn->query("SELECT PraiaID, Nome from praias WHERE Activa = 1 ORDER BY Nome");
$dadosFormulario = obter_formulario_antigo('registrar_infantarios');
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registar infantários</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../css/styleutilizadores.css?v=20261029-1">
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
            <a class="sidebar-link active" href="inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link" href="inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
            <a class="sidebar-link" href="../historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
            <a class="sidebar-link" href="../perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="sidebar-link sidebar-logout" href="../../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-utilizadores">
            <div id="reg2">
            <form method="POST" action="guarda_ut.php">
                <input type="hidden" name="acao" value="registrar_infantarios">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <p class="titulo-registo">Registar infantários</p>
                <div id="infantarios_selecionados" class="formulario-registo">
                    <div class="campo-registo">
                        <label for="praia-infantario">Praia</label>
                        <select name="praia" id="praia-infantario" required>
                            <option value="" disabled<?= ($dadosFormulario['praia'] ?? '') === '' ? ' selected' : '' ?>>Selecione uma praia</option>
                            <?php while ($row = $praias->fetch_assoc()) { ?>
                                <option value="<?= (int)$row["PraiaID"] ?>"<?= opcao_formulario_selecionada($dadosFormulario, 'praia', $row["PraiaID"]) ?>><?= htmlspecialchars($row["Nome"]) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="campo-registo">
                        <label for="nome-infantario">Nome do infantário</label>
                        <input name="nome" id="nome-infantario" type="text" value="<?= valor_formulario($dadosFormulario, 'nome') ?>" required>
                    </div>
                    <div class="campo-registo">
                        <label for="criancas-infantario">N.º de crianças</label>
                        <input name="criancas" id="criancas-infantario" type="number" min="1" value="<?= valor_formulario($dadosFormulario, 'criancas') ?>" required>
                    </div>
                    <div class="campo-registo">
                        <label for="educadores-infantario">N.º de educadores</label>
                        <input name="educadores" id="educadores-infantario" type="number" min="1" value="<?= valor_formulario($dadosFormulario, 'educadores') ?>" required>
                    </div>
                    <div class="campo-registo">
                        <label for="frequencia-infantario">Frequência</label>
                        <select name="frequencia" id="frequencia-infantario" required>
                            <option value="Diariamente"<?= opcao_formulario_selecionada($dadosFormulario, 'frequencia', 'Diariamente') ?>>Diariamente</option>
                            <option value="A cada 2 dias"<?= opcao_formulario_selecionada($dadosFormulario, 'frequencia', 'A cada 2 dias') ?>>A cada 2 dias</option>
                            <option value="A cada 3 dias"<?= opcao_formulario_selecionada($dadosFormulario, 'frequencia', 'A cada 3 dias') ?>>A cada 3 dias</option>
                            <option value="A cada 5 dias"<?= opcao_formulario_selecionada($dadosFormulario, 'frequencia', 'A cada 5 dias') ?>>A cada 5 dias</option>
                            <option value="semanal"<?= opcao_formulario_selecionada($dadosFormulario, 'frequencia', 'semanal') ?>>A cada semana</option>
                            <option value="A cada 2 semanas"<?= opcao_formulario_selecionada($dadosFormulario, 'frequencia', 'A cada 2 semanas') ?>>A cada 2 semanas</option>
                            <option value="Mensalmente"<?= opcao_formulario_selecionada($dadosFormulario, 'frequencia', 'Mensalmente') ?>>Mensalmente</option>
                        </select>
                    </div>
                    <div class="campo-registo">
                        <label for="periodo-infantario">Período</label>
                        <select name="periodo" id="periodo-infantario" required>
                            <option value="Manhã"<?= opcao_formulario_selecionada($dadosFormulario, 'periodo', 'Manhã') ?>>Manhã</option>
                            <option value="Tarde"<?= opcao_formulario_selecionada($dadosFormulario, 'periodo', 'Tarde') ?>>Tarde</option>
                            <option value="Final da tarde"<?= opcao_formulario_selecionada($dadosFormulario, 'periodo', 'Final da tarde') ?>>Final da tarde</option>
                            <option value="Dia todo"<?= opcao_formulario_selecionada($dadosFormulario, 'periodo', 'Dia todo') ?>>Dia todo</option>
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
    <script src="../../../js/script.js?v=20261015-2"></script>
    <script src="../../../js/mobile-nav.js?v=20261001-9"></script>
    <script src="../../../js/validacao-formulario.js?v=20261029-1"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</body>
</html>
