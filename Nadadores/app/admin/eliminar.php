<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $acao = $_POST['acao'] ?? '';
    $id = $_POST['id'];

    if ($acao == "eliminar_curativo") {
        $del_materiais = $conn->prepare("DELETE FROM tb_material WHERE tb_curativosID = ?");
        $del_materiais->bind_param("i", $id);
        $del_materiais->execute();
        $del_materiais->close();

        $stmt = $conn->prepare("DELETE FROM tb_curativos WHERE tb_curativosID = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['mensagem'] = "Curativo eliminado com sucesso!";
        header("location:historico.php");
    }

    if ($acao == "eliminar_infantario") {
        $stmt = $conn->prepare("DELETE FROM tb_infantarios WHERE InfatarioID = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['mensagem'] = "Infantário eliminado com sucesso!";
        header("location:historico.php");
    }

    if ($acao == "eliminar_salvamento") {
        $stmt = $conn->prepare("DELETE FROM tb_salvamentos WHERE SalvamentoID = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['mensagem'] = "Salvamento eliminado com sucesso!";
        header("location:historico.php");
    }
}
?>