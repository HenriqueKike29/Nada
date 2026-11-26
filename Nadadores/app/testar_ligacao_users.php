<?php
$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
$estado = 'erro';

if (!in_array($remoteAddr, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    $mensagem = 'Esta página de diagnóstico só pode ser aberta no próprio servidor.';
} else {
    try {
        require 'include/ligacao_users.php';
        $bd_users->query('SELECT 1');
        $estado = 'sucesso';
        $mensagem = 'Ligação à BD externa estabelecida com sucesso.';
    } catch (mysqli_sql_exception | RuntimeException $e) {
        error_log('Teste de ligação à BD externa: ' . $e->getMessage());
        $mensagem = 'Falha na ligação à BD externa. Detalhe: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste da ligação à BD externa</title>
</head>
<body>
    <main>
        <h1>Teste da ligação à BD externa</h1>
        <p role="status" data-estado="<?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
        </p>
        <p><a href="index.php">Voltar ao início</a></p>
    </main>
</body>
</html>
