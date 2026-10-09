<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_tipo(2);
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

        $stmt = $conn->prepare(
            "UPDATE tb_curativos
            SET PraiaID = ?, Genero = ?, Idade = ?, Resumo_incidente = ?, Hora = ?
            WHERE tb_curativosID = ?"
        );
        $stmt->bind_param("isissi", $praiaId, $genero, $idade, $resumo, $hora, $id);
        $stmt->execute();

        $stmtDel = $conn->prepare("DELETE FROM tb_material WHERE tb_curativosID = ?");
        $stmtDel->bind_param("i", $id);
        $stmtDel->execute();

        $materiais = json_decode($_POST['lista_materiais_json'] ?? '[]', true);
        $quantidades = json_decode($_POST['lista_quantidades_json'] ?? '[]', true);

        $stmt_material = $conn->prepare(
            "INSERT INTO tb_material (Quantidade, UtilizadorID, tb_curativosID, material)
             VALUES (?, ?, ?, ?)"
        );

        $total = min(count($materiais), count($quantidades));
        for ($i = 0; $i < $total; $i++) {
            $material = trim((string)$materiais[$i]);
            $quantidade = (int)$quantidades[$i];

            if ($material === '' || $quantidade <= 0) {
                continue;
            }

            $stmt_material->bind_param("iiis", $quantidade, $utilizadorID, $id, $material);
            $stmt_material->execute();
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