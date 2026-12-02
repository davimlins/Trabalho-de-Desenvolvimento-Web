-- Importe no phpMyAdmin (aba Importar) ou rode: mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS loja_informatica CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loja_informatica;

DROP TABLE IF EXISTS mensagens;
DROP TABLE IF EXISTS produtos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS categorias;


CREATE TABLE categorias (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nome      VARCHAR(60)  NOT NULL,
  descricao VARCHAR(200) NOT NULL DEFAULT '',
  UNIQUE KEY uq_categorias_nome (nome)
) ENGINE=InnoDB;

CREATE TABLE produtos (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nome         VARCHAR(120)  NOT NULL,
  descricao    VARCHAR(500)  NOT NULL DEFAULT '',
  preco        DECIMAL(10,2) NOT NULL,
  estoque      INT UNSIGNED  NOT NULL DEFAULT 0,
  categoria_id INT UNSIGNED  NOT NULL,
  criado_em    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_produtos_categoria FOREIGN KEY (categoria_id)
    REFERENCES categorias (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE clientes (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nome       VARCHAR(100) NOT NULL,
  cpf        VARCHAR(14)  NULL,
  email      VARCHAR(120) NOT NULL,
  telefone   VARCHAR(15)  NULL,
  senha_hash VARCHAR(255) NULL,
  perfil     ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
  criado_em  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_clientes_email (email),
  UNIQUE KEY uq_clientes_cpf (cpf)
) ENGINE=InnoDB;

CREATE TABLE mensagens (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nome      VARCHAR(100) NOT NULL,
  email     VARCHAR(120) NOT NULL,
  assunto   VARCHAR(60)  NOT NULL,
  mensagem  VARCHAR(500) NOT NULL,
  criado_em TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- DADOS DE EXEMPLO

INSERT INTO categorias (nome, descricao) VALUES
  ('Notebooks',   'Portáteis para estudo, trabalho e jogos'),
  ('Hardware',    'Peças e componentes'),
  ('Periféricos', 'Teclados, mouses e monitores');

INSERT INTO produtos (nome, descricao, preco, estoque, categoria_id) VALUES
  ('Notebook 15,6" i5 16GB', '', 3499.00,  8, 1),
  ('Notebook 14" Ryzen 5',   '', 3199.00,  5, 1),
  ('SSD NVMe 1TB',           '',  429.00, 25, 2),
  ('Placa de vídeo 8GB',     '', 2199.00,  0, 2),
  ('Memória RAM 16GB DDR4',  '',  289.00, 40, 2),
  ('Monitor 24" Full HD',    '',  749.00, 12, 3),
  ('Teclado mecânico ABNT2', '',  259.00, 15, 3),
  ('Mouse sem fio',          '',   89.00, 30, 3);

-- A senha dos dois usuários abaixo é "password". Troque depois pelo painel de administração.
INSERT INTO clientes (nome, cpf, email, telefone, senha_hash, perfil) VALUES
  ('Administrador', '111.444.777-35', 'admin@techbancada.com', NULL,
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
  ('Maria Souza',   '529.982.247-25', 'maria@email.com', '(41) 99999-0000',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cliente');
