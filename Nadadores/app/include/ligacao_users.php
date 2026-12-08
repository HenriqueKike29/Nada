<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$modoBdUsers = 'local';

if ($modoBdUsers === 'local') {
    $host = '127.0.0.1';
    $user = 'root';
    $pass = '';
    $db = 'bd_users_interno';
    $port = 3306;
} elseif ($modoBdUsers === 'externa') {
    $host = '185.12.116.91';
    $user = 'summerpr_externo';
    $pass = 'U$LI#]1P}gP5'; 
    $db = 'summerpr_summerpriority';
    $portValue = getenv('REMOTE_USERS_DB_PORT');
    $port = $portValue === false || $portValue === ''
        ? 3306
        : filter_var($portValue, FILTER_VALIDATE_INT);
} else {
    throw new RuntimeException('Modo da BD de utilizadores inválido.');
}

if ($host === false || $host === ''
    || $user === false || $user === ''
    || ($modoBdUsers === 'externa' && ($pass === false || $pass === ''))
    || $db === false || $db === ''
    || $port === false || $port < 1 || $port > 65535) {
    throw new RuntimeException('Configuração da BD de utilizadores inválida ou incompleta.');
}

$bd_users = mysqli_init();
$bd_users->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
$bd_users->real_connect($host, $user, $pass, $db, $port);
$bd_users->set_charset('utf8mb4');
