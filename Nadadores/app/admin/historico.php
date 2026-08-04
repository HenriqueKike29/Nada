<?php
require '../include/db_connect.php';
include "../include/session.php";
verificar_tipo(3);
$nada = $_SESSION['user']['nome'];

if (isset($_GET['mudar'])) {
    $_SESSION['estilo'] = (int)$_GET['mudar'];
    header("location: historico.php");
    exit();
}



$estilo = $_SESSION['estilo'];
echo "<script> console.log($estilo) </script>";


$data = new DateTime();
$cur = $conn->query("SELECT * FROM tb_curativos");
$inf = $conn->query("SELECT * FROM tb_infantarios");
$sal = $conn->query("SELECT * FROM tb_salvamentos");
$temEventos = false;
$praias = $conn->query("SELECT * FROM praias");
$materiais = $conn->query("SELECT * FROM materiais");
function mudar(){
    if ($_SESSION['estilo']==1){
        $_SESSION['estilo']=0;
        header("location:historico.php");
    }
    else if ($_SESSION['estilo']==0){
        $_SESSION['estilo']=1;
        header("location:historico.php");
    }
}
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico</title>
    <link rel="stylesheet" href="../../css/styleadmin.css">
</head>
<body>
<main class="admin-page">
    <nav class="navbar-custom">
        <a href="main_admin.php" class="navbar-brand">Painel Admin</a>

        <button class="navbar-toggle-btn" id="navToggle" aria-label="Abrir menu">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <div class="navbar-links" id="navLinks">
            <a href="dashboard.php">Dashboard</a>
            <a href="lista_ut.php">Utilizadores</a>
            <a href="lista_praia.php">Praias</a>
            <a href="lista_mat.php">Materiais</a>
            <a href="historico.php">Historico</a>
            <!--<a href="../include/logout.php">Sair</a>-->
        </div>
    </nav>

    <section class="admin-header">
        <div>
            <p class="admin-kicker">admin</p>
            <h1>Histórico</h1>
        </div>
        <a class="btn-admin" href="../include/logout.php">Sair</a>
    </section>

    <div class="admin-card">
        <?php if ($estilo==1){ ?>
        <div class="historico-toolbar">
            <h2 class="admin-subtitle">Eventos das últimas 24 horas</h2> 
            <a href="historico.php?mudar=0" class="btn-admin">Ver tudo</a>
        </div>
        <?php
        while ($row = $cur->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $dataCriacao->modify('+1 day');
            $txt = $row['Resumo_incidente'];
            $matRes = $conn->query("SELECT material, Quantidade FROM tb_material WHERE tb_curativosID = " . (int)$row['tb_curativosID']);
            $materiaisCurativo = [];
            while ($m = $matRes->fetch_assoc()) {
                $materiaisCurativo[] = ['material' => $m['material'], 'quantidade' => $m['Quantidade']];
            }
            $materiaisJson = json_encode($materiaisCurativo);
            $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
            if ($dataCriacao > $data) {
                $temEventos = true;
                $diferenca = $data->diff($dataCriacao);
                $horasRestantes = $diferenca->h +1;
                echo "<p class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$horasRestantes} horas restantes</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></span></p>";                }
        }

        while ($row = $inf->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $dataCriacao->modify('+1 day');
            $txt = $row['Nome'];
            $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
            if ($dataCriacao > $data) {
                $temEventos = true;
                $diferenca = $data->diff($dataCriacao);
                $horasRestantes = $diferenca->h +1;
                echo "<p class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$horasRestantes} horas restantes</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></p>";                }
        }

        while ($row = $sal->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $dataCriacao->modify('+1 day');
            $txt = $row['Breve_descricao'];
            $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
            if ($dataCriacao > $data) {
                $temEventos = true;
                $diferenca = $data->diff($dataCriacao);
                $horasRestantes = $diferenca->h +1;
                echo "<p class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$horasRestantes} horas restantes</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></p>";                }
        }

        if (!$temEventos) {
            echo "<p class='item-historico'>Não existem eventos nas últimas 24 horas.</p>";
        }
        ?>
        <?php } else if ($estilo==0) {?>
            <div class="historico-toolbar">
                <h2 class="admin-subtitle">Todos os Eventos</h2>
                <a href="historico.php?mudar=1" class="btn-admin">Ver ultimas 24H</a>
                <form action="data.php" method="POST" class="form-procura-data">
                    <input name = "utilizador" type="text" placeholder="Utilizador:">
                    <div class="tipo-seletor">
                        <input type="radio" name="cis" id="cis-curativo-a" value="Curativo" checked>
                        <label for="cis-curativo-a" class="tipo-curativo">Curativo</label>
                        <input type="radio" name="cis" id="cis-infantario-a" value="Infantario">
                        <label for="cis-infantario-a" class="tipo-infantario">Infantario</label>
                        <input type="radio" name="cis" id="cis-salvamento-a" value="Salvamento">
                        <label for="cis-salvamento-a" class="tipo-salvamento">Salvamento</label>
                    </div>
                    <input name="data" type="date">
                    <button type="submit" name="acao" value="procurar" class="btn-procurar">Procurar</button>
                </form>
            </div>
        <?php
        while ($row = $cur->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $txt = $row['Resumo_incidente'];
            $matRes = $conn->query("SELECT material, Quantidade FROM tb_material WHERE tb_curativosID = " . (int)$row['tb_curativosID']);
            $materiaisCurativo = [];
            while ($m = $matRes->fetch_assoc()) {
                $materiaisCurativo[] = ['material' => $m['material'], 'quantidade' => $m['Quantidade']];
            }
            $materiaisJson = json_encode($materiaisCurativo);
            $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];            
            $temEventos = true;
            $diferenca = $data->diff($dataCriacao);
            $dataFormatada = $dataCriacao->format('d/m/Y');
            echo "<p class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></span></p>";                }

        while ($row = $inf->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $txt = $row['Nome'];
            $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];        
            $temEventos = true;
            $diferenca = $data->diff($dataCriacao);
            $dataFormatada = $dataCriacao->format('d/m/Y');
            echo "<p class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></p>";                }
        

        while ($row = $sal->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $txt = $row['Breve_descricao'];
            $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];      
            $temEventos = true;
            $diferenca = $data->diff($dataCriacao);
            $dataFormatada = $dataCriacao->format('d/m/Y');
            echo "<p class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></p>";                }
        

        if (!$temEventos) {
            echo "<p class='item-historico'>Não existem eventos.</p>";
        }
        ?>
        <?php } else  {?>
            <div class="historico-toolbar">
                <h2 class="admin-subtitle">Todos os Eventos</h2>
                <a href="historico.php?mudar=0" class="btn-admin">Ver tudo</a>
                <form action="data.php" method="POST" class="form-procura-data">
                    <input name = "utilizador" type="text" placeholder="Utilizador:">
                    <div class="tipo-seletor">
                        <input type="radio" name="cis" id="cis-curativo-b" value="Curativo" checked>
                        <label for="cis-curativo-b" class="tipo-curativo">Curativo</label>
                        <input type="radio" name="cis" id="cis-infantario-b" value="Infantario">
                        <label for="cis-infantario-b" class="tipo-infantario">Infantario</label>
                        <input type="radio" name="cis" id="cis-salvamento-b" value="Salvamento">
                        <label for="cis-salvamento-b" class="tipo-salvamento">Salvamento</label>
                    </div>
                    <input name="data" type="date">
                    <button type="submit" name="acao" value="procurar" class="btn-procurar">Procurar</button>
                    <button type="submit" name="acao" value="limpar" class="btn-limpar">Limpar</button>
                </form>
            </div>
        <?php
        if ($_SESSION['cis']==""){
            while ($row = $cur->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Resumo_incidente'];
            $matRes = $conn->query("SELECT material, Quantidade FROM tb_material WHERE tb_curativosID = " . (int)$row['tb_curativosID']);
            $materiaisCurativo = [];
            while ($m = $matRes->fetch_assoc()) {
                $materiaisCurativo[] = ['material' => $m['material'], 'quantidade' => $m['Quantidade']];
            }
            $materiaisJson = json_encode($materiaisCurativo);
                $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome']; 
                $dataProcura = new DateTime($_SESSION['data_procura']);
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {           
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<p class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></span></p>";                
                    }
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></span></p>";                

                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></span></p>";                

                    }
                }
                else{
                    echo "<p class='item-historico'>Digite algum valor.</p>";
                }             
            }
            while ($row = $inf->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Nome'];
                $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                $dataProcura = new DateTime($_SESSION['data_procura']); 
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {   
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<p class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></p>";            
                    }
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></p>";                

                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></p>";                

                    }
                }
                else{
                    echo "<p class='item-historico'>Digite algum valor.</p>";
                }                

            }

            while ($row = $sal->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Breve_descricao'];
                $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome']; 
                $dataProcura = new DateTime($_SESSION['data_procura']);
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {           
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<p class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></p>";
                    }   
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></p>";

                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></p>";

                    }
                }
                else{
                    echo "<p class='item-historico'>Digite algum valor.</p>";
                }               
            }
        }
        else if ($_SESSION['cis']=="Curativo"){
            while ($row = $cur->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Resumo_incidente'];
            $matRes = $conn->query("SELECT material, Quantidade FROM tb_material WHERE tb_curativosID = " . (int)$row['tb_curativosID']);
            $materiaisCurativo = [];
            while ($m = $matRes->fetch_assoc()) {
                $materiaisCurativo[] = ['material' => $m['material'], 'quantidade' => $m['Quantidade']];
            }
            $materiaisJson = json_encode($materiaisCurativo);
                $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome']; 
                $dataProcura = new DateTime($_SESSION['data_procura']);
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {           
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<p class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></span></p>";                
                    }
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></span></p>";                

                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></span></p>";                

                    }
                }
                else if($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    $temEventos = true;
                    echo "<p class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada} </span><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></span></p>";                

                }                
                else{
                    echo "<p class='item-historico'>Digite algum valor.</p>";
                }             
            }            
        }
        else if ($_SESSION['cis']=="Infantario"){
            while ($row = $inf->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Nome'];
                $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];
                $dataProcura = new DateTime($_SESSION['data_procura']); 
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {   
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<p class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></p>";            
                    }
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></p>";                

                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></p>";                

                    }
                }
                else if($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    $temEventos = true;
                    echo "<p class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></p>";                

                }                
                else{
                    echo "<p class='item-historico'>Digite algum valor.</p>";
                }                

            }
        }
        else if ($_SESSION['cis']=="Salvamento"){
            while ($row = $sal->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Breve_descricao'];
                $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome']; 
                $dataProcura = new DateTime($_SESSION['data_procura']);
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {           
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<p class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></p>";
                    }   
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></p>";

                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<p class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></p>";

                    }
                }
                else if($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    $temEventos = true;
                    echo "<p class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></p>";

                }
                else{
                    echo "<p class='item-historico'>Digite algum valor.</p>";
                }               
            }
        }


        if (!$temEventos) {
            echo "<p class='item-historico'>Não existem eventos.</p>";
        }
        ?>
        <?php }?>
    </div>

<div id="caixac">
    <p class="caixa-titulo">Editar curativo</p>
    <form class="caixa-form" method="POST" action="editar.php" >
        <input type="hidden" name="acao" value="alterar_curativo">
        <input type="hidden" name = id id="curativo-id">
        <div class="campo-registo">
            <label for="genero-curativo">Praia</label>
            <select name = praia id="praia-curativo" required>
                <?php while($row = $praias->fetch_assoc()) { ?>
                    <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                <?php } ?>
            </select>
        </div>

        <div class="campo-registo">
            <label for="curativo-genero">Genero</label>
            <select name = genero id="curativo-genero" required>
                <option value="M">M</option>
                <option value="F">F</option>
            </select>
        </div>
        <div class="campo-registo">
            <label for="curativo-idade">Idade</label>
            <input name = idade id="curativo-idade" type="number" min="0" max="123" required>
        </div>
        <div class="campo-registo">
            <label for="curativo-hora">Hora</label>
            <input name = hora id="curativo-hora" type="time" required>
        </div>
        <div class="campo-registo">
            <label for="curativo-resumo">Resumo do incidente</label>
            <input name = resumo id="curativo-resumo" type="text" required>
        </div>
        <input type="hidden" name="lista_materiais_json" id="lista_materiais_json_edit" value="[]">
        <input type="hidden" name="lista_quantidades_json" id="lista_quantidades_json_edit" value="[]">

        <div class="admin-card admin-card-materiais">
            <p class="admin-subtitle admin-subtitle-sm">Materiais utilizados</p>
            <div class="admin-card-header admin-card-header-material">
                <div class="campo-registo">
                    <label for="material-curativo-edit">Material</label>
                    <select id="material-curativo-edit" required>
                        <?php $materiais->data_seek(0); while($row = $materiais->fetch_assoc()) { ?>
                            <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="campo-registo campo-quantidade">
                    <label for="material_quantidade_edit">Quantidade</label>
                    <input type="number" id="material_quantidade_edit" placeholder="0" step="1" min="0">
                </div>
                <button type="button" class="btn-admin-add" onclick="listasEdit()">+ Adicionar</button>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <tbody id="lista_materiais_corpo_edit"></tbody>
                </table>
            </div>
        </div>
        <input type="hidden" name="total_contador" id="total_contador_edit" value="0">
        <div class="botoes-caixa">
            <button class="btn-voltar" onclick="fecharcaixa()" type="button">fechar</button>
            <button class="btn-guardar" type="submit">Guardar</button>
        </div>
    </form>
</div>

<div id="caixai">
    <?php $praias = $conn->query ("SELECT * from praias"); ?>
    <p class="caixa-titulo">Editar infantario</p>
    <form class="caixa-form" method="POST" action="editar.php">
        <input type="hidden" name="acao" value="alterar_infantario">
        <input type="hidden" name = id id="infantario-id">
        <div class="campo-registo">
            <label for="genero-curativo">Praia</label>
            <select name = praia id="praia-infantario" required>
                <?php while($row = $praias->fetch_assoc()) { ?>
                    <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                <?php } ?>
            </select>
        </div>            
        <div class="campo-registo">
            <label for="infantario-nome">Nome</label>
            <input name = nome id="infantario-nome" type="text" required>
        </div>
        <div class="campo-registo">
            <label for="infantario-criancas">N de criancas</label>
            <input name = criancas id="infantario-criancas" type="number" min="0" required>
        </div>
        <div class="campo-registo">
            <label for="infantario-educadores">N de Educadores</label>
            <input name = educadores id="infantario-educadores" type="number" min="0" required>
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
        <div class="campo-registo campo-periodo">
            <label>Período</label>
            <select name="periodo" id="infantario-periodo" required>
                <option value="Manhã">Manhã</option>
                <option value="Tarde">Tarde</option>
                <option value="Final da tarde">Final da tarde</option>
            </select>
        </div>
        <div class="botoes-caixa">
            <button class="btn-voltar" onclick="fecharcaixa()" type="button">fechar</button>
            <button class="btn-guardar" type="submit">Guardar</button>
        </div>
    </form>
</div>

<div id="caixas">
    <?php $praias = $conn->query ("SELECT * from praias"); ?>
    <p class="caixa-titulo">Editar salvamento</p>
    <form  class="caixa-form" method="POST" action="editar.php">
        <input type="hidden" name="acao" value="alterar_salvamento">
        <input type="hidden" name = id id="salvamento-id">
        <div class="campo-registo">
            <label for="genero-curativo">Praia</label>
            <select name = praia id="praia-salvamento" required>
                <?php while($row = $praias->fetch_assoc()) { ?>
                    <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                <?php } ?>
            </select>
        </div>            
        <div class="campo-registo">
            <label for="salvamento-genero">Genero</label>
            <select name = genero id="salvamento-genero" required>
                <option value="M">M</option>
                <option value="F">F</option>
            </select>
        </div>
        <div class="campo-registo">
            <label for="salvamento-idade">Idade</label>
            <input name = idade id="salvamento-idade" type="number" min="0" max="123" required>
        </div>
        <div class="campo-registo">
            <label for="salvamento-hora">Hora</label>
            <input name = hora id="salvamento-hora" type="time" required>
        </div>
        <div class="campo-registo">
            <label for="salvamento-descricao">Breve descricao da ocorrencia</label>
            <input name = descricao id="salvamento-descricao" type="text" required>
        </div>
        <div class="botoes-caixa">
            <button class="btn-voltar" onclick="fecharcaixa()" type="button">fechar</button>
            <button class="btn-guardar" type="submit">Guardar</button>
        </div>
    </form>
</div>

<script src="../../js/adminscript.js"></script>
<script src="../../js/script.js"></script>
</body>
</html>