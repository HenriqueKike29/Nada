<?php
require '../include/db_connect.php';
include "../include/session.php";
verificar_tipo(2);
$nada = $_SESSION['user']['nome'];
$id = $_SESSION['user']['id'];

$data = new DateTime();
$cur = $conn->query("SELECT * FROM tb_curativos WHERE UtilizadorID = $id");
$inf = $conn->query("SELECT * FROM tb_infantarios WHERE UtilizadorID = $id");
$sal = $conn->query("SELECT * FROM tb_salvamentos WHERE UtilizadorID = $id");
$temEventos = false;
$praias = $conn->query("SELECT * FROM praias");
$materiais = $conn->query("SELECT * FROM materiais");
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilizadores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/styleutilizadores.css?v=3">
</head>
<body>
    <nav class="navbar navbar-utilizadores">
        <div class="container-fluid">
            <span class="navbar-brand mb-0">Gestor</span>
            <a class="btn btn-navbar" href="../include/logout.php">Sair</a>
        </div>
    </nav>

    <div class="layout-utilizadores">
        <aside class="sidebar-utilizadores">
            <a class="sidebar-link" href="main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Main</span></a>
            <a class="sidebar-link" href="Insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="Insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantarios</span></a>
            <a class="sidebar-link" href="Insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a> 
            <a class="sidebar-link active" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Historico</span></a>
            <a class="sidebar-link" href="gestao_utilizadores.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
            <a class="sidebar-link" href="painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Painel de Dados</span></a>
        </aside>

        <main class="conteudo-utilizadores historico-conteudo">
            <p class="texto-historico">Eventos das ultimas 24 horas</p>
            <?php
            while ($row = $cur->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $dataCriacao->modify('+1 day');
                $txt = $row['Resumo_incidente'];
                $nome = $conn->query("SELECT * FROM gestores_utilizadores WHERE UtilizadorID = " . $row['UtilizadorID'])->fetch_assoc()['Nome'];

                // Materiais associados a este curativo
                $matRes = $conn->query("SELECT material, Quantidade FROM tb_material WHERE tb_curativosID = " . (int)$row['tb_curativosID']);
                $materiaisCurativo = [];
                while ($m = $matRes->fetch_assoc()) {
                    $materiaisCurativo[] = ['material' => $m['material'], 'quantidade' => $m['Quantidade']];
                }
                $materiaisJson = json_encode($materiaisCurativo);

                if ($dataCriacao > $data) {
                    $temEventos = true;
                    $diferenca = $data->diff($dataCriacao);
                    $horasRestantes = $diferenca->h +1;
                    echo "<div class='item-historico'><strong>Curativo</strong> - Resumo: " . htmlspecialchars($txt)  . " <span>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' class='historico-acoes-form' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></div>";            }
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
                    echo "<div class='item-historico'><strong>Infantario</strong> - Nome: " . htmlspecialchars($txt)  . " <span>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' class='historico-acoes-form' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantario?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID'], ENT_QUOTES) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></div>";                }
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
                    echo "<div class='item-historico'><strong>Salvamento</strong> - Descricao: " . htmlspecialchars($txt)  . " <span>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' class='historico-acoes-form' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID'], ENT_QUOTES) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></div>";                }
            }

            if (!$temEventos) {
                echo "<div class='item-historico'>Não existem eventos nas últimas 24 horas.</div>";
            }
            ?>
        </main>
    </div>

    <div id="caixac" style="display:none;">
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

            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="campo-registo">
                        <label for="material-curativo-edit">Material utilizado</label>
                        <select id="material-curativo-edit" required>
                            <?php $materiais->data_seek(0); while($row = $materiais->fetch_assoc()) { ?>
                                <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <input type="number" id="material_quantidade_edit" placeholder="quantidade" step ="1" min=0>
                    <button type="button" class="btn-admin-add" onclick="listasEdit()">Adicionar</button>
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

    <div id="caixai" style="display:none;">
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
            <div class="campo-registo">
                <label for="infantario-periodo">Período</label>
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

    <div id="caixas" style="display:none;">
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

    <script src="../../js/script.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>





