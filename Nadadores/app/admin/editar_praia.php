<?php
require '../include/session.php';
verificar_tipo(3);
require '../include/db_connect.php';

$id = $_POST['id'] ?? null;
$nome = trim($_POST['nome'] ?? '');

if ($id && $nome !== '') {
    $stmt = $conn->prepare("UPDATE praias SET Nome = ? WHERE PraiaID = ?");
    $stmt->bind_param("si", $nome, $id);
    $stmt->execute();
}

header("Location: lista_praia.php");
exit;