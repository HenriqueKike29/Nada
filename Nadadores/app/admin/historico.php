<?php
require '../include/db_connect.php';
require '../include/ligacao_users.php';
require_once '../include/utilizadores_externos.php';
include "../include/session.php";
verificar_tipo(3);
require_once __DIR__ . '/../include/testemunhas_salvamentos.php';
$nada = $_SESSION['user']['nome'];

if (isset($_GET['mudar'])) {
    $_SESSION['estilo'] = (int)$_GET['mudar'];
    if ($_SESSION['estilo'] === 0) {
        unset($_SESSION['data_procura'], $_SESSION['dia'], $_SESSION['ut'], $_SESSION['cis'], $_SESSION['praia'], $_SESSION['genero'], $_SESSION['ano'], $_SESSION['mes']);
    }
    header("location: historico.php");
    exit();
}

$estilo = $_SESSION['estilo'];

$data = new DateTime();
$inicio24Horas = clone $data;
$inicio24Horas->modify('-24 hours');
$praiaPesquisaRecebida = (string)($_SESSION['praia'] ?? '');
$praiaPesquisa = ctype_digit($praiaPesquisaRecebida) ? (int)$praiaPesquisaRecebida : 0;
$generoSessao = (string)($_SESSION['genero'] ?? '');
$generoPesquisa = in_array($generoSessao, ['', 'M', 'F', 'O'], true) ? $generoSessao : '';
$utilizadorPesquisaFormulario = trim((string)($_SESSION['ut'] ?? ''));
$nomesUtilizadoresPorId = [];
$idsUtilizadoresPorNome = [];
foreach (carregarUtilizadoresExternos($bd_users) as $utilizadorExterno) {
    $utilizadorId = (int)$utilizadorExterno['id'];
    $nomeUtilizador = trim((string)$utilizadorExterno['nome']);
    if ($utilizadorId > 0 && $nomeUtilizador !== '') {
        $nomesUtilizadoresPorId[$utilizadorId] = $nomeUtilizador;
        $idsUtilizadoresPorNome[$nomeUtilizador][] = $utilizadorId;
    }
}
$listaUtilizadoresHistorico = array_keys($idsUtilizadoresPorNome);
sort($listaUtilizadoresHistorico, SORT_NATURAL | SORT_FLAG_CASE);
if ($utilizadorPesquisaFormulario !== '' && !isset($idsUtilizadoresPorNome[$utilizadorPesquisaFormulario])) {
    unset($_SESSION['ut']);
    $utilizadorPesquisaFormulario = '';
}
$dataPesquisaFormulario = trim((string)($_SESSION['data_procura'] ?? ''));
$anoPesquisa = preg_match('/^\d{4}$/', (string)($_SESSION['ano'] ?? '')) ? (string)$_SESSION['ano'] : '';
$mesPesquisa = preg_match('/^(0?[1-9]|1[0-2])$/', (string)($_SESSION['mes'] ?? '')) ? (string)$_SESSION['mes'] : '';
$diaPesquisa = preg_match('/^(0?[1-9]|[12][0-9]|3[01])$/', (string)($_SESSION['dia'] ?? '')) ? (string)$_SESSION['dia'] : '';
if ($diaPesquisa === '' && preg_match('/^\d{4}-\d{2}-(\d{2})$/', $dataPesquisaFormulario, $matches)) {
    $diaPesquisa = $matches[1];
}
if ($diaPesquisa !== '') {
    $diaPesquisa = str_pad((string)(int)$diaPesquisa, 2, '0', STR_PAD_LEFT);
}
$diasPorMes = [1 => 31, 2 => 29, 3 => 31, 4 => 30, 5 => 31, 6 => 30, 7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31];
$diasDoMesSelecionado = 31;
if ($mesPesquisa !== '') {
    $mesSelecionado = (int)$mesPesquisa;
    $diasDoMesSelecionado = $diasPorMes[$mesSelecionado];
    if ($mesSelecionado === 2 && $anoPesquisa !== '') {
        $anoSelecionado = (int)$anoPesquisa;
        $anoBissexto = $anoSelecionado % 4 === 0 && ($anoSelecionado % 100 !== 0 || $anoSelecionado % 400 === 0);
        $diasDoMesSelecionado = $anoBissexto ? 29 : 28;
    }
}
if ($diaPesquisa !== '' && (int)$diaPesquisa > $diasDoMesSelecionado) {
    $diaPesquisa = '';
}
$tiposSessao = $_SESSION['cis'] ?? [];
if (is_string($tiposSessao)) {
    $tiposSessao = preg_split('/\s*,\s*/', trim($tiposSessao), -1, PREG_SPLIT_NO_EMPTY);
}
$tiposSelecionados = [];
foreach ((array)$tiposSessao as $tipo) {
    if (in_array($tipo, ['Curativo', 'Infantario', 'Salvamento'], true)) {
        $tiposSelecionados[] = $tipo;
    }
}
$tiposSelecionados = array_values(array_unique($tiposSelecionados));
$tipoPesquisaSessao = $tiposSelecionados;
$tipoPesquisaFormulario = $tiposSelecionados;

function praiaEstaSelecionada(int $valorOpcao, int $praiaPesquisa): bool {
    return $praiaPesquisa > 0 && $valorOpcao === $praiaPesquisa;
}

$condicoesHistorico = [];
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataPesquisaFormulario)) {
    $condicoesHistorico[] = "DATE(DataCriacao) = '" . $conn->real_escape_string($dataPesquisaFormulario) . "'";
}
if ($anoPesquisa !== '') {
    $condicoesHistorico[] = "YEAR(DataCriacao) = '" . $conn->real_escape_string($anoPesquisa) . "'";
}
if ($mesPesquisa !== '') {
    $condicoesHistorico[] = "MONTH(DataCriacao) = '" . $conn->real_escape_string($mesPesquisa) . "'";
}
if ($diaPesquisa !== '') {
    $condicoesHistorico[] = "DAY(DataCriacao) = '" . $conn->real_escape_string((string)(int)$diaPesquisa) . "'";
}
if ($utilizadorPesquisaFormulario !== '') {
    $idsUtilizadoresFiltrados = array_map('intval', $idsUtilizadoresPorNome[$utilizadorPesquisaFormulario]);
    $condicoesHistorico[] = 'UtilizadorID IN (' . implode(',', $idsUtilizadoresFiltrados) . ')';
}
$condicoesCurativos = $condicoesHistorico;
$condicoesInfantarios = $condicoesHistorico;
$condicoesSalvamentos = $condicoesHistorico;
if ($praiaPesquisa > 0) {
    $condicoesCurativos[] = "tb_curativos.PraiaID = {$praiaPesquisa}";
    $condicoesInfantarios[] = "tb_infantarios.PraiaID = {$praiaPesquisa}";
    $condicoesSalvamentos[] = "tb_salvamentos.PraiaID = {$praiaPesquisa}";
}
if ($generoPesquisa !== '') {
    $condicaoGenero = "Genero = '" . $conn->real_escape_string($generoPesquisa) . "'";
    $condicoesCurativos[] = $condicaoGenero;
    $condicoesSalvamentos[] = $condicaoGenero;
}
$whereCurativos = $condicoesCurativos ? ' WHERE ' . implode(' AND ', $condicoesCurativos) : '';
$whereInfantarios = $condicoesInfantarios ? ' WHERE ' . implode(' AND ', $condicoesInfantarios) : '';
$whereSalvamentos = $condicoesSalvamentos ? ' WHERE ' . implode(' AND ', $condicoesSalvamentos) : '';
$cur = $conn->query("SELECT tb_curativos.*, tb_curativos.PraiaID AS Praia FROM tb_curativos{$whereCurativos}");
$inf = $conn->query("SELECT tb_infantarios.*, tb_infantarios.PraiaID AS Praia FROM tb_infantarios{$whereInfantarios}");
$sal = $conn->query("SELECT tb_salvamentos.*, tb_salvamentos.PraiaID AS Praia, testemunhas.Testemunhas FROM tb_salvamentos LEFT JOIN (SELECT SalvamentoID, GROUP_CONCAT(CONCAT(Nome, ' (', Indicativo, ' ', Contacto, ')') SEPARATOR ', ') AS Testemunhas FROM tb_salvamento_testemunhas GROUP BY SalvamentoID) AS testemunhas ON testemunhas.SalvamentoID = tb_salvamentos.SalvamentoID{$whereSalvamentos}");
$testemunhasSalvamentosEdicao = carregarTestemunhasPorSalvamento($conn);
$temEventos = false;
$mensagemVaziaExibida = false;
$pesquisaVazia = empty($_SESSION['ut'] ?? '') && empty($_SESSION['data_procura'] ?? '') && empty($_SESSION['dia'] ?? '') && empty($_SESSION['ano'] ?? '') && empty($_SESSION['mes'] ?? '') && $praiaPesquisa === 0 && $generoPesquisa === '' && $tipoPesquisaSessao === '';
$praias = $conn->query("SELECT * FROM praias");
$materiais = $conn->query("SELECT * FROM materiais");
$listaPraiasHistorico = [];
$listaPraiasResult = $conn->query("SELECT PraiaID, Nome FROM praias ORDER BY Nome");
if ($listaPraiasResult) {
    while ($praiaRow = $listaPraiasResult->fetch_assoc()) {
        $listaPraiasHistorico[] = ['id' => (int)$praiaRow['PraiaID'], 'nome' => $praiaRow['Nome']];
    }
} else {
    throw new RuntimeException('Não foi possível carregar os nomes das praias.');
}
$nomesPraiasHistorico = array_column($listaPraiasHistorico, 'nome', 'id');
$anosHistorico = [];
$anosHistoricoResult = $conn->query("SELECT DISTINCT YEAR(DataCriacao) AS ano FROM tb_curativos UNION SELECT DISTINCT YEAR(DataCriacao) AS ano FROM tb_infantarios UNION SELECT DISTINCT YEAR(DataCriacao) AS ano FROM tb_salvamentos ORDER BY ano DESC");
if ($anosHistoricoResult) {
    while ($anoRow = $anosHistoricoResult->fetch_assoc()) {
        if (!empty($anoRow['ano'])) {
            $anosHistorico[] = (int)$anoRow['ano'];
        }
    }
}
$mesesHistorico = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];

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

function getNomeUtilizador($conn, $utilizadorID) {
    if (empty($utilizadorID)) {
        return 'Admin';
    }

    global $nomesUtilizadoresPorId;
    $id = (int)$utilizadorID;
    return $nomesUtilizadoresPorId[$id] ?? 'Utilizador externo #' . $id;
}

function botaoInfoHistorico(array $evento, string $nome = ''): string {
    global $nomesPraiasHistorico;

    $tipo = isset($evento['Resumo_incidente'])
        ? 'Curativo'
        : (isset($evento['Numero_kids']) ? 'Infantário' : 'Salvamento');
    $detalhes = [
        'Tipo' => $tipo,
        'Data' => !empty($evento['DataCriacao']) ? (new DateTime($evento['DataCriacao']))->format('d/m/Y H:i') : '',
        'Utilizador' => $nome,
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

    return '<button class="btn-info-historico" type="button" data-data-criacao="' . htmlspecialchars((string)($evento['DataCriacao'] ?? ''), ENT_QUOTES, 'UTF-8') . '" data-detalhes="' . htmlspecialchars($json, ENT_QUOTES, 'UTF-8') . '" aria-label="Ver informação do evento" title="Ver informação">i</button>';
}
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/styleadmin.css?v=20261126-5">
    <link rel="stylesheet" href="../../css/testemunhas.css?v=20261203-4">
    <style>
        .materiais-lista-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }

        .material-item-box {
            padding: 12px;
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 6px;
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }

        .material-checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            min-width: 0;
        }

        .material-item-box input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #22577a;
            flex-shrink: 0;
        }

        .material-item-box label {
            cursor: pointer;
            font-weight: 500;
            color: #333;
            user-select: none;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .quantidade-box-material {
            display: none;
            gap: 4px;
            align-items: center;
            flex-shrink: 0;
        }

        .quantidade-box-material.ativa {
            display: flex;
        }

        .btn-qty {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            min-width: 40px;
            min-height: 40px;
            box-sizing: border-box;
            border: 1px solid #ddd;
            background-color: #22577a;
            color: white;
            cursor: pointer;
            border-radius: 4px;
            font-weight: bold;
            transition: background-color 0.3s ease;
            padding: 0;
            font-size: 14px;
            line-height: 1;
        }

        .btn-qty:hover {
            background-color: #1a4060;
        }

        .input-qty-material {
            width: 56px;
            min-height: 40px;
            padding: 4px 6px;
            box-sizing: border-box;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-weight: 500;
            font-size: 14px;
        }

        .input-qty-material::-webkit-outer-spin-button,
        .input-qty-material::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .input-qty-material[type=number] {
            -moz-appearance: textfield;
        }

        .btn-remover {
            background-color: #d32f2f;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .btn-remover:hover {
            background-color: #c62828;
        }

        .admin-table thead {
            background-color: #22577a;
            color: white;
        }

        .admin-table th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }

        .historico-paginacao {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 20px;
        }

        .historico-paginacao button {
            min-width: 38px;
            min-height: 38px;
            padding: 8px 12px;
            border: 1px solid #cfe8f3;
            border-radius: 8px;
            background-color: #ffffff;
            color: #22577a;
            font-weight: 700;
            cursor: pointer;
        }

        .historico-paginacao button:hover:not(:disabled),
        .historico-paginacao button.ativa {
            background-color: #22577a;
            color: #ffffff;
        }

        .historico-paginacao button:disabled {
            cursor: default;
            opacity: 0.45;
        }

        .historico-paginacao-info {
            margin: 0 8px;
            color: #5f7f95;
            font-size: 14px;
            font-weight: 600;
        }

        .item-historico[hidden] {
            display: none !important;
        }

        .admin-card-materiais .admin-table-wrap {
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .admin-card-materiais .admin-table {
            table-layout: fixed;
        }

        .admin-card-materiais .admin-table th:first-child,
        .admin-card-materiais .admin-table td:first-child {
            width: 58%;
            overflow-wrap: anywhere;
        }

        .admin-card-materiais .admin-table th:nth-child(2),
        .admin-card-materiais .admin-table td:nth-child(2) {
            width: 22%;
        }

        @media (max-width: 520px) {
            .admin-card-materiais {
                padding: 12px;
            }

            .admin-card-materiais .admin-table-wrap {
                width: 100%;
                max-width: 100%;
                overflow-x: hidden;
            }

            .admin-card-materiais .admin-table {
                width: 100% !important;
                max-width: 100%;
                min-width: 0 !important;
                table-layout: fixed !important;
            }

            .materiais-lista-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 8px;
            }

            .material-item-box {
                padding: 8px;
                gap: 8px;
            }

            .admin-card-materiais .admin-table th,
            .admin-card-materiais .admin-table td {
                padding: 8px 6px;
            }

            .admin-card-materiais .admin-table th:first-child,
            .admin-card-materiais .admin-table td:first-child {
                width: 50% !important;
                max-width: 50%;
            }

            .admin-card-materiais .admin-table .material-quantidade-cell {
                display: table-cell !important;
                width: 50% !important;
                max-width: 50%;
            }

            .admin-card-materiais .admin-table .material-remover-cell {
                display: none;
                width: 0 !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body>
<nav class="admin-topbar">
    <div class="identidade-painel">
        <img class="logo-painel" src="../../imagens/images.jpg" alt="Logo">
        <span class="tipo-utilizador tipo-Admin">Admin</span>
    </div>
</nav>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="admin-sidebar-link" href="dashboard.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
        <a class="admin-sidebar-link" href="insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
        <a class="admin-sidebar-link" href="lista_praia.php"><i class="fa-solid fa-umbrella-beach me-2"></i><span>Praias</span></a>
        <a class="admin-sidebar-link" href="lista_mat.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i><span>Materiais</span></a>
        <a class="admin-sidebar-link active" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
        <a class="admin-sidebar-link" href="pesquisas.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
        <a class="admin-sidebar-link" href="comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="admin-sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="admin-sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
    </aside>

    <main class="admin-content historico-page">
    <section class="admin-header">
        <div>
            <p class="admin-kicker">admin</p>
            <h1>Histórico</h1>
        </div>
    </section>

    <?php $flash = obter_flash(); if ($flash): ?>
        <div class="alerta-<?= htmlspecialchars(classe_flash($flash['tipo']), ENT_QUOTES, 'UTF-8') ?>" role="<?= $flash['tipo'] === 'success' ? 'status' : 'alert' ?>" aria-live="<?= $flash['tipo'] === 'success' ? 'polite' : 'assertive' ?>"><?= htmlspecialchars($flash['mensagem'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <p><a class="btn-vista" href="eliminados.php"><i class="fa-solid fa-trash-can me-1" aria-hidden="true"></i> Ver registos eliminados</a></p>
    <div class="admin-card">
        <?php if ($estilo==1){ ?>
        <div class="historico-toolbar">
            <h3>Histórico</h3>
            <a href="historico.php?mudar=0" class="btn-vista">Ver tudo</a>
        </div>
        <?php
        while ($row = $cur->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $dataCriacaoOriginal = clone $dataCriacao;
            $dataCriacao->modify('+1 day');
            $txt = $row['Resumo_incidente'];
            $matRes = $conn->query("SELECT material, Quantidade FROM tb_material WHERE tb_curativosID = " . (int)$row['tb_curativosID']);
            $materiaisCurativo = [];
            while ($m = $matRes->fetch_assoc()) {
                $materiaisCurativo[] = ['material' => $m['material'], 'quantidade' => $m['Quantidade']];
            }
            $materiaisJson = json_encode($materiaisCurativo);
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
            if ($dataCriacaoOriginal >= $inicio24Horas && $dataCriacaoOriginal <= $data) {
                $temEventos = true;
                $diferenca = $data->diff($dataCriacao);
                $horasRestantes = $diferenca->h +1;
                echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Editar</button></span></div>";
            }
        }
        while ($row = $inf->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $dataCriacaoOriginal = clone $dataCriacao;
            $dataCriacao->modify('+1 day');
            $txt = $row['Nome'];
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
            if ($dataCriacaoOriginal >= $inicio24Horas && $dataCriacaoOriginal <= $data) {
                $temEventos = true;
                $diferenca = $data->diff($dataCriacao);
                $horasRestantes = $diferenca->h +1;
                echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantário</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantário? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Editar</button></span></div>";
            }
        }

        while ($row = $sal->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $dataCriacaoOriginal = clone $dataCriacao;
            $dataCriacao->modify('+1 day');
            $txt = $row['Breve_descricao'];
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
            if ($dataCriacaoOriginal >= $inicio24Horas && $dataCriacaoOriginal <= $data) {
                $temEventos = true;
                $diferenca = $data->diff($dataCriacao);
                $horasRestantes = $diferenca->h +1;
                echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$horasRestantes} horas restantes</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Editar</button></span></div>";
            }
        }

        if (!$temEventos && !$mensagemVaziaExibida) {
            echo "<div class='item-historico-vazio'>Não existem eventos.</div>";
            $mensagemVaziaExibida = true;
        }
        ?>
        <?php } else if ($estilo==0) {?>
            <div class="historico-toolbar">
                <h3>Todos os Eventos</h3>
                <a href="historico.php?mudar=1" class="btn-vista">Ver últimas 24H</a>
                <form action="data.php" method="POST" class="form-procura-data gestores-historico-filtros">
                    <details class="historico-filtro-menu historico-filtro-utilizador">
                        <summary class="historico-filtro-resumo"><?= $utilizadorPesquisaFormulario !== '' ? htmlspecialchars($utilizadorPesquisaFormulario, ENT_QUOTES, 'UTF-8') : 'Todos os utilizadores' ?></summary>
                        <div class="historico-filtro-painel" popover="auto">
                            <input type="search" class="historico-filtro-pesquisa" placeholder="Procurar utilizador..." aria-label="Procurar utilizador">
                            <label class="historico-filtro-opcao"><input type="radio" name="utilizador" value="" <?= $utilizadorPesquisaFormulario === '' ? 'checked' : '' ?>><span>Todos os utilizadores</span></label>
                            <?php foreach ($listaUtilizadoresHistorico as $nomeUtilizador): ?>
                                <label class="historico-filtro-opcao"><input type="radio" name="utilizador" value="<?= htmlspecialchars($nomeUtilizador, ENT_QUOTES, 'UTF-8') ?>" <?= $utilizadorPesquisaFormulario === $nomeUtilizador ? 'checked' : '' ?>><span><?= htmlspecialchars($nomeUtilizador, ENT_QUOTES, 'UTF-8') ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </details>
                    <details class="historico-filtro-menu historico-filtro-praia">
                        <summary class="historico-filtro-resumo"><?= htmlspecialchars($nomesPraiasHistorico[$praiaPesquisa] ?? 'Todas as praias', ENT_QUOTES, 'UTF-8') ?></summary>
                        <div class="historico-filtro-painel" popover="auto">
                            <input type="search" class="historico-filtro-pesquisa" placeholder="Procurar praia..." aria-label="Procurar praia">
                            <label class="historico-filtro-opcao"><input type="radio" name="praia" value="" <?= $praiaPesquisa === 0 ? 'checked' : '' ?>><span>Todas as praias</span></label>
                            <?php foreach ($listaPraiasHistorico as $praia): ?>
                                <label class="historico-filtro-opcao"><input type="radio" name="praia" value="<?= (int)$praia['id'] ?>" <?= praiaEstaSelecionada((int)$praia['id'], $praiaPesquisa) ? 'checked' : '' ?>><span><?= htmlspecialchars($praia['nome'], ENT_QUOTES, 'UTF-8') ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </details>
                    <select name="genero" aria-label="Filtrar por género" <?= (count($tiposSelecionados) === 1 && in_array('Infantario', $tiposSelecionados, true)) ? 'disabled' : '' ?>>
                        <option value="">Todos os géneros</option>
                        <option value="M" <?= $generoPesquisa === 'M' ? 'selected' : '' ?>>Masculino</option>
                        <option value="F" <?= $generoPesquisa === 'F' ? 'selected' : '' ?>>Feminino</option>
                        <option value="O" <?= $generoPesquisa === 'O' ? 'selected' : '' ?>>Outro</option>
                    </select>
                    <div class="tipo-seletor">
                        <input type="checkbox" name="cis[]" id="cis-curativo-a" value="Curativo" <?= in_array('Curativo', $tiposSelecionados, true) ? 'checked' : '' ?>>
                        <label for="cis-curativo-a" class="tipo-curativo">Curativo</label>
                        <input type="checkbox" name="cis[]" id="cis-infantario-a" value="Infantario" <?= in_array('Infantario', $tiposSelecionados, true) ? 'checked' : '' ?>>
                        <label for="cis-infantario-a" class="tipo-infantario">Infantário</label>
                        <input type="checkbox" name="cis[]" id="cis-salvamento-a" value="Salvamento" <?= in_array('Salvamento', $tiposSelecionados, true) ? 'checked' : '' ?>>
                        <label for="cis-salvamento-a" class="tipo-salvamento">Salvamento</label>
                    </div>
                    <select name="ano" aria-label="Filtrar por ano">
                        <option value="">Ano</option>
                        <?php foreach ($anosHistorico as $anoHistorico): ?>
                            <option value="<?= htmlspecialchars((string)$anoHistorico, ENT_QUOTES, 'UTF-8') ?>" <?= $anoPesquisa === (string)$anoHistorico ? 'selected' : '' ?>><?= htmlspecialchars((string)$anoHistorico) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="mes" aria-label="Filtrar por mês">
                        <option value="">Mês</option>
                        <?php foreach ($mesesHistorico as $numeroMes => $nomeMes): ?>
                            <option value="<?= htmlspecialchars((string)$numeroMes, ENT_QUOTES, 'UTF-8') ?>" <?= $mesPesquisa === (string)$numeroMes ? 'selected' : '' ?>><?= htmlspecialchars($nomeMes) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="dia" aria-label="Filtrar por dia">
                        <option value="">Dia</option>
                        <?php foreach (range(1, $diasDoMesSelecionado) as $diaDoMes): $valorDia = str_pad((string)$diaDoMes, 2, '0', STR_PAD_LEFT); ?>
                            <option value="<?= htmlspecialchars($valorDia, ENT_QUOTES, 'UTF-8') ?>" <?= $diaPesquisa === $valorDia ? 'selected' : '' ?>><?= htmlspecialchars($valorDia) ?></option>
                        <?php endforeach; ?>
                    </select>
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
            echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Editar</button></span></div>";
        }

        while ($row = $inf->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $txt = $row['Nome'];
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);        
            $temEventos = true;
            $diferenca = $data->diff($dataCriacao);
            $dataFormatada = $dataCriacao->format('d/m/Y');
            echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantário</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantário? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Editar</button></span></div>";
        }

        while ($row = $sal->fetch_assoc()) {
            $dataCriacao = new DateTime($row['DataCriacao']);
            $txt = $row['Breve_descricao'];
            $nome = getNomeUtilizador($conn, $row['UtilizadorID']);      
            $temEventos = true;
            $diferenca = $data->diff($dataCriacao);
            $dataFormatada = $dataCriacao->format('d/m/Y');
            echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Editar</button></span></div>";
        }
        ?>
        <?php } else  {?>
            <div class="historico-toolbar">
                <h3>Todos os Eventos</h3>
                <a href="historico.php?mudar=0" class="btn-vista">Ver tudo</a>
                <form action="data.php" method="POST" class="form-procura-data gestores-historico-filtros">
                    <div class="historico-filtros-campos">
                    <details class="historico-filtro-menu historico-filtro-utilizador">
                        <summary class="historico-filtro-resumo"><?= $utilizadorPesquisaFormulario !== '' ? htmlspecialchars($utilizadorPesquisaFormulario, ENT_QUOTES, 'UTF-8') : 'Todos os utilizadores' ?></summary>
                        <div class="historico-filtro-painel" popover="auto">
                            <input type="search" class="historico-filtro-pesquisa" placeholder="Procurar utilizador..." aria-label="Procurar utilizador">
                            <label class="historico-filtro-opcao"><input type="radio" name="utilizador" value="" <?= $utilizadorPesquisaFormulario === '' ? 'checked' : '' ?>><span>Todos os utilizadores</span></label>
                            <?php foreach ($listaUtilizadoresHistorico as $nomeUtilizador): ?>
                                <label class="historico-filtro-opcao"><input type="radio" name="utilizador" value="<?= htmlspecialchars($nomeUtilizador, ENT_QUOTES, 'UTF-8') ?>" <?= $utilizadorPesquisaFormulario === $nomeUtilizador ? 'checked' : '' ?>><span><?= htmlspecialchars($nomeUtilizador, ENT_QUOTES, 'UTF-8') ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </details>
                    <details class="historico-filtro-menu historico-filtro-praia">
                        <summary class="historico-filtro-resumo"><?= htmlspecialchars($nomesPraiasHistorico[$praiaPesquisa] ?? 'Todas as praias', ENT_QUOTES, 'UTF-8') ?></summary>
                        <div class="historico-filtro-painel" popover="auto">
                            <input type="search" class="historico-filtro-pesquisa" placeholder="Procurar praia..." aria-label="Procurar praia">
                            <label class="historico-filtro-opcao"><input type="radio" name="praia" value="" <?= $praiaPesquisa === 0 ? 'checked' : '' ?>><span>Todas as praias</span></label>
                            <?php foreach ($listaPraiasHistorico as $praia): ?>
                                <label class="historico-filtro-opcao"><input type="radio" name="praia" value="<?= (int)$praia['id'] ?>" <?= praiaEstaSelecionada((int)$praia['id'], $praiaPesquisa) ? 'checked' : '' ?>><span><?= htmlspecialchars($praia['nome'], ENT_QUOTES, 'UTF-8') ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </details>
                    <select name="genero" aria-label="Filtrar por género" <?= (count($tiposSelecionados) === 1 && in_array('Infantario', $tiposSelecionados, true)) ? 'disabled' : '' ?>>
                        <option value="">Todos os géneros</option>
                        <option value="M" <?= $generoPesquisa === 'M' ? 'selected' : '' ?>>Masculino</option>
                        <option value="F" <?= $generoPesquisa === 'F' ? 'selected' : '' ?>>Feminino</option>
                        <option value="O" <?= $generoPesquisa === 'O' ? 'selected' : '' ?>>Outro</option>
                    </select>
                    <div class="tipo-seletor">
                        <input type="checkbox" name="cis[]" id="cis-curativo-b" value="Curativo" <?= in_array('Curativo', $tiposSelecionados, true) ? 'checked' : '' ?>>
                        <label for="cis-curativo-b" class="tipo-curativo">Curativo</label>
                        <input type="checkbox" name="cis[]" id="cis-infantario-b" value="Infantario" <?= in_array('Infantario', $tiposSelecionados, true) ? 'checked' : '' ?>>
                        <label for="cis-infantario-b" class="tipo-infantario">Infantário</label>
                        <input type="checkbox" name="cis[]" id="cis-salvamento-b" value="Salvamento" <?= in_array('Salvamento', $tiposSelecionados, true) ? 'checked' : '' ?>>
                        <label for="cis-salvamento-b" class="tipo-salvamento">Salvamento</label>
                    </div>
                    <select name="ano" aria-label="Filtrar por ano">
                        <option value="">Ano</option>
                        <?php foreach ($anosHistorico as $anoHistorico): ?>
                            <option value="<?= htmlspecialchars((string)$anoHistorico, ENT_QUOTES, 'UTF-8') ?>" <?= $anoPesquisa === (string)$anoHistorico ? 'selected' : '' ?>><?= htmlspecialchars((string)$anoHistorico) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="mes" aria-label="Filtrar por mês">
                        <option value="">Mês</option>
                        <?php foreach ($mesesHistorico as $numeroMes => $nomeMes): ?>
                            <option value="<?= htmlspecialchars((string)$numeroMes, ENT_QUOTES, 'UTF-8') ?>" <?= $mesPesquisa === (string)$numeroMes ? 'selected' : '' ?>><?= htmlspecialchars($nomeMes) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="dia" aria-label="Filtrar por dia">
                        <option value="">Dia</option>
                        <?php foreach (range(1, $diasDoMesSelecionado) as $diaDoMes): $valorDia = str_pad((string)$diaDoMes, 2, '0', STR_PAD_LEFT); ?>
                            <option value="<?= htmlspecialchars($valorDia, ENT_QUOTES, 'UTF-8') ?>" <?= $diaPesquisa === $valorDia ? 'selected' : '' ?>><?= htmlspecialchars($valorDia) ?></option>
                        <?php endforeach; ?>
                    </select>
                    </div>
                    <div class="historico-filtros-acoes">
                        <button type="submit" name="acao" value="procurar" class="btn-procurar">Procurar</button>
                        <button type="submit" name="acao" value="limpar" class="btn-limpar">Limpar</button>
                    </div>
                </form>
            </div>
        <?php
        $pesquisaVazia = empty($_SESSION['ut'] ?? '') && empty($_SESSION['data_procura'] ?? '') && empty($_SESSION['dia'] ?? '') && empty($_SESSION['ano'] ?? '') && empty($_SESSION['mes'] ?? '') && $praiaPesquisa === 0 && $generoPesquisa === '' && empty($tiposSelecionados);
        $temEventos = false;
        $dataPesquisa = trim((string)($_SESSION['data_procura'] ?? ''));
        $utilizadorPesquisa = trim((string)($_SESSION['ut'] ?? ''));
        $dataProcura = $dataPesquisa !== '' ? new DateTime($dataPesquisa) : new DateTime();

            if (empty($tiposSelecionados) || in_array('Curativo', $tiposSelecionados, true)) {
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
                    $hoje = new DateTime();
                    $dataFormatada = $dataCriacao->format('d/m/Y');
                    if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                        if (($dataPesquisa === '' || $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) && ($utilizadorPesquisa === '' || $nome === $utilizadorPesquisa)) {
                            $temEventos = true;
                            echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Editar</button></span></div>";
                        }
                    }
                    elseif ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!="") {
                        if ($nome == $_SESSION['ut']) {
                            $temEventos = true;
                            echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Editar</button></span></div>";
                        }
                    }
                    elseif ($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!="") {
                        if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {
                            $temEventos = true;
                            echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Editar</button></span></div>";
                        }
                    }
                }
            }
            if (empty($tiposSelecionados) || in_array('Infantario', $tiposSelecionados, true)) {
                while ($row = $inf->fetch_assoc()) {
                    $dataCriacao = new DateTime($row['DataCriacao']);
                    $txt = $row['Nome'];
                    $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
                    $hoje = new DateTime();
                    $dataFormatada = $dataCriacao->format('d/m/Y');
                    if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']=="") {
                        if (($dataPesquisa === '' || $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) && ($utilizadorPesquisa === '' || $nome === $utilizadorPesquisa)) {
                            $temEventos = true;
                            echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantário</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantário? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Editar</button></span></div>";
                        }
                    }
                    elseif ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!="") {
                        if ($nome == $_SESSION['ut']) {
                            $temEventos = true;
                            echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantário</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantário? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Editar</button></span></div>";
                        }
                    }
                    elseif ($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!="") {
                        if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {
                            $temEventos = true;
                            echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantário</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantário? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Editar</button></span></div>";
                        }
                    }
                }
            }
            if (empty($tiposSelecionados) || in_array('Salvamento', $tiposSelecionados, true)) {
                while ($row = $sal->fetch_assoc()) {
                    $dataCriacao = new DateTime($row['DataCriacao']);
                    $txt = $row['Breve_descricao'];
                    $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
                    $hoje = new DateTime();
                    $dataFormatada = $dataCriacao->format('d/m/Y');
                    if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']=="") {
                        if (($dataPesquisa === '' || $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) && ($utilizadorPesquisa === '' || $nome === $utilizadorPesquisa)) {
                            $temEventos = true;
                            echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Editar</button></span></div>";
                        }
                    }
                    elseif ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!="") {
                        if ($nome == $_SESSION['ut']) {
                            $temEventos = true;
                            echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Editar</button></span></div>";
                        }
                    }
                    elseif ($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!="") {
                        if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) {
                            $temEventos = true;
                            echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Editar</button></span></div>";
                        }
                    }
                }
            }
        
        ?>
        <?php }
        if (empty($tiposSelecionados) || in_array('Curativo', $tiposSelecionados, true)) {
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
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if (($dataPesquisa === '' || $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) && ($utilizadorPesquisa === '' || $nome === $utilizadorPesquisa)) {
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Editar</button></span></div>";
                    }
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Editar</button></span></div>";
                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Editar</button></span></div>";
                    }
                }
                else if($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    $temEventos = true;
                    echo "<div class='item-historico item-historico-curativo'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Curativo</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este curativo? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['tb_curativosID']) . "'><input type='hidden' name='acao' value='eliminar_curativo'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa1('" . htmlspecialchars($row['tb_curativosID'], ENT_QUOTES) . "','" . htmlspecialchars($row['Praia'], ENT_QUOTES) . "','" . htmlspecialchars($row['Genero'], ENT_QUOTES) . "','" . htmlspecialchars($row['Idade'], ENT_QUOTES) . "','" . htmlspecialchars($row['Resumo_incidente'], ENT_QUOTES) . "','" . htmlspecialchars($materiaisJson, ENT_QUOTES) . "','" . htmlspecialchars($row['Hora'], ENT_QUOTES) . "')\">Editar</button></span></div>";
                }
                else{
                    continue;
                }             
            }            
        }
        if (empty($tiposSelecionados) || in_array('Infantario', $tiposSelecionados, true)) {
            while ($row = $inf->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Nome'];
                $nome = getNomeUtilizador($conn, $row['UtilizadorID']);
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if (($dataPesquisa === '' || $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) && ($utilizadorPesquisa === '' || $nome === $utilizadorPesquisa)) {
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantário</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantário? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Editar</button></span></div>";
                    }
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantário</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantário? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Editar</button></span></div>";
                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantário</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantário? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Editar</button></span></div>";
                    }
                }
                else if($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    $temEventos = true;
                    echo "<div class='item-historico item-historico-infantario'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Infantário</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este infantário? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['InfatarioID']) . "'><input type='hidden' name='acao' value='eliminar_infantario'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa2('".htmlspecialchars($row['InfatarioID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Nome'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_kids'], ENT_QUOTES)."','".htmlspecialchars($row['Numero_educadores'], ENT_QUOTES)."','".htmlspecialchars($row['Frequência'], ENT_QUOTES)."','".htmlspecialchars($row['Periodo'], ENT_QUOTES)."')\">Editar</button></span></div>";
                }                
                else{
                    continue;
                }                
            }
        }
        if (empty($tiposSelecionados) || in_array('Salvamento', $tiposSelecionados, true)) {
            while ($row = $sal->fetch_assoc()) {
                $dataCriacao = new DateTime($row['DataCriacao']);
                $txt = $row['Breve_descricao'];
                $nome = getNomeUtilizador($conn, $row['UtilizadorID']); 
                $hoje = new DateTime();
                $dataFormatada = $dataCriacao->format('d/m/Y');
                if ($dataCriacao->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    if (($dataPesquisa === '' || $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')) && ($utilizadorPesquisa === '' || $nome === $utilizadorPesquisa)) {
                        $temEventos = true;
                        $diferenca = $data->diff($dataCriacao);
                        echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Editar</button></span></div>";
                    }   
                }
                else if ($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut']){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Editar</button></span></div>";
                    }
                }
                else if($dataProcura->format('Y-m-d') != $hoje->format('Y-m-d') && $_SESSION['ut']!=""){
                    if ($nome == $_SESSION['ut'] && $dataCriacao->format('Y-m-d') == $dataProcura->format('Y-m-d')){
                        $temEventos = true;
                        echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Editar</button></span></div>";
                    }
                }
                else if($dataProcura->format('Y-m-d') == $hoje->format('Y-m-d') && $_SESSION['ut']==""){
                    $temEventos = true;
                    echo "<div class='item-historico item-historico-salvamento'><span class='item-historico-corpo'><strong class='item-historico-tipo'>Salvamento</strong><span class='item-historico-campo item-historico-utilizador'><span class='campo-label'>Utilizador</span><span class='campo-valor'>" . htmlspecialchars($nome) . "</span></span></span><span class='item-historico-acoes'><span class='item-historico-badge'>{$dataFormatada}</span><form action='eliminar.php' method='POST' style='display:inline;' onsubmit=\"return confirm('Tem a certeza que deseja eliminar este salvamento? Pode recuperá-lo durante 3 dias.');\"><input type='hidden' name='csrf_token' value='" . htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') . "'><input type='hidden' name='id' value='" . htmlspecialchars($row['SalvamentoID']) . "'><input type='hidden' name='acao' value='eliminar_salvamento'><button type='submit' class='btn-eliminar'>Eliminar</button></form>".botaoInfoHistorico($row, isset($nome) ? $nome : '')."<button class='btn-alterar' type='button' onclick=\"selecionacaixa3('".htmlspecialchars($row['SalvamentoID'], ENT_QUOTES)."','".htmlspecialchars($row['Praia'], ENT_QUOTES)."','".htmlspecialchars($row['Genero'], ENT_QUOTES)."','".htmlspecialchars($row['Idade'], ENT_QUOTES)."','".htmlspecialchars($row['Hora'], ENT_QUOTES)."','".htmlspecialchars($row['Breve_descricao'], ENT_QUOTES)."')\">Editar</button></span></div>";
                }
                else{
                    continue;
                }               
            }
        }

        if (!$pesquisaVazia && !$temEventos && !$mensagemVaziaExibida) {
            echo "<div class='item-historico-vazio'>Não existem eventos.</div>";
            $mensagemVaziaExibida = true;
        }
        ?>
    </div>
    </main>
</div>

<div id="caixac">
    <p class="caixa-titulo">Editar curativo</p>
    <form class="caixa-form" method="POST" action="editar.php" data-submit-feedback>
        <input type="hidden" name="acao" value="alterar_curativo">
        <input type="hidden" name="id" id="curativo-id">
        <div class="campo-registo">
            <label for="praia-curativo">Praia</label>
            <select name="praia" id="praia-curativo" required>
                <?php $praias->data_seek(0); while($row = $praias->fetch_assoc()) { ?>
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
        <input type="hidden" name="lista_materiais_json" id="lista_materiais_json_edit" value="[]">
        <input type="hidden" name="lista_quantidades_json" id="lista_quantidades_json_edit" value="[]">

        <div class="admin-card admin-card-materiais">
            <p class="admin-subtitle admin-subtitle-sm">Materiais utilizados</p>
            <details class="comparacao-materiais-menu">
                <summary class="comparacao-materiais-resumo material-curativo-resumo">Selecionar materiais</summary>
                <div class="comparacao-materiais-painel materiais-combobox-painel">
                    <input type="search" class="comparacao-materiais-pesquisa" placeholder="Procurar material..." aria-label="Procurar material">
            <div class="materiais-lista-grid">
                <?php 
                $materiais->data_seek(0);
                while($row = $materiais->fetch_assoc()) { 
                    $mat_id = preg_replace('/[^a-z0-9]/i', '_', $row["Nome"]);
                ?>
                <div class="material-item-box comparacao-material-opcao">
                    <div class="material-checkbox-wrapper">
                        <input type="checkbox" id="mat_edit_<?= $mat_id ?>" class="material-checkbox-edit" data-material="<?= htmlspecialchars($row["Nome"]) ?>" onchange="toggleQuantidadeEdit(this)">
                        <label for="mat_edit_<?= $mat_id ?>"><?= htmlspecialchars($row["Nome"]) ?></label>
                    </div>
                    
                    <div class="quantidade-box-material" id="qty_edit_<?= $mat_id ?>">
                        <button type="button" class="btn-qty" onclick="decrementarMatEdit('<?= $mat_id ?>')">−</button>
                        <input type="number" class="input-qty-material" id="input_edit_<?= $mat_id ?>" value="1" min="1" max="1000" readonly>
                        <button type="button" class="btn-qty" onclick="incrementarMatEdit('<?= $mat_id ?>')">+</button>
                    </div>
                </div>
                <?php } ?>
            </div>
                </div>
            </details>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Material</th>
                            <th class="material-quantidade-cell">Quantidade</th>
                            <th class="material-remover-cell"></th>
                        </tr>
                    </thead>
                    <tbody id="lista_materiais_corpo_edit">
                    </tbody>
                </table>
            </div>
        </div>
        <input type="hidden" name="total_contador" id="total_contador_edit" value="0">
        <div class="botoes-caixa">
            <button class="btn-voltar" onclick="fecharcaixa()" type="button">Fechar</button>
            <button class="btn-guardar" type="submit">Guardar</button>
        </div>
    </form>
</div>

<div id="caixai">
    <?php $praias->data_seek(0); ?>
    <p class="caixa-titulo">Editar infantário</p>
    <form class="caixa-form" method="POST" action="editar.php" data-submit-feedback>
        <input type="hidden" name="acao" value="alterar_infantario">
        <input type="hidden" name="id" id="infantario-id">
        <div class="campo-registo">
            <label for="praia-infantario">Praia</label>
            <select name="praia" id="praia-infantario" required>
                <?php while($row = $praias->fetch_assoc()) { ?>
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
            <button class="btn-voltar" onclick="fecharcaixa()" type="button">Fechar</button>
            <button class="btn-guardar" type="submit">Guardar</button>
        </div>
    </form>
</div>

<div id="caixas">
    <?php $praias->data_seek(0); ?>
    <p class="caixa-titulo">Editar salvamento</p>
    <form class="caixa-form" method="POST" action="editar.php" data-submit-feedback>
        <input type="hidden" name="acao" value="alterar_salvamento">
        <input type="hidden" name="id" id="salvamento-id">
        <div class="campo-registo">
            <label for="praia-salvamento">Praia</label>
            <select name="praia" id="praia-salvamento" required>
                <?php while($row = $praias->fetch_assoc()) { ?>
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
<script src="../../js/adminscript.js"></script>
<script src="../../js/script.js?v=20261203-5"></script>
<script src="../../js/mobile-nav.js?v=20261001-9"></script>
<script>
function toggleQuantidadeEdit(checkbox) {
    const mat_id = checkbox.id.replace('mat_edit_', '');
    const qtyBox = document.getElementById('qty_edit_' + mat_id);
    
    if (checkbox.checked) {
        qtyBox.classList.add('ativa');
    } else {
        qtyBox.classList.remove('ativa');
    }
    
    atualizarTabelaMateriaisEdit();
}

function incrementarMatEdit(mat_id) {
    const input = document.getElementById('input_edit_' + mat_id);
    const novoValor = parseInt(input.value) + 1;
    if (novoValor <= 1000) {
        input.value = novoValor;
    }
    atualizarTabelaMateriaisEdit();
}

function decrementarMatEdit(mat_id) {
    const input = document.getElementById('input_edit_' + mat_id);
    if (parseInt(input.value) > 1) {
        input.value = parseInt(input.value) - 1;
    } else {
        removerMaterialEdit(mat_id);
        return;
    }
    atualizarTabelaMateriaisEdit();
}

function atualizarTabelaMateriaisEdit() {
    const checkboxes = document.querySelectorAll('.material-checkbox-edit:checked');
    const tbody = document.querySelector('#lista_materiais_corpo_edit');
    const listaMateriais = [];
    const listaQuantidades = [];

    tbody.innerHTML = '';

    checkboxes.forEach(checkbox => {
        const mat_id = checkbox.id.replace('mat_edit_', '');
        const materialNome = checkbox.dataset.material;
        const quantidade = document.getElementById('input_edit_' + mat_id).value;

        listaMateriais.push(materialNome);
        listaQuantidades.push(quantidade);

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${materialNome}</td>
            <td class="material-quantidade-cell">${quantidade}</td>
            <td class="material-remover-cell">
                <button type="button" class="btn-remover" onclick="removerMaterialEdit('${mat_id}')">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    document.getElementById('lista_materiais_json_edit').value = JSON.stringify(listaMateriais);
    document.getElementById('lista_quantidades_json_edit').value = JSON.stringify(listaQuantidades);

    if (listaMateriais.length === 0) {
        const tr = document.createElement('tr');
        tr.innerHTML = '<td colspan="3" style="text-align: center; color: #999;">Nenhum material selecionado</td>';
        tbody.appendChild(tr);
    }
}

function removerMaterialEdit(mat_id) {
    const checkbox = document.getElementById('mat_edit_' + mat_id);
    if (checkbox) {
        checkbox.checked = false;
        checkbox.dispatchEvent(new Event('change'));
    }
}

function selecionacaixa1(id, praia, genero, idade, resumo, materiaisJson, hora) {
    document.querySelectorAll('.material-checkbox-edit').forEach(cb => {
        cb.checked = false;
        const mat_id = cb.id.replace('mat_edit_', '');
        document.getElementById('input_edit_' + mat_id).value = 1;
        document.getElementById('qty_edit_' + mat_id).classList.remove('ativa');
    });

    document.getElementById('curativo-id').value = id;
    document.getElementById('praia-curativo').value = praia;
    document.getElementById('curativo-genero').value = genero;
    document.getElementById('curativo-idade').value = idade;
    document.getElementById('curativo-hora').value = hora;
    document.getElementById('curativo-resumo').value = resumo;
    document.getElementById('curativo-resumo').dispatchEvent(new Event('input'));

    if (materiaisJson) {
        const materiais = typeof materiaisJson === 'string' ? JSON.parse(materiaisJson) : materiaisJson;
        materiais.forEach(item => {
            document.querySelectorAll('.material-checkbox-edit').forEach(cb => {
                if (cb.dataset.material === item.material) {
                    cb.checked = true;
                    const mat_id = cb.id.replace('mat_edit_', '');
                    document.getElementById('input_edit_' + mat_id).value = item.quantidade;
                    document.getElementById('qty_edit_' + mat_id).classList.add('ativa');
                }
            });
        });
    }

    atualizarTabelaMateriaisEdit();
    document.getElementById('caixac').style.display = 'block';
}

function iniciarPaginacaoHistorico() {
    const cartaoHistorico = document.querySelector('.admin-card');
    if (!cartaoHistorico) {
        return;
    }

    const paginaTamanho = 10;
    const eventos = ordenarEventosHistorico(cartaoHistorico);

    if (eventos.length <= paginaTamanho) {
        return;
    }

    const totalPaginas = Math.ceil(eventos.length / paginaTamanho);
    let paginaAtual = 1;
    const paginacao = document.createElement('nav');
    paginacao.className = 'historico-paginacao';
    paginacao.setAttribute('aria-label', 'Paginação do histórico');
    cartaoHistorico.appendChild(paginacao);

    function criarBotao(texto, pagina, rotulo) {
        const botao = document.createElement('button');
        botao.type = 'button';
        botao.textContent = texto;
        botao.setAttribute('aria-label', rotulo || texto);
        botao.addEventListener('click', function () {
            paginaAtual = pagina;
            atualizarPagina();
        });
        paginacao.appendChild(botao);
        return botao;
    }

    function atualizarPagina() {
        const inicio = (paginaAtual - 1) * paginaTamanho;
        eventos.forEach(function (evento, indice) {
            evento.hidden = indice < inicio || indice >= inicio + paginaTamanho;
        });

        paginacao.innerHTML = '';
        const anterior = criarBotao('<', paginaAtual - 1, 'Página anterior');
        anterior.disabled = paginaAtual === 1;

        for (let pagina = 1; pagina <= totalPaginas; pagina++) {
            const botao = criarBotao(String(pagina), pagina, 'Ir para a página ' + pagina);
            if (pagina === paginaAtual) {
                botao.classList.add('ativa');
                botao.setAttribute('aria-current', 'page');
            }
        }

        const seguinte = criarBotao('>', paginaAtual + 1, 'Página seguinte');
        seguinte.disabled = paginaAtual === totalPaginas;
        const informacao = document.createElement('span');
        informacao.className = 'historico-paginacao-info';
        informacao.textContent = 'Página ' + paginaAtual + ' de ' + totalPaginas;
        paginacao.insertBefore(informacao, paginacao.firstChild);
    }

    atualizarPagina();
}

function normalizarTextoFiltroHistorico(texto) {
    return texto.toLocaleLowerCase('pt-PT').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

function posicionarMenuFiltroHistorico(menu) {
    const painel = menu.querySelector('.historico-filtro-painel');
    const resumo = menu.querySelector('.historico-filtro-resumo');
    painel.classList.add('flutuante');
    painel.showPopover();

    const resumoRect = resumo.getBoundingClientRect();
    const altura = Math.min(painel.getBoundingClientRect().height, window.innerHeight - 16);
    const largura = Math.min(resumoRect.width, window.innerWidth - 16);
    const esquerda = Math.max(8, Math.min(resumoRect.left, window.innerWidth - largura - 8));
    let topo = resumoRect.bottom + 6;

    if (topo + altura > window.innerHeight - 8 && resumoRect.top > altura + 6) {
        topo = resumoRect.top - altura - 6;
    }

    painel.style.left = `${esquerda}px`;
    painel.style.top = `${Math.max(8, Math.min(topo, window.innerHeight - altura - 8))}px`;
    painel.style.width = `${largura}px`;
}

function atualizarPosicaoMenusHistorico() {
    document.querySelectorAll('.historico-filtro-menu[open]').forEach(posicionarMenuFiltroHistorico);
}

document.addEventListener('input', function (event) {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('.historico-filtro-pesquisa')) {
        return;
    }

    const pesquisa = normalizarTextoFiltroHistorico(event.target.value.trim());
    const painel = event.target.closest('.historico-filtro-painel');
    painel.querySelectorAll('.historico-filtro-opcao').forEach(function (opcao) {
        const textoOpcao = normalizarTextoFiltroHistorico(opcao.textContent);
        opcao.classList.toggle('oculta', pesquisa !== '' && !textoOpcao.includes(pesquisa));
    });
});

document.addEventListener('change', function (event) {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('.historico-filtro-opcao input[type="radio"]')) {
        return;
    }

    const menu = event.target.closest('.historico-filtro-menu');
    const opcao = event.target.closest('.historico-filtro-opcao');
    menu.querySelector('.historico-filtro-resumo').textContent = opcao.querySelector('span').textContent;
    menu.open = false;
});

document.addEventListener('toggle', function (event) {
    if (!(event.target instanceof HTMLDetailsElement) || !event.target.matches('.historico-filtro-menu')) {
        return;
    }

    const painel = event.target.querySelector('.historico-filtro-painel');
    if (event.target.open) {
        posicionarMenuFiltroHistorico(event.target);
        return;
    }

    const pesquisa = event.target.querySelector('.historico-filtro-pesquisa');
    pesquisa.value = '';
    if (painel.matches(':popover-open')) {
        painel.hidePopover();
    }
    painel.classList.remove('flutuante');
    painel.removeAttribute('style');
    event.target.querySelectorAll('.historico-filtro-opcao.oculta').forEach(function (opcao) {
        opcao.classList.remove('oculta');
    });
}, true);

document.addEventListener('toggle', function (event) {
    if (!(event.target instanceof HTMLElement) || !event.target.matches('.historico-filtro-painel[popover]') || event.newState !== 'closed') {
        return;
    }

    const menu = event.target.closest('.historico-filtro-menu');
    if (menu && menu.open) {
        menu.open = false;
    }
}, true);

window.addEventListener('resize', atualizarPosicaoMenusHistorico);
document.addEventListener('scroll', atualizarPosicaoMenusHistorico, true);

document.querySelectorAll('.form-procura-data').forEach(function (formulario) {
    const genero = formulario.querySelector('select[name="genero"]');

    function atualizarGenero() {
        const tiposSelecionados = Array.from(formulario.querySelectorAll('input[name="cis[]"]:checked')).map(function (checkbox) {
            return checkbox.value;
        });
        const infantarioSelecionado = tiposSelecionados.includes('Infantario');
        const soInfantarioSelecionado = tiposSelecionados.length === 1 && infantarioSelecionado;
        genero.disabled = soInfantarioSelecionado;

        if (soInfantarioSelecionado) {
            genero.value = '';
        }
    }

    formulario.querySelectorAll('input[name="cis[]"]').forEach(function (checkbox) {
        checkbox.addEventListener('change', atualizarGenero);
    });

    atualizarGenero();
});

iniciarPaginacaoHistorico();
</script>
</body>
</html>
