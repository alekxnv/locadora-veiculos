<?php
require_once 'conexao.php';

$tipo = $_GET['tipo'] ?? 'clientes';
$mes  = isset($_GET['mes']) ? (int)$_GET['mes'] : date('m');
$ano  = isset($_GET['ano']) ? (int)$_GET['ano'] : date('Y');
$filtrado = isset($_GET['mes'], $_GET['ano']);

$titulos_tipo = [
    'clientes' => 'Clientes',
    'veiculos' => 'Veículos',
    'locacoes' => 'Locações',
];
$titulo_tipo = $titulos_tipo[$tipo] ?? ucfirst($tipo);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de <?= $titulo_tipo ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Relatório de <?= $titulo_tipo ?></h1>

    <nav class="abas"><ul>
        <li><a class="<?= $tipo === 'clientes' ? 'ativo' : '' ?>" href="relatorios.php?tipo=clientes">Clientes</a></li>
        <li><a class="<?= $tipo === 'veiculos' ? 'ativo' : '' ?>" href="relatorios.php?tipo=veiculos">Veículos</a></li>
        <li><a class="<?= $tipo === 'locacoes' ? 'ativo' : '' ?>" href="relatorios.php?tipo=locacoes">Locações</a></li>
    </ul></nav>

    <form method="GET" class="filtro">
        <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo) ?>">
        <div>
            <label>Mês</label>
            <input type="number" name="mes" min="1" max="12" value="<?= $mes ?>" required>
        </div>
        <div>
            <label>Ano</label>
            <input type="number" name="ano" min="2000" max="2100" value="<?= $ano ?>" required>
        </div>
        <div>
            <button type="submit">Filtrar</button>
        </div>
    </form>

    <?php if ($filtrado && $tipo === 'clientes'): ?>

        <?php
        $sql = "SELECT
                    c.nome,
                    TIMESTAMPDIFF(YEAR, c.data_nasc, CURDATE()) AS idade,
                    c.cidade,
                    COUNT(a.id_aluguel)                       AS total_locacoes,
                    COALESCE(SUM(a.dias_reais), 0)            AS dias_alugados,
                    COALESCE(SUM(a.valor_final), 0)           AS valor_total,
                    COALESCE(SUM(a.desconto), 0)              AS desconto_total,
                    COALESCE(SUM(a.multa), 0)                 AS multas_total,
                    CASE WHEN COUNT(a.id_aluguel) = 0 THEN 0
                         ELSE COALESCE(SUM(a.valor_final), 0) / COUNT(a.id_aluguel) END AS ticket_medio,
                    (SELECT v2.categoria FROM aluguel a2
                     JOIN veiculo v2 ON v2.id_veiculo = a2.id_veiculo
                     WHERE a2.id_cliente = c.id_cliente
                       AND MONTH(a2.data_retirada) = $mes AND YEAR(a2.data_retirada) = $ano
                     GROUP BY v2.categoria ORDER BY COUNT(*) DESC LIMIT 1) AS cat_mais_alugada,
                    CASE WHEN COUNT(a.id_aluguel) >= 10 THEN 'Premium'
                         WHEN COUNT(a.id_aluguel) >= 3  THEN 'Fiel'
                         ELSE 'Regular' END AS classificacao
                FROM cliente c
                LEFT JOIN aluguel a ON a.id_cliente = c.id_cliente
                    AND MONTH(a.data_retirada) = $mes AND YEAR(a.data_retirada) = $ano
                GROUP BY c.id_cliente
                ORDER BY c.nome";
        $resultado = mysqli_query($conexao, $sql);
        $totalLinhas = mysqli_num_rows($resultado);
        ?>
        <div class="tabela-wrap"><div class="tabela-scroll">
        <table>
            <tr>
                <th>Cliente</th><th>Idade</th><th>Cidade</th><th>Locações</th><th>Dias Alugados</th>
                <th>Categoria Mais Alugada</th><th>Valor Total</th><th>Desconto</th><th>Multas</th>
                <th>Ticket Médio</th><th>Classificação</th>
            </tr>
            <?php if ($totalLinhas === 0): ?>
            <tr class="tabela-vazia"><td colspan="11">Nenhum cliente cadastrado para exibir.</td></tr>
            <?php else: while ($row = mysqli_fetch_assoc($resultado)): ?>
            <tr>
                <td><?= htmlspecialchars($row['nome']) ?></td>
                <td><?= $row['idade'] ?></td>
                <td><?= htmlspecialchars($row['cidade']) ?></td>
                <td><?= $row['total_locacoes'] ?></td>
                <td><?= $row['dias_alugados'] ?></td>
                <td><?= $row['cat_mais_alugada'] ?? '—' ?></td>
                <td>R$ <?= number_format($row['valor_total'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['desconto_total'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['multas_total'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['ticket_medio'], 2, ',', '.') ?></td>
                <td class="classificacao <?= strtolower($row['classificacao']) ?>"><?= $row['classificacao'] ?></td>
            </tr>
            <?php endwhile; endif; ?>
        </table>
        </div></div>

    <?php elseif ($filtrado && $tipo === 'veiculos'): ?>

        <?php
        $dias_mes = cal_days_in_month(CAL_GREGORIAN, $mes, $ano);
        $sql = "SELECT
                    v.modelo, v.placa, v.categoria, v.valor_diaria,
                    COUNT(a.id_aluguel)                 AS qtd_locacoes,
                    COALESCE(SUM(a.dias_reais), 0)      AS dias_alugados,
                    COALESCE(SUM(a.valor_bruto), 0)     AS receita_bruta,
                    COALESCE(SUM(a.valor_final), 0)     AS receita_liquida,
                    COALESCE(SUM(a.multa), 0)           AS multas_geradas,
                    ROUND(COALESCE(SUM(a.dias_reais), 0) / $dias_mes * 100, 0) AS taxa_ocupacao
                FROM veiculo v
                LEFT JOIN aluguel a ON a.id_veiculo = v.id_veiculo
                    AND MONTH(a.data_retirada) = $mes AND YEAR(a.data_retirada) = $ano
                GROUP BY v.id_veiculo
                ORDER BY v.modelo";
        $resultado = mysqli_query($conexao, $sql);
        $totalLinhas = mysqli_num_rows($resultado);
        ?>
        <div class="tabela-wrap"><div class="tabela-scroll">
        <table>
            <tr>
                <th>Veículo</th><th>Placa</th><th>Categoria</th><th>Diária</th><th>Locações</th>
                <th>Dias Alugados</th><th>Receita Bruta</th><th>Receita Líquida</th><th>Multas</th>
                <th>Taxa Ocupação</th><th>Status</th>
            </tr>
            <?php if ($totalLinhas === 0): ?>
            <tr class="tabela-vazia"><td colspan="11">Nenhum veículo cadastrado para exibir.</td></tr>
            <?php else: while ($row = mysqli_fetch_assoc($resultado)): ?>
            <?php
                $taxa = (int)$row['taxa_ocupacao'];
                if ($taxa >= 70)      $status_uso = 'Alta utilização';
                elseif ($taxa >= 30)  $status_uso = 'Média utilização';
                else                  $status_uso = 'Baixa utilização';

                $uso_class = $taxa >= 70 ? 'alta' : ($taxa >= 30 ? 'media' : 'baixa');
            ?>
            <tr>
                <td><?= htmlspecialchars($row['modelo']) ?></td>
                <td><?= htmlspecialchars($row['placa']) ?></td>
                <td><?= $row['categoria'] ?></td>
                <td>R$ <?= number_format($row['valor_diaria'], 2, ',', '.') ?></td>
                <td><?= $row['qtd_locacoes'] ?></td>
                <td><?= $row['dias_alugados'] ?></td>
                <td>R$ <?= number_format($row['receita_bruta'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['receita_liquida'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['multas_geradas'], 2, ',', '.') ?></td>
                <td><?= $taxa ?>%</td>
                <td class="status-uso <?= $uso_class ?>"><?= $status_uso ?></td>
            </tr>
            <?php endwhile; endif; ?>
        </table>
        </div></div>

    <?php elseif ($filtrado && $tipo === 'locacoes'): ?>

        <?php
        $sql = "SELECT
                    c.nome AS cliente, v.modelo AS veiculo, v.categoria,
                    a.data_retirada, a.data_prevista, a.data_devolucao,
                    a.dias_contratados, a.dias_reais, a.valor_bruto,
                    a.desconto, a.multa, a.valor_final, a.status
                FROM aluguel a
                JOIN cliente c ON c.id_cliente = a.id_cliente
                JOIN veiculo v ON v.id_veiculo = a.id_veiculo
                WHERE MONTH(a.data_retirada) = $mes AND YEAR(a.data_retirada) = $ano
                ORDER BY a.data_retirada";
        $resultado = mysqli_query($conexao, $sql);
        $totalLinhas = mysqli_num_rows($resultado);
        ?>
        <div class="tabela-wrap"><div class="tabela-scroll larga">
        <table>
            <tr>
                <th>Cliente</th><th>Veículo</th><th>Categoria</th><th>Retirada</th><th>Prevista</th>
                <th>Devolução</th><th>Dias Cont.</th><th>Dias Reais</th><th>Valor Bruto</th>
                <th>Desconto</th><th>Multa</th><th>Valor Final</th><th>Status</th>
            </tr>
            <?php if ($totalLinhas === 0): ?>
            <tr class="tabela-vazia"><td colspan="13">Nenhuma locação no período selecionado.</td></tr>
            <?php else: while ($row = mysqli_fetch_assoc($resultado)): ?>
            <tr>
                <td><?= htmlspecialchars($row['cliente']) ?></td>
                <td><?= htmlspecialchars($row['veiculo']) ?></td>
                <td><?= $row['categoria'] ?></td>
                <td><?= date('d/m/Y', strtotime($row['data_retirada'])) ?></td>
                <td><?= date('d/m/Y', strtotime($row['data_prevista'])) ?></td>
                <td><?= $row['data_devolucao'] ? date('d/m/Y', strtotime($row['data_devolucao'])) : '—' ?></td>
                <td><?= $row['dias_contratados'] ?></td>
                <td><?= $row['dias_reais'] ?? '—' ?></td>
                <td>R$ <?= number_format($row['valor_bruto'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['desconto'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['multa'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['valor_final'], 2, ',', '.') ?></td>
                <td class="status-<?= str_replace(' ', '_', $row['status']) ?>"><?= $row['status'] ?></td>
            </tr>
            <?php endwhile; endif; ?>
        </table>
        </div></div>

    <?php endif; ?>

    <a class="link-voltar" href="index.php">← Voltar ao menu</a>

    <div class="rodape">
        <span class="autor">Desenvolvido por Alexsander de Lima Neneve</span>
    </div>
</div>
</body>
</html>