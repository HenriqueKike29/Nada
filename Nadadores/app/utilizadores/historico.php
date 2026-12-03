<?php
require '../include/db_connect.php';
include "../include/session.php";
verificar_tipo(2);
require_once __DIR__ . '/../include/testemunhas_salvamentos.php';
$id = $_SESSION['user']['id'];
$nomeUtilizador = $_SESSION['user']['nome'];

function consultarHistoricoFiltrado(mysqli $conn, string $sql, string $colunaUtilizador, int $utilizadorId, bool $filtroValido): mysqli_result {
    $sql .= " WHERE {$colunaUtilizador} = ?";
    $parametros = [$utilizadorId];
    $tipos = 'i';

    if (!$filtroValido) {
        $sql .= " AND 1 = 0";
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Não foi possível carregar o histórico.');
    }
    $stmt->bind_param($tipos, ...$parametros);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Não foi possível carregar o histórico.');
    }
    $resultado = $stmt->get_result();
    $stmt->close();
    if (!$resultado) {
        throw new RuntimeException('Não foi possível carregar o histórico.');
    }
    return $resultado;
}

$tipoFiltro = is_string($_GET['tipo'] ?? null) ? $_GET['tipo'] : 'todos';
$tiposValidos = ['todos', 'curativo', 'infantario', 'salvamento'];
$filtroValido = in_array($tipoFiltro, $tiposValidos, true);
$erroFiltro = $filtroValido ? '' : 'O tipo de registo selecionado não é válido.';
$data = new DateTime();
$cur = consultarHistoricoFiltrado(
    $conn,
    "SELECT tb_curativos.*, tb_curativos.PraiaID AS Praia FROM tb_curativos",
    'tb_curativos.UtilizadorID',
    (int)$id,
    $filtroValido && in_array($tipoFiltro, ['todos', 'curativo'], true)
);
$inf = consultarHistoricoFiltrado(
    $conn,
    "SELECT tb_infantarios.*, tb_infantarios.PraiaID AS Praia FROM tb_infantarios",
    'tb_infantarios.UtilizadorID',
    (int)$id,
    $filtroValido && in_array($tipoFiltro, ['todos', 'infantario'], true)
);
$sal = consultarHistoricoFiltrado(
    $conn,
    "SELECT tb_salvamentos.*, tb_salvamentos.PraiaID AS Praia, testemunhas.Testemunhas FROM tb_salvamentos LEFT JOIN (SELECT SalvamentoID, GROUP_CONCAT(CONCAT(Nome, ' (', Indicativo, ' ', Contacto, ')') SEPARATOR ', ') AS Testemunhas FROM tb_salvamento_testemunhas GROUP BY SalvamentoID) AS testemunhas ON testemunhas.SalvamentoID = tb_salvamentos.SalvamentoID",
    'tb_salvamentos.UtilizadorID',
    (int)$id,
    $filtroValido && in_array($tipoFiltro, ['todos', 'salvamento'], true)
);
$eventosHistorico = [];
foreach ([
    'curativo' => $cur,
    'infantario' => $inf,
    'salvamento' => $sal,
] as $tipoEvento => $resultadoEventos) {
    while ($evento = $resultadoEventos->fetch_assoc()) {
        $evento['_tipo'] = $tipoEvento;
        $evento['_ordem'] = count($eventosHistorico);
        $eventosHistorico[] = $evento;
    }
}
usort($eventosHistorico, static function (array $a, array $b): int {
    $ordemData = strcmp($b['DataCriacao'], $a['DataCriacao']);
    return $ordemData !== 0 ? $ordemData : ($a['_ordem'] <=> $b['_ordem']);
});
$testemunhasSalvamentosEdicao = carregarTestemunhasPorSalvamento($conn, (int)$id);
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
    <link rel="stylesheet" href="../../css/styleutilizadores.css?v=20261112-4">
    <link rel="stylesheet" href="../../css/testemunhas.css?v=20261203-4">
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
<body class="historico-utilizador">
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
            <a class="sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-utilizadores historico-conteudo">
            <header class="utilizadores-historico-cabecalho">
                <div>
                    <p class="utilizadores-historico-kicker">A sua atividade</p>
                    <h1>Histórico</h1>
                    <p>Consulte e gira os seus registos recentes.</p>
                </div>
                <a class="btn-vista utilizadores-historico-eliminados" href="eliminados.php">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    Ver registos eliminados
                </a>
            </header>
            <?php $flash = obter_flash(); if ($flash): ?>
                <div class="alerta-<?= htmlspecialchars(classe_flash($flash['tipo']), ENT_QUOTES, 'UTF-8') ?>" role="alert"><?= htmlspecialchars($flash['mensagem'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <form class="historico-filtros" method="get" action="historico.php">
                <div class="historico-filtro-campo">
                    <label for="historico-tipo">Tipo de registo</label>
                    <select id="historico-tipo" name="tipo">
                        <option value="todos" <?= $tipoFiltro === 'todos' ? 'selected' : '' ?>>Todos os tipos</option>
                        <option value="curativo" <?= $tipoFiltro === 'curativo' ? 'selected' : '' ?>>Curativos</option>
                        <option value="infantario" <?= $tipoFiltro === 'infantario' ? 'selected' : '' ?>>Infantários</option>
                        <option value="salvamento" <?= $tipoFiltro === 'salvamento' ? 'selected' : '' ?>>Salvamentos</option>
                    </select>
                </div>
                <div class="historico-filtros-acoes">
                    <button class="btn-vista" type="submit">Filtrar</button>
                    <a class="btn-vista" href="historico.php">Limpar filtros</a>
                </div>
                <p class="historico-filtros-ajuda">Só são apresentados registos que ainda podem ser editados, durante as primeiras 24 horas após a criação.</p>
            </form>
            <?php if ($erroFiltro !== ''): ?>
                <div class="historico-filtro-erro" role="alert"><?= htmlspecialchars($erroFiltro, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php
            echo '<section class="historico-lista" aria-label="Registos do histórico">';
            foreach ($eventosHistorico as $row) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $dataCriacao->modify('+1 day');
                if ($dataCriacao <= $data) {
                    continue;
                }

                $temEventos = true;
                $diferenca = $data->diff($dataCriacao);
                $horasRestantes = $diferenca->h + 1;
                $tipo = $row['_tipo'];
                $idRegisto = '';
                $tipoRegisto = '';
                $descricaoRotulo = '';
                $descricao = '';
                $acao = '';
                $confirmacao = '';
                $funcaoEditar = '';
                $argumentosEditar = [];
                $icone = '';

                if ($row['_tipo'] === 'curativo') {
                    $matRes = $conn->query("SELECT material, Quantidade FROM tb_material WHERE tb_curativosID = " . (int)$row['tb_curativosID']);
                    $materiaisCurativo = [];
                    while ($m = $matRes->fetch_assoc()) {
                        $materiaisCurativo[] = ['material' => $m['material'], 'quantidade' => $m['Quantidade']];
                    }
                    $materiaisJson = json_encode($materiaisCurativo, JSON_INVALID_UTF8_SUBSTITUTE);
                    if ($materiaisJson === false) {
                        throw new RuntimeException('Não foi possível preparar os materiais do curativo.');
                    }
                    $idRegisto = (string) $row['tb_curativosID'];
                    $tipoRegisto = 'Curativo';
                    $descricaoRotulo = 'Resumo';
                    $descricao = (string) $row['Resumo_incidente'];
                    $acao = 'eliminar_curativo';
                    $confirmacao = 'Tem a certeza que deseja eliminar este curativo? Pode recuperá-lo durante 3 dias.';
                    $funcaoEditar = 'selecionacaixa1';
                    $argumentosEditar = [
                        $row['tb_curativosID'],
                        $row['Praia'],
                        $row['Genero'],
                        $row['Idade'],
                        $row['Resumo_incidente'],
                        $materiaisJson,
                        $row['Hora']
                    ];
                    $icone = 'fa-kit-medical';
                } elseif ($row['_tipo'] === 'infantario') {
                    $idRegisto = (string) $row['InfatarioID'];
                    $tipoRegisto = 'Infantário';
                    $descricaoRotulo = 'Nome';
                    $descricao = (string) $row['Nome'];
                    $acao = 'eliminar_infantario';
                    $confirmacao = 'Tem a certeza que deseja eliminar este infantário? Pode recuperá-lo durante 3 dias.';
                    $funcaoEditar = 'selecionacaixa2';
                    $argumentosEditar = [
                        $row['InfatarioID'],
                        $row['Praia'],
                        $row['Nome'],
                        $row['Numero_kids'],
                        $row['Numero_educadores'],
                        $row['Frequência'],
                        $row['Periodo']
                    ];
                    $icone = 'fa-children';
                } else {
                    $idRegisto = (string) $row['SalvamentoID'];
                    $tipoRegisto = 'Salvamento';
                    $descricaoRotulo = 'Descrição';
                    $descricao = (string) $row['Breve_descricao'];
                    $acao = 'eliminar_salvamento';
                    $confirmacao = 'Tem a certeza que deseja eliminar este salvamento? Pode recuperá-lo durante 3 dias.';
                    $funcaoEditar = 'selecionacaixa3';
                    $argumentosEditar = [
                        $row['SalvamentoID'],
                        $row['Praia'],
                        $row['Genero'],
                        $row['Idade'],
                        $row['Hora'],
                        $row['Breve_descricao']
                    ];
                    $icone = 'fa-life-ring';
                }

                $argumentosJavascript = implode(',', array_map(
                    static function ($valor): string {
                        $json = json_encode(
                            (string) $valor,
                            JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP
                        );
                        if ($json === false) {
                            throw new RuntimeException('Não foi possível preparar os dados para edição.');
                        }
                        return $json;
                    },
                    $argumentosEditar
                ));
                $onclickEditar = $funcaoEditar . '(' . $argumentosJavascript . ')';
                $dataLegivel = (new DateTimeImmutable($row['DataCriacao']))->format('d/m/Y H:i');
                ?>
                <article class="item-historico item-historico-cartao item-historico-<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="item-historico-cartao-conteudo">
                        <div class="item-historico-cartao-titulo">
                            <span class="item-historico-icone" aria-hidden="true"><i class="fa-solid <?= htmlspecialchars($icone, ENT_QUOTES, 'UTF-8') ?>"></i></span>
                            <div>
                                <div class="item-historico-meta">
                                    <span class="item-historico-tipo"><?= htmlspecialchars($tipoRegisto, ENT_QUOTES, 'UTF-8') ?></span>
                                    <time datetime="<?= htmlspecialchars($row['DataCriacao'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($dataLegivel, ENT_QUOTES, 'UTF-8') ?></time>
                                </div>
                                <p class="item-historico-descricao"><strong><?= htmlspecialchars($descricaoRotulo, ENT_QUOTES, 'UTF-8') ?>:</strong> <?= htmlspecialchars($descricao, ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                        <span class="item-historico-badge"><?= $horasRestantes ?> <?= $horasRestantes === 1 ? 'hora restante' : 'horas restantes' ?></span>
                    </div>
                    <div class="item-historico-acoes">
                        <?= botaoInfoHistorico($row, $nomeUtilizador) ?>
                        <button class="btn-alterar" type="button" onclick="<?= htmlspecialchars($onclickEditar, ENT_QUOTES, 'UTF-8') ?>">Editar</button>
                        <form action="eliminar.php" method="POST" class="historico-acoes-form" onsubmit="return confirm(<?= htmlspecialchars(json_encode($confirmacao, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>)">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($idRegisto, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="acao" value="<?= htmlspecialchars($acao, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn-eliminar">Eliminar</button>
                        </form>
                    </div>
                </article>
                <?php
            }

            if (!$temEventos) {
                echo "<div class='item-historico-vazio'><i class='fa-regular fa-folder-open' aria-hidden='true'></i><p>Não foram encontrados registos disponíveis para os filtros selecionados.</p></div>";
            }
            echo '</section>';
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
                    <option value="O">Outro</option>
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
                <textarea name="resumo" id="curativo-resumo" rows="1" maxlength="225" data-auto-resize required></textarea>
            </div>

            <div class="campo-registo">
                <label>Materiais utilizados</label>
                <details class="comparacao-materiais-menu">
                    <summary class="comparacao-materiais-resumo material-curativo-resumo">Selecionar materiais</summary>
                    <div class="comparacao-materiais-painel materiais-combobox-painel">
                        <input type="search" class="comparacao-materiais-pesquisa" placeholder="Procurar material..." aria-label="Procurar material">
                        <div class="materiais-edicao-lista">
                            <?php 
                            $materiais->data_seek(0); 
                            while($m = $materiais->fetch_assoc()):
                                $nomeMat = htmlspecialchars($m['Nome']);
                            ?>
                                <div class="material-edicao-item comparacao-material-opcao">
                                    <div class="material-edicao-identificacao">
                                        <input type="checkbox"
                                               name="materiais[]"
                                               value="<?= $nomeMat ?>"
                                               id="mat_edit_<?= $nomeMat ?>"
                                               data-material-edit="<?= $nomeMat ?>"
                                               onchange="toggleQuantidadeEdit(this)">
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
                </details>
            </div>

            <div class="botoes-caixa">
                <button class="btn-voltar" onclick="fecharcaixa()" type="button">Fechar</button>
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
                <input name="criancas" id="infantario-criancas" type="number" min="1" required>
            </div>
            <div class="campo-registo">
                <label for="infantario-educadores">N.º de educadores</label>
                <input name="educadores" id="infantario-educadores" type="number" min="1" required>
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
                <button class="btn-voltar" onclick="fecharcaixa()" type="button">Fechar</button>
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
                    <option value="O">Outro</option>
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
                <textarea name="descricao" id="salvamento-descricao" rows="1" minlength="5" maxlength="225" data-auto-resize required></textarea>
            </div>
            <section class="campo-registo campo-completo testemunhas-bloco" aria-labelledby="testemunhas-edicao-titulo">
                <div class="testemunhas-cabecalho">
                    <div><h2 id="testemunhas-edicao-titulo">Testemunhas</h2><p>Adiciona ou altera as testemunhas deste salvamento.</p></div>
                    <span class="testemunhas-opcional">Opcional</span>
                </div>
                <div class="testemunhas-lista" id="testemunhas-edicao-lista"></div>
                <button class="btn-adicionar-testemunha" type="button" id="adicionar-testemunha-edicao"><span aria-hidden="true">+</span> Adicionar testemunha</button>
            </section>
            <div class="botoes-caixa">
                <button class="btn-voltar" onclick="fecharcaixa()" type="button">Fechar</button>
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
    <script>window.testemunhasSalvamentos = <?= json_encode($testemunhasSalvamentosEdicao, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>; window.indicativosPaises = <?= json_encode(indicativosPaises(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
    <script src="../../js/historico-info.js"></script>
    <script src="../../js/script.js?v=20261203-5"></script>
    <script src="../../js/mobile-nav.js?v=20261001-9"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>