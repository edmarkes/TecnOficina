<?php
header('Content-Type: application/json; charset=utf-8');

$arquivo = __DIR__ . '/avaliacoes.json';

$nome = trim($_POST['nome'] ?? '');
$produto = trim($_POST['produto'] ?? '');
$nota = intval($_POST['nota'] ?? 0);
$texto = trim($_POST['texto'] ?? '');
$contato = trim($_POST['contato'] ?? '');
$recaptcha = trim($_POST['recaptcha'] ?? '');

if (!$nome || !$texto || $nota < 1 || $nota > 5) {
    echo json_encode(['erro' => 'Preencha nome, avaliação e nota (1-5).']);
    exit;
}

if (strtolower($recaptcha) !== '7') {
    echo json_encode(['erro' => 'Responda corretamente a pergunta de segurança.']);
    exit;
}

$dados = [];
if (file_exists($arquivo)) {
    $conteudo = file_get_contents($arquivo);
    $dados = json_decode($conteudo, true) ?? [];
}

$dados[] = [
    'id' => 'av-' . uniqid(),
    'cliente' => $nome,
    'produto_servico' => $produto ?: 'Geral',
    'nota' => $nota,
    'texto' => $texto,
    'contato' => $contato,
    'data_envio' => date('c'),
    'data_publicacao' => null,
    'status' => 'pendente',
    'tipo' => $produto ? 'produto' : 'servico'
];

file_put_contents($arquivo, json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

echo json_encode(['sucesso' => 'Avaliação enviada com sucesso! Aguarde a publicação.']);
