# Locadora de Veículos

Sistema web em PHP para gestão de locadora de veículos, com cadastro de clientes e veículos, controle de aluguéis, devoluções e relatórios financeiros.

Projeto desenvolvido para portfólio, destacando aplicação de regras de negócio, integridade relacional e UX em PHP + MySQL.

![PHP](https://img.shields.io/badge/PHP-8-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

---

## Visão geral

Sistema completo de back-office para uma locadora, com:

- cadastro e gestão de clientes e veículos
- controle de aluguéis e devoluções
- cálculo de descontos e multas
- relatórios de desempenho por cliente, veículo e locação

## Demonstração

As imagens abaixo mostram o sistema em execução.

| Painel principal | Cadastro de veículos |
|---|---|
| ![Painel principal](docs/screenshot-dashboard.png) | ![Veículos](docs/screenshot-veiculos.png) |

| Aluguéis | Relatório de clientes |
|---|---|
| ![Aluguéis](docs/screenshot-alugueis.png) | ![Relatório](docs/screenshot-relatorio.png) |

---

## Funcionalidades

- **Clientes** — cadastro, edição e exclusão (bloqueada se houver aluguéis vinculados); máscara automática de CPF e telefone no formulário.
- **Veículos** — cadastro, edição de status/diária e exclusão (mesma proteção de integridade).
- **Aluguéis**
  - Registro de retirada com cálculo automático de dias contratados.
  - Bloqueio de aluguel para veículo indisponível.
  - Bloqueio de novo aluguel se o cliente já tiver um aluguel em andamento.
  - Registro de devolução com cálculo de multa por atraso (20% sobre a diária × dias de atraso).
  - Atualização automática do status do veículo (disponível ↔ alugado).
- **Regras de desconto** aplicadas no momento da locação:
  - Por fidelidade: 5% (3+ locações), 10% (5+), 15% (10+).
  - Por duração: 10% (acima de 7 dias), 15% (acima de 15 dias).
  - O sistema aplica o **maior** desconto entre os dois critérios.
- **Relatórios** com filtro por mês/ano:
  - Por cliente: total de locações, dias alugados, ticket médio, classificação (Regular / Fiel / Premium).
  - Por veículo: receita bruta/líquida, multas geradas, taxa de ocupação no período.
  - Por locação: visão detalhada de cada aluguel no mês selecionado.

## Tech stack

- **Back-end:** PHP 8 (procedural) + MySQLi
- **Banco de dados:** MySQL / MariaDB
- **Front-end:** HTML5 + CSS3
- **Dev:** XAMPP

## Estrutura do projeto

```
locadora/
├── conexao.php      # conexão com banco via MySQLi
├── index.php        # painel inicial
├── clientes.php     # CRUD de clientes
├── veiculos.php     # CRUD de veículos
├── alugueis.php     # controle de aluguéis e devoluções
├── relatorios.php   # painel de relatórios por período
├── style.css        # estilos do sistema
└── schema.sql       # estrutura do banco de dados
```

## Modelo de dados

O sistema utiliza três tabelas principais:

```
cliente ──┐
          ├──< aluguel >──┐
veiculo ──┘               │
```

- `cliente (1) ──< (N) aluguel`
- `veiculo (1) ──< (N) aluguel`

Cada aluguel está associado a um cliente e a um veículo. A exclusão é bloqueada quando há aluguéis vinculados, preservando a consistência do histórico.

## Como executar localmente

### Requisitos

- XAMPP (Apache + PHP 8 + MySQL)
- Navegador web

### Passos

1. Clone o repositório dentro da pasta `htdocs` do XAMPP:
   ```bash
   git clone https://github.com/alekxnv/locadora-veiculos.git
   ```
2. Inicie Apache e MySQL no painel do XAMPP.
3. Importe o script `schema.sql` no phpMyAdmin ou execute no terminal:
   ```bash
   mysql -u root -p < schema.sql
   ```
4. Abra no navegador:
   ```
   http://localhost/locadora-veiculos/
   ```

> O arquivo `conexao.php` está configurado para o usuário padrão do XAMPP (`root`, sem senha). Ajuste conforme o seu ambiente.

## Decisões de projeto

- **PHP procedural:** mantido para garantir um código simples e alinhado a projetos acadêmicos.
- **Validação básica em PHP:** evita entradas inválidas e minimiza riscos de SQL Injection.
- **Regras de negócio no servidor:** descontos e multas calculados no backend garantem consistência.
- **Proteção de integridade:** exclusões de clientes e veículos são bloqueadas quando existem aluguéis associados.

## Possíveis evoluções

- [ ] Migrar para PDO com prepared statements
- [ ] Autenticação de usuários e controle de sessões
- [ ] Paginação em listagens
- [ ] Exportação de relatórios em PDF/CSV
- [ ] Adição de testes automatizados

## Autor

**Alexsander de Lima Neneve**
Estudante de Engenharia de Software — UniBrasil

- GitHub: https://github.com/alekxnv
- LinkedIn: https://linkedin.com/in/alexsanderneneve

---

<sub>Projeto desenvolvido para fins acadêmicos.</sub>