<?php
include "../include/session.php";
verificar_tipo(1);
$gestor = $_SESSION['user']['nome'];
require '../include/db_connect.php';
require '../include/ligacao_users.php';
require_once '../include/utilizadores_externos.php';
$utilizadores = array_values(array_filter(
    carregarUtilizadoresExternos($bd_users),
    static fn(array $utilizador): bool => $utilizador['ativo']
        && !$utilizador['eliminado']
        && in_array(2, $utilizador['role_ids'], true)
));
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de utilizadores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/stylegestores.css?v=20261001-12">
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
            <a class="sidebar-link" href="painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
            <a class="sidebar-link" href="../admin/comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="sidebar-link" href="perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="sidebar-link sidebar-logout" href="../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-gestores">
            <p class="texto-gestores">Gestão de utilizadores</p>

            <div class="tabela-gestores-wrapper">
                <h2 class="tabela-gestores-titulo">Lista de utilizadores</h2>
                <div class="tabela-gestores-scroll">
                <table class="table table-striped table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($utilizadores) { ?>
                            <?php foreach ($utilizadores as $row) { ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php
                                    $utilizadorID = (int)$row['id'];
                                    $totalCurativos = (int)$conn->query("SELECT COUNT(*) as total FROM tb_curativos where UtilizadorID = $utilizadorID")->fetch_assoc()['total'];
                                    $totalInfantarios = (int)$conn->query("SELECT COUNT(*) as total FROM tb_infantarios where UtilizadorID = $utilizadorID")->fetch_assoc()['total'];
                                    $totalSalvamentos = (int)$conn->query("SELECT COUNT(*) as total FROM tb_salvamentos where UtilizadorID = $utilizadorID")->fetch_assoc()['total'];
                                    $totalEventos = $totalCurativos + $totalInfantarios + $totalSalvamentos;                                        
                                    ?>
                                    <td class="acoes-gestores">
                                        <button type="button" class="btn btn-sm btn-detalhes" onclick="ver_index('<?= htmlspecialchars((string)$row['id'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($row['nome'], ENT_QUOTES, 'UTF-8') ?>','<?= htmlspecialchars((string)$totalCurativos, ENT_QUOTES, 'UTF-8') ?>','<?= htmlspecialchars((string)$totalInfantarios, ENT_QUOTES, 'UTF-8') ?>','<?= htmlspecialchars((string)$totalSalvamentos, ENT_QUOTES, 'UTF-8') ?>','<?= htmlspecialchars((string)$totalEventos, ENT_QUOTES, 'UTF-8') ?>')">Detalhes</button>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="2">Não existem utilizadores externos para mostrar.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
                </div>
            </div>
            
            <div id="caixa_info">
                <div class="caixa-header">
                    <h3 class="caixa-titulo">Detalhes do Utilizador</h3>
                    <button type="button" class="btn-fechar-caixa" onclick="fecharcaixa()">&times;</button>
                </div>
                
                <div class="caixa-corpo">
                    <div class="info-item">
                        <span class="info-label">Total Curativos:</span>
                        <span class="info-valor" id="ut_cur">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Total Infantários:</span>
                        <span class="info-valor" id="ut_inf">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Total Salvamentos:</span>
                        <span class="info-valor" id="ut_sal">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Total Geral de Eventos:</span>
                        <span class="info-valor" id="ut_tot">-</span>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="../../js/script.js"></script>
<script src="../../js/mobile-nav.js?v=20261001-9"></script>
</body>
</html>
