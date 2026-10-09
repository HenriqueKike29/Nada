use bd_gestaosummer;

create table if not exists tb_salvamento_testemunhas (
    TestemunhaID int auto_increment primary key,
    SalvamentoID int not null,
    Nome varchar(255) not null,
    Contacto varchar(9) not null,
    constraint fk_testemunha_salvamento
        foreign key (SalvamentoID) references tb_salvamentos (SalvamentoID)
        on update cascade on delete cascade
);

alter table tb_salvamento_testemunhas
    modify Contacto varchar(9) not null;
