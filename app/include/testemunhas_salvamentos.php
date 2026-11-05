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
    $paresTestemunhas = [];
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
            $erro = 'O número deve conter 9 caracteres.';
            return null;
        }

        $tamanhoNome = preg_match_all('/./us', $nome);
        if ($tamanhoNome === false || $tamanhoNome > 255) {
            $erro = 'O nome da testemunha não pode exceder 255 caracteres.';
            return null;
        }

        $nomeNormalizado = preg_replace('/\s+/u', ' ', $nome);
        if ($nomeNormalizado === null) {
            $erro = 'Os dados das testemunhas são inválidos.';
            return null;
        }
        $nomeNormalizado = function_exists('mb_strtolower')
            ? mb_strtolower($nomeNormalizado, 'UTF-8')
            : strtolower($nomeNormalizado);
        $chaveTestemunha = $nomeNormalizado . "\0" . $contacto;
        if (isset($paresTestemunhas[$chaveTestemunha])) {
            $erro = 'A mesma testemunha não pode ser adicionada mais do que uma vez no mesmo salvamento.';
            return null;
        }
        $paresTestemunhas[$chaveTestemunha] = true;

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

function carregarTestemunhasPorSalvamento(mysqli $conn, ?int $utilizadorID = null): array
{
    if ($utilizadorID === null) {
        $result = $conn->query(
            'SELECT testemunhas.SalvamentoID, testemunhas.Nome, testemunhas.Contacto
             FROM tb_salvamento_testemunhas AS testemunhas
             INNER JOIN tb_salvamentos AS salvamentos ON salvamentos.SalvamentoID = testemunhas.SalvamentoID
             ORDER BY testemunhas.SalvamentoID, testemunhas.TestemunhaID'
        );
    } else {
        $stmt = $conn->prepare(
            'SELECT testemunhas.SalvamentoID, testemunhas.Nome, testemunhas.Contacto
             FROM tb_salvamento_testemunhas AS testemunhas
             INNER JOIN tb_salvamentos AS salvamentos ON salvamentos.SalvamentoID = testemunhas.SalvamentoID
             WHERE salvamentos.UtilizadorID = ?
             ORDER BY testemunhas.SalvamentoID, testemunhas.TestemunhaID'
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível carregar as testemunhas dos salvamentos.');
        }
        $stmt->bind_param('i', $utilizadorID);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível carregar as testemunhas dos salvamentos.');
        }
        $result = $stmt->get_result();
    }

    if (!$result) {
        throw new RuntimeException('Não foi possível carregar as testemunhas dos salvamentos.');
    }

    $testemunhasPorSalvamento = [];
    while ($row = $result->fetch_assoc()) {
        $testemunhasPorSalvamento[(int)$row['SalvamentoID']][] = [
            'nome' => $row['Nome'],
            'contacto' => $row['Contacto']
        ];
    }

    if (isset($stmt)) {
        $stmt->close();
    }

    return $testemunhasPorSalvamento;
}
