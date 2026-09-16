<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (($_POST['acao'] ?? '') == 'procurar') {
        $dia = $_POST['data'] ?? '';
        $ut = $_POST['utilizador'] ?? '';
        $cis = $_POST['cis'] ?? '';
        $praia = trim((string)($_POST['praia'] ?? ''));
        $genero = $cis === 'Infantario'
            ? ''
            : (in_array($_POST['genero'] ?? '', ['', 'M', 'F'], true) ? (string)$_POST['genero'] : '');
        $_SESSION['estilo'] = 2;
        $_SESSION['data_procura'] = $dia;
        $_SESSION['ut'] = $ut;
        $_SESSION['cis'] = $cis;
        $_SESSION['praia'] = $praia;
        $_SESSION['genero'] = $genero;
    } else if ($_POST['acao'] == 'limpar') {
        $_SESSION['estilo'] = 0;
        unset($_SESSION['data_procura'], $_SESSION['ut'], $_SESSION['cis'], $_SESSION['praia'], $_SESSION['genero']);
    }
    header("location:historico.php");
    exit();
}
?>