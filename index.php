<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Locadora de Veículos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Locadora de Veículos</h1>

    <div class="dashboard">
        <a class="card-modulo" href="clientes.php">
            <span class="card-eyebrow">Cadastro</span>
            <h3>Clientes</h3>
            <p>Cadastre, edite e consulte os clientes da locadora.</p>
            <span class="card-links">
                <span>Listar / Cadastrar →</span>
            </span>
        </a>

        <a class="card-modulo" href="veiculos.php">
            <span class="card-eyebrow">Cadastro</span>
            <h3>Veículos</h3>
            <p>Gerencie a frota: modelo, placa, categoria e diária.</p>
            <span class="card-links">
                <span>Listar / Cadastrar →</span>
            </span>
        </a>

        <a class="card-modulo" href="alugueis.php">
            <span class="card-eyebrow">Operação</span>
            <h3>Aluguéis</h3>
            <p>Registre novas locações e controle devoluções.</p>
            <span class="card-links">
                <span>Listar / Novo aluguel →</span>
            </span>
        </a>

        <div class="card-modulo" style="cursor:default;">
            <span class="card-eyebrow">Relatórios</span>
            <h3>Relatórios</h3>
            <p>Visões consolidadas para análise rápida.</p>
            <span class="card-links">
                <a href="relatorios.php?tipo=clientes">Clientes</a>
                <a href="relatorios.php?tipo=veiculos">Veículos</a>
                <a href="relatorios.php?tipo=locacoes">Locações</a>
            </span>
        </div>
    </div>

    <div class="rodape">
        <span class="autor">Desenvolvido por Alexsander de Lima Neneve</span>
        <a href="https://github.com/alekxnv" target="_blank" rel="noopener">github.com/alekxnv</a>
    </div>
</div>
</body>
</html>
