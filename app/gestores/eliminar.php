<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_tipo(2);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST['acao'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($acao === "eliminar_curativo") {
        $stmt = $conn->prepare("DELETE FROM tb_material WHERE tb_curativosID = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM tb_curativos WHERE tb_curativosID = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        definir_flash('success', 'Curativo eliminado com sucesso.');
    }

    if ($acao === "eliminar_infantario") {
        $stmt = $conn->prepare("DELETE FROM tb_infantarios WHERE InfatarioID = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        definir_flash('success', 'Infantário eliminado com sucesso.');
    }

    if ($acao === "eliminar_salvamento") {
        $stmt = $conn->prepare("DELETE FROM tb_salvamentos WHERE SalvamentoID = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        definir_flash('success', 'Salvamento eliminado com sucesso.');
    }
}

header("location:historico.php");
exit;
