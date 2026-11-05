<?php
require 'include/db_connect.php';
require 'include/session.php';

function validar_palavra_passe($palavraPasse, $valorGuardado) {
    $informacaoHash = password_get_info($valorGuardado);

    if ($informacaoHash['algo'] !== null) {
        return password_verify($palavraPasse, $valorGuardado);
    }

    return hash_equals($valorGuardado, $palavraPasse);
}

inicializar_sessao_segura();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST['csrf_token'] ?? '';
    if (!validar_token_csrf($token)) {
        header('Location: index.php');
        exit();
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || $password === '') {
        header('Location: index.php');
        exit();
    }

    $adminStmt = $conn->prepare("SELECT Nome, Pass FROM adminteste WHERE Nome = ? LIMIT 1");
    $adminStmt->bind_param("s", $name);
    $adminStmt->execute();
    $adminResult = $adminStmt->get_result();
    $adminUser = $adminResult->fetch_assoc();

    if ($adminUser && $name === $adminUser['Nome'] && validar_palavra_passe($password, $adminUser['Pass'])) {
        $id = 0;
        $nome = $adminUser['Nome'];
        $tipo = 3;
        $estilo = 0;
        $data_procura = 0;
        $ut = "";
        $cis = "";
        iniciar_sessao($id, $nome, $tipo, $estilo, $data_procura, $ut, $cis);
        header("Location: admin/dashboard.php");
        exit();
    }

    $userStmt = $conn->prepare("SELECT Pass, Cargo, Nome, UtilizadorID FROM gestores_utilizadores WHERE Nome = ? LIMIT 1");
    $userStmt->bind_param("s", $name);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    $row = $userResult->fetch_assoc();

    if ($row && validar_palavra_passe($password, $row['Pass'])) {
        $id = (int)$row['UtilizadorID'];
        $nome = $row['Nome'];

        if ((int)$row['Cargo'] === 1) {
            $tipo = 1;
            iniciar_sessao($id, $nome, $tipo);
            header("Location: utilizadores/main_utilizadores.php");
            exit();
        }

        if ((int)$row['Cargo'] === 2) {
            $tipo = 2;
            iniciar_sessao($id, $nome, $tipo);
            header("Location: gestores/main_gestores.php");
            exit();
        }
    }

    definir_flash('error', 'Nome ou palavra-passe incorretos.');
    header("Location: index.php");
    exit();
}

header("Location: index.php");
exit();
?>