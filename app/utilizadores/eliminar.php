<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_tipo(1);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!exigir_token_csrf()) {
        definir_flash('error', 'O pedido de eliminação expirou. Atualize a página e tente novamente.');
        header("Location: historico.php");
        exit;
    }

    $acoes = [
        'eliminar_curativo' => 'curativo',
        'eliminar_infantario' => 'infantario',
        'eliminar_salvamento' => 'salvamento',
    ];
    $acao = $_POST['acao'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $utilizadorID = (int)$_SESSION['user']['id'];

    if (isset($acoes[$acao]) && $id !== false && $id > 0) {
        if (eliminarRegistoRecuperavel($conn, $acoes[$acao], $id, $utilizadorID)) {
            definir_flash('success', 'Registo eliminado. Pode recuperá-lo durante 3 dias no histórico.');
        } else {
            definir_flash('warning', 'O registo não foi encontrado ou não lhe pertence.');
        }
    } else {
        definir_flash('error', 'Não foi possível identificar o registo a eliminar.');
    }
}

header("Location: historico.php");
exit;
?>
