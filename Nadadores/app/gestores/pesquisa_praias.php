<?php
include "../include/session.php";
verificar_tipo(1);
$gestor = $_SESSION['user']['nome'];
require '../include/db_connect.php';

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $parametrosExport = filtrar_parametros_url($_GET);
    $parametrosExport['formato_exportacao'] = ($_GET['formato_exportacao'] ?? 'xlsx') === 'csv' ? 'csv' : 'xlsx';
    header('Location: export_praias.php?' . http_build_query($parametrosExport));
    exit;
}

$praiasResult = $conn->query("SELECT Nome FROM praias ORDER BY Nome");
$listaPraias = [];
if ($praiasResult) {
    while ($row = $praiasResult->fetch_assoc()) {
        $listaPraias[] = $row['Nome'];
    }
}

$anosResult = $conn->query("
    SELECT DISTINCT YEAR(DataCriacao) AS ano FROM tb_curativos
    UNION
    SELECT DISTINCT YEAR(DataCriacao) AS ano FROM tb_infantarios
    UNION
    SELECT DISTINCT YEAR(DataCriacao) AS ano FROM tb_salvamentos
    ORDER BY ano DESC
");
$listaAnos = [];
if ($anosResult) {
    while ($row = $anosResult->fetch_assoc()) {
        if (!empty($row['ano'])) {
            $listaAnos[] = (int)$row['ano'];
        }
    }
}
$anoAtual = (int)date('Y');
if (!in_array($anoAtual, $listaAnos, true)) {
    array_unshift($listaAnos, $anoAtual);
}
$filtroAno = array_key_exists('ano', $_GET) ? (string)($_GET['ano'] ?? '') : (string)$anoAtual;

function limparFiltro($valor) {
    $valor = trim((string)$valor);
    return $valor === '' ? null : $valor;
}

function executarConsulta($conn, $sql, $params = [], $types = '') {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}


$curativoParams = [];
$curativoTypes = '';
$infantarioParams = [];
$infantarioTypes = '';
$salvamentoParams = [];
$salvamentoTypes = '';

$curativoWhere = [];
$infantarioWhere = [];
$salvamentoWhere = [];


if ($ano = limparFiltro($filtroAno)) {
    $curativoWhere[] = "YEAR(DataCriacao) = ?";
    $curativoParams[] = (int)$ano;
    $curativoTypes .= "i";
    
    $infantarioWhere[] = "YEAR(DataCriacao) = ?";
    $infantarioParams[] = (int)$ano;
    $infantarioTypes .= "i";
    
    $salvamentoWhere[] = "YEAR(DataCriacao) = ?";
    $salvamentoParams[] = (int)$ano;
    $salvamentoTypes .= "i";
}


if ($mes = limparFiltro($_GET['mes'] ?? null)) {
    $curativoWhere[] = "MONTH(DataCriacao) = ?";
    $curativoParams[] = (int)$mes;
    $curativoTypes .= "i";
    
    $infantarioWhere[] = "MONTH(DataCriacao) = ?";
    $infantarioParams[] = (int)$mes;
    $infantarioTypes .= "i";
    
    $salvamentoWhere[] = "MONTH(DataCriacao) = ?";
    $salvamentoParams[] = (int)$mes;
    $salvamentoTypes .= "i";
}


if ($grupo = limparFiltro($_GET['idade_grupo'] ?? null)) {
    [$minIdade, $maxIdade] = idadeIntervaloFromGrupo($grupo);
    if ($minIdade !== null) {
        $curativoWhere[] = "Idade BETWEEN ? AND ?";
        $curativoParams[] = $minIdade;
        $curativoParams[] = $maxIdade;
        $curativoTypes .= "ii";
        
        $salvamentoWhere[] = "Idade BETWEEN ? AND ?";
        $salvamentoParams[] = $minIdade;
        $salvamentoParams[] = $maxIdade;
        $salvamentoTypes .= "ii";
    }
}
if ($genero = limparFiltro($_GET['genero'] ?? null)) {
    $curativoWhere[] = "Genero = ?";
    $curativoParams[] = $genero;
    $curativoTypes .= "s";
    
    $salvamentoWhere[] = "Genero = ?";
    $salvamentoParams[] = $genero;
    $salvamentoTypes .= "s";
}

$whereCurativos = $curativoWhere ? "WHERE " . implode(" AND ", $curativoWhere) : "";
$curativos = executarConsulta(
    $conn,
    "SELECT p.Nome AS Praia, COUNT(*) as total FROM tb_curativos JOIN praias p ON p.PraiaID = tb_curativos.PraiaID {$whereCurativos} GROUP BY p.PraiaID, p.Nome",
    $curativoParams,
    $curativoTypes
);

$whereInfantarios = $infantarioWhere ? "WHERE " . implode(" AND ", $infantarioWhere) : "";
$infantarios = executarConsulta(
    $conn,
    "SELECT p.Nome AS Praia, COUNT(*) as total FROM tb_infantarios JOIN praias p ON p.PraiaID = tb_infantarios.PraiaID {$whereInfantarios} GROUP BY p.PraiaID, p.Nome",
    $infantarioParams,
    $infantarioTypes
);

$whereSalvamentos = $salvamentoWhere ? "WHERE " . implode(" AND ", $salvamentoWhere) : "";
$salvamentos = executarConsulta(
    $conn,
    "SELECT p.Nome AS Praia, COUNT(*) as total FROM tb_salvamentos JOIN praias p ON p.PraiaID = tb_salvamentos.PraiaID {$whereSalvamentos} GROUP BY p.PraiaID, p.Nome",
    $salvamentoParams,
    $salvamentoTypes
);


$curativosData = [];
if ($curativos) {
    while ($row = $curativos->fetch_assoc()) {
        $curativosData[$row['Praia']] = $row['total'];
    }
}

$infantariosData = [];
if ($infantarios) {
    while ($row = $infantarios->fetch_assoc()) {
        $infantariosData[$row['Praia']] = $row['total'];
    }
}

$salvamentosData = [];
if ($salvamentos) {
    while ($row = $salvamentos->fetch_assoc()) {
        $salvamentosData[$row['Praia']] = $row['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesquisa por Praias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/stylegestores.css?v=20261105-2">
</head>
<body>
    <nav class="navbar navbar-gestores">
        <div class="container-fluid">
            <div class="identidade-painel">
                <img class="logo-painel" src="../../imagens/images.jpg" alt="Logo">
                <span class="tipo-utilizador tipo-Gestor">Gestor</span>
            </div>
        </div>
    </nav>
    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link" href="main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
            <a class="sidebar-link" href="insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link" href="insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
            <a class="sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
            <a class="sidebar-link active" href="painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
            <a class="sidebar-link" href="../admin/comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>
        <main class="conteudo-gestores painel-dados-page">
            <div class="painel-dados-content">
                <p class="texto-gestores">Praias</p>
                <p class="painel-dados-subtitulo">Consulte registos por tipo ou explore a informação das praias.</p>
                <div class="painel-dados-grid">
                    <a class="painel-link-card" href="pesquisa_curativos.php">
                        <i class="fa-solid fa-kit-medical painel-link-icone"></i>
                        <span class="painel-link-card-texto">
                            <span>Curativos</span>
                            <span class="painel-link-card-descricao">Consultar e filtrar registos de assistência.</span>
                        </span>
                    </a>
                    <a class="painel-link-card" href="pesquisa_infantarios.php">
                        <i class="fa-solid fa-children painel-link-icone"></i>
                        <span class="painel-link-card-texto">
                            <span>Infantários</span>
                            <span class="painel-link-card-descricao">Consultar registos e atividades dos infantários.</span>
                        </span>
                    </a>
                    <a class="painel-link-card" href="pesquisa_salvamentos.php">
                        <i class="fa-solid fa-life-ring painel-link-icone"></i>
                        <span class="painel-link-card-texto">
                            <span>Salvamentos</span>
                            <span class="painel-link-card-descricao">Consultar e filtrar ocorrências de salvamento.</span>
                        </span>
                    </a>
                    <a class="painel-link-card active" href="pesquisa_praias.php">
                        <i class="fa-solid fa-umbrella-beach painel-link-icone"></i>
                        <span class="painel-link-card-texto">
                            <span>Praias</span>
                            <span class="painel-link-card-descricao">Consultar informação e registos por praia.</span>
                        </span>
                    </a>
                </div>

                <div class="painel-dados-grid">
                    <section class="painel-dados-card">
                        <div class="painel-dados-head painel-praias">
                            <h3 class="painel-dados-titulo">Praias</h3>
                        </div>

                        <form class="painel-filtro-form" method="get" action="">
                            <select name="ano">
                                <option value="">Ano</option>
                                <?php foreach ($listaAnos as $anoOpcao): ?>
                                    <option value="<?= $anoOpcao ?>" <?= $filtroAno === (string)$anoOpcao ? 'selected' : '' ?>><?= $anoOpcao ?></option>
                                <?php endforeach; ?>
                            </select>

                            <select name="mes">
                                <option value="">Mês</option>
                                <option value="1" <?= (($_GET['mes'] ?? '') === '1') ? 'selected' : '' ?>>Janeiro</option>
                                <option value="2" <?= (($_GET['mes'] ?? '') === '2') ? 'selected' : '' ?>>Fevereiro</option>
                                <option value="3" <?= (($_GET['mes'] ?? '') === '3') ? 'selected' : '' ?>>Março</option>
                                <option value="4" <?= (($_GET['mes'] ?? '') === '4') ? 'selected' : '' ?>>Abril</option>
                                <option value="5" <?= (($_GET['mes'] ?? '') === '5') ? 'selected' : '' ?>>Maio</option>
                                <option value="6" <?= (($_GET['mes'] ?? '') === '6') ? 'selected' : '' ?>>Junho</option>
                                <option value="7" <?= (($_GET['mes'] ?? '') === '7') ? 'selected' : '' ?>>Julho</option>
                                <option value="8" <?= (($_GET['mes'] ?? '') === '8') ? 'selected' : '' ?>>Agosto</option>
                                <option value="9" <?= (($_GET['mes'] ?? '') === '9') ? 'selected' : '' ?>>Setembro</option>
                                <option value="10" <?= (($_GET['mes'] ?? '') === '10') ? 'selected' : '' ?>>Outubro</option>
                                <option value="11" <?= (($_GET['mes'] ?? '') === '11') ? 'selected' : '' ?>>Novembro</option>
                                <option value="12" <?= (($_GET['mes'] ?? '') === '12') ? 'selected' : '' ?>>Dezembro</option>
                            </select>

                            <select name="idade_grupo">
                                <option value="">Grupo Etário</option>
                                <option value="crianca" <?= (($_GET['idade_grupo'] ?? '') === 'crianca') ? 'selected' : '' ?>>Criança (0-12)</option>
                                <option value="jovem" <?= (($_GET['idade_grupo'] ?? '') === 'jovem') ? 'selected' : '' ?>>Jovem (13-19)</option>
                                <option value="adulto" <?= (($_GET['idade_grupo'] ?? '') === 'adulto') ? 'selected' : '' ?>>Adulto (20-64)</option>
                                <option value="idoso" <?= (($_GET['idade_grupo'] ?? '') === 'idoso') ? 'selected' : '' ?>>Idoso (65+)</option>
                            </select>

                            <select name="genero">
                                <option value="">Género</option>
                                <option value="M" <?= (($_GET['genero'] ?? '') === 'M') ? 'selected' : '' ?>>M</option>
                                <option value="F" <?= (($_GET['genero'] ?? '') === 'F') ? 'selected' : '' ?>>F</option>
                                <option value="O" <?= (($_GET['genero'] ?? '') === 'O') ? 'selected' : '' ?>>Outro</option>
                            </select>

                            <div class="painel-filtro-acoes" style="grid-column: 1 / -1;">
                                <button class="btn-filtro" type="submit">Pesquisar</button>
                                <a class="btn-filtro btn-filtro-limpar" href="pesquisa_praias.php">Limpar</a>
                                <button class="btn-filtro btn-exportar" type="submit" name="export" value="excel">
                                    <i class="fa-solid fa-download me-2"></i><span class="texto-exportacao">Exportar Excel (XLSX)</span>
                                </button>                                
                                <select class="btn-filtro formato-exportacao" name="formato_exportacao" aria-label="Formato da exportação">
                                    <option value="xlsx" selected>Excel (XLSX)</option>
                                    <option value="csv">CSV</option>
                                </select>
                            </div>
                        </form>

                        <div class="tabela-gestores-wrapper painel-dados-tabela-wrapper">
                            <div class="tabela-scroll">
                                <table class="table mb-0 painel-dados-table painel-praias-table">
                                    <colgroup>
                                        <col class="col-praia">
                                        <col class="col-total">
                                        <col class="col-total">
                                        <col class="col-total">
                                        <col class="col-total">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th>Praia</th>
                                            <th>Curativos</th>
                                            <th>Infantários</th>
                                            <th>Salvamentos</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $totalGeral = 0;
                                        $totalCurativosGeral = 0;
                                        $totalInfantariosGeral = 0;
                                        $totalSalvamentosGeral = 0;
                                        
                                        if (!empty($listaPraias)): 
                                            foreach ($listaPraias as $praia): 
                                                $curativos = $curativosData[$praia] ?? 0;
                                                $infantarios = $infantariosData[$praia] ?? 0;
                                                $salvamentos = $salvamentosData[$praia] ?? 0;
                                                $total = $curativos + $infantarios + $salvamentos;
                                                
                                                $totalCurativosGeral += $curativos;
                                                $totalInfantariosGeral += $infantarios;
                                                $totalSalvamentosGeral += $salvamentos;
                                                $totalGeral += $total;
                                                
                                                // Mostrar apenas se tiver registos
                                                if ($total > 0):
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($praia) ?></td>
                                            <td class="col-total"><strong><?= $curativos ?></strong></td>
                                            <td class="col-total"><strong><?= $infantarios ?></strong></td>
                                            <td class="col-total"><strong><?= $salvamentos ?></strong></td>
                                            <td class="col-total"><strong><?= $total ?></strong></td>
                                        </tr>
                                        <?php 
                                                endif;
                                            endforeach; 
                                        ?>
                                        <tr>
                                            <td>TOTAL</td>
                                            <td class="col-total"><strong><?= $totalCurativosGeral ?></strong></td>
                                            <td class="col-total"><strong><?= $totalInfantariosGeral ?></strong></td>
                                            <td class="col-total"><strong><?= $totalSalvamentosGeral ?></strong></td>
                                            <td class="col-total"><strong><?= $totalGeral ?></strong></td>
                                        </tr>
                                        <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">Sem dados disponíveis</td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="../../js/script.js"></script>
    <script src="../../js/mobile-nav.js?v=20261001-9"></script>
    <script src="../../js/export-format-label.js?v=20261111-1"></script>
</body>
</html>
