<?php
function carregarUtilizadoresExternos(mysqli $bdUsers): array {
    $resultado = $bdUsers->query(
        "SELECT u.id, u.nome, u.email, u.isActive, u.deleted_at, ru.role_id, r.nome AS cargo
         FROM users u
         LEFT JOIN role_user ru ON ru.user_id = u.id
         LEFT JOIN roles r ON r.id = ru.role_id
         ORDER BY u.nome, u.id, ru.role_id"
    );

    $utilizadores = [];
    while ($linha = $resultado->fetch_assoc()) {
        $id = (int)$linha['id'];
        if (!isset($utilizadores[$id])) {
            $utilizadores[$id] = [
                'id' => $id,
                'nome' => (string)$linha['nome'],
                'email' => (string)$linha['email'],
                'ativo' => (int)$linha['isActive'] === 1,
                'eliminado' => $linha['deleted_at'] !== null,
                'role_ids' => [],
                'cargos' => [],
            ];
        }

        if ($linha['role_id'] !== null) {
            $utilizadores[$id]['role_ids'][(int)$linha['role_id']] = (int)$linha['role_id'];
        }
        $cargo = trim((string)($linha['cargo'] ?? ''));
        if ($cargo !== '') {
            $utilizadores[$id]['cargos'][$cargo] = $cargo;
        }
    }

    foreach ($utilizadores as &$utilizador) {
        $utilizador['role_ids'] = array_values($utilizador['role_ids']);
        $utilizador['cargos'] = array_values($utilizador['cargos']);
    }
    unset($utilizador);

    return array_values($utilizadores);
}
