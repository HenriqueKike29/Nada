<?php
require '../../include/db_connect.php';
require '../../include/session.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];
if ($utilizadorID == 0) {
    $utilizadorID = null;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $acao = $_POST['acao'] ?? '';
    $praia = $_POST['praia'];

    if ($acao == "registrar_curativos") {
        $genero = $_POST['genero'];
        $hora = $_POST ['hora'];
        $idade = $_POST['idade'];
        $resumo = $_POST['resumo'];
        $stmt = $conn->prepare(
        "INSERT INTO tb_curativos (Praia, Genero, Idade, Resumo_incidente, UtilizadorID, Hora)
         VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssisis", $praia, $genero, $idade, $resumo, $utilizadorID, $hora);
        $stmt->execute();
        $curativoID = $conn->insert_id;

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

            $stmt_material->bind_param("iiis", $quantidade, $utilizadorID, $curativoID, $material);
            $stmt_material->execute();
        }
        $_SESSION['mensagem'] = 'Curativo inserido com sucesso!';
        header("location:inserir_curativos.php");
        exit;
    }

    if ($acao == "registrar_infantarios") {
        $nome = $_POST['nome'];
        $criancas = $_POST['criancas'];
        $educadores = $_POST['educadores'];
        $frequencia = $_POST['frequencia'];
        $periodo = $_POST['periodo'];
        $stmt = $conn->prepare(
        "INSERT INTO tb_infantarios (Praia, Nome, Numero_kids, Numero_educadores, Frequência, Periodo, UtilizadorID) 
         VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssiissi", $praia, $nome, $criancas, $educadores, $frequencia, $periodo, $utilizadorID);
        $stmt->execute();
        $_SESSION['mensagem'] = 'Infantario inserido com sucesso!';
        header("location:inserir_infantarios.php");
        exit;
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
        $_SESSION['mensagem'] = 'Salvamento inserido com sucesso!';
        header("location:inserir_salvamentos.php");
        exit;
    }
}
?>