<?php
require '../include/db_connect.php';
require '../include/session.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (($_POST['acao'] ?? '') == 'procurar') {
        $dia = preg_match('/^(0?[1-9]|[12][0-9]|3[01])$/', (string)($_POST['dia'] ?? '')) ? (string)$_POST['dia'] : '';
        $ut = $_POST['utilizador'] ?? '';
        $cisSelecionados = $_POST['cis'] ?? [];
        if (!is_array($cisSelecionados)) {
            $cisSelecionados = trim((string)$cisSelecionados) !== '' ? [(string)$cisSelecionados] : [];
        }
        $cisSelecionados = array_values(array_filter(array_map(static function ($tipo) {
            return in_array($tipo, ['Curativo', 'Infantario', 'Salvamento'], true) ? $tipo : null;
        }, $cisSelecionados), static fn($tipo) => $tipo !== null));
        $praiaRecebida = (string)($_POST['praia'] ?? '');
        $praia = ctype_digit($praiaRecebida) && (int)$praiaRecebida > 0 ? (int)$praiaRecebida : '';
        $apenasInfantarioSelecionado = count($cisSelecionados) === 1 && in_array('Infantario', $cisSelecionados, true);
        $genero = $apenasInfantarioSelecionado
            ? ''
            : (in_array($_POST['genero'] ?? '', ['', 'M', 'F'], true) ? (string)$_POST['genero'] : '');
        $ano = preg_match('/^\d{4}$/', (string)($_POST['ano'] ?? '')) ? (string)$_POST['ano'] : '';
        $mes = preg_match('/^(0?[1-9]|1[0-2])$/', (string)($_POST['mes'] ?? '')) ? (string)$_POST['mes'] : '';
        $dataProcura = '';
        if ($ano !== '' && $mes !== '' && $dia !== '') {
            $dataProcura = sprintf('%04d-%02d-%02d', (int)$ano, (int)$mes, (int)$dia);
        }
        $_SESSION['estilo'] = 2;
        $_SESSION['data_procura'] = $dataProcura;
        $_SESSION['dia'] = $dia;
        $_SESSION['ut'] = $ut;
        $_SESSION['cis'] = $cisSelecionados;
        $_SESSION['praia'] = $praia;
        $_SESSION['genero'] = $genero;
        $_SESSION['ano'] = $ano;
        $_SESSION['mes'] = $mes;
    } else if ($_POST['acao'] == 'limpar') {
        $_SESSION['estilo'] = 0;
        unset($_SESSION['data_procura'], $_SESSION['dia'], $_SESSION['ut'], $_SESSION['cis'], $_SESSION['praia'], $_SESSION['genero'], $_SESSION['ano'], $_SESSION['mes']);
    }
    header("location:historico.php");
    exit();
}
?>