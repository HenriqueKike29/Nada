<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $praia = $_POST['nome'];
    $id = $_POST['id'];
    $stmt = $conn->prepare("DELETE FROM materiais WHERE MateriaisID = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("location:lista_mat.php");
}
?>