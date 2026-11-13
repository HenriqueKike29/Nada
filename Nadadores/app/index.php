<?php
require 'include/session.php';
inicializar_sessao_segura();
$csrfToken = gerar_token_csrf();
$flash = obter_flash();
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="../css/styleutilizadores.css?v=20261001-12">
</head>
<body class="body-login">
    <main class="login-container">
        <section class="login-card">
            <h1>Login</h1>
            <p>Iniciar sessão</p>

            <form method="POST" action="verifica.php" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="campo-login">
                    <label for="login-email">Email</label>
                    <input id="login-email" name="email" type="text" autocomplete="username" required>
                </div>

                <div class="campo-login">
                    <label for="login-password">Password</label>
                    <input id="login-password" name="password" type="password" required>
                </div>

                <button type="submit" class="btn-login">Entrar</button>

                <?php if ($flash && !empty($flash['mensagem'])): ?>
                    <div class="alerta-login" role="alert">
                        <?= htmlspecialchars($flash['mensagem'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
            </form>
        </section>
    </main>
</body>
</html>
