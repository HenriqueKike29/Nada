<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_tipo(3);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $acao = $_POST['acao'] ?? '';
    $praiaId = (int)($_POST['praia'] ?? 0);

    if ($acao == "alterar_curativo") {
        $genero = $_POST['genero'];
        $idade = $_POST['idade'];
        $hora = $_POST['hora'];
        $resumo = $_POST['resumo'];
        $id = $_POST['id'];

        $ownerStmt = $conn->prepare("SELECT UtilizadorID FROM tb_curativos WHERE tb_curativosID = ?");
        $ownerStmt->bind_param("i", $id);
        $ownerStmt->execute();
        $ownerResult = $ownerStmt->get_result();
        $owner = $ownerResult->fetch_assoc();
        $ownerStmt->close();

        if (!$owner) {
            header("location:historico.php");
            exit;
        }
        $curativoUtilizadorID = (int)$owner['UtilizadorID'];

        $stmt = $conn->prepare(
            "UPDATE tb_curativos
            SET PraiaID = ?, Genero = ?, Idade = ?, Hora = ?, Resumo_incidente = ?
            WHERE tb_curativosID = ?"
        );
        $stmt->bind_param("isissi", $praiaId, $genero, $idade, $hora, $resumo, $id);
        $stmt->execute();
        $stmt->close();

        $materiais = json_decode($_POST['lista_materiais_json'] ?? '[]', true);
        $quantidades = json_decode($_POST['lista_quantidades_json'] ?? '[]', true);
        if (!is_array($materiais)) $materiais = [];
        if (!is_array($quantidades)) $quantidades = [];

        $del = $conn->prepare("DELETE FROM tb_material WHERE tb_curativosID = ?");
        $del->bind_param("i", $id);
        $del->execute();
        $del->close();

        if (count($materiais) > 0) {
            $insert = $conn->prepare(
                "INSERT INTO tb_material (tb_curativosID, material, Quantidade, UtilizadorID) VALUES (?, ?, ?, ?)"
            );
            $materiaisUnicos = [];
            foreach ($materiais as $i => $nomeMaterial) {
                $nomeMaterial = trim((string)$nomeMaterial);
                $qtd = isset($quantidades[$i]) ? (int)$quantidades[$i] : 0;
                if ($nomeMaterial !== '' && $qtd > 0) {
                    $materiaisUnicos[$nomeMaterial] = ($materiaisUnicos[$nomeMaterial] ?? 0) + $qtd;
                }
            }
            foreach ($materiaisUnicos as $nomeMaterial => $qtd) {
                $insert->bind_param("isii", $id, $nomeMaterial, $qtd, $curativoUtilizadorID);
                $insert->execute();
            }
            $insert->close();
        }

        header("location:historico.php");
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
            WHERE InfatarioID = ?"
        );
        $stmt->bind_param("isiissi", $praiaId, $nome, $criancas, $educadores, $frequencia, $periodo, $id);
        $stmt->execute();
        header("location:historico.php");
    }

    if ($acao == "alterar_salvamento") {
        $genero = $_POST['genero'];
        $idade = $_POST['idade'];
        $hora = $_POST['hora'];
        $descricao = $_POST['descricao'];
        $id = $_POST['id'];
        $stmt = $conn->prepare(
            "UPDATE tb_salvamentos
            SET PraiaID = ?, Genero = ?, Idade = ?, Hora = ?, Breve_descricao = ?
            WHERE SalvamentoID = ?"
        );
        $stmt->bind_param("isissi", $praiaId, $genero, $idade, $hora, $descricao, $id);
        $stmt->execute();
        header("location:historico.php");
    }
}
?>