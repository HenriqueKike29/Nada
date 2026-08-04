<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $material = $_POST['nome'];
    $stmt = $conn->prepare("INSERT INTO materiais (Nome) VALUES (?)");
    $stmt->bind_param("s", $material);
    $stmt->execute();
    header("location:lista_mat.php");
}
?>