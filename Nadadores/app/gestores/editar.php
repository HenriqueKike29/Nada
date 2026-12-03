<?php
require '../include/db_connect.php';
require '../include/session.php';
require_once __DIR__ . '/../include/testemunhas_salvamentos.php';
verificar_tipo(1);
$utilizadorID = $_SESSION['user']['id'];

function redirecionarEdicaoHistorico($tipo, $mensagem) {
    definir_flash($tipo, $mensagem);
    header("Location: historico.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $acao = $_POST['acao'] ?? '';
    $praiaId = (int)($_POST['praia'] ?? 0);

    if ($acao == "alterar_curativo") {
        $genero = validar_genero($_POST['genero'] ?? '');
        $hora = $_POST['hora'] ?? '';
        $idade = $_POST['idade'] ?? '';
        $resumo = $_POST['resumo'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        if ($genero === '' || !texto_dentro_limite($resumo, 225)) {
            redirecionarEdicaoHistorico('error', $genero === '' ? 'Selecione um género válido.' : 'O resumo do incidente deve ter no máximo 225 caracteres.');
        }

        $materiais = json_decode($_POST['lista_materiais_json'] ?? '[]', true);
        $quantidades = json_decode($_POST['lista_quantidades_json'] ?? '[]', true);
        if (!is_array($materiais)) {
            $materiais = [];
        }
        if (!is_array($quantidades)) {
            $quantidades = [];
        }
        $materiaisValidos = [];
        foreach ($materiais as $i => $nomeMaterial) {
            if (!is_scalar($nomeMaterial)) {
                continue;
            }
            $material = trim((string)$nomeMaterial);
            $quantidade = isset($quantidades[$i]) && is_scalar($quantidades[$i]) ? (int)$quantidades[$i] : 0;
            if ($material !== '' && $quantidade > 0) {
                $materiaisValidos[] = ['material' => $material, 'quantidade' => $quantidade];
            }
        }
        if (!$materiaisValidos) {
            redirecionarEdicaoHistorico('error', 'Selecione pelo menos um material para o curativo.');
        }

        if (!$conn->begin_transaction()) {
            redirecionarEdicaoHistorico('error', 'Não foi possível iniciar a alteração do curativo.');
        }

        $stmt = $conn->prepare(
            "UPDATE tb_curativos
            SET PraiaID = ?, Genero = ?, Idade = ?, Resumo_incidente = ?, Hora = ?
            WHERE tb_curativosID = ?"
        );
        if (!$stmt) {
            $conn->rollback();
            redirecionarEdicaoHistorico('error', 'Não foi possível preparar a alteração do curativo.');
        }
        $stmt->bind_param("isissi", $praiaId, $genero, $idade, $resumo, $hora, $id);
        if (!$stmt->execute()) {
            $stmt->close();
            $conn->rollback();
            redirecionarEdicaoHistorico('error', 'Não foi possível guardar as alterações do curativo.');
        }
        $stmt->close();

        $stmtDel = $conn->prepare("DELETE FROM tb_material WHERE tb_curativosID = ?");
        if (!$stmtDel) {
            $conn->rollback();
            redirecionarEdicaoHistorico('error', 'Não foi possível atualizar os materiais do curativo.');
        }
        $stmtDel->bind_param("i", $id);
        if (!$stmtDel->execute()) {
            $stmtDel->close();
            $conn->rollback();
            redirecionarEdicaoHistorico('error', 'Não foi possível atualizar os materiais do curativo.');
        }
        $stmtDel->close();

        $stmtMaterial = $conn->prepare(
            "INSERT INTO tb_material (Quantidade, UtilizadorID, tb_curativosID, material)
             VALUES (?, ?, ?, ?)"
        );
        if (!$stmtMaterial) {
            $conn->rollback();
            redirecionarEdicaoHistorico('error', 'Não foi possível preparar os materiais do curativo.');
        }
        foreach ($materiaisValidos as $itemMaterial) {
            $material = $itemMaterial['material'];
            $quantidade = $itemMaterial['quantidade'];
            $stmtMaterial->bind_param("iiis", $quantidade, $utilizadorID, $id, $material);
            if (!$stmtMaterial->execute()) {
                $stmtMaterial->close();
                $conn->rollback();
                redirecionarEdicaoHistorico('error', 'Não foi possível guardar os materiais do curativo.');
            }
        }
        $stmtMaterial->close();

        if (!$conn->commit()) {
            $conn->rollback();
            redirecionarEdicaoHistorico('error', 'Não foi possível concluir as alterações do curativo.');
        }
        redirecionarEdicaoHistorico('success', 'Curativo atualizado com sucesso.');
    }

    if ($acao == "alterar_infantario") {
        $nome = $_POST['nome'] ?? '';
        $criancas = $_POST['criancas'] ?? '';
        $educadores = $_POST['educadores'] ?? '';
        $frequencia = $_POST['frequencia'] ?? '';
        $periodo = $_POST['periodo'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare(
            "UPDATE tb_infantarios
            SET PraiaID = ?, Nome = ?, Numero_kids = ?, Numero_educadores = ?, Frequência = ?, Periodo = ?
            WHERE InfatarioID = ?"
        );
        if (!$stmt) {
            redirecionarEdicaoHistorico('error', 'Não foi possível preparar a alteração do infantário.');
        }
        $stmt->bind_param("isiissi", $praiaId, $nome, $criancas, $educadores, $frequencia, $periodo, $id);
        if (!$stmt->execute()) {
            $stmt->close();
            redirecionarEdicaoHistorico('error', 'Não foi possível guardar as alterações do infantário.');
        }
        $stmt->close();
        redirecionarEdicaoHistorico('success', 'Infantário atualizado com sucesso.');
    }

    if ($acao == "alterar_salvamento") {
        $genero = validar_genero($_POST['genero'] ?? '');
        $idade = $_POST['idade'] ?? '';
        $hora = $_POST['hora'] ?? '';
        $descricao = limpar_texto($_POST['descricao'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        $atualizarTestemunhas = ($_POST['testemunhas_enviadas'] ?? '') === '1';
        $erroTestemunhas = null;
        $testemunhas = $atualizarTestemunhas ? lerTestemunhasSalvamento($_POST, $erroTestemunhas) : [];
        if ($testemunhas === null || $genero === '' || $id <= 0 || !texto_tem_minimo($descricao, 5) || !texto_dentro_limite($descricao, 225)) {
            redirecionarEdicaoHistorico('error', $erroTestemunhas ?? ($genero === '' ? 'Selecione um género válido.' : 'Dados inválidos para alterar o salvamento. A descrição deve ter entre 5 e 225 caracteres.'));
        }
        if (!$conn->begin_transaction()) {
            redirecionarEdicaoHistorico('error', 'Não foi possível iniciar a alteração do salvamento.');
        }
        $stmt = $conn->prepare(
            "UPDATE tb_salvamentos
            SET PraiaID = ?, Genero = ?, Idade = ?, Hora = ?, Breve_descricao = ?
            WHERE SalvamentoID = ?"
        );
        if (!$stmt) {
            $conn->rollback();
            redirecionarEdicaoHistorico('error', 'Não foi possível preparar a alteração do salvamento.');
        }
        $stmt->bind_param("isissi", $praiaId, $genero, $idade, $hora, $descricao, $id);
        if (!$stmt->execute()) {
            $stmt->close();
            $conn->rollback();
            redirecionarEdicaoHistorico('error', 'Não foi possível guardar as alterações do salvamento.');
        }
        $stmt->close();
        if ($atualizarTestemunhas) {
            $stmtTestemunhas = $conn->prepare('DELETE FROM tb_salvamento_testemunhas WHERE SalvamentoID = ?');
            if (!$stmtTestemunhas) {
                $conn->rollback();
                redirecionarEdicaoHistorico('error', 'Não foi possível preparar a atualização das testemunhas.');
            }
            $stmtTestemunhas->bind_param('i', $id);
            if (!$stmtTestemunhas->execute()) {
                $stmtTestemunhas->close();
                $conn->rollback();
                redirecionarEdicaoHistorico('error', 'Não foi possível atualizar as testemunhas.');
            }
            $stmtTestemunhas->close();
            if (!guardarTestemunhasSalvamento($conn, $id, $testemunhas)) {
                $conn->rollback();
                redirecionarEdicaoHistorico('error', 'Não foi possível guardar as testemunhas do salvamento.');
            }
        }
        if (!$conn->commit()) {
            $conn->rollback();
            redirecionarEdicaoHistorico('error', 'Não foi possível concluir as alterações do salvamento.');
        }
        redirecionarEdicaoHistorico('success', 'Salvamento atualizado com sucesso.');
    }
}
?>
