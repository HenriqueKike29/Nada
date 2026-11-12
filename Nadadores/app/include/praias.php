<?php
function praiaEstaAtiva(mysqli $conn, int $praiaId): bool {
    $stmt = $conn->prepare("SELECT Activa FROM praias WHERE PraiaID = ?");
    if (!$stmt) {
        throw new RuntimeException('Não foi possível verificar o estado da praia.');
    }

    $stmt->bind_param('i', $praiaId);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Não foi possível verificar o estado da praia.');
    }

    $praia = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $praia !== null && (int)$praia['Activa'] === 1;
}
