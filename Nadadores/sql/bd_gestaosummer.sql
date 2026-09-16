create database bd_gestaosummer;
use bd_gestaosummer;

create table adminTeste (
    Nome varchar(200) not null,
    Pass varchar(300) not null
);

create table gestores_utilizadores (
    UtilizadorID int auto_increment primary key,
    Nome varchar(150) not null,
    Pass varchar(255) not null,
    Cargo int not null 
);

create table tb_curativos (
    tb_curativosID int auto_increment primary key,
    Praia varchar(225) not null,
    Genero ENUM('M', 'F') not null,
    Idade int not null,
    Hora varchar(20) not null,
    Resumo_incidente varchar(225) not null,
    UtilizadorID int not null,
    DataCriacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    constraint fk_curativo
        foreign key (UtilizadorID) references gestores_utilizadores (UtilizadorID)
        on update cascade on delete restrict
);

create table tb_infantarios (
    InfatarioID int auto_increment primary key,
    Praia varchar(255)  not null,
    Nome varchar(255) not null,
    Numero_kids int not null,
    Numero_educadores varchar(20),
    Frequência varchar(255) not null,
    Periodo varchar(20),
    UtilizadorID int not null,
    DataCriacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    constraint fk_infantario
        foreign key (UtilizadorID) references gestores_utilizadores (UtilizadorID)
        on update cascade on delete restrict
);

create table tb_salvamentos (
    SalvamentoID int auto_increment primary key,
    Praia varchar(225) not null,
    Genero ENUM('M', 'F') not null, 
    Idade int not null,
    Hora varchar(20) not null,
    Breve_descricao varchar (225) not null,
    UtilizadorID int not null,
    DataCriacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    constraint fk_salvamentos
        foreign key (UtilizadorID) references gestores_utilizadores (UtilizadorID)
        on update cascade on delete restrict
);

create table tb_imagem (
    id_imagem int auto_increment primary key,
    UtilizadorID int not null unique,
    caminho varchar(255) not null default 'default_avatar.png',
    DataUpload datetime not null default current_timestamp,
    
    foreign key (UtilizadorID) references gestores_utilizadores (UtilizadorID)
        on update cascade on delete cascade
);

create table Praias (
    PraiaID int AUTO_INCREMENT PRIMARY KEY,
    Nome varchar (225) not null UNIQUE
);

create table Materiais (
    MateriaisID int AUTO_INCREMENT PRIMARY KEY,
    Nome varchar (225) not null UNIQUE
);

create table tb_material (
    MaterialID int auto_increment primary key,
    Quantidade int not null,
    UtilizadorID int not null,
    tb_curativosID int not null,
    material varchar(225) not null,

    foreign key (tb_curativosID) references tb_curativos (tb_curativosID)
        on update cascade on delete cascade
);

DELIMITER $$

CREATE TRIGGER trg_imagem_default_gestor
AFTER INSERT ON gestores_utilizadores
FOR EACH ROW
BEGIN
    INSERT INTO tb_imagem (UtilizadorID, caminho)
    VALUES (NEW.UtilizadorID, 'default_avatar.png');
END$$

DELIMITER ;

Insert into gestores_utilizadores (Nome , Pass, Cargo) VALUES
('Ricardo','123',2),
('Jorge','123',2),
('Kike','123',1),
('Paulo','123',1);

Insert into adminTeste (Nome , Pass) VALUES
('admin','321')