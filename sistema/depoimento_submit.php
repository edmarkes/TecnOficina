<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$db_path = __DIR__ . '/db/downloads.sqlite';
$db = new SQLite3($db_path);

// Criar tabelas se não existirem
$db->exec("CREATE TABLE IF NOT EXISTS depoimentos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    email TEXT DEFAULT '',
    empresa TEXT DEFAULT '',
    servico TEXT DEFAULT '',
    rating INTEGER DEFAULT 5,
    texto TEXT NOT NULL,
    foto_url TEXT DEFAULT '',
    status TEXT DEFAULT 'pendente',
    data_submissao TEXT DEFAULT (datetime('now','-3 hours')),
    data_aprovacao TEXT DEFAULT NULL
)");

$db->exec("CREATE TABLE IF NOT EXISTS indicações (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    indicador_id INTEGER,
    novo_cliente_id INTEGER,
    indicador_nome TEXT NOT NULL,
    cliente_nome TEXT NOT NULL,
    email_cliente TEXT DEFAULT '',
    servico TEXT DEFAULT '',
    valor_venda REAL DEFAULT 0,
    status TEXT DEFAULT 'pendente',
    data_indicacao TEXT DEFAULT (datetime('now','-3 hours')),
    data_aprovacao TEXT DEFAULT NULL
)");

$db->exec("CREATE TABLE IF NOT EXISTS recompensas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER,
    indicacao_id INTEGER,
    tipo TEXT DEFAULT 'desconto',
    valor REAL NOT NULL,
    descrição TEXT DEFAULT '',
    status TEXT DEFAULT 'pendente',
    data_criacao TEXT DEFAULT (datetime('now','-3 hours')),
    data_vencimento TEXT DEFAULT NULL,
    data_uso TEXT DEFAULT NULL
)");

// Processar depoimento
$nome = $_POST['nome'] ?? '';
$email = $_POST['email'] ?? '';
$empresa = $_POST['empresa'] ?? '';
$servico = $_POST['servico'] ?? '';
$rating = (int)($_POST['rating'] ?? 5);
$texto = $_POST['texto'] ?? '';

if (!$nome || !$email || !$texto) {
    echo json_encode(['success' => false, 'error' => 'Campos obrigatórios não preenchidos']);
    exit;
}

$nome = SQLite3::escapeString($nome);
$email = SQLite3::escapeString($email);
$empresa = SQLite3::escapeString($empresa);
$servico = SQLite3::escapeString($servico);
$texto = SQLite3::escapeString($texto);
$rating = max(1, min(5, $rating));

$db->exec("INSERT INTO depoimentos (nome, email, empresa, servico, rating, texto) VALUES ('$nome', '$email', '$empresa', '$servico', $rating, '$texto')");

echo json_encode(['success' => true, 'message' => 'Depoimento enviado com sucesso!']);
?>
