<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (
        !is_string($token)
        || !isset($_SESSION['logout_csrf_token'])
        || !hash_equals($_SESSION['logout_csrf_token'], $token)
    ) {
        http_response_code(400);
        exit('Pedido de logout inválido.');
    }

    if (($_POST['confirm'] ?? '') === 'yes') {
        $_SESSION = [];
        session_destroy();
    }

    header('Location: ../index.php');
    exit;
}

if (!isset($_SESSION['logout_csrf_token'])) {
    $_SESSION['logout_csrf_token'] = bin2hex(random_bytes(32));
}
$logoutToken = $_SESSION['logout_csrf_token'];
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terminar sessão</title>
</head>
<body>
<form id="logout-confirm-form" action="logout.php" method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($logoutToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="confirm" value="yes">
    <noscript>
        <p>Tem a certeza de que pretende terminar sessão?</p>
        <button type="submit">Terminar sessão</button>
        <a href="../index.php">Cancelar</a>
    </noscript>
</form>
<script>
    if (window.confirm('Tem a certeza de que pretende terminar sessão?')) {
        document.getElementById('logout-confirm-form').submit();
    } else if (document.referrer.indexOf(window.location.origin + '/') === 0) {
        window.location.replace(document.referrer);
    } else {
        window.location.replace('../index.php');
    }
</script>
</body>
</html>
