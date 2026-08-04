<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($_POST['acao'] == 'procurar') {
        $dia = $_POST['data'];
        $ut = $_POST['utilizador'];
        $cis = $_POST['cis'];
        $_SESSION['estilo'] = 2;
        $_SESSION['data_procura'] = $dia;
        $_SESSION['ut'] = $ut;
        $_SESSION['cis'] = $cis;
    } else if ($_POST['acao'] == 'limpar') {
        $_SESSION['estilo'] = 0;
    }
    header("location:historico.php");
    exit();
}
?>