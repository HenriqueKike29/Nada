<?php

function lerTestemunhasSalvamento(array $dados, ?string &$erro): ?array
{
    $nomes = $dados['testemunha_nome'] ?? [];
    $contactos = $dados['testemunha_contacto'] ?? [];
    if (!is_array($nomes) || !is_array($contactos) || count($nomes) !== count($contactos)) {
        $erro = 'Os dados das testemunhas são inválidos.';
        return null;
    }

    $testemunhas = [];
    foreach ($nomes as $indice => $nomeRecebido) {
        $contactoRecebido = $contactos[$indice] ?? null;
        if (!is_string($nomeRecebido) || !is_string($contactoRecebido)) {
            $erro = 'Os dados das testemunhas são inválidos.';
            return null;
        }

        $nome = trim($nomeRecebido);
        $contacto = trim($contactoRecebido);

        if ($nome === '' && $contacto === '') {
            continue;
        }
        if ($nome === '' || $contacto === '') {
            $erro = 'Preenche o nome e o contacto de cada testemunha adicionada.';
            return null;
        }
        if (!preg_match('/^[0-9]{9}$/D', $contacto)) {
            $erro = 'O numero deve conter 9 caracteres.';
            return null;
        }

        $tamanhoNome = preg_match_all('/./us', $nome);
        if ($tamanhoNome === false || $tamanhoNome > 255) {
            $erro = 'O nome da testemunha não pode exceder 255 caracteres.';
            return null;
        }

        $testemunhas[] = ['nome' => $nome, 'contacto' => $contacto];
    }

    return $testemunhas;
}

function guardarTestemunhasSalvamento(mysqli $conn, int $salvamentoID, array $testemunhas): bool
{
    if (!$testemunhas) {
        return true;
    }

    $stmt = $conn->prepare(
        'INSERT INTO tb_salvamento_testemunhas (SalvamentoID, Nome, Contacto) VALUES (?, ?, ?)'
    );
    if (!$stmt) {
        return false;
    }

    foreach ($testemunhas as $testemunha) {
        $stmt->bind_param('iss', $salvamentoID, $testemunha['nome'], $testemunha['contacto']);
        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }
    }

    $stmt->close();
    return true;
}
