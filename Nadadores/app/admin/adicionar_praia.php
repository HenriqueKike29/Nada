<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $praia = $_POST['nome'];
    $stmt = $conn->prepare("INSERT INTO praias (Nome) VALUES (?)");
    $stmt->bind_param("s", $praia);
    $stmt->execute();
    header("location:lista_praia.php");
}
?>