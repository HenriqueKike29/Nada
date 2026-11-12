<?php
require '../include/session.php';
verificar_tipo(3);
require '../include/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: lista_praia.php');
    exit;
}

if (!exigir_token_csrf()) {
    definir_flash('error', 'Pedido inválido ou expirado. Tenta novamente.');
    header('Location: lista_praia.php');
    exit;
}

$idRecebido = $_POST['id'] ?? '';
$estadoRecebido = $_POST['activa'] ?? '';
$id = is_string($idRecebido) && ctype_digit($idRecebido) ? (int)$idRecebido : 0;
$activa = $estadoRecebido === '1' ? 1 : ($estadoRecebido === '0' ? 0 : null);

if ($id <= 0 || $activa === null) {
    definir_flash('error', 'Não foi possível alterar o estado da praia: dados inválidos.');
    header('Location: lista_praia.php');
    exit;
}

$verificar = $conn->prepare("SELECT PraiaID FROM praias WHERE PraiaID = ?");
if (!$verificar) {
    definir_flash('error', 'Não foi possível verificar a praia selecionada.');
    header('Location: lista_praia.php');
    exit;
}
$verificar->bind_param('i', $id);
if (!$verificar->execute()) {
    $verificar->close();
    definir_flash('error', 'Não foi possível verificar a praia selecionada.');
    header('Location: lista_praia.php');
    exit;
}
$existe = $verificar->get_result()->fetch_assoc() !== null;
$verificar->close();
if (!$existe) {
    definir_flash('error', 'A praia selecionada não foi encontrada.');
    header('Location: lista_praia.php');
    exit;
}

$stmt = $conn->prepare("UPDATE praias SET Activa = ? WHERE PraiaID = ?");
if (!$stmt) {
    definir_flash('error', 'Não foi possível preparar a alteração do estado da praia.');
    header('Location: lista_praia.php');
    exit;
}

$stmt->bind_param('ii', $activa, $id);
if (!$stmt->execute()) {
    $stmt->close();
    definir_flash('error', 'Não foi possível alterar o estado da praia.');
    header('Location: lista_praia.php');
    exit;
}

$stmt->close();
definir_flash('success', $activa === 1 ? 'Praia reativada com sucesso.' : 'Praia desativada. Os registos existentes foram mantidos.');
header('Location: lista_praia.php');
exit;
?>