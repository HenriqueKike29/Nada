<?php
include "../include/session.php";
verificar_tipo(2);
$gestor = $_SESSION['user']['nome'];
require '../include/db_connect.php';
$ut = $conn->query("SELECT UtilizadorID, Nome FROM gestores_utilizadores WHERE Cargo = 1");
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestao de utilizadores</title>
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
            <a class="sidebar-link active" href="gestao_utilizadores.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
            <a class="sidebar-link" href="painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Painel de Dados</span></a>
        </aside>

        <main class="conteudo-gestores">
            <p class="texto-gestores">Gestao de utilizadores</p>

            <div class="tabela-gestores-wrapper">
                <h2 class="tabela-gestores-titulo">Lista de utilizadores</h2>
                <table class="table table-striped table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($ut && $ut->num_rows > 0) { ?>
                            <?php while ($row = $ut->fetch_assoc()) { ?>
                                <tr>
                                    <td><?= $row["UtilizadorID"] ?></td>
                                    <td><?= htmlspecialchars($row["Nome"]) ?></td>
                                    <?php
                                    $utilizadorID = (int)$row['UtilizadorID'];
                                    $totalCurativos = (int)$conn->query("SELECT COUNT(*) as total FROM tb_curativos where UtilizadorID = $utilizadorID")->fetch_assoc()['total'];
                                    $totalInfantarios = (int)$conn->query("SELECT COUNT(*) as total FROM tb_infantarios where UtilizadorID = $utilizadorID")->fetch_assoc()['total'];
                                    $totalSalvamentos = (int)$conn->query("SELECT COUNT(*) as total FROM tb_salvamentos where UtilizadorID = $utilizadorID")->fetch_assoc()['total'];
                                    $totalEventos = $totalCurativos + $totalInfantarios + $totalSalvamentos;                                        
                                    ?>
                                    <td class="acoes-gestores">
                                        <button type="button" class="btn btn-sm btn-eliminar " onclick="ver_index('<?= htmlspecialchars($row['UtilizadorID'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['Nome'], ENT_QUOTES) ?>','<?= htmlspecialchars($totalCurativos, ENT_QUOTES) ?>','<?= htmlspecialchars($totalInfantarios, ENT_QUOTES) ?>','<?= htmlspecialchars($totalSalvamentos, ENT_QUOTES) ?>','<?= htmlspecialchars($totalEventos, ENT_QUOTES) ?>')">Detalhes</button>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="3">Não existem utilizadores para mostrar.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            
            <div id="caixa_info">
                <div class="caixa-header">
                    <h3 class="caixa-titulo">Detalhes do Utilizador</h3>
                    <button type="button" class="btn-fechar-caixa" onclick="fecharcaixa()">&times;</button>
                </div>
                
                <div class="caixa-corpo">
                    <div class="info-item">
                        <span class="info-label">ID do Utilizador:</span>
                        <span class="info-valor" id="ut_id">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Nome:</span>
                        <span class="info-valor" id="ut_nome">-</span>
                    </div>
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
</body>
</html>
