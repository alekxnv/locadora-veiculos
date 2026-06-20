<?php
require_once 'conexao.php';

$acao = $_GET['acao'] ?? 'listar';
$msg  = '';

if ($acao === 'excluir' && isset($_GET['id'])) {
    $id  = (int)$_GET['id'];
    $res = mysqli_query($conexao, "SELECT id_veiculo, status FROM aluguel WHERE id_aluguel=$id");
    $a   = mysqli_fetch_assoc($res);

    if ($a && $a['status'] === 'Em andamento') {
        mysqli_query($conexao, "UPDATE veiculo SET status='disponivel' WHERE id_veiculo={$a['id_veiculo']}");
    }
    mysqli_query($conexao, "DELETE FROM aluguel WHERE id_aluguel=$id");
    header("Location: alugueis.php");
    exit;
}

if ($acao === 'cadastrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cliente    = (int)$_POST['id_cliente'];
    $id_veiculo    = (int)$_POST['id_veiculo'];
    $data_retirada = trim($_POST['data_retirada']);
    $data_prevista = trim($_POST['data_prevista']);

    if (!$id_cliente || !$id_veiculo || empty($data_retirada) || empty($data_prevista)) {
        $msg = '<p class="msg-erro">Preencha todos os campos.</p>';
    } elseif ($data_prevista <= $data_retirada) {
        $msg = '<p class="msg-erro">A data prevista deve ser posterior à data de retirada.</p>';
    } else {
        $resV = mysqli_query($conexao, "SELECT status, valor_diaria FROM veiculo WHERE id_veiculo=$id_veiculo");
        $vei  = mysqli_fetch_assoc($resV);

        if ($vei['status'] != 'disponivel') {
            $msg = '<p class="msg-erro">Este veículo não está disponível para aluguel.</p>';
        } else {
            $dt1              = new DateTime($data_retirada);
            $dt2              = new DateTime($data_prevista);
            $dias_contratados = (int)$dt1->diff($dt2)->days;
            $valor_diaria     = (float)$vei['valor_diaria'];
            $valor_bruto      = $dias_contratados * $valor_diaria;

            $resAtivo = mysqli_query($conexao, "SELECT COUNT(*) AS total FROM aluguel WHERE id_cliente=$id_cliente AND status='Em andamento'");
            $temAtivo = (int)mysqli_fetch_assoc($resAtivo)['total'];

            if ($temAtivo > 0) {
                $msg = '<p class="msg-erro">Este cliente já possui um veículo alugado e ainda não devolveu. Aguarde a devolução antes de registrar outro aluguel.</p>';
            } else {
                $resLoc    = mysqli_query($conexao, "SELECT COUNT(*) AS total FROM aluguel WHERE id_cliente=$id_cliente AND status != 'Em andamento'");
                $total_loc = (int)mysqli_fetch_assoc($resLoc)['total'];

                if ($total_loc >= 10)     $perc_fidelidade = 15;
                elseif ($total_loc >= 5)  $perc_fidelidade = 10;
                elseif ($total_loc >= 3)  $perc_fidelidade = 5;
                else                      $perc_fidelidade = 0;

                if ($dias_contratados > 15)    $perc_dias = 15;
                elseif ($dias_contratados > 7) $perc_dias = 10;
                else                           $perc_dias = 0;

                $perc_desconto = max($perc_fidelidade, $perc_dias);
                $desconto      = $valor_bruto * ($perc_desconto / 100);
                $valor_final   = $valor_bruto - $desconto;

                $ret_esc = mysqli_real_escape_string($conexao, $data_retirada);
                $pre_esc = mysqli_real_escape_string($conexao, $data_prevista);

                $sql = "INSERT INTO aluguel
                            (id_cliente, id_veiculo, data_retirada, data_prevista,
                             dias_contratados, valor_bruto, desconto, multa, valor_final, status)
                        VALUES
                            ($id_cliente, $id_veiculo, '$ret_esc', '$pre_esc',
                             $dias_contratados, $valor_bruto, $desconto, 0, $valor_final, 'Em andamento')";

                mysqli_query($conexao, $sql);
                mysqli_query($conexao, "UPDATE veiculo SET status='alugado' WHERE id_veiculo=$id_veiculo");
                header("Location: alugueis.php");
                exit;
            }
        }
    }
}

if ($acao === 'devolver' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id              = (int)$_POST['id'];
    $data_devolucao  = trim($_POST['data_devolucao']);

    $res = mysqli_query($conexao, "SELECT a.*, v.valor_diaria FROM aluguel a JOIN veiculo v ON v.id_veiculo = a.id_veiculo WHERE a.id_aluguel=$id");
    $a   = mysqli_fetch_assoc($res);

    if (empty($data_devolucao)) {
        $msg = '<p class="msg-erro">Informe a data de devolução.</p>';
    } elseif ($data_devolucao < $a['data_retirada']) {
        $msg = '<p class="msg-erro">A devolução não pode ser anterior à retirada.</p>';
    } else {
        $dt_ret  = new DateTime($a['data_retirada']);
        $dt_prev = new DateTime($a['data_prevista']);
        $dt_dev  = new DateTime($data_devolucao);
        $dias_reais = (int)$dt_ret->diff($dt_dev)->days;

        $multa = 0;
        if ($dt_dev > $dt_prev) {
            $dias_atraso = (int)$dt_prev->diff($dt_dev)->days;
            $multa       = $dias_atraso * $a['valor_diaria'] * 1.2;
            $status      = 'Atrasado';
        } elseif ($dt_dev < $dt_prev) {
            $status = 'Entregue antecipado';
        } else {
            $status = 'Entregue';
        }

        $valor_final_novo = $a['valor_final'] + $multa;
        $dev_esc = mysqli_real_escape_string($conexao, $data_devolucao);
        $sts_esc = mysqli_real_escape_string($conexao, $status);

        $sql = "UPDATE aluguel SET data_devolucao='$dev_esc', dias_reais=$dias_reais,
                    multa=$multa, valor_final=$valor_final_novo, status='$sts_esc'
                WHERE id_aluguel=$id";
        mysqli_query($conexao, $sql);
        mysqli_query($conexao, "UPDATE veiculo SET status='disponivel' WHERE id_veiculo={$a['id_veiculo']}");
        header("Location: alugueis.php");
        exit;
    }
}

$aluguelDevolver = null;
if ($acao === 'devolver' && isset($_GET['id'])) {
    $id  = (int)$_GET['id'];
    $res = mysqli_query($conexao, "SELECT * FROM aluguel WHERE id_aluguel=$id");
    $aluguelDevolver = mysqli_fetch_assoc($res);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aluguéis</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Aluguéis</h1>
    <?= $msg ?>

    <?php if ($acao === 'cadastrar'): ?>

        <h2>Novo Aluguel</h2>
        <?php
        $clientes = mysqli_query($conexao, "SELECT id_cliente, nome FROM cliente ORDER BY nome");
        $veiculos = mysqli_query($conexao, "SELECT id_veiculo, modelo, placa, valor_diaria FROM veiculo WHERE status='disponivel' ORDER BY modelo");
        ?>
        <form method="POST">
            <label>Cliente *</label>
            <select name="id_cliente" required>
                <option value="">Selecione</option>
                <?php while ($c = mysqli_fetch_assoc($clientes)): ?>
                <option value="<?= $c['id_cliente'] ?>"><?= htmlspecialchars($c['nome']) ?></option>
                <?php endwhile; ?>
            </select>

            <label>Veículo Disponível *</label>
            <select name="id_veiculo" required>
                <option value="">Selecione</option>
                <?php while ($v = mysqli_fetch_assoc($veiculos)): ?>
                <option value="<?= $v['id_veiculo'] ?>">
                    <?= htmlspecialchars($v['modelo']) ?> (<?= $v['placa'] ?>) — R$ <?= number_format($v['valor_diaria'], 2, ',', '.') ?>/dia
                </option>
                <?php endwhile; ?>
            </select>

            <label>Data de Retirada *</label>
            <input type="date" name="data_retirada" required>

            <label>Data Prevista de Devolução *</label>
            <input type="date" name="data_prevista" required>

            <button type="submit">Registrar Aluguel</button>
        </form>
        <a class="link-voltar" href="alugueis.php">← Voltar à listagem</a>

    <?php elseif ($acao === 'devolver' && $aluguelDevolver): ?>

        <h2>Registrar Devolução</h2>
        <p>
            <strong>Retirada:</strong> <?= date('d/m/Y', strtotime($aluguelDevolver['data_retirada'])) ?> &nbsp;|&nbsp;
            <strong>Prevista:</strong> <?= date('d/m/Y', strtotime($aluguelDevolver['data_prevista'])) ?>
        </p>
        <form method="POST">
            <input type="hidden" name="id" value="<?= $aluguelDevolver['id_aluguel'] ?>">
            <label>Data de Devolução *</label>
            <input type="date" name="data_devolucao" required>
            <button type="submit">Registrar Devolução</button>
        </form>
        <a class="link-voltar" href="alugueis.php">← Voltar à listagem</a>

    <?php else: ?>

        <a class="btn btn-novo" href="alugueis.php?acao=cadastrar">+ Novo Aluguel</a>

        <?php
        $sql = "SELECT a.*, c.nome, v.modelo, v.placa
                FROM aluguel a
                JOIN cliente c ON c.id_cliente = a.id_cliente
                JOIN veiculo v ON v.id_veiculo = a.id_veiculo
                ORDER BY a.id_aluguel DESC";
        $resultado = mysqli_query($conexao, $sql);
        $totalAlugueis = mysqli_num_rows($resultado);
        ?>
        <div class="tabela-wrap"><div class="tabela-scroll">
        <table>
            <tr>
                <th>#</th><th>Cliente</th><th>Veículo</th><th>Retirada</th><th>Prevista</th>
                <th>Devolução</th><th>Dias</th><th>Desconto</th><th>Multa</th><th>Valor Final</th><th>Status</th><th>Ações</th>
            </tr>
            <?php if ($totalAlugueis === 0): ?>
            <tr class="tabela-vazia"><td colspan="12">Nenhum aluguel registrado ainda.</td></tr>
            <?php else: while ($row = mysqli_fetch_assoc($resultado)): ?>
            <tr>
                <td><?= $row['id_aluguel'] ?></td>
                <td><?= htmlspecialchars($row['nome']) ?></td>
                <td><?= htmlspecialchars($row['modelo']) ?> (<?= $row['placa'] ?>)</td>
                <td><?= date('d/m/Y', strtotime($row['data_retirada'])) ?></td>
                <td><?= date('d/m/Y', strtotime($row['data_prevista'])) ?></td>
                <td><?= $row['data_devolucao'] ? date('d/m/Y', strtotime($row['data_devolucao'])) : '—' ?></td>
                <td><?= $row['dias_reais'] ?? $row['dias_contratados'] ?></td>
                <td>R$ <?= number_format($row['desconto'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['multa'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['valor_final'], 2, ',', '.') ?></td>
                <td class="status-<?= str_replace(' ', '_', $row['status']) ?>"><?= $row['status'] ?></td>
                <td class="acoes">
                    <?php if ($row['status'] === 'Em andamento'): ?>
                    <a class="btn btn-devolver" href="alugueis.php?acao=devolver&id=<?= $row['id_aluguel'] ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5v0a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>
                        Devolver
                    </a>
                    <?php endif; ?>
                    <a class="btn btn-excluir" href="alugueis.php?acao=excluir&id=<?= $row['id_aluguel'] ?>" onclick="return confirm('Excluir este aluguel?')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        Excluir
                    </a>
                </td>
            </tr>
            <?php endwhile; endif; ?>
        </table>
        </div></div>
        <a class="link-voltar" href="index.php">← Voltar ao menu</a>

    <?php endif; ?>

    <div class="rodape">
        <span class="autor">Desenvolvido por Alexsander de Lima Neneve</span>
    </div>
</div>
</body>
</html>