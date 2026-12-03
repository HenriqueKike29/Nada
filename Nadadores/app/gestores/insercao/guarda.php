<?php
require '../../include/db_connect.php';
require '../../include/session.php';
require_once __DIR__ . '/../../include/testemunhas_salvamentos.php';
require_once __DIR__ . '/../../include/praias.php';
verificar_sessao();
$utilizadorID = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!exigir_token_csrf()) {
        header("Location: inserir_curativos.php");
        exit;
    }

    $acao = limpar_texto($_POST['acao'] ?? '');
    $praiaRecebida = $_POST['praia'] ?? '';
    $praiaId = is_string($praiaRecebida) && ctype_digit($praiaRecebida) ? (int)$praiaRecebida : 0;
    $paginasRegisto = [
        'registrar_curativos' => 'inserir_curativos.php',
        'registrar_infantarios' => 'inserir_infantarios.php',
        'registrar_salvamentos' => 'inserir_salvamentos.php'
    ];
    if (isset($paginasRegisto[$acao]) && $praiaId > 0 && !praiaEstaAtiva($conn, $praiaId)) {
        definir_flash('error', 'A praia escolhida está inativa. Selecione uma praia ativa.');
        header('Location: ' . $paginasRegisto[$acao]);
        exit;
    }

    if ($acao == "registrar_curativos") {
        $genero = validar_genero($_POST['genero'] ?? '');
        $hora = limpar_texto($_POST['hora'] ?? '');
        $idade = validar_idade($_POST['idade'] ?? null, 0, 123);
        $resumo = limpar_texto($_POST['resumo'] ?? '');

        if ($praiaId <= 0 || $genero === '' || $hora === '' || $idade === null || $resumo === '' || !texto_dentro_limite($resumo, 225)) {
            definir_flash('error', 'Dados inválidos para registar o curativo. O resumo deve ter no máximo 225 caracteres.');
            header("location:inserir_curativos.php");
            exit;
        }

        $materiais = ler_json_array('lista_materiais_json');
        $quantidades = ler_json_array('lista_quantidades_json');
        $materiaisValidos = [];
        $total = min(count($materiais), count($quantidades));
        for ($i = 0; $i < $total; $i++) {
            if (!is_scalar($materiais[$i]) || !is_scalar($quantidades[$i])) {
                continue;
            }
            $material = trim((string)$materiais[$i]);
            $quantidade = (int)$quantidades[$i];
            if ($material !== '' && $quantidade > 0) {
                $materiaisValidos[] = ['material' => $material, 'quantidade' => $quantidade];
            }
        }
        if (!$materiaisValidos) {
            definir_flash('error', 'Selecione pelo menos um material para o curativo.');
            header("location:inserir_curativos.php");
            exit;
        }

        if (!$conn->begin_transaction()) {
            definir_flash('error', 'Não foi possível iniciar o registo do salvamento.');
            header("location:inserir_salvamentos.php");
            exit;
        }

        $stmt = $conn->prepare(
        "INSERT INTO tb_curativos (PraiaID, Genero, Idade, Resumo_incidente, UtilizadorID, Hora)
         VALUES (?, ?, ?, ?, ?, ?)"
        );
        if (!$stmt) {
            $conn->rollback();
            definir_flash('error', 'Não foi possível preparar o registo do curativo.');
            header("location:inserir_curativos.php");
            exit;
        }
        $stmt->bind_param("isisis", $praiaId, $genero, $idade, $resumo, $utilizadorID, $hora);
        if (!$stmt->execute()) {
            $conn->rollback();
            definir_flash('error', 'Não foi possível guardar o curativo. Tenta novamente.');
            header("location:inserir_curativos.php");
            exit;
        }
        $curativoID = $conn->insert_id;

        $stmt_material = $conn->prepare(
            "INSERT INTO tb_material (Quantidade, UtilizadorID, tb_curativosID, material)
             VALUES (?, ?, ?, ?)"
        );
        if (!$stmt_material) {
            $conn->rollback();
            definir_flash('error', 'Não foi possível preparar os materiais do curativo.');
            header("location:inserir_curativos.php");
            exit;
        }

        foreach ($materiaisValidos as $itemMaterial) {
            $material = $itemMaterial['material'];
            $quantidade = $itemMaterial['quantidade'];
            $stmt_material->bind_param("iiis", $quantidade, $utilizadorID, $curativoID, $material);
            if (!$stmt_material->execute()) {
                $conn->rollback();
                definir_flash('error', 'Não foi possível guardar os materiais do curativo. Tenta novamente.');
                header("location:inserir_curativos.php");
                exit;
            }
        }
        if (!$conn->commit()) {
            $conn->rollback();
            definir_flash('error', 'Não foi possível concluir o registo do salvamento.');
            header("location:inserir_salvamentos.php");
            exit;
        }
        definir_flash('success', 'Curativo registado com sucesso.');
        header("location:inserir_curativos.php");
        exit;
    }

    if ($acao == "registrar_infantarios") {
        $nome = limpar_texto($_POST['nome'] ?? '');
        $criancas = validar_numero_positivo($_POST['criancas'] ?? null, 0);
        $educadores = validar_numero_positivo($_POST['educadores'] ?? null, 0);
        $frequencia = limpar_texto($_POST['frequencia'] ?? '');
        $periodo = limpar_texto($_POST['periodo'] ?? '');

        if ($praiaId <= 0 || $nome === '' || $criancas === null || $educadores === null || $frequencia === '' || $periodo === '') {
            definir_flash('error', 'Dados inválidos para registar o infantário. Confirma todos os campos.');
            header("location:inserir_infantarios.php");
            exit;
        }

        $stmt = $conn->prepare(
        "INSERT INTO tb_infantarios (PraiaID, Nome, Numero_kids, Numero_educadores, Frequência, Periodo, UtilizadorID) 
         VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        if (!$stmt) {
            definir_flash('error', 'Não foi possível preparar o registo do infantário.');
            header("location:inserir_infantarios.php");
            exit;
        }
        $stmt->bind_param("isiissi", $praiaId, $nome, $criancas, $educadores, $frequencia, $periodo, $utilizadorID);
        if (!$stmt->execute()) {
            definir_flash('error', 'Não foi possível guardar o infantário. Tenta novamente.');
            header("location:inserir_infantarios.php");
            exit;
        }
        definir_flash('success', 'Infantário registado com sucesso.');
        header("location:inserir_infantarios.php");
        exit;
    }

    if ($acao == "registrar_salvamentos") {
        $genero = validar_genero($_POST['genero'] ?? '');
        $idade = validar_idade($_POST['idade'] ?? null, 0, 123);
        $hora = limpar_texto($_POST['hora'] ?? '');
        $descricao = limpar_texto($_POST['descricao'] ?? '');
        $testemunhas = lerTestemunhasSalvamento($_POST, $erroTestemunhas);

        if ($testemunhas === null || $praiaId <= 0 || $genero === '' || $idade === null || $hora === '' || !texto_tem_minimo($descricao, 5) || !texto_dentro_limite($descricao, 225)) {
            definir_flash('error', $erroTestemunhas ?? 'Dados inválidos para registar o salvamento. A descrição deve ter entre 5 e 225 caracteres.');
            header("location:inserir_salvamentos.php");
            exit;
        }

        $conn->begin_transaction();
        $stmt = $conn->prepare(
        "INSERT INTO tb_salvamentos (PraiaID, Genero, Idade, Hora, Breve_descricao, UtilizadorID)
         VALUES (?, ?, ?, ?, ?, ?)"
        );
        if (!$stmt) {
            $conn->rollback();
            definir_flash('error', 'Não foi possível preparar o registo do salvamento.');
            header("location:inserir_salvamentos.php");
            exit;
        }
        $stmt->bind_param("isissi", $praiaId, $genero, $idade, $hora, $descricao, $utilizadorID);
        if (!$stmt->execute()) {
            $stmt->close();
            $conn->rollback();
            definir_flash('error', 'Não foi possível guardar o salvamento. Tenta novamente.');
            header("location:inserir_salvamentos.php");
            exit;
        }
        $salvamentoID = $conn->insert_id;
        $stmt->close();
        if (!guardarTestemunhasSalvamento($conn, $salvamentoID, $testemunhas)) {
            $conn->rollback();
            definir_flash('error', 'Não foi possível guardar as testemunhas do salvamento. Tenta novamente.');
            header("location:inserir_salvamentos.php");
            exit;
        }
        $conn->commit();
        definir_flash('success', 'Salvamento registado com sucesso.');
        header("location:inserir_salvamentos.php");
        exit;
    }
}
?>