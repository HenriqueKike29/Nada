<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $acao = $_POST['acao'] ?? '';
    $praia = $_POST['praia'];

    if ($acao == "alterar_curativo") {
        $genero = $_POST['genero'];
        $hora = $_POST['hora'];
        $idade = $_POST['idade'];
        $resumo = $_POST['resumo'];
        $id = $_POST['id'];

        $stmt = $conn->prepare(
            "UPDATE tb_curativos
            SET Praia = ?, Genero = ?, Idade = ?, Resumo_incidente = ?, Hora = ?
            WHERE tb_curativosID = ? AND UtilizadorID = ?"
        );
        $stmt->bind_param("ssissii", $praia, $genero, $idade, $resumo, $hora, $id, $utilizadorID);
        $stmt->execute();

        $stmtDel = $conn->prepare("DELETE FROM tb_material WHERE tb_curativosID = ? AND UtilizadorID = ?");
        $stmtDel->bind_param("ii", $id, $utilizadorID);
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
            SET Praia = ?, Nome = ?, Numero_kids = ?, Numero_educadores = ?, Frequência = ?, Periodo = ?
            WHERE InfatarioID = ? AND UtilizadorID = ?"
        );
        $stmt->bind_param("ssiissii", $praia, $nome, $criancas, $educadores, $frequencia, $periodo, $id, $utilizadorID);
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
            SET Praia = ?, Genero = ?, Idade = ?, Hora = ?, Breve_descricao = ?
            WHERE SalvamentoID = ? AND UtilizadorID = ?"
        );
        $stmt->bind_param("ssissii", $praia, $genero, $idade, $hora, $descricao, $id, $utilizadorID);
        $stmt->execute();
        header("location:historico.php");
    }
}
?>