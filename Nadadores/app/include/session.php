<?php
function iniciar_sessao($id, $nome, $tipo, $estilo = 0) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $id,
        'nome' => $nome
    ];
    $_SESSION['role'] = $tipo;
    $_SESSION['estilo'] = $estilo;
}

function verificar_sessao() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['user'])) {
        header('Location: ../index.php');
        exit();
    }
}

function verificar_tipo($tipos) {
    verificar_sessao();
    if (!is_array($tipos)) {
        $tipos = [$tipos];
    }
    if (!in_array($_SESSION['role'] ?? '', $tipos)) {
        header('Location: ../index.php');
        exit();
    }
}

?>
