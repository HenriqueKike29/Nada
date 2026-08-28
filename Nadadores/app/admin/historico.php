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

// Função para tratar o UtilizadorID e evitar erros de SQL com NULL (Admin)
function getNomeUtilizador($conn, $utilizadorID) {
    if (empty($utilizadorID)) {
        return 'Admin';
    }
    
    $res = $conn->query("SELECT Nome FROM gestores_utilizadores WHERE UtilizadorID = " . (int)$utilizadorID);
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        return $row['Nome'];
    }
    
    return 'Admin';
}
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historico</title>
    <link rel="stylesheet" href="../../css/styleadmin.css">
</head>
<body>
<nav class="admin-topbar">
    <span class="admin-topbar-brand">Painel Admin</span>
    <a class="btn-admin" href="../include/logout.php">Sair</a>
</nav>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="admin-sidebar-link" href="dashboard.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantarios</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="admin-sidebar-link" href="lista_ut.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
        <a class="admin-sidebar-link" href="lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link" href="lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link active" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Painel de Dados</span></a>    </aside>

    <main class="admin-content">
    <section class="admin-header">
        <div>
            <p class="admin-kicker">admin</p>
            <h1>Histórico</h1>
        </div>
    </section>

    <div class="admin-card">
        <?php if ($estilo==1){ ?>
        <div class="historico-toolbar">
            <h2 class="admin-subtitle">Eventos das ultimas 24 horas</h2> 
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
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
            if ($dataCriacao > $data) {
                $temEventos = true;
                $diferenca = $data->diff($dataCriacao);
                $horasRestantes = $diferenca->h +1;
                echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Alterar</button></span></div>";        }
        }
        while ($row = $inf->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $dataCriacao->modify('+1 day');
            $txt = $row['Nome'];
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
            if ($dataCriacao > $data) {
                $temEventos = true;
                $diferenca = $data->diff($dataCriacao);
                $horasRestantes = $diferenca->h +1;
                echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantario?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></div>";                }
        }

        while ($row = $sal->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $dataCriacao->modify('+1 day');
            $txt = $row['Breve_descricao'];
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
            if ($dataCriacao > $data) {
                $temEventos = true;
                $diferenca = $data->diff($dataCriacao);
                $horasRestantes = $diferenca->h +1;
                echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></div>";                }
        }

        if (!$temEventos) {
            echo "<div class='item-historico'>Não existem eventos nas ultimas 24 horas.</div>";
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
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);            
            $temEventos = true;
            $diferenca = $data->diff($dataCriacao);
            $dataFormatada = $dataCriacao->format('d/m/Y');
            echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Alterar</button></span></div>";        }

        while ($row = $inf->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $txt = $row['Nome'];
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);        
            $temEventos = true;
            $diferenca = $data->diff($dataCriacao);
            $dataFormatada = $dataCriacao->format('d/m/Y');
            echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantario?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></div>";                }
        

        while ($row = $sal->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $txt = $row['Breve_descricao'];
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);      
            $temEventos = true;
            $diferenca = $data->diff($dataCriacao);
            $dataFormatada = $dataCriacao->format('d/m/Y');
            echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></div>";                }
        

        if (!$temEventos) {
            echo "<div class='item-historico'>Não existem eventos.</div>";
        }
        ?>
        <?php } else  {?>
            <div class="historico-toolbar">
                <h2 class="admin-subtitle">Todos os Eventos</h2>
                <a href="historico.php?mudar=0" class="btn-admin">Ver tudo</a>
                <form action="data.php" method="POST" class="form-procura-data">
                    <input name = "utilizador" type="text" placeholer="Utilizador:">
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
                $nome = getNomeUtilizador($conn, $row['UtilizadorID']); 
                $dataProcura = new DateTime($_SESSION['data_procura']);
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {           
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Alterar</button></span></div>";        }
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Alterar</button></span></div>";        }

                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Alterar</button></span></div>";        }

                }
                else{
                    echo "<div class='item-historico'>Digite algum valor.</div>";
                }             
            }
            while ($row = $inf->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Nome'];
                $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
                $dataProcura = new DateTime($_SESSION['data_procura']); 
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {   
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantario?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></div>";
                    }
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantario?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></div>";

                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantario?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></div>";

                    }
                }
                else{
                    echo "<div class='item-historico'>Digite algum valor.</div>";
                }                

            }

            while ($row = $sal->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Breve_descricao'];
                $nome = getNomeUtilizador($conn, $row['UtilizadorID']); 
                $dataProcura = new DateTime($_SESSION['data_procura']);
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {           
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></div>";
                    }   
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></div>";

                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></div>";

                    }
                }
                else{
                    echo "<div class='item-historico'>Digite algum valor.</div>";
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
                $nome = getNomeUtilizador($conn, $row['UtilizadorID']); 
                $dataProcura = new DateTime($_SESSION['data_procura']);
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {           
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Alterar</button></span></div>";        }
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Alterar</button></span></div>";        }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Alterar</button></span></div>";        }

                }
                else if($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    $temEventos = true;
                    echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo'><span class='campo-label'>Resumo</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Alterar</button></span></div>";        }
                
                else{
                    echo "<div class='item-historico'>Digite algum valor.</div>";
                }             
            }            
        }
        else if ($_SESSION['cis']=="Infantario"){
            while ($row = $inf->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Nome'];
                $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
                $dataProcura = new DateTime($_SESSION['data_procura']); 
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {   
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantario?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></div>";
                    }
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantario?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></div>";

                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantario?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></div>";

                    }
                }
                else if($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    $temEventos = true;
                    echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantario</strong><span class='item-historico-campo'><span class='campo-label'>Nome</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantario?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></div>";

                }                
                else{
                    echo "<div class='item-historico'>Digite algum valor.</div>";
                }                

            }
        }
        else if ($_SESSION['cis']=="Salvamento"){
            while ($row = $sal->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Breve_descricao'];
                $nome = getNomeUtilizador($conn, $row['UtilizadorID']); 
                $dataProcura = new DateTime($_SESSION['data_procura']);
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if ($dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {           
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></div>";
                    }   
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></div>";

                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></div>";

                    }
                }
                else if($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    $temEventos = true;
                    echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo'><span class='campo-label'>Descrição</span><span class='campo-valor'>" . htmlspecialchars($txt) . "</span></span><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></div>";

                }
                else{
                    echo "<div class='item-historico'>Digite algum valor.</div>";
                }               
            }
        }

        if (!$temEventos) {
            echo "<div class='item-historico'>Não existem eventos.</div>";
        }
        ?>
        <?php }?>
    </div>
    </main>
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
                <option value="Dia todo">Dia todo</option>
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











