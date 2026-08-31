<?php
include "../include/session.php";
verificar_tipo(2);
$gestor = $_SESSION['user']['nome'];
require '../include/db_connect.php';

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Location: export_praias.php?' . http_build_query($_GET));
    exit;
}

$praiasResult = $conn->query("SELECT Nome FROM Praias ORDER BY Nome");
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

function limparFiltro($valor) {
    $valor = trim((string)$valor);
    return $valor === '' ? null : $valor;
}

function idadeIntervaloFromGrupo($grupo) {
    switch ($grupo) {
        case 'crianca':
            return [0, 12];
        case 'jovem':
            return [13, 24];
        case 'adulto':
            return [25, 64];
        case 'idoso':
            return [65, 123];
        default:
            return [null, null];
    }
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

// Preparar filtros
$curativoParams = [];
$curativoTypes = '';
$infantarioParams = [];
$infantarioTypes = '';
$salvamentoParams = [];
$salvamentoTypes = '';

$curativoWhere = [];
$infantarioWhere = [];
$salvamentoWhere = [];

// Filtro Ano
if ($ano = limparFiltro($_GET['ano'] ?? null)) {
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

// Filtro Mês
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

// Filtro Grupo Etário (apenas para curativos e salvamentos)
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

// Executar consultas para cada tipo
$whereCurativos = $curativoWhere ? "WHERE " . implode(" AND ", $curativoWhere) : "";
$curativos = executarConsulta(
    $conn,
    "SELECT Praia, COUNT(*) as total FROM tb_curativos {$whereCurativos} GROUP BY Praia",
    $curativoParams,
    $curativoTypes
);

$whereInfantarios = $infantarioWhere ? "WHERE " . implode(" AND ", $infantarioWhere) : "";
$infantarios = executarConsulta(
    $conn,
    "SELECT Praia, COUNT(*) as total FROM tb_infantarios {$whereInfantarios} GROUP BY Praia",
    $infantarioParams,
    $infantarioTypes
);

$whereSalvamentos = $salvamentoWhere ? "WHERE " . implode(" AND ", $salvamentoWhere) : "";
$salvamentos = executarConsulta(
    $conn,
    "SELECT Praia, COUNT(*) as total FROM tb_salvamentos {$whereSalvamentos} GROUP BY Praia",
    $salvamentoParams,
    $salvamentoTypes
);

// Organizar dados em arrays associativos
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
    <link rel="stylesheet" href="../../css/stylegestores.css">
</head>
<body>
    <nav class="navbar navbar-gestores">
        <div class="container-fluid">
            <span class="navbar-brand mb-0">Gestor</span>
            <a class="btn btn-navbar" href="../include/logout.php">Sair</a>
        </div>
    </nav>
    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link" href="main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Main</span></a>
            <a class="sidebar-link" href="Insercao/inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="Insercao/inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantarios</span></a>
            <a class="sidebar-link" href="Insercao/inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a>
            <a class="sidebar-link" href="historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Historico</span></a>
            <a class="sidebar-link" href="gestao_utilizadores.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
            <a class="sidebar-link active" href="painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Painel de Dados</span></a>
        </aside>
        <main class="conteudo-gestores painel-dados-page">
            <div class="painel-dados-content">
                <p class="texto-gestores">Pesquisa por Praias</p>
                <div class="painel-dados-grid">
                    <a class="painel-link-card" href="pesquisa_curativos.php">
                        <i class="fa-solid fa-kit-medical painel-link-icone"></i>
                        <span>Curativos</span>
                    </a>
                    <a class="painel-link-card" href="pesquisa_infantarios.php">
                        <i class="fa-solid fa-children painel-link-icone"></i>
                        <span>Infantarios</span>
                    </a>
                    <a class="painel-link-card" href="pesquisa_salvamentos.php">
                        <i class="fa-solid fa-life-ring painel-link-icone"></i>
                        <span>Salvamentos</span>
                    </a>
                    <a class="painel-link-card active" href="pesquisa_praias.php">
                        <i class="fa-solid fa-umbrella-beach painel-link-icone"></i>
                        <span>Praias</span>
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
                                    <option value="<?= $anoOpcao ?>" <?= (string)($_GET['ano'] ?? '') === (string)$anoOpcao ? 'selected' : '' ?>><?= $anoOpcao ?></option>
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
                                <option value="jovem" <?= (($_GET['idade_grupo'] ?? '') === 'jovem') ? 'selected' : '' ?>>Jovem (13-24)</option>
                                <option value="adulto" <?= (($_GET['idade_grupo'] ?? '') === 'adulto') ? 'selected' : '' ?>>Adulto (25-64)</option>
                                <option value="idoso" <?= (($_GET['idade_grupo'] ?? '') === 'idoso') ? 'selected' : '' ?>>Idoso (65+)</option>
                            </select>

                            <div class="painel-filtro-acoes" style="grid-column: 1 / -1;">
                                <button class="btn-filtro" type="submit">Pesquisar</button>
                                <a class="btn-filtro btn-filtro-limpar" href="pesquisa_praias.php">Limpar</a>
                                <button class="btn-filtro" type="submit" name="export" value="excel" style="background-color: #28a745;">
                                    <i class="fa-solid fa-download me-2"></i>Exportar Excel
                                </button>                                
                            </div>
                        </form>

                        <div class="tabela-gestores-wrapper painel-dados-tabela-wrapper">
                            <div class="tabela-scroll">
                                <table class="table mb-0 painel-dados-table">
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
                                            <td style="text-align: center;"><strong><?= $curativos ?></strong></td>
                                            <td style="text-align: center;"><strong><?= $infantarios ?></strong></td>
                                            <td style="text-align: center;"><strong><?= $salvamentos ?></strong></td>
                                            <td style="text-align: center;"><strong><?= $total ?></strong></td>
                                        </tr>
                                        <?php 
                                                endif;
                                            endforeach; 
                                        ?>
                                        <tr>
                                            <td>TOTAL</td>
                                            <td style="text-align: center;"><strong><?= $totalCurativosGeral ?></strong></td>
                                            <td style="text-align: center;"><strong><?= $totalInfantariosGeral ?></strong></td>
                                            <td style="text-align: center;"><strong><?= $totalSalvamentosGeral ?></strong></td>
                                            <td style="text-align: center;"><strong><?= $totalGeral ?></strong></td>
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
</body>
</html>