<?php
require_once 'conexao.php';

$acao = $_GET['acao'] ?? 'listar';
$msg  = '';

if ($acao === 'excluir' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $check = mysqli_query($conexao, "SELECT id_aluguel FROM aluguel WHERE id_veiculo = $id LIMIT 1");
    if (mysqli_num_rows($check) > 0) {
        $msg = '<p class="msg-erro">Não é possível excluir: veículo possui aluguéis vinculados.</p>';
        $acao = 'listar';
    } else {
        mysqli_query($conexao, "DELETE FROM veiculo WHERE id_veiculo = $id");
        header("Location: veiculos.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $modelo       = trim($_POST['modelo']);
    $placa        = strtoupper(trim($_POST['placa']));
    $categoria    = trim($_POST['categoria']);
    $valor_diaria = trim($_POST['valor_diaria']);
    $status       = $_POST['status'] ?? 'disponivel';
    $id           = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if (empty($modelo) || empty($placa) || empty($categoria) || empty($valor_diaria)) {
        $msg  = '<p class="msg-erro">Preencha todos os campos.</p>';
        $acao = $id ? 'editar' : 'cadastrar';
    } elseif (!is_numeric($valor_diaria) || $valor_diaria <= 0) {
        $msg  = '<p class="msg-erro">Valor da diária inválido.</p>';
        $acao = $id ? 'editar' : 'cadastrar';
    } else {
        $modelo_esc = mysqli_real_escape_string($conexao, $modelo);
        $placa_esc  = mysqli_real_escape_string($conexao, $placa);
        $cat_esc    = mysqli_real_escape_string($conexao, $categoria);
        $sts_esc    = mysqli_real_escape_string($conexao, $status);
        $val        = (float)$valor_diaria;

        if ($id) {
            $sql = "UPDATE veiculo SET modelo='$modelo_esc', categoria='$cat_esc',
                        valor_diaria=$val, status='$sts_esc' WHERE id_veiculo=$id";
            mysqli_query($conexao, $sql);
            header("Location: veiculos.php");
            exit;
        } else {
            $existe = mysqli_query($conexao, "SELECT id_veiculo FROM veiculo WHERE placa = '$placa_esc'");
            if (mysqli_num_rows($existe) > 0) {
                $msg  = '<p class="msg-erro">Placa já cadastrada.</p>';
                $acao = 'cadastrar';
            } else {
                $sql = "INSERT INTO veiculo (modelo, placa, categoria, valor_diaria, status)
                        VALUES ('$modelo_esc', '$placa_esc', '$cat_esc', $val, 'disponivel')";
                mysqli_query($conexao, $sql);
                header("Location: veiculos.php");
                exit;
            }
        }
    }
}

$veiculoEditar = null;
if ($acao === 'editar' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $res = mysqli_query($conexao, "SELECT * FROM veiculo WHERE id_veiculo=$id");
    $veiculoEditar = mysqli_fetch_assoc($res);
}

$categorias = ['Hatch', 'Sedan', 'SUV', 'Pickup', 'Van'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Veículos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Veículos</h1>
    <?= $msg ?>

    <?php if ($acao === 'cadastrar' || $acao === 'editar'): ?>

        <h2><?= $acao === 'editar' ? 'Editar Veículo' : 'Cadastrar Veículo' ?></h2>
        <form method="POST">
            <?php if ($acao === 'editar'): ?>
            <input type="hidden" name="id" value="<?= $veiculoEditar['id_veiculo'] ?>">
            <?php endif; ?>

            <label>Modelo *</label>
            <input type="text" name="modelo" value="<?= $acao === 'editar' ? htmlspecialchars($veiculoEditar['modelo']) : '' ?>" required>

            <label>Placa *</label>
            <input type="text" name="placa" maxlength="10"
                   value="<?= $acao === 'editar' ? htmlspecialchars($veiculoEditar['placa']) : '' ?>"
                   <?= $acao === 'editar' ? 'readonly' : 'required' ?>>

            <label>Categoria *</label>
            <select name="categoria" required>
                <option value="">Selecione</option>
                <?php foreach ($categorias as $cat): ?>
                <option value="<?= $cat ?>" <?= ($acao === 'editar' && $veiculoEditar['categoria'] === $cat) ? 'selected' : '' ?>><?= $cat ?></option>
                <?php endforeach; ?>
            </select>

            <label>Valor da Diária (R$) *</label>
            <input type="number" name="valor_diaria" step="0.01" min="0.01"
                   value="<?= $acao === 'editar' ? $veiculoEditar['valor_diaria'] : '' ?>" required>

            <?php if ($acao === 'editar'): ?>
            <label>Status</label>
            <select name="status">
                <option value="disponivel" <?= $veiculoEditar['status'] === 'disponivel' ? 'selected' : '' ?>>Disponível</option>
                <option value="alugado"    <?= $veiculoEditar['status'] === 'alugado'    ? 'selected' : '' ?>>Alugado</option>
            </select>
            <?php endif; ?>

            <button type="submit"><?= $acao === 'editar' ? 'Salvar' : 'Cadastrar' ?></button>
        </form>
        <a class="link-voltar" href="veiculos.php">← Voltar à listagem</a>

    <?php else: ?>

        <a class="btn btn-novo" href="veiculos.php?acao=cadastrar">+ Novo Veículo</a>

        <?php
        $resultado = mysqli_query($conexao, "SELECT * FROM veiculo ORDER BY modelo");
        $totalVeiculos = mysqli_num_rows($resultado);
        ?>
        <div class="tabela-wrap"><div class="tabela-scroll">
        <table>
            <tr>
                <th>#</th><th>Modelo</th><th>Placa</th><th>Categoria</th><th>Diária</th><th>Status</th><th>Ações</th>
            </tr>
            <?php if ($totalVeiculos === 0): ?>
            <tr class="tabela-vazia"><td colspan="7">Nenhum veículo cadastrado ainda.</td></tr>
            <?php else: while ($row = mysqli_fetch_assoc($resultado)): ?>
            <tr>
                <td><?= $row['id_veiculo'] ?></td>
                <td><?= htmlspecialchars($row['modelo']) ?></td>
                <td><?= htmlspecialchars($row['placa']) ?></td>
                <td><?= htmlspecialchars($row['categoria']) ?></td>
                <td>R$ <?= number_format($row['valor_diaria'], 2, ',', '.') ?></td>
                <td class="status-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></td>
                <td class="acoes">
                    <a class="btn btn-editar" href="veiculos.php?acao=editar&id=<?= $row['id_veiculo'] ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
                        Editar
                    </a>
                    <a class="btn btn-excluir" href="veiculos.php?acao=excluir&id=<?= $row['id_veiculo'] ?>" onclick="return confirm('Excluir este veículo?')">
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