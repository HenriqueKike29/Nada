<?php
require '../include/db_connect.php';
require '../include/session.php';
require_once __DIR__ . '/../include/testemunhas_salvamentos.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $acao = $_POST['acao'] ?? '';
    $praiaId = (int)($_POST['praia'] ?? 0);

    if ($acao == "alterar_curativo") {
        $genero = $_POST['genero'];
        $hora = $_POST['hora'];
        $idade = $_POST['idade'];
        $resumo = $_POST['resumo'];
        $id = $_POST['id'];
        if (!texto_dentro_limite($resumo, 225)) {
            definir_flash('error', 'O resumo do incidente deve ter no máximo 225 caracteres.');
            header("location:historico.php");
            exit;
        }

        $stmt = $conn->prepare(
            "UPDATE tb_curativos
            SET PraiaID = ?, Genero = ?, Idade = ?, Resumo_incidente = ?, Hora = ?
            WHERE tb_curativosID = ? AND UtilizadorID = ?"
        );
        $stmt->bind_param("isissii", $praiaId, $genero, $idade, $resumo, $hora, $id, $utilizadorID);
        $stmt->execute();

        $stmtDel = $conn->prepare("DELETE FROM tb_material WHERE tb_curativosID = ? AND UtilizadorID = ?");
        $stmtDel->bind_param("ii", $id, $utilizadorID);
        $stmtDel->execute();

        if (isset($_POST['materiais']) && is_array($_POST['materiais'])) {
            $stmt_material = $conn->prepare(
                "INSERT INTO tb_material (Quantidade, UtilizadorID, tb_curativosID, material)
                 VALUES (?, ?, ?, ?)"
            );

            foreach ($_POST['materiais'] as $material) {
                $material = trim((string)$material);
                $quantidade = isset($_POST['quantidades'][$material]) ? (int)$_POST['quantidades'][$material] : 1;

                if ($material !== '' && $quantidade > 0) {
                    $stmt_material->bind_param("iiis", $quantidade, $utilizadorID, $id, $material);
                    $stmt_material->execute();
                }
            }
        }

        header("location:historico.php");
        exit;
    }

    if ($acao == "alterar_infantario") {
        $nome = $_POST['nome'];
        $criancas = $_POST['criancas'];
        $educadores = $_POST['educadores'];
        $frequencia = $_POST['frequencia'];
        $periodo = $_POST['periodo'];
        $id = $_POST['id'];
        $stmt = $conn->prepare(
            "UPDATE tb_infantarios
            SET PraiaID = ?, Nome = ?, Numero_kids = ?, Numero_educadores = ?, Frequência = ?, Periodo = ?
            WHERE InfatarioID = ? AND UtilizadorID = ?"
        );
        $stmt->bind_param("isiissii", $praiaId, $nome, $criancas, $educadores, $frequencia, $periodo, $id, $utilizadorID);
        $stmt->execute();
        header("location:historico.php");
        exit;
    }

    if ($acao == "alterar_salvamento") {
        $genero = $_POST['genero'];
        $idade = $_POST['idade'];
        $hora = $_POST['hora'];
        $descricao = $_POST['descricao'];
        $id = $_POST['id'];
        $id = (int)$id;
        $atualizarTestemunhas = ($_POST['testemunhas_enviadas'] ?? '') === '1';
        $erroTestemunhas = null;
        $testemunhas = $atualizarTestemunhas ? lerTestemunhasSalvamento($_POST, $erroTestemunhas) : [];
        if ($testemunhas === null || $id <= 0 || !texto_dentro_limite($descricao, 225)) {
            definir_flash('error', $erroTestemunhas ?? 'Dados inválidos para alterar o salvamento.');
            header("location:historico.php");
            exit;
        }
        $stmtProprietario = $conn->prepare("SELECT SalvamentoID FROM tb_salvamentos WHERE SalvamentoID = ? AND UtilizadorID = ?");
        if (!$stmtProprietario) {
            definir_flash('error', 'Não foi possível verificar o salvamento selecionado.');
            header("location:historico.php");
            exit;
        }
        $stmtProprietario->bind_param('ii', $id, $utilizadorID);
        if (!$stmtProprietario->execute()) {
            $stmtProprietario->close();
            definir_flash('error', 'Não foi possível verificar o salvamento selecionado.');
            header("location:historico.php");
            exit;
        }
        $existeSalvamento = $stmtProprietario->get_result()->fetch_assoc() !== null;
        $stmtProprietario->close();
        if (!$existeSalvamento || !$conn->begin_transaction()) {
            definir_flash('error', !$existeSalvamento ? 'O salvamento selecionado não existe ou não te pertence.' : 'Não foi possível iniciar a alteração do salvamento.');
            header("location:historico.php");
            exit;
        }
        $stmt = $conn->prepare(
            "UPDATE tb_salvamentos
            SET PraiaID = ?, Genero = ?, Idade = ?, Hora = ?, Breve_descricao = ?
            WHERE SalvamentoID = ? AND UtilizadorID = ?"
        );
        if (!$stmt) {
            $conn->rollback();
            definir_flash('error', 'Não foi possível preparar a alteração do salvamento.');
            header("location:historico.php");
            exit;
        }
        $stmt->bind_param("isissii", $praiaId, $genero, $idade, $hora, $descricao, $id, $utilizadorID);
        if (!$stmt->execute()) {
            $stmt->close();
            $conn->rollback();
            definir_flash('error', 'Não foi possível guardar as alterações do salvamento.');
            header("location:historico.php");
            exit;
        }
        $stmt->close();
        if ($atualizarTestemunhas) {
            $stmtTestemunhas = $conn->prepare('DELETE FROM tb_salvamento_testemunhas WHERE SalvamentoID = ?');
            if (!$stmtTestemunhas) {
                $conn->rollback();
                definir_flash('error', 'Não foi possível preparar a atualização das testemunhas.');
                header("location:historico.php");
                exit;
            }
            $stmtTestemunhas->bind_param('i', $id);
            if (!$stmtTestemunhas->execute()) {
                $stmtTestemunhas->close();
                $conn->rollback();
                definir_flash('error', 'Não foi possível atualizar as testemunhas.');
                header("location:historico.php");
                exit;
            }
            $stmtTestemunhas->close();
            if (!guardarTestemunhasSalvamento($conn, $id, $testemunhas)) {
                $conn->rollback();
                definir_flash('error', 'Não foi possível guardar as testemunhas do salvamento.');
                header("location:historico.php");
                exit;
            }
        }
        if (!$conn->commit()) {
            $conn->rollback();
            definir_flash('error', 'Não foi possível concluir as alterações do salvamento.');
            header("location:historico.php");
            exit;
        }
        header("location:historico.php");
        exit;
    }
}
?>