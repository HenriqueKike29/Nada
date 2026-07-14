<?php
require '../include/db_connect.php';
include "../include/session.php";
verificar_tipo(2);
$nada = $_SESSION['user']['nome'];
$gestor = $_SESSION['user']['nome'];
$praias = $conn->query ("SELECT * from praias");
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilizadores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../css/styleutilizadores.css">
</head>
<body>
    <nav class="navbar navbar-utilizadores">
        <div class="container-fluid">
            <span class="navbar-brand mb-0">Gestor: <?= $gestor ?></span>
            <a class="btn btn-navbar" href="../include/logout.php">Sair</a>
        </div>
    </nav>

    <div class="layout-utilizadores">
        <aside class="sidebar-utilizadores">
            <a class="sidebar-link active" href="inserir.php">Main</a>
            <a class="sidebar-link" href="main_gestores.php">Dashboard</a>
            <a class="sidebar-link" href="gestao_utilizadores.php">Gestao de utilizadores</a>
            <a class="sidebar-link" href="historico.php">Historico</a>
            <a class="sidebar-link" href="estatisticas.php">Ficheiros</a>
        </aside>

        <main class="conteudo-utilizadores">
            <div id= "reg1" >
            <form method="POST" action="guarda.php">
                <input type="hidden" name="acao" value="registrar_curativos">
                <p class="titulo-registo">Registrar curativos</p>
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
                        <input name = idade id="idade-curativo" type="number" min="0" max="123" required>
                    </div>

                    <div class="campo-registo campo-completo">
                        <label for="resumo-curativo">Resumo do incidente</label>
                        <input name = resumo id="resumo-curativo" type="text" required>
                    </div>

                    <div class="campo-registo campo-completo">
                        <label for="material-curativo">Material utilizado</label>
                        <input name = material id="material-curativo" type="text" required>
                    </div>

                    <button class="btn-registo" type="submit">Guardar</button>
                </div>
            </form>
            </div>
            <div id= "reg2" >
            <?php $praias = $conn->query ("SELECT * from praias"); ?>
            <form method="POST" action="guarda.php">
                <input type="hidden" name="acao" value="registrar_infantarios">
                <p class="titulo-registo">Registrar infantarios</p>
                <div id="infantarios_selecionados" class="formulario-registo">
                    <div class="campo-registo">
                        <label for="genero-curativo">Praia</label>
                        <select name = praia id="genero-curativo" required>
                            <?php while($row = $praias->fetch_assoc()) { ?>
                                <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                            <?php } ?>
                        </select>
                    </div>                    
                    <div class="campo-registo">
                        <label for="nome-infantario">Nome</label>
                        <input name = nome id="nome-infantario" type="text" required>
                    </div>

                    <div class="campo-registo">
                        <label for="criancas-infantario">N de criancas</label>
                        <input name = criancas id="criancas-infantario" type="number" min="0" required>
                    </div>

                    <div class="campo-registo">
                        <label for="educadores-infantario">N de Educadores</label>
                        <input name = educadores id="educadores-infantario" type="number" min="0" required>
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
                        <div class="periodo-grupo">
                            <input name="periodo_inicio" type="time" required><br>
                            <span class="periodo-separador">até</span>
                            <input name="periodo_fim" type="time" required>
                        </div>
                    </div>

                    <button class="btn-registo" type="submit">Guardar</button>
                </div>
            </form>
            </div>
            <div id= "reg3" >
            <?php $praias = $conn->query ("SELECT * from praias"); ?>
            <form method="POST" action="guarda.php">
                <input type="hidden" name="acao" value="registrar_salvamentos">
                <p class="titulo-registo">Registrar salvamentos</p>
                <div id="salvamentos_selecionados" class="formulario-registo">
                    <div class="campo-registo">
                        <label for="genero-curativo">Praia</label>
                        <select name = praia id="genero-curativo" required>
                            <?php while($row = $praias->fetch_assoc()) { ?>
                                <option value="<?= htmlspecialchars($row["Nome"]) ?>"><?= htmlspecialchars($row["Nome"]) ?></option>
                            <?php } ?>
                        </select>
                    </div>                    
                    <div class="campo-registo">
                        <label for="genero-salvamento">Genero</label>
                        <select name = genero id="genero-salvamento" required>
                            <option value="M">M</option>
                            <option value="F">F</option>
                        </select>
                    </div>

                    <div class="campo-registo">
                        <label for="idade-salvamento">Idade</label>
                        <input name = idade id="idade-salvamento" type="number" min="0" max="123" required>
                    </div>

                    <div class="campo-registo">
                        <label for="hora-salvamento">Hora</label>
                        <input name = hora id="hora-salvamento" type="time" required>
                    </div>

                    <div class="campo-registo campo-completo">
                        <label for="descricao-salvamento">Breve descricao da ocorrencia</label>
                        <input name = descricao id="descricao-salvamento" type="text" required>
                    </div>

                    <button class="btn-registo" type="submit">Guardar</button>
                </div>
            </form>
            </div>
        </main>
    </div>
<script src="../../js/script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
