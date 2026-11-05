create database if not exists bd_gestaosummer;
use bd_gestaosummer;

create table adminteste (
    Nome varchar(200) not null,
    Pass varchar(300) not null
);

create table gestores_utilizadores (
    UtilizadorID int auto_increment primary key,
    Nome varchar(150) not null,
    Pass varchar(255) not null,
    Cargo int not null
);

create table praias (
    PraiaID int auto_increment primary key,
    Nome varchar(225) not null unique,
    Activa tinyint(1) not null default 1
);

create table tb_curativos (
    tb_curativosID int auto_increment primary key,
    PraiaID int not null,
    Genero ENUM('M', 'F') not null,
    Idade int not null,
    Resumo_incidente varchar(225) not null,
    UtilizadorID int default null,
    DataCriacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Hora varchar(20) not null,
    constraint fk_curativo
        foreign key (UtilizadorID) references gestores_utilizadores (UtilizadorID)
        on update cascade,
    constraint fk_curativo_praia
        foreign key (PraiaID) references praias (PraiaID)
        on update cascade on delete restrict,
    constraint chk_idade_curativo check (Idade >= 0 and Idade <= 123)
);

create table tb_infantarios (
    InfatarioID int auto_increment primary key,
    PraiaID int not null,
    Nome varchar(255) not null,
    Numero_kids int not null,
    Numero_educadores varchar(20) default null,
    Frequência varchar(255) not null,
    Periodo varchar(20) not null,
    UtilizadorID int default null,
    DataCriacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    constraint fk_infantario
        foreign key (UtilizadorID) references gestores_utilizadores (UtilizadorID)
        on update cascade,
    constraint fk_infantario_praia
        foreign key (PraiaID) references praias (PraiaID)
        on update cascade on delete restrict
);

create table tb_salvamentos (
    SalvamentoID int auto_increment primary key,
    PraiaID int not null,
    Genero ENUM('M', 'F') not null,
    Idade int not null,
    Hora varchar(6) not null,
    Breve_descricao varchar(225) not null,
    UtilizadorID int default null,
    DataCriacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    constraint fk_salvamentos
        foreign key (UtilizadorID) references gestores_utilizadores (UtilizadorID)
        on update cascade,
    constraint fk_salvamento_praia
        foreign key (PraiaID) references praias (PraiaID)
        on update cascade on delete restrict
);

create table tb_salvamento_testemunhas (
    TestemunhaID int auto_increment primary key,
    SalvamentoID int not null,
    Nome varchar(255) not null,
    Contacto varchar(9) not null,
    constraint fk_testemunha_salvamento
        foreign key (SalvamentoID) references tb_salvamentos (SalvamentoID)
        on update cascade on delete cascade
);

create table tb_imagem (
    id_imagem int auto_increment primary key,
    UtilizadorID int not null unique,
    caminho varchar(255) not null default 'default_avatar.png',
    DataUpload datetime not null default current_timestamp,

    constraint tb_imagem_ibfk_1
        foreign key (UtilizadorID) references gestores_utilizadores (UtilizadorID)
        on update cascade on delete cascade
);

create table materiais (
    MateriaisID int auto_increment primary key,
    Nome varchar(225) not null unique
);

create table tb_material (
    MaterialID int auto_increment primary key,
    Quantidade int not null,
    UtilizadorID int default null,
    tb_curativosID int not null,
    material varchar(225) not null default '',

    key tb_curativosID (tb_curativosID),
    constraint tb_material_ibfk_1
        foreign key (tb_curativosID) references tb_curativos (tb_curativosID)
        on update cascade on delete cascade
);

create table tb_registos_eliminados (
    RegistoEliminadoID bigint unsigned not null auto_increment primary key,
    Tipo varchar(20) not null,
    UtilizadorID int default null,
    DadosJSON longtext not null,
    EliminadoEm datetime not null default current_timestamp,
    index idx_registos_eliminados_expiracao (EliminadoEm),
    index idx_registos_eliminados_utilizador (UtilizadorID, EliminadoEm)
) engine=InnoDB default charset=utf8mb4;

DELIMITER $$

CREATE TRIGGER trg_imagem_default_gestor
AFTER INSERT ON gestores_utilizadores
FOR EACH ROW
BEGIN
    INSERT INTO tb_imagem (UtilizadorID, caminho)
    VALUES (NEW.UtilizadorID, 'default_avatar.png');
END$$

DELIMITER ;

INSERT INTO gestores_utilizadores (Nome, Pass, Cargo) VALUES
('Ricardo', '$2y$10$YYGkuUTC3gfWNyvYVXAKE.w0XFead/G0bru83caRRkIfn2uFBzoOm', 2),
('Jorge', '$2y$10$YYGkuUTC3gfWNyvYVXAKE.w0XFead/G0bru83caRRkIfn2uFBzoOm', 2),
('Kike', '$2y$10$YYGkuUTC3gfWNyvYVXAKE.w0XFead/G0bru83caRRkIfn2uFBzoOm', 1),
('Paulo', '$2y$10$YYGkuUTC3gfWNyvYVXAKE.w0XFead/G0bru83caRRkIfn2uFBzoOm', 1);

INSERT INTO adminteste (Nome, Pass) VALUES
('admin', '$2y$10$aKv45vYsw/qBLx2d4ItaCegG5hdDO3JbApr16fNKqUkRb89ZMVuD.');