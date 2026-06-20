<?php
$servidor = "localhost";
$usuario  = "root";
$senha    = "";
$banco    = "locadora";

$conexao = mysqli_connect($servidor, $usuario, $senha, $banco);

if (!$conexao) {
    die("Erro ao conectar: " . mysqli_connect_error());
}
?>
