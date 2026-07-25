<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$db_path = __DIR__ . '/db/downloads.sqlite';
$db = new SQLite3($db_path);

// Tabela de arquivos dos clientes
$db->exec("CREATE TABLE IF NOT EXISTS cliente_arquivos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL,
    nome_arquivo TEXT NOT NULL,
    descricao TEXT DEFAULT '',
    tipo TEXT DEFAULT 'arquivo',
    url TEXT NOT NULL,
    tamanho TEXT DEFAULT '',
    data_envio TEXT DEFAULT (datetime('now','-3 hours')),
    ativo INTEGER DEFAULT 1,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
)");

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$pass = $_GET['pass'] ?? $_POST['pass'] ?? '';
$ADMIN_PASS = 'Rodin#6691&2814$TO';

function json($data, $code=200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Login
if ($action === 'login') {
    $email = SQLite3::escapeString($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $res = $db->query("SELECT * FROM usuarios WHERE email='$email' AND verificado=1");
    $user = $res->fetchArray(SQLITE3_ASSOC);
    if ($user && password_verify($senha, $user['senha_hash'])) {
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['usuario_nome'] = $user['nome'];
        $_SESSION['usuario_email'] = $user['email'];
        $_SESSION['usuario_nivel'] = $user['nivel'];
        json(['ok' => true, 'nome' => $user['nome']]);
    }
    json(['erro' => 'E-mail ou senha inválidos.'], 401);
}

// Logout
if ($action === 'logout') {
    session_destroy();
    json(['ok' => true]);
}

// Listar arquivos do cliente logado
if ($action === 'meus_arquivos') {
    if (!isset($_SESSION['usuario_id'])) json(['erro' => 'Não logado'], 401);
    $id = (int)$_SESSION['usuario_id'];
    $res = $db->query("SELECT * FROM cliente_arquivos WHERE usuario_id=$id AND ativo=1 ORDER BY data_envio DESC");
    $arquivos = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $arquivos[] = $row;
    }
    json($arquivos);
}

// CRUD via Gestor (protegido por senha de admin)
$actions_admin = ['listar', 'adicionar', 'editar', 'excluir', 'listar_clientes'];
if (in_array($action, $actions_admin)) {
    if ($pass !== $ADMIN_PASS) json(['erro' => 'Senha inválida'], 403);

    if ($action === 'listar_clientes') {
        $res = $db->query("SELECT id, nome, email FROM usuarios ORDER BY nome");
        $clientes = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $clientes[] = $row;
        }
        json($clientes);
    }

    if ($action === 'listar') {
        $uid = (int)($_GET['usuario_id'] ?? 0);
        if ($uid) {
            $res = $db->query("SELECT * FROM cliente_arquivos WHERE usuario_id=$uid ORDER BY data_envio DESC");
        } else {
            $res = $db->query("SELECT a.*, u.nome as cliente_nome FROM cliente_arquivos a LEFT JOIN usuarios u ON a.usuario_id=u.id ORDER BY a.data_envio DESC");
        }
        $arquivos = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $arquivos[] = $row;
        }
        json($arquivos);
    }

    if ($action === 'adicionar') {
        $uid = (int)($_POST['usuario_id'] ?? 0);
        $nome = SQLite3::escapeString($_POST['nome_arquivo'] ?? '');
        $desc = SQLite3::escapeString($_POST['descricao'] ?? '');
        $url = SQLite3::escapeString($_POST['url'] ?? '');
        $tipo = SQLite3::escapeString($_POST['tipo'] ?? 'arquivo');
        $tam = SQLite3::escapeString($_POST['tamanho'] ?? '');
        if ($uid && $nome && $url) {
            $db->exec("INSERT INTO cliente_arquivos (usuario_id, nome_arquivo, descricao, tipo, url, tamanho) VALUES ($uid, '$nome', '$desc', '$tipo', '$url', '$tam')");
            json(['ok' => true, 'id' => $db->lastInsertRowID()]);
        }
        json(['erro' => 'Dados incompletos'], 400);
    }

    if ($action === 'excluir') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $db->exec("DELETE FROM cliente_arquivos WHERE id=$id");
            json(['ok' => true]);
        }
        json(['erro' => 'ID inválido'], 400);
    }
}

json(['erro' => 'Ação inválida'], 400);
