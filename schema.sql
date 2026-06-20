CREATE DATABASE locadora;

USE locadora;

CREATE TABLE cliente (
  id_cliente  INT          NOT NULL AUTO_INCREMENT,
  nome        VARCHAR(100) NOT NULL,
  cpf         VARCHAR(14)  NOT NULL,
  telefone    VARCHAR(15)  NOT NULL,
  cidade      VARCHAR(80)  NOT NULL,
  data_nasc   DATE         NOT NULL,
  PRIMARY KEY (id_cliente)
);

CREATE TABLE veiculo (
  id_veiculo   INT          NOT NULL AUTO_INCREMENT,
  modelo       VARCHAR(80)  NOT NULL,
  placa        VARCHAR(10)  NOT NULL,
  categoria    VARCHAR(30)  NOT NULL,
  valor_diaria DECIMAL(8,2) NOT NULL,
  status       VARCHAR(20)  NOT NULL DEFAULT 'disponivel',
  PRIMARY KEY (id_veiculo)
);

CREATE TABLE aluguel (
  id_aluguel       INT           NOT NULL AUTO_INCREMENT,
  id_cliente       INT           NOT NULL,
  id_veiculo       INT           NOT NULL,
  data_retirada    DATE          NOT NULL,
  data_prevista    DATE          NOT NULL,
  data_devolucao   DATE          DEFAULT NULL,
  dias_contratados INT           NOT NULL,
  dias_reais       INT           DEFAULT NULL,
  valor_bruto      DECIMAL(10,2) NOT NULL DEFAULT 0,
  desconto         DECIMAL(10,2) NOT NULL DEFAULT 0,
  multa            DECIMAL(10,2) NOT NULL DEFAULT 0,
  valor_final      DECIMAL(10,2) NOT NULL DEFAULT 0,
  status           VARCHAR(30)   NOT NULL DEFAULT 'Em andamento',
  PRIMARY KEY (id_aluguel),
  FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
  FOREIGN KEY (id_veiculo) REFERENCES veiculo(id_veiculo)
);