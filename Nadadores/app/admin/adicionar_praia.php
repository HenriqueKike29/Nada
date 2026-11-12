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

$nomeRecebido = $_POST['nome'] ?? '';
$praia = is_string($nomeRecebido) ? trim($nomeRecebido) : '';
if ($praia === '' || !texto_dentro_limite($praia, 225)) {
    definir_flash('error', 'Indica um nome de praia válido, com até 225 caracteres.');
    header('Location: lista_praia.php');
    exit;
}

$verificar = $conn->prepare('SELECT PraiaID FROM praias WHERE LOWER(TRIM(Nome)) = LOWER(?) LIMIT 1');
if (!$verificar) {
    definir_flash('error', 'Não foi possível verificar se a praia já existe.');
    header('Location: lista_praia.php');
    exit;
}
$verificar->bind_param('s', $praia);
if (!$verificar->execute()) {
    $verificar->close();
    definir_flash('error', 'Não foi possível verificar se a praia já existe.');
    header('Location: lista_praia.php');
    exit;
}
$duplicada = $verificar->get_result()->fetch_assoc() !== null;
$verificar->close();

if ($duplicada) {
    definir_flash('error', 'Já existe uma praia com esse nome.');
    header('Location: lista_praia.php');
    exit;
}

$stmt = $conn->prepare('INSERT INTO praias (Nome) VALUES (?)');
if (!$stmt) {
    definir_flash('error', 'Não foi possível preparar a adição da praia.');
    header('Location: lista_praia.php');
    exit;
}

$stmt->bind_param('s', $praia);
if (!$stmt->execute()) {
    $duplicada = $stmt->errno === 1062;
    $stmt->close();
    definir_flash('error', $duplicada ? 'Já existe uma praia com esse nome.' : 'Não foi possível adicionar a praia.');
    header('Location: lista_praia.php');
    exit;
}

$stmt->close();
definir_flash('success', 'Praia adicionada com sucesso.');
header('Location: lista_praia.php');
exit;
?>