<?php
require '../../include/db_connect.php';
include "../../include/session.php";
verificar_tipo_dentro(1);
$nada = $_SESSION['user']['nome'];
$praias = $conn->query ("SELECT PraiaID, Nome from praias WHERE Activa = 1 ORDER BY Nome");
$materiais = $conn->query ("SELECT * from materiais");
$mat = $conn->query ("SELECT * from tb_material");
$dadosFormulario = obter_formulario_antigo('registrar_curativos');
$materiaisSelecionados = json_decode($dadosFormulario['lista_materiais_json'] ?? '[]', true);
$quantidadesMateriais = json_decode($dadosFormulario['lista_quantidades_json'] ?? '[]', true);
$materiaisSelecionados = is_array($materiaisSelecionados) ? $materiaisSelecionados : [];
$quantidadesMateriais = is_array($quantidadesMateriais) ? $quantidadesMateriais : [];

?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registar curativos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../../css/styleutilizadores.css?v=20261029-1">
    <link rel="stylesheet" href="../../../css/stylegestores.css?v=20261029-1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-gestores">
        <div class="container-fluid">
            <div class="identidade-painel">
                <img class="logo-painel" src="../../../imagens/images.jpg" alt="Logo">
                <span class="tipo-utilizador tipo-Gestor">Gestor</span>
            </div>
        </div>
    </nav>

    <div class="layout-gestores">
        <aside class="sidebar-gestores">
            <a class="sidebar-link" href="../main_gestores.php"><i class="fa-solid fa-house me-2"></i><span>Dashboard</span></a>
            <a class="sidebar-link active" href="inserir_curativos.php"><i class="fa-solid fa-kit-medical me-2"></i><span>Curativos</span></a>
            <a class="sidebar-link" href="inserir_infantarios.php"><i class="fa-solid fa-children me-2"></i><span>Infantários</span></a>
            <a class="sidebar-link" href="inserir_salvamentos.php"><i class="fa-solid fa-life-ring me-2"></i><span>Salvamentos</span></a> 
            <a class="sidebar-link" href="../historico.php"><i class="fa-solid fa-clock-rotate-left me-2"></i><span>Histórico</span></a>
            <a class="sidebar-link" href="../painel_dados.php"><i class="fa-solid fa-chart-column me-2"></i><span>Dados</span></a>
            <a class="sidebar-link" href="../../admin/comparar.php"><i class="fa-solid fa-scale-balanced me-2"></i><span>Comparar dados</span></a>
        <a class="sidebar-link" href="../perfil.php"><i class="fa-solid fa-user me-2"></i><span>Perfil</span></a>
        <a class="sidebar-link sidebar-logout" href="../../include/logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span></a>
        </aside>

        <main class="conteudo-gestores">
            <div id= "reg1" >
            <form method="POST" action="guarda.php" data-submit-feedback>
                <input type="hidden" name="acao" value="registrar_curativos">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <p class="titulo-registo">Registar curativos</p>
                <div id="curativos_selecionados" class="formulario-registo">                    
                    <div class="campo-registo">
                        <label for="praia-curativo">Praia</label>
                        <select name="praia" id="praia-curativo" required>
                            <option value="" disabled<?= ($dadosFormulario['praia'] ?? '') === '' ? ' selected' : '' ?>>Selecione uma praia</option>
                            <?php while($row = $praias->fetch_assoc()) { ?>
                                <option value="<?= (int)$row["PraiaID"] ?>"<?= opcao_formulario_selecionada($dadosFormulario, 'praia', $row["PraiaID"]) ?>><?= htmlspecialchars($row["Nome"]) ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="campo-registo">
                        <label for="genero-curativo">Género</label>
                        <select name = genero id="genero-curativo" required>
                            <option value="M"<?= opcao_formulario_selecionada($dadosFormulario, 'genero', 'M') ?>>M</option>
                            <option value="F"<?= opcao_formulario_selecionada($dadosFormulario, 'genero', 'F') ?>>F</option>
                            <option value="O"<?= opcao_formulario_selecionada($dadosFormulario, 'genero', 'O') ?>>Outro</option>
                        </select>
                    </div>

                    <div class="campo-registo">
                        <label for="idade-curativo">Idade</label>
                        <input name = idade id="idade-curativo" type="number" min="1" max="123" value="<?= valor_formulario($dadosFormulario, 'idade') ?>" required>
                    </div>

                    <div class="campo-registo">
                        <label for="hora-curativo">Hora</label>
                        <input name = hora id="hora-curativo" type="time" value="<?= valor_formulario($dadosFormulario, 'hora') ?>" required>
                    </div>

                    <div class="campo-registo campo-completo">
                        <label for="resumo-curativo">Resumo do incidente</label>
                        <textarea name="resumo" id="resumo-curativo" rows="1" maxlength="225" data-auto-resize required><?= valor_formulario($dadosFormulario, 'resumo') ?></textarea>
                    </div>

                    <input type="hidden" name="lista_materiais_json" id="lista_materiais_json" value="<?= valor_formulario($dadosFormulario, 'lista_materiais_json') ?: '[]' ?>">
                    <input type="hidden" name="lista_quantidades_json" id="lista_quantidades_json" value="<?= valor_formulario($dadosFormulario, 'lista_quantidades_json') ?: '[]' ?>">

                    <div class="admin-card admin-card-materiais">
                        <div class="admin-card-header-simples">
                            <p style="display: block; margin-bottom: 15px; font-weight: 600; color: #22577a;">Material utilizado</p>
                        </div>
                        
                        <details class="comparacao-materiais-menu">
                            <summary class="comparacao-materiais-resumo material-curativo-resumo">Selecionar materiais</summary>
                            <div class="comparacao-materiais-painel materiais-combobox-painel">
                                <input type="search" class="comparacao-materiais-pesquisa" placeholder="Procurar material..." aria-label="Procurar material">
                                <div class="materiais-lista-grid">
                            <?php 
                            $materiais->data_seek(0);
                            while($row = $materiais->fetch_assoc()) { 
                                $mat_id = preg_replace('/[^a-z0-9]/i', '_', $row["Nome"]);
                                $materialIndex = array_search($row["Nome"], $materiaisSelecionados, true);
                                $quantidadeMaterial = $materialIndex === false ? 1 : min(1000, max(1, (int)($quantidadesMateriais[$materialIndex] ?? 1)));
                            ?>
                            <div class="material-item-box comparacao-material-opcao">
                                <div class="material-checkbox-wrapper">
                                    <input type="checkbox" id="mat_<?= $mat_id ?>" class="material-checkbox" data-material="<?= htmlspecialchars($row["Nome"]) ?>" onchange="toggleQuantidade(this)"<?= $materialIndex !== false ? ' checked' : '' ?>>
                                    <label for="mat_<?= $mat_id ?>"><?= htmlspecialchars($row["Nome"]) ?></label>
                                </div>
                                
                                <div class="quantidade-box-material" id="qty_<?= $mat_id ?>">
                                    <button type="button" class="btn-qty" onclick="decrementarMat('<?= $mat_id ?>')">-</button>
                                    <input type="number" class="input-qty-material" id="input_<?= $mat_id ?>" value="<?= $quantidadeMaterial ?>" min="1" max="1000" readonly>
                                    <button type="button" class="btn-qty" onclick="incrementarMat('<?= $mat_id ?>')">+</button>
                                </div>
                            </div>
                            <?php } ?>
                                </div>
                            </div>
                        </details>

                        <div class="admin-table-wrap" style="margin-top: 5px;">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Material</th>
                                        <th class="material-quantidade-cell">Quantidade</th>
                                        <th class="material-remover-cell"></th>
                                    </tr>
                                </thead>
                                <tbody id="lista_materiais_corpo">
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <input type="hidden" name="total_contador" id="total_contador" value="0">            
                    <button class="btn-registo" type="submit">Guardar</button>
                    <?php $flash = obter_flash(); if ($flash): ?>
                        <div class="alerta-<?= htmlspecialchars(classe_flash($flash['tipo']), ENT_QUOTES, 'UTF-8') ?>" role="<?= $flash['tipo'] === 'success' ? 'status' : 'alert' ?>" aria-live="<?= $flash['tipo'] === 'success' ? 'polite' : 'assertive' ?>"><?= htmlspecialchars($flash['mensagem'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>
            </form>
            </div>
        </main>
    </div>

<script src="../../../js/script.js?v=20261203-2"></script>
<script src="../../../js/mobile-nav.js?v=20261001-9"></script>
<script src="../../../js/validacao-formulario.js?v=20261029-1"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>

<style>
    .materiais-lista-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }

    .material-item-box {
        padding: 8px 10px;
        background-color: white;
        border: 1px solid #ddd;
        border-radius: 6px;
        display: flex;
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
        gap: 6px;
        box-sizing: border-box;
        min-width: 0;
    }

    .material-checkbox-wrapper {
        display: flex;
        align-items: center;
        gap: 6px;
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
        width: 40px;
        height: 40px;
        flex: 0 0 40px;
        border: 1px solid #ddd;
        background-color: #22577a;
        color: white;
        cursor: pointer;
        border-radius: 4px;
        font-weight: bold;
        transition: background-color 0.3s ease;
        padding: 0;
        font-size: 14px;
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

<script>
    function toggleQuantidade(checkbox) {
        const mat_id = checkbox.id.replace('mat_', '');
        const qtyBox = document.getElementById('qty_' + mat_id);
        
        if (checkbox.checked) {
            qtyBox.classList.add('ativa');
        } else {
            qtyBox.classList.remove('ativa');
        }
        
        atualizarTabelaMateriais();
    }

    function incrementarMat(mat_id) {
        const input = document.getElementById('input_' + mat_id);
        const novoValor = parseInt(input.value) + 1;
        if (novoValor <= 1000) {
            input.value = novoValor;
        }
        atualizarTabelaMateriais();
    }

    function decrementarMat(mat_id) {
        const input = document.getElementById('input_' + mat_id);
        if (parseInt(input.value) > 1) {
            input.value = parseInt(input.value) - 1;
        } else {
            removerMaterial(mat_id);
            return;
        }
        atualizarTabelaMateriais();
    }

    function atualizarTabelaMateriais() {
        const checkboxes = document.querySelectorAll('.material-checkbox:checked');
        const tbody = document.querySelector('#lista_materiais_corpo');
        const listaMateriais = [];
        const listaQuantidades = [];

        tbody.innerHTML = '';

        checkboxes.forEach(checkbox => {
            const mat_id = checkbox.id.replace('mat_', '');
            const materialNome = checkbox.dataset.material;
            const quantidade = document.getElementById('input_' + mat_id).value;

            listaMateriais.push(materialNome);
            listaQuantidades.push(quantidade);

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${materialNome}</td>
                <td class="material-quantidade-cell">${quantidade}</td>
                <td class="material-remover-cell">
                    <button type="button" class="btn-remover" onclick="removerMaterial('${mat_id}')">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        document.getElementById('lista_materiais_json').value = JSON.stringify(listaMateriais);
        document.getElementById('lista_quantidades_json').value = JSON.stringify(listaQuantidades);

        if (listaMateriais.length === 0) {
            const tr = document.createElement('tr');
            tr.innerHTML = '<td colspan="3" style="text-align: center; color: #999;">Nenhum material selecionado</td>';
            tbody.appendChild(tr);
        }
    }

    function removerMaterial(mat_id) {
        const checkbox = document.getElementById('mat_' + mat_id);
        checkbox.checked = false;
        checkbox.dispatchEvent(new Event('change'));
    }

    const style = document.createElement('style');
    style.textContent = `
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
    `;
    document.head.appendChild(style);
</script>
</body>
</html>