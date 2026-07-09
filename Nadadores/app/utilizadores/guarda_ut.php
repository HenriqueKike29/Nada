<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $acao = $_POST['acao'] ?? '';
    $praia = $_POST['praia'];

    if ($acao == "registrar_curativos") {
        $genero = $_POST['genero'];
        $idade = $_POST['idade'];
        $resumo = $_POST['resumo'];
        $material = $_POST['material'];
        $stmt = $conn->prepare(
        "INSERT INTO tb_curativos (Praia, Genero, Idade, Resumo_incidente, Material_utilizado, UtilizadorID)
         VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssissi", $praia, $genero, $idade, $resumo, $material, $utilizadorID);
        $stmt->execute();
        header("location:main_utilizadores.php");
    }

    if ($acao == "registrar_infantarios") {
        $nome = $_POST['nome'];
        $criancas = $_POST['criancas'];
        $educadores = $_POST['educadores'];
        $frequencia = $_POST['frequencia'];
        $periodo = $_POST['periodo_inicio'] . '-' . $_POST['periodo_fim'];
        $stmt = $conn->prepare(
        "INSERT INTO tb_infantarios (Praia, Nome, Numero_kids, Numero_educadores, Frequência, Periodo, UtilizadorID) 
         VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssiissi", $praia, $nome, $criancas, $educadores, $frequencia, $periodo, $utilizadorID);
        $stmt->execute();
        header("location:main_utilizadores.php");
    }

    if ($acao == "registrar_salvamentos") {
        $genero = $_POST['genero'];
        $idade = $_POST['idade'];
        $hora = $_POST['hora'];
        $descricao = $_POST['descricao'];
        $stmt = $conn->prepare(
        "INSERT INTO tb_salvamentos (Praia, Genero, Idade, Hora, Breve_descricao, UtilizadorID)
         VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssissi", $praia, $genero, $idade, $hora, $descricao, $utilizadorID);
        $stmt->execute();
        header("location:main_utilizadores.php");
    }
}
?>