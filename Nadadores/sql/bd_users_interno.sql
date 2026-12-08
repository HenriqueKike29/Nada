CREATE DATABASE IF NOT EXISTS bd_users_interno
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bd_users_interno;

DROP TABLE IF EXISTS permission_role;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    isActive TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_user (
    user_id INT UNSIGNED NOT NULL,
    role_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, role_id),
    KEY idx_role_user_role_id (role_id),
    CONSTRAINT fk_role_user_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_role_user_role
        FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles (id, nome) VALUES
    (1, 'Gestor'),
    (2, 'Utilizador');

INSERT IGNORE INTO users (id, nome, email, password, isActive) VALUES
    (1, 'Ricardo', 'ricardo.utilizador@teste.local', '$2y$10$umt2ZGimkLSi.ouicZF46.aAl9SbrFXgxlG2rbIQoKhl7puIZJmKS', 1),
    (2, 'Kike', 'kike@teste.local', '$2y$10$umt2ZGimkLSi.ouicZF46.aAl9SbrFXgxlG2rbIQoKhl7puIZJmKS', 1),
    (3, 'Jorge', 'jorge.gestor@teste.local', '$2y$10$umt2ZGimkLSi.ouicZF46.aAl9SbrFXgxlG2rbIQoKhl7puIZJmKS', 1),
    (4, 'Ricardo', 'ricardo.gestor@teste.local', '$2y$10$umt2ZGimkLSi.ouicZF46.aAl9SbrFXgxlG2rbIQoKhl7puIZJmKS', 1);

INSERT IGNORE INTO role_user (user_id, role_id) VALUES
    (1, 2),
    (2, 2),
    (3, 1),
    (4, 1);
