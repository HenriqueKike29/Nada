<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_sessao();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST['acao'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($acao === "eliminar_curativo") {
        $stmt = $conn->prepare("DELETE FROM tb_material WHERE tb_curativosID = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM tb_curativos WHERE tb_curativosID = ? AND UtilizadorID = ?");
        $utilizadorID = (int)$_SESSION['user']['id'];
        $stmt->bind_param("ii", $id, $utilizadorID);
        $stmt->execute();
        $stmt->close();
    }

    if ($acao === "eliminar_infantario") {
        $stmt = $conn->prepare("DELETE FROM tb_infantarios WHERE InfatarioID = ? AND UtilizadorID = ?");
        $utilizadorID = (int)$_SESSION['user']['id'];
        $stmt->bind_param("ii", $id, $utilizadorID);
        $stmt->execute();
        $stmt->close();
    }

    if ($acao === "eliminar_salvamento") {
        $stmt = $conn->prepare("DELETE FROM tb_salvamentos WHERE SalvamentoID = ? AND UtilizadorID = ?");
        $utilizadorID = (int)$_SESSION['user']['id'];
        $stmt->bind_param("ii", $id, $utilizadorID);
        $stmt->execute();
        $stmt->close();
    }
}

header("location:historico.php");
exit;
