<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_tipo(2);

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    definir_flash('error', 'Não foi possível identificar o registo a recuperar.');
    header('Location: eliminados.php');
    exit;
}
if (!exigir_token_csrf()) {
    definir_flash('error', 'O pedido de recuperação expirou. Atualize a página e tente novamente.');
    header('Location: eliminados.php');
    exit;
}
if ($id === false || $id <= 0) {
    definir_flash('error', 'Não foi possível identificar o registo a recuperar.');
    header('Location: eliminados.php');
    exit;
}

$utilizadorID = (int)$_SESSION['user']['id'];
if (restaurarRegistoEliminado($conn, $id, $utilizadorID)) {
    definir_flash('success', 'Registo recuperado com sucesso.');
} else {
    definir_flash('warning', 'O prazo terminou ou o registo já não está disponível na sua conta.');
}
header('Location: eliminados.php');
exit;
?>
