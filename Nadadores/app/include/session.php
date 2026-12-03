<?php
function inicializar_sessao_segura() {
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

function gerar_token_csrf() {
    inicializar_sessao_segura();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function validar_token_csrf($token) {
    inicializar_sessao_segura();

    if (!is_string($token) || !isset($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

function exigir_token_csrf() {
    inicializar_sessao_segura();

    if (!isset($_POST['csrf_token'])) {
        $_SESSION['erro_formulario'] = 'Token de segurança ausente.';
        return false;
    }

    if (!validar_token_csrf($_POST['csrf_token'])) {
        $_SESSION['erro_formulario'] = 'Token de segurança inválido ou expirado.';
        return false;
    }

    return true;
}

function limpar_texto($valor) {
    return trim((string) $valor);
}

function texto_dentro_limite($valor, $limite) {
    if (!is_string($valor)) {
        return false;
    }

    $resultado = preg_match_all('/./us', $valor, $correspondencias);
    return $resultado !== false && $resultado <= $limite;
}

function texto_tem_minimo($valor, $minimo) {
    if (!is_string($valor)) {
        return false;
    }

    $resultado = preg_match_all('/./us', $valor, $correspondencias);
    return $resultado !== false && $resultado >= $minimo;
}

function definir_flash($tipo, $mensagem) {
    inicializar_sessao_segura();

    if ($tipo === 'error' && isset($_POST['acao']) && is_string($_POST['acao'])) {
        guardar_formulario_antigo($_POST['acao']);
    }

    $_SESSION['flash'] = [
        'tipo' => in_array($tipo, ['success', 'error', 'warning'], true) ? $tipo : 'success',
        'mensagem' => (string) $mensagem
    ];
}

function guardar_formulario_antigo($acao) {
    $campos = [
        'registrar_curativos' => ['praia', 'genero', 'idade', 'hora', 'resumo'],
        'registrar_infantarios' => ['praia', 'nome', 'criancas', 'educadores', 'frequencia', 'periodo'],
        'registrar_salvamentos' => ['praia', 'genero', 'idade', 'hora', 'descricao']
    ];

    if (!isset($campos[$acao])) {
        return;
    }

    $formulario = [];
    foreach ($campos[$acao] as $campo) {
        $valor = $_POST[$campo] ?? null;
        if (is_scalar($valor)) {
            $formulario[$campo] = substr((string)$valor, 0, 4096);
        }
    }

    if ($acao === 'registrar_curativos') {
        foreach (['lista_materiais_json', 'lista_quantidades_json'] as $campo) {
            $json = (string)($_POST[$campo] ?? '[]');
            if (strlen($json) > 65536) {
                continue;
            }
            $dados = json_decode($json, true);
            if (is_array($dados)) {
                $formulario[$campo] = json_encode(array_slice(array_values($dados), 0, 200));
            }
        }
    }

    if ($acao === 'registrar_salvamentos') {
        foreach (['testemunha_nome', 'testemunha_indicativo', 'testemunha_contacto'] as $campo) {
            $valores = $_POST[$campo] ?? [];
            if (!is_array($valores)) {
                continue;
            }

            $formulario[$campo] = [];
            foreach (array_slice($valores, 0, 50) as $valor) {
                $formulario[$campo][] = is_scalar($valor) ? substr((string)$valor, 0, 4096) : '';
            }
        }
    }

    $_SESSION['formulario_antigo'][$acao] = $formulario;
}

function obter_formulario_antigo($acao): array {
    inicializar_sessao_segura();

    $formulario = $_SESSION['formulario_antigo'][$acao] ?? [];
    unset($_SESSION['formulario_antigo'][$acao]);

    return is_array($formulario) ? $formulario : [];
}

function valor_formulario(array $formulario, $campo): string {
    return htmlspecialchars((string)($formulario[$campo] ?? ''), ENT_QUOTES, 'UTF-8');
}

function opcao_formulario_selecionada(array $formulario, $campo, $valor): string {
    return (string)($formulario[$campo] ?? '') === (string)$valor ? ' selected' : '';
}

function obter_flash() {
    inicializar_sessao_segura();

    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    if (($flash['mensagem'] ?? '') === 'O contacto da testemunha deve conter exatamente 9 algarismos.') {
        $flash['mensagem'] = 'O número deve conter 9 caracteres.';
    }

    return $flash;
}

function classe_flash($tipo) {
    $tipoNormalizado = strtolower((string) $tipo);

    if ($tipoNormalizado === 'warning') {
        return 'aviso';
    }

    if ($tipoNormalizado === 'error') {
        return 'erro';
    }

    return 'sucesso';
}

function ler_json_array($campo, $limite = 200) {
    $valor = $_POST[$campo] ?? '[]';
    $dados = json_decode((string) $valor, true);

    if (!is_array($dados)) {
        return [];
    }

    $dados = array_values(array_filter($dados, static function ($item) {
        return $item !== null && $item !== '';
    }));

    return array_slice($dados, 0, $limite);
}

function filtrar_parametros_url(array $dados): array {
    $resultado = [];

    foreach ($dados as $chave => $valor) {
        if ($valor === null || $valor === '') {
            continue;
        }

        if (is_array($valor)) {
            if ($valor === []) {
                continue;
            }

            $resultado[$chave] = $valor;
            continue;
        }

        if (is_string($valor)) {
            $valorLimpo = trim($valor);
            if ($valorLimpo === '') {
                continue;
            }

            $resultado[$chave] = $valorLimpo;
            continue;
        }

        $resultado[$chave] = $valor;
    }

    return $resultado;
}

function validar_genero($valor) {
    $genero = strtoupper(limpar_texto($valor));
    return in_array($genero, ['M', 'F', 'O'], true) ? $genero : '';
}

function validar_idade($valor, $min = 0, $max = 123) {
    $idade = filter_var($valor, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min, 'max_range' => $max]
    ]);

    return $idade !== false ? (int) $idade : null;
}

function validar_numero_positivo($valor, $min = 0) {
    $numero = filter_var($valor, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min]
    ]);

    return $numero !== false ? (int) $numero : null;
}

function idadeIntervaloFromGrupo($grupo) {
    switch (strtolower((string) $grupo)) {
        case 'crianca':
            return [0, 12];
        case 'jovem':
            return [13, 19];
        case 'adulto':
            return [20, 64];
        case 'idoso':
            return [65, 123];
        default:
            return [null, null];
    }
}

function iniciar_sessao($id, $nome, $tipo, $estilo = 0, $data_procura = 0, $ut = "", $cis = "") {
    inicializar_sessao_segura();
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
    inicializar_sessao_segura();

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
<?php
$scriptAtual = basename(str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? ''));
if (strpos($scriptAtual, 'export_') !== 0):
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const caminho = window.location.pathname;
    let destino = null;

    if (caminho.includes('/app/admin/')) {
        destino = caminho.includes('/insercao/') ? '../dashboard.php' : 'dashboard.php';
    } else if (caminho.includes('/app/gestores/')) {
        destino = caminho.includes('/insercao/') ? '../main_gestores.php' : 'main_gestores.php';
    } else if (caminho.includes('/app/utilizadores/')) {
        destino = caminho.includes('/Insercao/') ? '../main_utilizadores.php' : 'main_utilizadores.php';
    }

    if (!destino) return;

    document.querySelectorAll('.logo-painel').forEach(function (logo) {
        logo.style.cursor = 'pointer';
        logo.setAttribute('role', 'link');
        logo.setAttribute('tabindex', '0');
        logo.setAttribute('aria-label', 'Ir para o dashboard');

        logo.addEventListener('click', function () {
            window.location.href = destino;
        });
        logo.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                window.location.href = destino;
            }
        });
    });
});
</script>
<?php endif; ?>
