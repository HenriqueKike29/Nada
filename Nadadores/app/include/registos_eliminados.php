<?php
function limparRegistosEliminadosExpirados(mysqli $conn): void {
    if (!$conn->query("DELETE FROM tb_registos_eliminados WHERE EliminadoEm <= DATE_SUB(NOW(), INTERVAL 3 DAY)")) {
        throw new RuntimeException('Não foi possível limpar os registos eliminados fora do prazo de recuperação.');
    }
}

function configuracaoRegistoEliminado(string $tipo): array {
    $configuracoes = [
        'curativo' => ['tabela' => 'tb_curativos', 'chave' => 'tb_curativosID'],
        'infantario' => ['tabela' => 'tb_infantarios', 'chave' => 'InfatarioID'],
        'salvamento' => ['tabela' => 'tb_salvamentos', 'chave' => 'SalvamentoID'],
    ];

    if (!isset($configuracoes[$tipo])) {
        throw new InvalidArgumentException('Tipo de registo inválido.');
    }

    return $configuracoes[$tipo];
}

function eliminarRegistoRecuperavel(mysqli $conn, string $tipo, int $id, ?int $utilizadorID = null): bool {
    limparRegistosEliminadosExpirados($conn);
    $configuracao = configuracaoRegistoEliminado($tipo);
    $sql = "SELECT * FROM {$configuracao['tabela']} WHERE {$configuracao['chave']} = ?";
    if ($utilizadorID !== null) {
        $sql .= " AND UtilizadorID = ?";
    }
    $sql .= " FOR UPDATE";

    if (!$conn->begin_transaction()) {
        throw new RuntimeException('Não foi possível iniciar a eliminação recuperável.');
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $conn->rollback();
        throw new RuntimeException('Não foi possível preparar a eliminação do registo.');
    }
    if ($utilizadorID === null) {
        $stmt->bind_param('i', $id);
    } else {
        $stmt->bind_param('ii', $id, $utilizadorID);
    }
    if (!$stmt->execute()) {
        $stmt->close();
        $conn->rollback();
        throw new RuntimeException('Não foi possível carregar o registo para eliminação.');
    }
    $resultado = $stmt->get_result();
    $registo = $resultado->fetch_assoc();
    $stmt->close();
    if (!$registo) {
        $conn->rollback();
        return false;
    }

    $dados = ['registo' => $registo, 'materiais' => [], 'testemunhas' => []];
    if ($tipo === 'curativo') {
        $stmt = $conn->prepare("SELECT material, Quantidade, UtilizadorID FROM tb_material WHERE tb_curativosID = ?");
        if (!$stmt) {
            $conn->rollback();
            throw new RuntimeException('Não foi possível preparar a cópia dos materiais do curativo.');
        }
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            $conn->rollback();
            throw new RuntimeException('Não foi possível copiar os materiais do curativo.');
        }
        $resultado = $stmt->get_result();
        while ($material = $resultado->fetch_assoc()) {
            $dados['materiais'][] = $material;
        }
        $stmt->close();
    } elseif ($tipo === 'salvamento') {
        $stmt = $conn->prepare("SELECT Nome, Indicativo, Contacto FROM tb_salvamento_testemunhas WHERE SalvamentoID = ?");
        if (!$stmt) {
            $conn->rollback();
            throw new RuntimeException('Não foi possível preparar a cópia das testemunhas do salvamento.');
        }
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            $conn->rollback();
            throw new RuntimeException('Não foi possível copiar as testemunhas do salvamento.');
        }
        $resultado = $stmt->get_result();
        while ($testemunha = $resultado->fetch_assoc()) {
            $dados['testemunhas'][] = $testemunha;
        }
        $stmt->close();
    }

    $json = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        $conn->rollback();
        throw new RuntimeException('Não foi possível preparar a cópia recuperável do registo.');
    }

    $proprietarioID = $registo['UtilizadorID'] === null ? null : (int)$registo['UtilizadorID'];
    $stmt = $conn->prepare("INSERT INTO tb_registos_eliminados (Tipo, UtilizadorID, DadosJSON) VALUES (?, ?, ?)");
    if (!$stmt) {
        $conn->rollback();
        throw new RuntimeException('Não foi possível guardar a cópia recuperável do registo.');
    }
    $stmt->bind_param('sis', $tipo, $proprietarioID, $json);
    if (!$stmt->execute()) {
        $stmt->close();
        $conn->rollback();
        throw new RuntimeException('Não foi possível guardar a cópia recuperável do registo.');
    }
    $stmt->close();

    $sql = "DELETE FROM {$configuracao['tabela']} WHERE {$configuracao['chave']} = ?";
    if ($utilizadorID !== null) {
        $sql .= " AND UtilizadorID = ?";
    }
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $conn->rollback();
        throw new RuntimeException('Não foi possível concluir a eliminação do registo.');
    }
    if ($utilizadorID === null) {
        $stmt->bind_param('i', $id);
    } else {
        $stmt->bind_param('ii', $id, $utilizadorID);
    }
    if (!$stmt->execute() || $stmt->affected_rows !== 1) {
        $stmt->close();
        $conn->rollback();
        throw new RuntimeException('Não foi possível concluir a eliminação do registo.');
    }
    $stmt->close();

    if (!$conn->commit()) {
        $conn->rollback();
        throw new RuntimeException('Não foi possível concluir a eliminação recuperável.');
    }

    return true;
}

function executarComParametros(mysqli_stmt $stmt, string $tipos, array &$parametros): bool {
    $argumentos = [$tipos];
    foreach ($parametros as $indice => &$parametro) {
        $argumentos[] = &$parametro;
    }
    unset($parametro);

    return call_user_func_array([$stmt, 'bind_param'], $argumentos) && $stmt->execute();
}

function restaurarRegistoEliminado(mysqli $conn, int $id, ?int $utilizadorID = null): bool {
    limparRegistosEliminadosExpirados($conn);
    if (!$conn->begin_transaction()) {
        throw new RuntimeException('Não foi possível iniciar a recuperação do registo.');
    }

    $sql = "SELECT RegistoEliminadoID, Tipo, UtilizadorID, DadosJSON FROM tb_registos_eliminados WHERE RegistoEliminadoID = ? AND EliminadoEm > DATE_SUB(NOW(), INTERVAL 3 DAY)";
    if ($utilizadorID !== null) {
        $sql .= " AND UtilizadorID = ?";
    }
    $sql .= " FOR UPDATE";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $conn->rollback();
        throw new RuntimeException('Não foi possível preparar a recuperação do registo.');
    }
    if ($utilizadorID === null) {
        $stmt->bind_param('i', $id);
    } else {
        $stmt->bind_param('ii', $id, $utilizadorID);
    }
    if (!$stmt->execute()) {
        $stmt->close();
        $conn->rollback();
        throw new RuntimeException('Não foi possível carregar o registo para recuperação.');
    }
    $resultado = $stmt->get_result();
    $eliminado = $resultado->fetch_assoc();
    $stmt->close();
    if (!$eliminado) {
        $conn->commit();
        return false;
    }

    $configuracao = configuracaoRegistoEliminado($eliminado['Tipo']);
    $dados = json_decode($eliminado['DadosJSON'], true);
    if (!is_array($dados) || !is_array($dados['registo'] ?? null)) {
        throw new RuntimeException('A cópia do registo eliminado está inválida.');
    }
    $registo = $dados['registo'];

    $colunasPorTipo = [
        'curativo' => ['PraiaID', 'Genero', 'Idade', 'Resumo_incidente', 'UtilizadorID', 'DataCriacao', 'Hora'],
        'infantario' => ['PraiaID', 'Nome', 'Numero_kids', 'Numero_educadores', 'Frequência', 'Periodo', 'UtilizadorID', 'DataCriacao'],
        'salvamento' => ['PraiaID', 'Genero', 'Idade', 'Hora', 'Breve_descricao', 'UtilizadorID', 'DataCriacao'],
    ];
    $tiposPorTipo = ['curativo' => 'isisiss', 'infantario' => 'isisssis', 'salvamento' => 'isissis'];
    $colunas = $colunasPorTipo[$eliminado['Tipo']];
    $valores = [];
    foreach ($colunas as $coluna) {
        if (!array_key_exists($coluna, $registo)) {
            throw new RuntimeException('Faltam dados necessários para recuperar o registo.');
        }
        $valores[] = $registo[$coluna];
    }

    $nomesColunas = implode(', ', $colunas);
    $marcadores = implode(', ', array_fill(0, count($colunas), '?'));
    $stmt = $conn->prepare("INSERT INTO {$configuracao['tabela']} ({$nomesColunas}) VALUES ({$marcadores})");
    if (!$stmt) {
        $conn->rollback();
        throw new RuntimeException('Não foi possível preparar a recuperação do registo.');
    }
    if (!executarComParametros($stmt, $tiposPorTipo[$eliminado['Tipo']], $valores)) {
        $stmt->close();
        $conn->rollback();
        throw new RuntimeException('Não foi possível restaurar o registo.');
    }
    $novoID = (int)$conn->insert_id;
    $stmt->close();

    if ($eliminado['Tipo'] === 'curativo') {
        $materiais = is_array($dados['materiais'] ?? null) ? $dados['materiais'] : [];
        if ($materiais) {
            $stmtMaterial = $conn->prepare("INSERT INTO tb_material (Quantidade, UtilizadorID, tb_curativosID, material) VALUES (?, ?, ?, ?)");
            if (!$stmtMaterial) {
                $conn->rollback();
                throw new RuntimeException('Não foi possível preparar a recuperação dos materiais.');
            }
            foreach ($materiais as $material) {
                $quantidade = (int)($material['Quantidade'] ?? 0);
                $materialUtilizadorID = $material['UtilizadorID'] ?? null;
                $nomeMaterial = (string)($material['material'] ?? '');
                $stmtMaterial->bind_param('iiis', $quantidade, $materialUtilizadorID, $novoID, $nomeMaterial);
                if (!$stmtMaterial->execute()) {
                    $stmtMaterial->close();
                    $conn->rollback();
                    throw new RuntimeException('Não foi possível restaurar os materiais do curativo.');
                }
            }
            $stmtMaterial->close();
        }
    } elseif ($eliminado['Tipo'] === 'salvamento') {
        $testemunhas = is_array($dados['testemunhas'] ?? null) ? $dados['testemunhas'] : [];
        if ($testemunhas) {
            $stmtTestemunha = $conn->prepare("INSERT INTO tb_salvamento_testemunhas (SalvamentoID, Nome, Indicativo, Contacto) VALUES (?, ?, ?, ?)");
            if (!$stmtTestemunha) {
                $conn->rollback();
                throw new RuntimeException('Não foi possível preparar a recuperação das testemunhas.');
            }
            foreach ($testemunhas as $testemunha) {
                $nome = (string)($testemunha['Nome'] ?? '');
                $indicativo = (string)($testemunha['Indicativo'] ?? '+351');
                $contacto = (string)($testemunha['Contacto'] ?? '');
                $stmtTestemunha->bind_param('isss', $novoID, $nome, $indicativo, $contacto);
                if (!$stmtTestemunha->execute()) {
                    $stmtTestemunha->close();
                    $conn->rollback();
                    throw new RuntimeException('Não foi possível restaurar as testemunhas do salvamento.');
                }
            }
            $stmtTestemunha->close();
        }
    }

    $stmt = $conn->prepare("DELETE FROM tb_registos_eliminados WHERE RegistoEliminadoID = ?");
    if (!$stmt) {
        $conn->rollback();
        throw new RuntimeException('Não foi possível remover a cópia recuperada.');
    }
    $eliminadoID = (int)$eliminado['RegistoEliminadoID'];
    $stmt->bind_param('i', $eliminadoID);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) {
        $stmt->close();
        $conn->rollback();
        throw new RuntimeException('Não foi possível concluir a recuperação do registo.');
    }
    $stmt->close();

    if (!$conn->commit()) {
        $conn->rollback();
        throw new RuntimeException('Não foi possível concluir a recuperação do registo.');
    }

    return true;
}

function obterRegistosEliminados(mysqli $conn, ?int $utilizadorID = null): array {
    limparRegistosEliminadosExpirados($conn);
    $sql = "SELECT RegistoEliminadoID, Tipo, EliminadoEm, DadosJSON FROM tb_registos_eliminados WHERE EliminadoEm > DATE_SUB(NOW(), INTERVAL 3 DAY)";
    if ($utilizadorID !== null) {
        $sql .= " AND UtilizadorID = ?";
    }
    $sql .= " ORDER BY EliminadoEm DESC";

    if ($utilizadorID === null) {
        $resultado = $conn->query($sql);
    } else {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Não foi possível carregar os registos eliminados.');
        }
        $stmt->bind_param('i', $utilizadorID);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível carregar os registos eliminados.');
        }
        $resultado = $stmt->get_result();
    }

    if (!$resultado) {
        throw new RuntimeException('Não foi possível carregar os registos eliminados.');
    }
    $registos = [];
    while ($registo = $resultado->fetch_assoc()) {
        $registos[] = $registo;
    }
    if (isset($stmt)) {
        $stmt->close();
    }
    return $registos;
}

function resumoRegistoEliminado(array $eliminado): string {
    $dados = json_decode((string)($eliminado['DadosJSON'] ?? ''), true);
    $registo = is_array($dados) ? ($dados['registo'] ?? []) : [];

    if ($eliminado['Tipo'] === 'curativo') {
        return 'Curativo — ' . (string)($registo['Resumo_incidente'] ?? '');
    }
    if ($eliminado['Tipo'] === 'infantario') {
        return 'Infantário — ' . (string)($registo['Nome'] ?? '');
    }
    if ($eliminado['Tipo'] === 'salvamento') {
        return 'Salvamento — ' . (string)($registo['Breve_descricao'] ?? '');
    }
    return 'Registo eliminado';
}

function renderizarRegistosEliminados(array $registos, string $urlRestauro): string {
    if (!$registos) {
        return '';
    }

    ob_start();
    ?>
    <section class="registos-eliminados" aria-labelledby="registos-eliminados-titulo">
        <div class="registos-eliminados-cabecalho">
            <div>
                <h2 id="registos-eliminados-titulo">Eliminados recentemente</h2>
                <p>Pode recuperar estes registos durante 3 dias após a eliminação.</p>
            </div>
            <span class="registos-eliminados-prazo">Recuperação até 3 dias</span>
        </div>
        <div class="registos-eliminados-lista">
            <?php foreach ($registos as $eliminado): ?>
                <?php
                $eliminadoEm = new DateTimeImmutable($eliminado['EliminadoEm']);
                $expiraEm = $eliminadoEm->modify('+3 days');
                ?>
                <article class="registo-eliminado">
                    <div class="registo-eliminado-detalhe">
                        <strong><?= htmlspecialchars(resumoRegistoEliminado($eliminado), ENT_QUOTES, 'UTF-8') ?></strong>
                        <span>Eliminado em <?= htmlspecialchars($eliminadoEm->format('d/m/Y H:i'), ENT_QUOTES, 'UTF-8') ?> · recuperável até <?= htmlspecialchars($expiraEm->format('d/m/Y H:i'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <form action="<?= htmlspecialchars($urlRestauro, ENT_QUOTES, 'UTF-8') ?>" method="POST">
                        <input type="hidden" name="id" value="<?= (int)$eliminado['RegistoEliminadoID'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(gerar_token_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn-restaurar-registo">Recuperar</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return (string)ob_get_clean();
}
?>
