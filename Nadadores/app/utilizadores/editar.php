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
        $idade = $_POST['idade'];
        $resumo = $_POST['resumo'];
        $material = $_POST['material'];
        $id = $_POST['id'];
        $stmt = $conn->prepare(
            "UPDATE tb_curativos
            SET Praia = ?, Genero = ?, Idade = ?, Resumo_incidente = ?, Material_utilizado = ?
            WHERE tb_curativosID = ? AND UtilizadorID = ?"
        );
        $stmt->bind_param("ssissii", $praia, $genero, $idade, $resumo, $material, $id, $utilizadorID);
        $stmt->execute();
        header("location:historico.php");
    }

    if ($acao == "alterar_infantario") {
        $nome = $_POST['nome'];
        $criancas = $_POST['criancas'];
        $educadores = $_POST['educadores'];
        $frequencia = $_POST['frequencia'];
        $periodo = $_POST['periodo_inicio'] . '-' . $_POST['periodo_fim'];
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
