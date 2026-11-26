<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = '185.12.116.91';
$user = 'summerpr_externo';
$pass = 'U$LI#]1P}gP5'; 
$db = 'summerpr_summerpriority';
$portValue = getenv('REMOTE_USERS_DB_PORT');
$port = $portValue === false || $portValue === ''
    ? 3306
    : filter_var($portValue, FILTER_VALIDATE_INT);

if ($host === false || $host === ''
    || $user === false || $user === ''
    || $pass === false || $pass === ''
    || $db === false || $db === ''
    || $port === false || $port < 1 || $port > 65535) {
    throw new RuntimeException('Configuração da BD externa inválida ou incompleta.');
}

$bd_users = mysqli_init();
$bd_users->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
$bd_users->real_connect($host, $user, $pass, $db, $port);
$bd_users->set_charset('utf8mb4');
