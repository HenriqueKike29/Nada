<?php
require '../../include/db_connect.php';
include "../../include/session.php";
verificar_tipo(2);
$nada = $_SESSION['user']['nome'];
$praias = $conn->query ("SELECT * from praias");
$materiais = $conn->query ("SELECT * from materiais");
$mat = $conn->query ("SELECT * from tb_material");

?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilizadores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../../css/styleutilizadores.css">
</head>
<body>
    <nav class="navbar navbar-utilizadores">
        <div class="container-fluid">
            <span class="navbar-brand mb-0">Gestor</span>
            <a class="btn btn-navbar" href="../../include/logout.php">Sair</a>
        </div>
    </nav>

    <div class="layout-utilizadores">
        <aside class="sidebar-utilizadores">
            <a class="sidebar-link" href="../main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Main</span></a>
            <a class="sidebar-link active" href="inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantarios</span></a>
            <a class="sidebar-link" href="inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a> 
            <a class="sidebar-link" href="../historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Historico</span></a>
            <a class="sidebar-link" href="../gestao_utilizadores.php"><i class="fa-solid fa-users me-2"></i><span>Utilizadores</span></a>
            <a class="sidebar-link" href="../painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Painel de Dados</span></a>
        </aside>

        <main class="conteudo-utilizadores">
            <div id= "reg1" >
            <form method="POST" action="guarda.php">
                <input type="hidden" name="acao" value="registrar_curativos">
                <p class="titulo-registo">Registar curativos</p>
                <div id="curativos_selecionados" class="formulario-registo">                    
                    <div class="campo-registo">
                        <label for="genero-curativo">Praia</label>
                        <select name = praia id="genero-curativo" required>
                            <?php while($row = $praias->fetch_assoc()) { ?>
                                <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="campo-registo">
                        <label for="genero-curativo">Genero</label>
                        <select name = genero id="genero-curativo" required>
                            <option value="M">M</option>
                            <option value="F">F</option>
                        </select>
                    </div>

                    <div class="campo-registo">
                        <label for="idade-curativo">Idade</label>
                        <input name = idade id="idade-curativo" type="number" min="1" max="123" required>
                    </div>

                    <div class="campo-registo">
                        <label for="hora-salvamento">Hora</label>
                        <input name = hora id="hora-curativo" type="time" required>
                    </div>

                    <div class="campo-registo campo-completo">
                        <label for="resumo-curativo">Resumo do incidente</label>
                        <input name = resumo id="resumo-curativo" type="text" required>
                    </div>

                    <input type="hidden" name="lista_materiais_json" id="lista_materiais_json" value="[]">
                    <input type="hidden" name="lista_quantidades_json" id="lista_quantidades_json" value="[]">

                    <div class="admin-card">
                        <div class="admin-card-header">
                                <div class="campo-registo">
                                <label for="material-curativo">Material utilizado</label>
                                    <select name = material id="material-curativo" required>
                                        <?php while($row = $materiais->fetch_assoc()) { ?>
                                        <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                            <input name="quantidade" type="number" id="material_quantidade" placeholder="quantidade" step ="1" min=1>
                            <button type="button" class="btn-admin-add" onclick="listas()">Adicionar</button>
                        </div>

                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <tbody id="lista_materiais_corpo">
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <input type="hidden" name="total_contador" id="total_contador" value="0">            
                    <button class="btn-registo" type="submit">Guardar</button>
                    <?php if (isset($_SESSION['mensagem'])) { ?>
                        <div class="alerta-sucesso"><?= $_SESSION['mensagem'] ?></div>
                        <?php unset($_SESSION['mensagem']); ?>
                    <?php } ?>                    
                </div>
            </form>
            </div>
        </main>
    </div>
<script src="../../../js/script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
