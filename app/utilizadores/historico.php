<?php
require '../include/db_connect.php';
include "../include/session.php";
verificar_tipo(1);
$id = $_SESSION['user']['id'];
$nomeUtilizador = $_SESSION['user']['nome'];

$data = new DateTime();
$cur = $conn->query("SELECT tb_curativos.*, tb_curativos.PraiaID AS Praia FROM tb_curativos WHERE UtilizadorID = $id");
$inf = $conn->query("SELECT tb_infantarios.*, tb_infantarios.PraiaID AS Praia FROM tb_infantarios WHERE UtilizadorID = $id");
$sal = $conn->query("SELECT tb_salvamentos.*, tb_salvamentos.PraiaID AS Praia, testemunhas.Testemunhas FROM tb_salvamentos LEFT JOIN (SELECT SalvamentoID, GROUP_CONCAT(CONCAT(Nome, ' (', Contacto, ')') SEPARATOR ', ') AS Testemunhas FROM tb_salvamento_testemunhas GROUP BY SalvamentoID) AS testemunhas ON testemunhas.SalvamentoID = tb_salvamentos.SalvamentoID WHERE tb_salvamentos.UtilizadorID = $id");
$temEventos = false;
$praias = $conn->query("SELECT * FROM praias");
$materiais = $conn->query("SELECT * FROM materiais");
$nomesPraiasHistorico = [];
$listaNomesPraias = $conn->query("SELECT PraiaID, Nome FROM praias");
if (!$listaNomesPraias) {
    throw new RuntimeException('Não foi possível carregar os nomes das praias.');
}
while ($praiaRow = $listaNomesPraias->fetch_assoc()) {
    $nomesPraiasHistorico[(int)$praiaRow['PraiaID']] = $praiaRow['Nome'];
}

function botaoInfoHistorico(array $evento, string $nome = ''): string {
    global $nomesPraiasHistorico;

    $tipo = isset($evento['Resumo_incidente'])
        ? 'Curativo'
        : (isset($evento['Numero_kids']) ? 'Infantário' : 'Salvamento');
    $detalhes = [
        'Tipo' => $tipo,
        'Data' => !empty($evento['DataCriacao']) ? (new DateTime($evento['DataCriacao']))->format('d/m/Y H:i') : '',
        'Utilizador' => $nome !== '' ? $nome : ($_SESSION['user']['nome'] ?? ''),
        'Praia' => $nomesPraiasHistorico[(int)($evento['Praia'] ?? 0)] ?? 'Praia não encontrada',
    ];

    if ($tipo === 'Curativo') {
        $detalhes += [
            'Género' => $evento['Genero'] ?? '',
            'Idade' => $evento['Idade'] ?? '',
            'Hora' => $evento['Hora'] ?? '',
            'Resumo do incidente' => $evento['Resumo_incidente'] ?? '',
        ];
        $materiais = array_map(
            static fn(array $material): string => $material['material'] . ' (' . $material['quantidade'] . ')',
            $GLOBALS['materiaisCurativo'] ?? []
        );
        if ($materiais) {
            $detalhes['Materiais'] = implode(', ', $materiais);
        }
    } elseif ($tipo === 'Infantário') {
        $detalhes += [
            'Nome' => $evento['Nome'] ?? '',
            'Número de crianças' => $evento['Numero_kids'] ?? '',
            'Número de educadores' => $evento['Numero_educadores'] ?? '',
            'Frequência' => $evento['Frequência'] ?? '',
            'Período' => $evento['Periodo'] ?? '',
        ];
    } else {
        $detalhes += [
            'Género' => $evento['Genero'] ?? '',
            'Idade' => $evento['Idade'] ?? '',
            'Hora' => $evento['Hora'] ?? '',
            'Descrição' => $evento['Breve_descricao'] ?? '',
            'Testemunhas' => $evento['Testemunhas'] ?: 'Nenhuma registada',
        ];
    }

    $json = json_encode($detalhes, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    if ($json === false) {
        throw new RuntimeException('Não foi possível preparar os detalhes do evento.');
    }

    return '<button class="btn-info-historico" type="button" data-detalhes="' . htmlspecialchars($json, ENT_QUOTES, 'UTF-8') . '" aria-label="Ver informação do evento" title="Ver informação">i</button>';
}
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilizadores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/styleutilizadores.css?v=20261008-3">
    <style>
        .materiais-edicao-lista {
            max-height: 260px;
            overflow-y: auto;
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background: #fff;
            -webkit-overflow-scrolling: touch;
        }

        .material-edicao-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-width: 0;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .material-edicao-identificacao {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .material-edicao-identificacao input[type="checkbox"] {
            flex: 0 0 20px;
            width: 20px;
            height: 20px;
            margin: 0;
            cursor: pointer;
        }

        .material-edicao-identificacao label {
            min-width: 0;
            margin: 0;
            overflow-wrap: anywhere;
            cursor: pointer;
        }

        .material-edicao-quantidade {
            width: 84px;
            min-height: 40px;
            flex: 0 0 84px;
            box-sizing: border-box;
            margin: 0 !important;
        }

        @media (max-width: 480px) {
            .materiais-edicao-lista {
                padding: 6px 10px;
            }

            .material-edicao-item {
                gap: 8px;
            }

            .material-edicao-quantidade {
                width: 72px;
                flex-basis: 72px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-utilizadores">
        <div class="container-fluid">
            <div class="identidade-painel">
                <img class="logo-painel" src="../../imagens/images.jpg" alt="Logo">
                <span class="tipo-utilizador tipo-Utilizador">Utilizador</span>
            </div>
        </div>
    </nav>

    <div class="layout-utilizadores">
        <aside class="sidebar-utilizadores">
            <a class="sidebar-link" href="main_utilizadores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
            <a class="sidebar-link" href="Insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="Insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link" href="Insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a> 
            <a class="sidebar-link active" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-utilizadores historico-conteudo">
            <p class="texto-historico">Histórico</p>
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

                if ($dataCriacao > $data) {
                    $temEventos = true;
                    $diferenca = $data->diff($dataCriacao);
                    $horasRestantes = $diferenca->h +1;
                    echo "<div class='item-historico'><strong>Curativo</strong> - Resumo: " . htmlspecialchars($txt)  . " <span>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' class='historico-acoes-form' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form><span class='historico-botoes-registo'>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa1('".htmlspecialchars($row['tb_curativosID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES)."','".htmlspecialchars($materiaisJson, ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."')\">Alterar</button></span></div>";
                }
            }

            while ($row = $inf->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $dataCriacao->modify('+1 day');
                $txt = $row['Nome'];
                if ($dataCriacao > $data) {
                    $temEventos = true;
                    $diferenca = $data->diff($dataCriacao);
                    $horasRestantes = $diferenca->h +1;
                    echo "<div class='item-historico'><strong>Infantário</strong> - Nome: " . htmlspecialchars($txt)  . " <span>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' class='historico-acoes-form' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantário?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID'], ENT_QUOTES) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form><span class='historico-botoes-registo'>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Alterar</button></span></div>";
                }
            }

            while ($row = $sal->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $dataCriacao->modify('+1 day');
                $txt = $row['Breve_descricao'];
                if ($dataCriacao > $data) {
                    $temEventos = true;
                    $diferenca = $data->diff($dataCriacao);
                    $horasRestantes = $diferenca->h +1;
                    echo "<div class='item-historico'><strong>Salvamento</strong> - Descrição: " . htmlspecialchars($txt)  . " <span>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' class='historico-acoes-form' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento?');\"><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID'], ENT_QUOTES) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form><span class='historico-botoes-registo'>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Alterar</button></span></div>";
                }
            }

            if (!$temEventos) {
                echo "<div class='item-historico-vazio'>N&#xE3;o existem eventos.</div>";
            }
            ?>
        </main>
    </div>

    <div id="caixac" style="display:none;">
        <p class="caixa-titulo">Editar curativo</p>
        <form class="caixa-form" method="POST" action="editar.php">
            <input type="hidden" name="acao" value="alterar_curativo">
            <input type="hidden" name="id" id="curativo-id">
            
            <div class="campo-registo">
                <label for="praia-curativo">Praia</label>
                <select name="praia" id="praia-curativo" required>
                    <?php 
                    $praias->data_seek(0);
                    while($row = $praias->fetch_assoc()) { ?>
                        <option value="<?= (int)$row["PraiaID"] ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="campo-registo">
                <label for="curativo-genero">Género</label>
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
                <label for="curativo-hora">Hora</label>
                <input name="hora" id="curativo-hora" type="time" required>
            </div>
            
            <div class="campo-registo">
                <label for="curativo-resumo">Resumo do incidente</label>
                <input name="resumo" id="curativo-resumo" type="text" required>
            </div>

            <div class="campo-registo">
                <label>Materiais utilizados</label>
                <div class="materiais-edicao-lista">
                    <?php 
                    $materiais->data_seek(0); 
                    while($m = $materiais->fetch_assoc()): 
                        $nomeMat = htmlspecialchars($m['Nome']);
                    ?>
                        <div class="material-edicao-item">
                            <div class="material-edicao-identificacao">
                                <input type="checkbox" 
                                       name="materiais[]" 
                                       value="<?= $nomeMat ?>" 
                                       id="mat_edit_<?= $nomeMat ?>"
                                       onchange="toggleQuantidadeEdit('<?= $nomeMat ?>')">
                                <label for="mat_edit_<?= $nomeMat ?>">
                                    <?= $nomeMat ?>
                                </label>
                            </div>
                            
                            <input type="number" 
                                   name="quantidades[<?= $nomeMat ?>]" 
                                   id="qtd_edit_<?= $nomeMat ?>" 
                                   placeholder="Qtd" 
                                   min="1" 
                                   class="material-edicao-quantidade"
                                   style="display: none;">
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <div class="botoes-caixa">
                <button class="btn-voltar" onclick="fecharcaixa()" type="button">fechar</button>
                <button class="btn-guardar" type="submit">Guardar</button>
            </div>
        </form>
    </div>

    <div id="caixai" style="display:none;">
        <p class="caixa-titulo">Editar infantário</p>
        <form class="caixa-form" method="POST" action="editar.php">
            <input type="hidden" name="acao" value="alterar_infantario">
            <input type="hidden" name="id" id="infantario-id">
            <div class="campo-registo">
                <label for="praia-infantario">Praia</label>
                <select name="praia" id="praia-infantario" required>
                    <?php 
                    $praias->data_seek(0);
                    while($row = $praias->fetch_assoc()) { ?>
                        <option value="<?= (int)$row["PraiaID"] ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                    <?php } ?>
                </select>
            </div>            
            <div class="campo-registo">
                <label for="infantario-nome">Nome</label>
                <input name="nome" id="infantario-nome" type="text" required>
            </div>
            <div class="campo-registo">
                <label for="infantario-criancas">N.º de crianças</label>
                <input name="criancas" id="infantario-criancas" type="number" min="0" required>
            </div>
            <div class="campo-registo">
                <label for="infantario-educadores">N.º de educadores</label>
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
        <p class="caixa-titulo">Editar salvamento</p>
        <form class="caixa-form" method="POST" action="editar.php">
            <input type="hidden" name="acao" value="alterar_salvamento">
            <input type="hidden" name="id" id="salvamento-id">
            <div class="campo-registo">
                <label for="praia-salvamento">Praia</label>
                <select name="praia" id="praia-salvamento" required>
                    <?php 
                    $praias->data_seek(0);
                    while($row = $praias->fetch_assoc()) { ?>
                        <option value="<?= (int)$row["PraiaID"] ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                    <?php } ?>
                </select>
            </div>            
            <div class="campo-registo">
                <label for="salvamento-genero">Género</label>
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
                <label for="salvamento-descricao">Breve descrição da ocorrência</label>
                <input name="descricao" id="salvamento-descricao" type="text" required>
            </div>
            <div class="botoes-caixa">
                <button class="btn-voltar" onclick="fecharcaixa()" type="button">fechar</button>
                <button class="btn-guardar" type="submit">Guardar</button>
            </div>
        </form>
    </div>

    <dialog class="historico-info-dialog" id="historico-info-dialog" aria-labelledby="historico-info-titulo">
        <div class="historico-info-conteudo">
            <h2 id="historico-info-titulo">Informação do evento</h2>
            <dl></dl>
            <button type="button" class="historico-info-fechar" data-fechar-info>Fechar</button>
        </div>
    </dialog>
    <script src="../../js/historico-info.js"></script>
    <script src="../../js/script.js"></script>
    <script src="../../js/mobile-nav.js?v=20261001-9"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>