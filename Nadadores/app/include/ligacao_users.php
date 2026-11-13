<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = getenv('185.12.116.91');
$user = getenv('Forge');
$pass = getenv('root');
$db = getenv('summerpr_summerpriority');
$portValue = getenv('REMOTE_USERS_DB_PORT');
$port = $portValue === false || $portValue === ''
    ? 3306
    : filter_var($portValue, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535]
    ]);

if (!$host || !$user || $pass === false || $pass === '' || $port === false) {
    error_log('Ligação à BD remota não configurada ou inválida.');
    definir_flash('error', 'Não foi possível iniciar sessão neste momento.');
    header('Location: index.php');
    exit();
}

try {
    $bd_users = mysqli_init();
    $bd_users->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    $bd_users->real_connect($host, $user, $pass, $db, $port);
    $bd_users->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Erro BD remota: ' . $e->getMessage());
    definir_flash('error', 'Não foi possível iniciar sessão neste momento.');
    header('Location: index.php');
    exit();
}
