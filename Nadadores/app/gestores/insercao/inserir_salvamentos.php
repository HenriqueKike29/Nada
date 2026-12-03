<?php
require '../../include/db_connect.php';
require_once '../../include/testemunhas_salvamentos.php';
include "../../include/session.php";
verificar_tipo_dentro(1);
$nada = $_SESSION['user']['nome'];
$praias = $conn->query ("SELECT PraiaID, Nome from praias WHERE Activa = 1 ORDER BY Nome");
$dadosFormulario = obter_formulario_antigo('registrar_salvamentos');
$nomesTestemunhas = $dadosFormulario['testemunha_nome'] ?? [];
$contactosTestemunhas = $dadosFormulario['testemunha_contacto'] ?? [];
$indicativosTestemunhas = $dadosFormulario['testemunha_indicativo'] ?? [];
$totalTestemunhas = max(count($nomesTestemunhas), count($contactosTestemunhas), count($indicativosTestemunhas), 1);
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registar salvamentos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../../css/styleutilizadores.css?v=20261029-1">
    <link rel="stylesheet" href="../../../css/stylegestores.css?v=20261029-1">
    <link rel="stylesheet" href="../../../css/testemunhas.css?v=20261203-4">
</head>
<body>
    <nav class="navbar navbar-gestores">
        <div class="container-fluid">
            <div class="identidade-painel">
                <img class="logo-painel" src="../../../imagens/images.jpg" alt="Logo">
                <span class="tipo-utilizador tipo-Gestor">Gestor</span>
            </div>
        </div>
    </nav>

    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link" href="../main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
            <a class="sidebar-link" href="inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link active" href="inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
            <a class="sidebar-link" href="../historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
            <a class="sidebar-link" href="../painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
            <a class="sidebar-link" href="../../admin/comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="sidebar-link" href="../perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="sidebar-link sidebar-logout" href="../../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-gestores">
            <div id= "reg3" >
            <?php $praias = $conn->query ("SELECT PraiaID, Nome from praias WHERE Activa = 1 ORDER BY Nome"); ?>
            <form method="POST" action="guarda.php" data-testemunhas data-submit-feedback>
                <input type="hidden" name="acao" value="registrar_salvamentos">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <p class="titulo-registo">Registar salvamentos</p>
                <div id="salvamentos_selecionados" class="formulario-registo">
                    <div class="campo-registo">
                        <label for="praia-salvamento">Praia</label>
                        <select name="praia" id="praia-salvamento" required>
                            <option value="" disabled<?= ($dadosFormulario['praia'] ?? '') === '' ? ' selected' : '' ?>>Selecione uma praia</option>
                            <?php while($row = $praias->fetch_assoc()) { ?>
                                <option value="<?= (int)$row["PraiaID"] ?>"<?= opcao_formulario_selecionada($dadosFormulario, 'praia', $row["PraiaID"]) ?>><?= htmlspecialchars($row["Nome"]) ?></option>
                            <?php } ?>
                        </select>
                    </div>                    
                    <div class="campo-registo">
                        <label for="genero-salvamento">Género</label>
                        <select name = genero id="genero-salvamento" required>
                            <option value="M"<?= opcao_formulario_selecionada($dadosFormulario, 'genero', 'M') ?>>M</option>
                            <option value="F"<?= opcao_formulario_selecionada($dadosFormulario, 'genero', 'F') ?>>F</option>
                            <option value="O"<?= opcao_formulario_selecionada($dadosFormulario, 'genero', 'O') ?>>Outro</option>
                        </select>
                    </div>

                    <div class="campo-registo">
                        <label for="idade-salvamento">Idade</label>
                        <input name = idade id="idade-salvamento" type="number" min="0" max="123" value="<?= valor_formulario($dadosFormulario, 'idade') ?>" required>
                    </div>

                    <div class="campo-registo">
                        <label for="hora-salvamento">Hora</label>
                        <input name = hora id="hora-salvamento" type="time" value="<?= valor_formulario($dadosFormulario, 'hora') ?>" required>
                    </div>

                    <div class="campo-registo campo-completo">
                        <label for="descricao-salvamento">Breve descrição da ocorrência</label>
                        <textarea name="descricao" id="descricao-salvamento" rows="1" minlength="5" maxlength="225" data-auto-resize required><?= valor_formulario($dadosFormulario, 'descricao') ?></textarea>
                    </div>

                    <section class="campo-registo campo-completo testemunhas-bloco" aria-labelledby="testemunhas-titulo">
                        <div class="testemunhas-cabecalho">
                            <div>
                                <h2 id="testemunhas-titulo">Testemunhas</h2>
                                <p>Adicione o nome e o contacto de quem presenciou a ocorrência.</p>
                            </div>
                            <span class="testemunhas-opcional">Opcional</span>
                        </div>
                        <div class="testemunhas-lista" data-testemunhas-lista>
                            <?php for ($i = 0; $i < $totalTestemunhas; $i++): ?>
                                <div class="testemunha-linha">
                                    <label class="testemunha-campo">Nome<input type="text" name="testemunha_nome[]" maxlength="255" value="<?= htmlspecialchars((string)($nomesTestemunhas[$i] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                                    <div class="testemunha-campo indicativo-campo">
                                        <span>Indicativo</span>
                                        <details class="comparacao-materiais-menu indicativo-menu">
                                            <summary class="comparacao-materiais-resumo" data-indicativo-resumo><?= htmlspecialchars(rotuloIndicativo((string)($indicativosTestemunhas[$i] ?? '+351')), ENT_QUOTES, 'UTF-8') ?></summary>
                                            <div class="comparacao-materiais-painel indicativo-painel">
                                                <input type="search" class="comparacao-materiais-pesquisa" data-pesquisa-indicativo placeholder="Pesquisar país ou código..." aria-label="Pesquisar país ou indicativo" autocomplete="off">
                                                <select name="testemunha_indicativo[]" class="indicativo-opcoes" size="7" autocomplete="tel-country-code" aria-label="Indicativo do país"><?= opcoesIndicativo((string)($indicativosTestemunhas[$i] ?? '+351')) ?></select>
                                                <p class="indicativo-sem-resultados" data-indicativo-vazio hidden>Nenhum país encontrado.</p>
                                            </div>
                                        </details>
                                    </div>
                                    <label class="testemunha-campo">Contacto<input type="text" name="testemunha_contacto[]" inputmode="numeric" pattern="[0-9]{4,14}" minlength="4" maxlength="12" title="Introduza 4 ou mais algarismos; o número completo não pode ultrapassar 15 algarismos." autocomplete="tel-national" value="<?= htmlspecialchars((string)($contactosTestemunhas[$i] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                                    <button class="btn-remover-testemunha" type="button" aria-label="Remover testemunha">Remover</button>
                                </div>
                            <?php endfor; ?>
                        </div>
                        <button class="btn-adicionar-testemunha" type="button" data-adicionar-testemunha><span aria-hidden="true">+</span> Adicionar testemunha</button>
                    </section>

                    <button class="btn-registo" type="submit">Guardar</button>
                    <?php $flash = obter_flash(); if ($flash): ?>
                        <div class="alerta-<?= htmlspecialchars(classe_flash($flash['tipo']), ENT_QUOTES, 'UTF-8') ?>" role="<?= $flash['tipo'] === 'success' ? 'status' : 'alert' ?>" aria-live="<?= $flash['tipo'] === 'success' ? 'polite' : 'assertive' ?>"><?= htmlspecialchars($flash['mensagem'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>
            </form>
            </div>
        </main>
    </div>
<script src="../../../js/script.js?v=20261203-5"></script>
<script src="../../../js/mobile-nav.js?v=20261001-9"></script>
<script>window.indicativosPaises = <?= json_encode(indicativosPaises(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
<script src="../../../js/testemunhas-salvamento.js?v=20261203-4"></script>
<script src="../../../js/validacao-formulario.js?v=20261203-1"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
