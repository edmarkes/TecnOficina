<?php
require_once 'config.php';
verificar_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

$campos = ['nome','email','programa'];
foreach ($campos as $c) {
    if (empty($_POST[$c])) { header('Location: index.php?erro=' . urlencode("Campo $c é obrigatório")); exit; }
}

$dados = [
    ':nome' => $_POST['nome'],
    ':email' => $_POST['email'],
    ':telefone' => $_POST['telefone'] ?? '',
    ':programa' => $_POST['programa'],
    ':plano' => $_POST['plano'] ?? '',
    ':valor' => $_POST['valor'] ?? '',
    ':tipo' => $_POST['tipo'] ?? 'compra',
    ':data_compra' => $_POST['data_compra'] ?: date('Y-m-d'),
    ':data_expiracao' => $_POST['data_expiracao'] ?: null,
    ':chave_licenca' => $_POST['chave_licenca'] ?: strtoupper(substr(md5(uniqid()), 0, 20)),
    ':observacoes' => $_POST['observacoes'] ?? ''
];

$stmt = $db->prepare("INSERT INTO compradores (nome, email, telefone, programa, plano, valor, tipo, data_compra, data_expiracao, chave_licenca, observacoes) VALUES (:nome, :email, :telefone, :programa, :plano, :valor, :tipo, :data_compra, :data_expiracao, :chave_licenca, :observacoes)");
$stmt->execute($dados);

header('Location: index.php?ok=1');
exit;
