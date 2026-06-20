<?php
require_once 'conexao.php';

$acao = $_GET['acao'] ?? 'listar';
$msg  = '';

if ($acao === 'excluir' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $check = mysqli_query($conexao, "SELECT id_aluguel FROM aluguel WHERE id_cliente = $id LIMIT 1");
    if (mysqli_num_rows($check) > 0) {
        $msg = '<p class="msg-erro">Não é possível excluir: cliente possui aluguéis vinculados.</p>';
        $acao = 'listar';
    } else {
        mysqli_query($conexao, "DELETE FROM cliente WHERE id_cliente = $id");
        header("Location: clientes.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome      = trim($_POST['nome']);
    $cpf       = trim($_POST['cpf']);
    $telefone  = trim($_POST['telefone']);
    $cidade    = trim($_POST['cidade']);
    $data_nasc = trim($_POST['data_nasc']);
    $id        = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if (empty($nome) || empty($cpf) || empty($telefone) || empty($cidade) || empty($data_nasc)) {
        $msg = '<p class="msg-erro">Preencha todos os campos.</p>';
        $acao = $id ? 'editar' : 'cadastrar';
    } else {
        $nome_esc = mysqli_real_escape_string($conexao, $nome);
        $cpf_esc  = mysqli_real_escape_string($conexao, $cpf);
        $tel_esc  = mysqli_real_escape_string($conexao, $telefone);
        $cid_esc  = mysqli_real_escape_string($conexao, $cidade);
        $nasc_esc = mysqli_real_escape_string($conexao, $data_nasc);

        if ($id) {
            $sql = "UPDATE cliente SET nome='$nome_esc', telefone='$tel_esc',
                        cidade='$cid_esc', data_nasc='$nasc_esc' WHERE id_cliente=$id";
            mysqli_query($conexao, $sql);
            header("Location: clientes.php");
            exit;
        } else {
            $existe = mysqli_query($conexao, "SELECT id_cliente FROM cliente WHERE cpf = '$cpf_esc'");
            if (mysqli_num_rows($existe) > 0) {
                $msg  = '<p class="msg-erro">CPF já cadastrado.</p>';
                $acao = 'cadastrar';
            } else {
                $sql = "INSERT INTO cliente (nome, cpf, telefone, cidade, data_nasc)
                        VALUES ('$nome_esc', '$cpf_esc', '$tel_esc', '$cid_esc', '$nasc_esc')";
                mysqli_query($conexao, $sql);
                header("Location: clientes.php");
                exit;
            }
        }
    }
}

$clienteEditar = null;
if ($acao === 'editar' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $res = mysqli_query($conexao, "SELECT * FROM cliente WHERE id_cliente=$id");
    $clienteEditar = mysqli_fetch_assoc($res);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Clientes</h1>
    <?= $msg ?>

    <?php if ($acao === 'cadastrar' || $acao === 'editar'): ?>

        <h2><?= $acao === 'editar' ? 'Editar Cliente' : 'Cadastrar Cliente' ?></h2>
        <form method="POST">
            <?php if ($acao === 'editar'): ?>
            <input type="hidden" name="id" value="<?= $clienteEditar['id_cliente'] ?>">
            <?php endif; ?>

            <label>Nome *</label>
            <input type="text" name="nome" value="<?= $acao === 'editar' ? htmlspecialchars($clienteEditar['nome']) : '' ?>" required>

            <label>CPF * (ex: 000.000.000-00)</label>
            <input type="text" name="cpf" maxlength="14"
                   value="<?= $acao === 'editar' ? htmlspecialchars($clienteEditar['cpf']) : '' ?>"
                   <?= $acao === 'editar' ? 'readonly' : 'required' ?>>

            <label>Telefone *</label>
            <input type="text" name="telefone" value="<?= $acao === 'editar' ? htmlspecialchars($clienteEditar['telefone']) : '' ?>" required>

            <label>Cidade *</label>
            <input type="text" name="cidade" value="<?= $acao === 'editar' ? htmlspecialchars($clienteEditar['cidade']) : '' ?>" required>

            <label>Data de Nascimento *</label>
            <input type="date" name="data_nasc" value="<?= $acao === 'editar' ? $clienteEditar['data_nasc'] : '' ?>" required>

            <button type="submit"><?= $acao === 'editar' ? 'Salvar' : 'Cadastrar' ?></button>
        </form>
        <a class="link-voltar" href="clientes.php">← Voltar à listagem</a>

    <?php else: ?>

        <a class="btn btn-novo" href="clientes.php?acao=cadastrar">+ Novo Cliente</a>

        <?php
        $resultado = mysqli_query($conexao, "SELECT * FROM cliente ORDER BY nome");
        $totalClientes = mysqli_num_rows($resultado);
        ?>
        <div class="tabela-wrap"><div class="tabela-scroll">
        <table>
            <tr>
                <th>#</th><th>Nome</th><th>CPF</th><th>Cidade</th><th>Telefone</th><th>Ações</th>
            </tr>
            <?php if ($totalClientes === 0): ?>
            <tr class="tabela-vazia"><td colspan="6">Nenhum cliente cadastrado ainda.</td></tr>
            <?php else: while ($row = mysqli_fetch_assoc($resultado)): ?>
            <tr>
                <td><?= $row['id_cliente'] ?></td>
                <td><?= htmlspecialchars($row['nome']) ?></td>
                <td><?= htmlspecialchars($row['cpf']) ?></td>
                <td><?= htmlspecialchars($row['cidade']) ?></td>
                <td><?= htmlspecialchars($row['telefone']) ?></td>
                <td class="acoes">
                    <a class="btn btn-editar" href="clientes.php?acao=editar&id=<?= $row['id_cliente'] ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
                        Editar
                    </a>
                    <a class="btn btn-excluir" href="clientes.php?acao=excluir&id=<?= $row['id_cliente'] ?>" onclick="return confirm('Excluir este cliente?')">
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    function formatCPF(value) {
        value = value.replace(/\D/g, '');
        if (value.length > 11) value = value.slice(0, 11);
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        return value;
    }

    function formatTelefone(value) {
        value = value.replace(/\D/g, '');
        if (value.length > 11) value = value.slice(0, 11);
        if (value.length <= 10) {
            value = value.replace(/(\d{2})(\d)/, '($1) $2');
            value = value.replace(/(\d{4})(\d)/, '$1-$2');
        } else {
            value = value.replace(/(\d{2})(\d)/, '($1) $2');
            value = value.replace(/(\d{5})(\d)/, '$1-$2');
        }
        return value;
    }

    var cpfInput = document.querySelector('input[name="cpf"]');
    if (cpfInput) {
        cpfInput.addEventListener('input', function(e) {
            e.target.value = formatCPF(e.target.value);
        });
    }

    var telInput = document.querySelector('input[name="telefone"]');
    if (telInput) {
        telInput.addEventListener('input', function(e) {
            e.target.value = formatTelefone(e.target.value);
        });
    }
});
</script>

</body>
</html>