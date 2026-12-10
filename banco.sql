-- MeuBolso – script de criação do banco (MySQL)
-- Importar no phpMyAdmin. Usuário inicial: admin@meubolso.com / Admin123


SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS meubolso CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE meubolso;

-- Recria as tabelas do zero
DROP TABLE IF EXISTS time_coracao;
DROP TABLE IF EXISTS historico;
DROP TABLE IF EXISTS despesas;
DROP TABLE IF EXISTS metas;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS contas;
DROP TABLE IF EXISTS usuarios;

-- Usuários do sistema
CREATE TABLE usuarios (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(100)  NOT NULL,
    email           VARCHAR(150)  NOT NULL UNIQUE,
    data_nascimento DATE          NOT NULL,
    renda_mensal    DECIMAL(12,2) NOT NULL DEFAULT 0,
    senha_hash      VARCHAR(255)  NOT NULL,
    criado_em       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Contas
CREATE TABLE contas (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id    INT           NOT NULL,
    apelido       VARCHAR(60)   NOT NULL,
    tipo          ENUM('corrente','poupanca','investimento','carteira') NOT NULL,
    banco         VARCHAR(80)   NOT NULL,
    agencia       VARCHAR(10)   NOT NULL,
    numero        VARCHAR(20)   NOT NULL,
    saldo_inicial DECIMAL(12,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_contas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Categorias de despesa ou receita de cada usuário
CREATE TABLE categorias (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id    INT           NOT NULL,
    codigo        VARCHAR(60)   NOT NULL,
    nome          VARCHAR(60)   NOT NULL,
    tipo          ENUM('despesa','receita') NOT NULL,
    limite_mensal DECIMAL(12,2) NULL,
    cor           CHAR(7)       NOT NULL,
    descricao     VARCHAR(255)  NOT NULL,
    CONSTRAINT fk_categorias_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT uq_categoria_codigo UNIQUE (usuario_id, codigo)
) ENGINE=InnoDB;

-- Despesas
CREATE TABLE despesas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id      INT           NOT NULL,
    conta_id        INT           NOT NULL,
    categoria_id    INT           NOT NULL,
    descricao       VARCHAR(100)  NOT NULL,
    valor           DECIMAL(12,2) NOT NULL,
    data            DATE          NOT NULL,
    forma_pagamento ENUM('dinheiro','pix','debito','credito') NOT NULL,
    parcelas        TINYINT       NOT NULL DEFAULT 1,
    CONSTRAINT fk_despesas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_despesas_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT,
    CONSTRAINT fk_despesas_categoria FOREIGN KEY (categoria_id)
        REFERENCES categorias (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Metas de economia de cada usuário
CREATE TABLE metas (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT           NOT NULL,
    titulo      VARCHAR(100)  NOT NULL,
    valor_alvo  DECIMAL(12,2) NOT NULL,
    valor_atual DECIMAL(12,2) NOT NULL DEFAULT 0,
    data_limite DATE          NOT NULL,
    prioridade  ENUM('baixa','media','alta') NOT NULL,
    CONSTRAINT fk_metas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Histórico de ações
CREATE TABLE historico (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    acao    VARCHAR(100) NOT NULL,
    usuario VARCHAR(100) NOT NULL,
    sucesso BOOLEAN      NOT NULL,
    data    DATETIME     NOT NULL
) ENGINE=InnoDB;

-- Time do coração (atividade em sala): sem chave estrangeira
CREATE TABLE time_coracao (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    time        VARCHAR(100) NOT NULL,
    cod_usuario INT          NOT NULL
) ENGINE=InnoDB;

-- Dados iniciais

INSERT INTO usuarios (id, nome, email, data_nascimento, renda_mensal, senha_hash) VALUES
(1, 'Administrador', 'admin@meubolso.com', '1990-01-01', 5000.00,
 '$2y$10$ekFfus7MupupdLK77eTHCeU4ygPEiK94HgNAdLeVCNYZlm80mirqS');

INSERT INTO contas (usuario_id, apelido, tipo, banco, agencia, numero, saldo_inicial) VALUES
(1, 'Carteira', 'carteira', 'Dinheiro em espécie', '-', '-', 200.00),
(1, 'Conta principal', 'corrente', 'Banco do Brasil', '1234', '12345-6', 1500.00);

INSERT INTO categorias (usuario_id, codigo, nome, tipo, limite_mensal, cor, descricao) VALUES
(1, 'ALIMENTACAO', 'Alimentação', 'despesa', 800.00, '#E53935', 'Mercado, restaurantes e lanches'),
(1, 'TRANSPORTE',  'Transporte',  'despesa', 300.00, '#1E88E5', 'Combustível, ônibus e aplicativos'),
(1, 'LAZER',       'Lazer',       'despesa', 200.00, '#8E24AA', 'Cinema, passeios e streaming'),
(1, 'SALARIO',     'Salário',     'receita', NULL,   '#43A047', 'Salário mensal do trabalho');
