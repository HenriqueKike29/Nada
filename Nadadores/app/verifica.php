<?php
require 'include/session.php';

inicializar_sessao_segura();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST['csrf_token'] ?? '';
    if (!validar_token_csrf($token)) {
        header('Location: index.php');
        exit();
    }

    $identificador = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($identificador === '' || $password === '') {
        definir_flash('error', 'Email ou palavra-passe incorretos.');
        header('Location: index.php');
        exit();
    }

    $servidorLocal = strtolower((string)($_SERVER['SERVER_NAME'] ?? ''));
    $contasTeste = [
        'gestor' => ['nome' => 'Gestor de teste', 'role' => 1, 'destino' => 'gestores/main_gestores.php'],
        'utilizador' => ['nome' => 'Utilizador de teste', 'role' => 2, 'destino' => 'utilizadores/main_utilizadores.php']
    ];

    if (in_array($servidorLocal, ['localhost', '127.0.0.1', '::1'], true)
        && isset($contasTeste[$identificador])) {
        if (hash_equals('123', $password)) {
            $contaTeste = $contasTeste[$identificador];
            iniciar_sessao(0, $contaTeste['nome'], $contaTeste['role']);
            header('Location: ' . $contaTeste['destino']);
            exit();
        }

        definir_flash('error', 'Email ou palavra-passe incorretos.');
        header('Location: index.php');
        exit();
    }

    if ($identificador === 'admin') {
        require 'include/db_connect.php';

        try {
            $adminStmt = $conn->prepare("SELECT Nome, Pass FROM adminteste WHERE Nome = ? LIMIT 1");
            $adminStmt->bind_param("s", $identificador);
            $adminStmt->execute();
            $adminUser = $adminStmt->get_result()->fetch_assoc();
        } catch (mysqli_sql_exception $e) {
            error_log('Erro ao consultar a conta de administrador local: ' . $e->getMessage());
            definir_flash('error', 'Não foi possível iniciar sessão neste momento.');
            header('Location: index.php');
            exit();
        }

        if ($adminUser) {
            $passwordInfo = password_get_info($adminUser['Pass']);
            $passwordIsValid = $passwordInfo['algo'] !== null
                ? password_verify($password, $adminUser['Pass'])
                : hash_equals($adminUser['Pass'], $password);

            if ($passwordIsValid) {
                iniciar_sessao(0, $adminUser['Nome'], 3);
                header('Location: admin/dashboard.php');
                exit();
            }
        }

        definir_flash('error', 'Email ou palavra-passe incorretos.');
        header('Location: index.php');
        exit();
    }

    if (!filter_var($identificador, FILTER_VALIDATE_EMAIL)) {
        definir_flash('error', 'Email ou palavra-passe incorretos.');
        header('Location: index.php');
        exit();
    }

    try {
        require 'include/ligacao_users.php';
        $userStmt = $bd_users->prepare(
            "SELECT u.id, u.nome, u.email, u.password, ru.role_id, r.nome AS cargo,
                    GROUP_CONCAT(DISTINCT pr.permission_id ORDER BY pr.permission_id) AS permissoes
             FROM users u
             LEFT JOIN role_user ru ON ru.user_id = u.id
             LEFT JOIN roles r ON r.id = ru.role_id
             LEFT JOIN permission_role pr ON pr.role_id = ru.role_id
             WHERE u.email = ? AND u.isActive = 1 AND u.deleted_at IS NULL
             GROUP BY u.id, u.nome, u.email, u.password, ru.role_id, r.nome"
        );
        $userStmt->bind_param("s", $identificador);
        $userStmt->execute();
        $userRows = $userStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $user = $userRows[0] ?? null;
    } catch (mysqli_sql_exception | RuntimeException $e) {
        error_log('Erro ao ligar ou consultar utilizadores externos: ' . $e->getMessage());
        definir_flash('error', 'Não foi possível iniciar sessão neste momento.');
        header('Location: index.php');
        exit();
    }

    if ($user && password_verify($password, $user['password'])) {
        if (count($userRows) !== 1) {
            error_log('Login remoto recusado: utilizador sem cargo único atribuído.');
            definir_flash('error', 'A conta não tem um perfil de acesso válido.');
            header('Location: index.php');
            exit();
        }

        $role = (int)$user['role_id'];
        $destinos = [
            2 => 'utilizadores/main_utilizadores.php',
            1 => 'gestores/main_gestores.php'
        ];

        if (!isset($destinos[$role])) {
            error_log('Login remoto recusado: role_id sem destino configurado.');
            definir_flash('error', 'A conta não tem um perfil de acesso válido.');
            header('Location: index.php');
            exit();
        }

        iniciar_sessao((int)$user['id'], $user['nome'], $role);
        $_SESSION['email'] = $user['email'];
        $_SESSION['cargo'] = $user['cargo'];
        $_SESSION['permissoes'] = $user['permissoes']
            ? explode(',', $user['permissoes'])
            : [];
        header('Location: ' . $destinos[$role]);
        exit();
    }

    definir_flash('error', 'Email ou palavra-passe incorretos.');
    header("Location: index.php");
    exit();
}

header("Location: index.php");
exit();
?>