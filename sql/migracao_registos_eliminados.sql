CREATE TABLE IF NOT EXISTS tb_registos_eliminados (
    RegistoEliminadoID BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    Tipo VARCHAR(20) NOT NULL,
    UtilizadorID INT DEFAULT NULL,
    DadosJSON LONGTEXT NOT NULL,
    EliminadoEm DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_registos_eliminados_expiracao (EliminadoEm),
    INDEX idx_registos_eliminados_utilizador (UtilizadorID, EliminadoEm)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
