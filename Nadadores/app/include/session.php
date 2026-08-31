<?php
function iniciar_sessao($id, $nome, $tipo, $estilo = 0, $data_procura = 0, $ut="", $cis="") {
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
    $_SESSION['data_procura'] = $data_procura;
    $_SESSION['ut'] = $ut;
    $_SESSION['cis'] = $cis;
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

function verificar_tipo_dentro($tipos) {
    verificar_sessao();
    if (!is_array($tipos)) {
        $tipos = [$tipos];
    }
    if (!in_array($_SESSION['role'] ?? '', $tipos)) {
        header('Location: ../../index.php');
        exit();
    }
}

?>
