<?php 
require 'include/db_connect.php';
session_start();
$_SESSION = [];
session_destroy();
?>

<!DOCTYPE html>
<html lang="PT-pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="../css/styleutilizadores.css">
</head>
<body class="body-login">
    <main class="login-container">
        <section class="login-card">
            <h1>Gerenciador de Nadadores</h1>
            <p>Iniciar sessao</p>

            <form method="POST" action="verifica.php" class="login-form">
                <div class="campo-login">
                    <label for="login-name">Nome</label>
                    <input id="login-name" name="name" type="text" required>
                </div>

                <div class="campo-login">
                    <label for="login-password">Password</label>
                    <input id="login-password" name="password" type="password" required>
                </div>

                <button type="submit" class="btn-login">Entrar</button>
            </form>
        </section>
    </main>
    
</body>
</html>
