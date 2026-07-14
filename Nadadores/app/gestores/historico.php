<?php
require '../include/db_connect.php';
include "../include/session.php";
verificar_tipo(2);
$gestor = $_SESSION['user']['nome'];

if (isset($_GET['mudar'])) {
    $_SESSION['estilo'] = (int)$_GET['mudar'];
    header("location: historico.php");
    exit();
}

$estilo = $_SESSION['estilo'];

$data = new DateTime();
$cur = $conn->query("SELECT * FROM tb_curativos");
$inf = $conn->query("SELECT * FROM tb_infantarios");
$sal = $conn->query("SELECT * FROM tb_salvamentos");
$temEventos = false;
$praias = $conn->query("SELECT * FROM praias");
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/stylegestores.css">
</head>
<body>
    <nav class="navbar navbar-gestores">
        <div class="container-fluid">
            <span class="navbar-brand mb-0">Gestor: <?= htmlspecialchars($gestor) ?></span>
            <a class="btn btn-navbar" href="../include/logout.php">Sair</a>
        </div>
    </nav>

    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link" href="inserir.php">Main</a>
            <a class="sidebar-link" href="main_gestores.php">Dashboard</a>
            <a class="sidebar-link" href="gestao_utilizadores.php">Gestao de utilizadores</a>
            <a class="sidebar-link active" href="historico.php">Historico</a>
            <a class="sidebar-link" href="estatisticas.php">Ficheiros</a>
        </aside>

        <main class="conteudo-gestores">
            <p class="texto-gestores">Histórico</p>

            <div class="historico-wrapper">
                <?php if ($estilo == 1) { ?>
                    <div class="historico-toolbar">
                        <h2 class="texto-gestores" style="font-size:18px;margin:0;">Eventos das últimas 24 horas</h2>
                        <a href="historico.php?mudar=0" class="btn-vista">Ver tudo</a>
                    </div>
                    <?php
                    while ($row = $cur->fetch_assoc()) {
                        $dataCriacao = new DateTime($row['DataCriacao']);
                        $dataCriacao->modify('+1 day');
                        $txt = $row['Resumo_incidente'];
                        $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                        if ($dataCriacao > $data) {
                            $temEventos = true;
                            $diferenca = $data->diff($dataCriacao);
                            $horasRestantes = $diferenca->h + 1;
                            echo "<p class='item-historico'><strong>Curativo</strong> - Resumo: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$horasRestantes} horas restantes</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($row['Material_utilizado'], ENT_QUOTES)."')\">Alterar</button></p>";
                        }
                    }

                    while ($row = $inf->fetch_assoc()) {
                        $dataCriacao = new DateTime($row['DataCriacao']);
                        $dataCriacao->modify('+1 day');
                        $txt = $row['Nome'];
                        $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                        if ($dataCriacao > $data) {
                            $temEventos = true;
                            $diferenca = $data->diff($dataCriacao);
                            $horasRestantes = $diferenca->h + 1;
                            echo "<p class='item-historico'><strong>Infantario</strong> - Nome: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$horasRestantes} horas restantes</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></p>";
                        }
                    }

                    while ($row = $sal->fetch_assoc()) {
                        $dataCriacao = new DateTime($row['DataCriacao']);
                        $dataCriacao->modify('+1 day');
                        $txt = $row['Breve_descricao'];
                        $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                        if ($dataCriacao > $data) {
                            $temEventos = true;
                            $diferenca = $data->diff($dataCriacao);
                            $horasRestantes = $diferenca->h + 1;
                            echo "<p class='item-historico'><strong>Salvamento</strong> - Descricao: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$horasRestantes} horas restantes</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></p>";
                        }
                    }

                    if (!$temEventos) {
                        echo "<p class='item-historico'>Não existem eventos nas últimas 24 horas.</p>";
                    }
                    ?>
                <?php } else if ($estilo == 0) { ?>
                    <div class="historico-toolbar">
                        <h2 class="texto-gestores" style="font-size:18px;margin:0;">Todos os Eventos</h2>
                        <a href="historico.php?mudar=1" class="btn-vista">Ver ultimas 24H</a>
                        <form action="data.php" method="POST" class="form-procura-data">
                            <input name = "utilizador" type="text" placeholder="Utilizador:">
                            <input name="data" type="date">
                            <button type="submit" name="acao" value="procurar" class="btn-procurar">Procurar</button>
                        </form>
                    </div>
                    <?php
                    while ($row = $cur->fetch_assoc()) {
                        $dataCriacao = new DateTime($row['DataCriacao']);
                        $txt = $row['Resumo_incidente'];
                        $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        $dataFormatada = $dataCriacao->format('d/m/Y');
                        echo "<p class='item-historico'><strong>Curativo</strong> - Resumo: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($row['Material_utilizado'], ENT_QUOTES)."')\">Alterar</button></p>";
                    }

                    while ($row = $inf->fetch_assoc()) {
                        $dataCriacao = new DateTime($row['DataCriacao']);
                        $txt = $row['Nome'];
                        $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        $dataFormatada = $dataCriacao->format('d/m/Y');
                        echo "<p class='item-historico'><strong>Infantario</strong> - Nome: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></p>";
                    }

                    while ($row = $sal->fetch_assoc()) {
                        $dataCriacao = new DateTime($row['DataCriacao']);
                        $txt = $row['Breve_descricao'];
                        $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        $dataFormatada = $dataCriacao->format('d/m/Y');
                        echo "<p class='item-historico'><strong>Salvamento</strong> - Descricao: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></p>";
                    }

                    if (!$temEventos) {
                        echo "<p class='item-historico'>Não existem eventos.</p>";
                    }
                    ?>
                <?php } else { ?>
                    <div class="historico-toolbar">
                        <h2 class="texto-gestores" style="font-size:18px;margin:0;">Todos os Eventos</h2>
                        <a href="historico.php?mudar=0" class="btn-vista">Ver tudo</a>
                        <form action="data.php" method="POST" class="form-procura-data">
                            <input name = "utilizador" type="text" placeholder="Utilizador:">
                            <input name="data" type="date">
                            <button type="submit" name="acao" value="procurar" class="btn-procurar">Procurar</button>
                            <button type="submit" name="acao" value="limpar" class="btn-limpar">Limpar</button>
                        </form>
                    </div>
                    <?php
                    while ($row = $cur->fetch_assoc()) {
                        $dataCriacao = new DateTime($row['DataCriacao']);
                        $txt = $row['Resumo_incidente'];
                        $dataProcura = new DateTime($_SESSION['data_procura']);
                        $dataFormatada = $dataCriacao->format('d/m/Y');
                        $hoje = new DateTime();
                        $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                        if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                            if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {
                                $temEventos = true;
                                $diferenca = $data->diff($dataCriacao);
                                echo "<p class='item-historico'><strong>Curativo</strong> - Resumo: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($row['Material_utilizado'], ENT_QUOTES)."')\">Alterar</button></p>";
                            }
                        }
                        else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                            if ($nome == $_SESSION['ut']){
                                $temEventos = true;
                                echo "<p class='item-historico'><strong>Curativo</strong> - Resumo: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($row['Material_utilizado'], ENT_QUOTES)."')\">Alterar</button></p>";

                            }
                        }
                        else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                            if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                                $temEventos = true;
                                echo "<p class='item-historico'><strong>Curativo</strong> - Resumo: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($row['Material_utilizado'], ENT_QUOTES)."')\">Alterar</button></p>";

                            }
                        }
                        else{
                            echo "<p class='item-historico'>Digite algum valor.</p>";
                        }
                    }
                    while ($row = $inf->fetch_assoc()) {
                        $dataCriacao = new DateTime($row['DataCriacao']);
                        $txt = $row['Nome'];
                        $dataProcura = new DateTime($_SESSION['data_procura']);
                        $dataFormatada = $dataCriacao->format('d/m/Y');
                        $hoje = new DateTime();
                        $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                        if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                            if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {
                                $temEventos = true;
                                $diferenca = $data->diff($dataCriacao);
                                echo "<p class='item-historico'><strong>Infantario</strong> - Nome: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) . " <span>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></p>";
                            }
                        }
                        else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                            if ($nome == $_SESSION['ut']){
                                $temEventos = true;
                                echo "<p class='item-historico'><strong>Infantario</strong> - Nome: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) . " <span>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></p>";

                            }
                        }
                        else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                            if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                                $temEventos = true;
                                echo "<p class='item-historico'><strong>Infantario</strong> - Nome: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) . " <span>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></p>";

                            }
                        }
                        else{
                            echo "<p class='item-historico'>Digite algum valor.</p>";
                        }                        
                    }

                    while ($row = $sal->fetch_assoc()) {
                        $dataCriacao = new DateTime($row['DataCriacao']);
                        $txt = $row['Breve_descricao'];
                        $dataProcura = new DateTime($_SESSION['data_procura']);
                        $dataFormatada = $dataCriacao->format('d/m/Y');
                        $hoje = new DateTime();
                        $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                        if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                            if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {
                                $temEventos = true;
                                $diferenca = $data->diff($dataCriacao);
                                echo "<p class='item-historico'><strong>Salvamento</strong> - Descricao: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></p>";
                            }
                        }
                        else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                            if ($nome == $_SESSION['ut']){
                                $temEventos = true;
                                echo "<p class='item-historico'><strong>Salvamento</strong> - Descricao: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></p>";

                            }
                        }
                        else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                            if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                                $temEventos = true;
                                echo "<p class='item-historico'><strong>Salvamento</strong> - Descricao: " . htmlspecialchars($txt) . "  -> Utilizador: " . htmlspecialchars($nome) ." <span>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></p>";

                            }
                        }
                        else{
                            echo "<p class='item-historico'>Digite algum valor.</p>";
                        }                        
                    }                        
                    

                    if (!$temEventos) {
                        echo "<p class='item-historico'>Não existem eventos.</p>";
                    }
                    ?>
                <?php } ?>
            </div>
        </main>
    </div>

    <div id="caixac">
        <p class="caixa-titulo">Editar curativo</p>
        <form class="caixa-form" method="POST" action="editar.php">
            <input type="hidden" name="acao" value="alterar_curativo">
            <input type="hidden" name="id" id="curativo-id">
            <div class="campo-registo">
                <label for="praia-curativo">Praia</label>
                <select name="praia" id="praia-curativo" required>
                    <?php while ($row = $praias->fetch_assoc()) { ?>
                        <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="campo-registo">
                <label for="curativo-genero">Genero</label>
                <select name="genero" id="curativo-genero" required>
                    <option value="M">M</option>
                    <option value="F">F</option>
                </select>
            </div>
            <div class="campo-registo">
                <label for="curativo-idade">Idade</label>
                <input name="idade" id="curativo-idade" type="number" min="0" max="123" required>
            </div>
            <div class="campo-registo">
                <label for="curativo-resumo">Resumo do incidente</label>
                <input name="resumo" id="curativo-resumo" type="text" required>
            </div>
            <div class="campo-registo">
                <label for="curativo-material">Material utilizado</label>
                <input name="material" id="curativo-material" type="text" required>
            </div>
            <div class="botoes-caixa">
                <button class="btn-voltar" onclick="fecharcaixa()" type="button">fechar</button>
                <button class="btn-guardar" type="submit">Guardar</button>
            </div>
        </form>
    </div>

    <div id="caixai">
        <?php $praias = $conn->query("SELECT * from praias"); ?>
        <p class="caixa-titulo">Editar infantario</p>
        <form class="caixa-form" method="POST" action="editar.php">
            <input type="hidden" name="acao" value="alterar_infantario">
            <input type="hidden" name="id" id="infantario-id">
            <div class="campo-registo">
                <label for="praia-infantario">Praia</label>
                <select name="praia" id="praia-infantario" required>
                    <?php while ($row = $praias->fetch_assoc()) { ?>
                        <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="campo-registo">
                <label for="infantario-nome">Nome</label>
                <input name="nome" id="infantario-nome" type="text" required>
            </div>
            <div class="campo-registo">
                <label for="infantario-criancas">N de criancas</label>
                <input name="criancas" id="infantario-criancas" type="number" min="0" required>
            </div>
            <div class="campo-registo">
                <label for="infantario-educadores">N de Educadores</label>
                <input name="educadores" id="infantario-educadores" type="number" min="0" required>
            </div>
            <div class="campo-registo">
                <label for="frequencia-infantario">Frequência</label>
                <select name="frequencia" id="frequencia-infantario" required>
                    <option value="Diariamente">Diariamente</option>
                    <option value="A cada 2 dias">A cada 2 dias</option>
                    <option value="A cada 3 dias">A cada 3 dias</option>
                    <option value="A cada 5 dias">A cada 5 dias</option>
                    <option value="semanal">A cada semana</option>
                    <option value="A cada 2 semanas">A cada 2 semanas</option>
                    <option value="Mensalmente">Mensalmente</option>
                </select>
            </div>
            <div class="campo-registo campo-periodo">
                <label>Período</label>
                <div class="periodo-grupo">
                    <input name="periodo_inicio" id="infantario-periodo-inicio" type="time" required>
                    <span class="periodo-separador">até</span>
                    <input name="periodo_fim" id="infantario-periodo-fim" type="time" required>
                </div>
            </div>
            <div class="botoes-caixa">
                <button class="btn-voltar" onclick="fecharcaixa()" type="button">fechar</button>
                <button class="btn-guardar" type="submit">Guardar</button>
            </div>
        </form>
    </div>

    <div id="caixas">
        <?php $praias = $conn->query("SELECT * from praias"); ?>
        <p class="caixa-titulo">Editar salvamento</p>
        <form class="caixa-form" method="POST" action="editar.php">
            <input type="hidden" name="acao" value="alterar_salvamento">
            <input type="hidden" name="id" id="salvamento-id">
            <div class="campo-registo">
                <label for="praia-salvamento">Praia</label>
                <select name="praia" id="praia-salvamento" required>
                    <?php while ($row = $praias->fetch_assoc()) { ?>
                        <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="campo-registo">
                <label for="salvamento-genero">Genero</label>
                <select name="genero" id="salvamento-genero" required>
                    <option value="M">M</option>
                    <option value="F">F</option>
                </select>
            </div>
            <div class="campo-registo">
                <label for="salvamento-idade">Idade</label>
                <input name="idade" id="salvamento-idade" type="number" min="0" max="123" required>
            </div>
            <div class="campo-registo">
                <label for="salvamento-hora">Hora</label>
                <input name="hora" id="salvamento-hora" type="time" required>
            </div>
            <div class="campo-registo">
                <label for="salvamento-descricao">Breve descricao da ocorrencia</label>
                <input name="descricao" id="salvamento-descricao" type="text" required>
            </div>
            <div class="botoes-caixa">
                <button class="btn-voltar" onclick="fecharcaixa()" type="button">fechar</button>
                <button class="btn-guardar" type="submit">Guardar</button>
            </div>
        </form>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="../../js/adminscript.js"></script>
<script src="../../js/script.js"></script>
</body>
</html>