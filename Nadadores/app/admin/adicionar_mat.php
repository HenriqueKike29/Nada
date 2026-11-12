<?php
require '../include/session.php';
verificar_tipo(3);
require '../include/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: lista_mat.php');
    exit;
}

if (!exigir_token_csrf()) {
    definir_flash('error', 'Pedido inválido ou expirado. Tenta novamente.');
    header('Location: lista_mat.php');
    exit;
}

$nomeRecebido = $_POST['nome'] ?? '';
$material = is_string($nomeRecebido) ? trim($nomeRecebido) : '';
if ($material === '' || !texto_dentro_limite($material, 225)) {
    definir_flash('error', 'Indica um nome de material válido, com até 225 caracteres.');
    header('Location: lista_mat.php');
    exit;
}

$verificar = $conn->prepare('SELECT MateriaisID FROM materiais WHERE LOWER(TRIM(Nome)) = LOWER(?) LIMIT 1');
if (!$verificar) {
    definir_flash('error', 'Não foi possível verificar se o material já existe.');
    header('Location: lista_mat.php');
    exit;
}
$verificar->bind_param('s', $material);
if (!$verificar->execute()) {
    $verificar->close();
    definir_flash('error', 'Não foi possível verificar se o material já existe.');
    header('Location: lista_mat.php');
    exit;
}
$duplicado = $verificar->get_result()->fetch_assoc() !== null;
$verificar->close();

if ($duplicado) {
    definir_flash('error', 'Já existe um material com esse nome.');
    header('Location: lista_mat.php');
    exit;
}

$stmt = $conn->prepare('INSERT INTO materiais (Nome) VALUES (?)');
if (!$stmt) {
    definir_flash('error', 'Não foi possível preparar a adição do material.');
    header('Location: lista_mat.php');
    exit;
}

$stmt->bind_param('s', $material);
if (!$stmt->execute()) {
    $duplicado = $stmt->errno === 1062;
    $stmt->close();
    definir_flash('error', $duplicado ? 'Já existe um material com esse nome.' : 'Não foi possível adicionar o material.');
    header('Location: lista_mat.php');
    exit;
}

$stmt->close();
definir_flash('success', 'Material adicionado com sucesso.');
header('Location: lista_mat.php');
exit;
?>