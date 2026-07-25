<?php
/**
 * auth.php — API de autenticação de usuários
 *
 * POST ?action=register     { nome, email, senha }
 * POST ?action=login        { email, senha, lembrar? }
 * POST ?action=logout
 * GET  ?action=check        — sessão atual
 * POST ?action=recuperar    { email }
 * POST ?action=redefinir    { token, senha }
 * GET  ?action=perfil
 * POST ?action=atualizar_perfil { nome, newsletter, telefone }
 * POST ?action=alterar_senha { senha_atual, nova_senha }
 */

session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();
header('Content-Type: application/json; charset=utf-8');

define('CODIGO_EXPIRA_SEGUNDOS', 900);
define('LEMBRAR_DIAS', 30);

$db_path = __DIR__ . '/db/downloads.sqlite';
$db_dir = dirname($db_path);
if (!is_dir($db_dir)) mkdir($db_dir, 0755, true);
$db = new SQLite3($db_path);

// ── Schema ──────────────────────────────────────────────────────
$db->exec("CREATE TABLE IF NOT EXISTS usuarios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT UNIQUE NOT NULL,
    nome TEXT,
    whatsapp TEXT DEFAULT '',
    empresa TEXT DEFAULT '',
    telefone TEXT DEFAULT '',
    senha_hash TEXT,
    nivel TEXT DEFAULT 'gratuito',
    newsletter INTEGER DEFAULT 0,
    codigo TEXT,
    codigo_expira TEXT,
    verificado INTEGER DEFAULT 0,
    lembrar_hash TEXT,
    lembrar_expira TEXT,
    recuperar_hash TEXT,
    recuperar_expira TEXT,
    ultimo_login TEXT,
    data_cadastro TEXT DEFAULT (datetime('now','-3 hours')),
    data_verificacao TEXT
)");

$db->exec("CREATE TABLE IF NOT EXISTS assinaturas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL,
    tipo TEXT NOT NULL,
    valor REAL NOT NULL,
    status TEXT DEFAULT 'ativo',
    data_inicio TEXT DEFAULT (datetime('now','-3 hours')),
    data_expiracao TEXT,
    gateway TEXT,
    gateway_id TEXT,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
)");

$db->exec("CREATE TABLE IF NOT EXISTS doacoes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER,
    nome TEXT,
    email TEXT,
    valor REAL NOT NULL,
    metodo TEXT DEFAULT 'pix',
    pix_copia_cola TEXT,
    status TEXT DEFAULT 'pendente',
    recorrente INTEGER DEFAULT 0,
    comprovante TEXT,
    mensagem TEXT,
    data_doacao TEXT DEFAULT (datetime('now','-3 hours')),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
)");

$db->exec("CREATE TABLE IF NOT EXISTS log_acessos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER,
    acao TEXT,
    ip TEXT,
    user_agent TEXT,
    data TEXT DEFAULT (datetime('now','-3 hours')),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
)");

// Migrações para colunas que podem não existir em tabelas antigas
$db->exec("ALTER TABLE usuarios ADD COLUMN telefone TEXT DEFAULT ''");
$db->exec("ALTER TABLE usuarios ADD COLUMN senha_hash TEXT");
$db->exec("ALTER TABLE usuarios ADD COLUMN nivel TEXT DEFAULT 'gratuito'");
$db->exec("ALTER TABLE usuarios ADD COLUMN newsletter INTEGER DEFAULT 0");
$db->exec("ALTER TABLE usuarios ADD COLUMN lembrar_hash TEXT");
$db->exec("ALTER TABLE usuarios ADD COLUMN lembrar_expira TEXT");
$db->exec("ALTER TABLE usuarios ADD COLUMN recuperar_hash TEXT");
$db->exec("ALTER TABLE usuarios ADD COLUMN recuperar_expira TEXT");
$db->exec("ALTER TABLE usuarios ADD COLUMN ultimo_login TEXT");
$db->exec("ALTER TABLE usuarios ADD COLUMN verificar_hash TEXT");
$db->exec("ALTER TABLE usuarios ADD COLUMN verificar_expira TEXT");

// ── Helpers ─────────────────────────────────────────────────────
function resposta($dados, $status = 200) {
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}
function erro($msg, $status = 400) {
    resposta(['success' => false, 'error' => $msg], $status);
}
function email_valido($e) {
    return filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
}
function log_acesso($db, $uid, $acao) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $s = $db->prepare("INSERT INTO log_acessos (usuario_id, acao, ip, user_agent) VALUES (:uid, :acao, :ip, :ua)");
    $s->bindValue(':uid', $uid, SQLITE3_INTEGER);
    $s->bindValue(':acao', $acao, SQLITE3_TEXT);
    $s->bindValue(':ip', $ip, SQLITE3_TEXT);
    $s->bindValue(':ua', $ua, SQLITE3_TEXT);
    $s->execute();
}
function enviar_email($para, $assunto, $html) {
    $h = "MIME-Version: 1.0\r\nContent-type: text/html; charset=utf-8\r\n";
    $h .= "From: TecnOficina <contato@tecnoficina.com.br>\r\nReply-To: contato@tecnoficina.com.br\r\n";
    return mail($para, $assunto, $html, $h);
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ── GET check ───────────────────────────────────────────────────
if ($method === 'GET' && $action === 'check') {
    $logado = false;
    $usuario = null;

    // Sessão
    if (!empty($_SESSION['usuario_id'])) {
        $logado = true;
    }

    // Cookie lembrar
    if (!$logado && !empty($_COOKIE['to_lembrar'])) {
        $hash = $_COOKIE['to_lembrar'];
        $u = $db->querySingle("SELECT id, nome, email, nivel FROM usuarios WHERE lembrar_hash = '" . SQLite3::escapeString($hash) . "' AND lembrar_expira > datetime('now')", true);
        if ($u) {
            $_SESSION['usuario_id'] = $u['id'];
            $_SESSION['usuario_nome'] = $u['nome'];
            $_SESSION['usuario_email'] = $u['email'];
            $_SESSION['usuario_nivel'] = $u['nivel'];
            $logado = true;
            $usuario = $u;
        }
    }

    if ($logado && !$usuario) {
        $id = (int)($_SESSION['usuario_id'] ?? 0);
        $u = $db->querySingle("SELECT id, nome, email, nivel, newsletter FROM usuarios WHERE id = $id", true);
        if ($u) $usuario = $u;
    }

    if ($usuario) {
        $verificado = $db->querySingle("SELECT verificado FROM usuarios WHERE id = {$usuario['id']}");
        resposta(['success' => true, 'logado' => true, 'usuario' => [
            'id' => $usuario['id'],
            'nome' => $usuario['nome'],
            'email' => $usuario['email'],
            'nivel' => $usuario['nivel'],
            'newsletter' => (int)$usuario['newsletter'],
            'verificado' => (int)$verificado,
        ]]);
    }
    resposta(['success' => true, 'logado' => false]);
}

// ── POST register ───────────────────────────────────────────────
if ($method === 'POST' && $action === 'register') {
    $input = json_decode(file_get_contents('php://input'), true);
    $nome = trim($input['nome'] ?? '');
    $email = trim($input['email'] ?? '');
    $senha = $input['senha'] ?? '';
    $newsletter = !empty($input['newsletter']) ? 1 : 0;

    if (!$nome) erro('Informe seu nome completo.');
    if (!email_valido($email)) erro('Informe um e-mail válido.');
    if (strlen($senha) < 6) erro('A senha deve ter no mínimo 6 caracteres.');

    $existente = $db->querySingle("SELECT id, senha_hash FROM usuarios WHERE email = '" . SQLite3::escapeString($email) . "'", true);

    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $token = bin2hex(random_bytes(32));
    $expira = date('Y-m-d H:i:s', time() + 86400);

    if ($existente) {
        if ($existente['senha_hash']) {
            erro('Este e-mail já está cadastrado.');
        }
        // E-mail veio do gate (sem senha) — atualizar com senha
        $s = $db->prepare("UPDATE usuarios SET nome = :nome, senha_hash = :hash, newsletter = :news, verificado = 0, verificar_hash = :vh, verificar_expira = :ve, data_cadastro = datetime('now','-3 hours') WHERE id = :id");
        $s->bindValue(':nome', $nome, SQLITE3_TEXT);
        $s->bindValue(':hash', $hash, SQLITE3_TEXT);
        $s->bindValue(':news', $newsletter, SQLITE3_INTEGER);
        $s->bindValue(':vh', $token, SQLITE3_TEXT);
        $s->bindValue(':ve', $expira, SQLITE3_TEXT);
        $s->bindValue(':id', $existente['id'], SQLITE3_INTEGER);
        $s->execute();
        $id = $existente['id'];
    } else {
        $s = $db->prepare("INSERT INTO usuarios (email, nome, senha_hash, newsletter, verificado, verificar_hash, verificar_expira) VALUES (:email, :nome, :hash, :news, 0, :vh, :ve)");
        $s->bindValue(':email', $email, SQLITE3_TEXT);
        $s->bindValue(':nome', $nome, SQLITE3_TEXT);
        $s->bindValue(':hash', $hash, SQLITE3_TEXT);
        $s->bindValue(':news', $newsletter, SQLITE3_INTEGER);
        $s->bindValue(':vh', $token, SQLITE3_TEXT);
        $s->bindValue(':ve', $expira, SQLITE3_TEXT);
        $s->execute();
        $id = $db->lastInsertRowID();
    }
    log_acesso($db, $id, 'register');

    $link = "https://www.tecnoficina.com.br/sistema/auth.php?action=verificar_email&token=$token&email=" . urlencode($email);
    $html = "
    <!DOCTYPE html><html><head><meta charset='utf-8'></head>
    <body style='font-family:Arial,sans-serif;background:#f5f5f5;padding:40px;'>
    <div style='max-width:480px;margin:0 auto;background:#fff;border-radius:12px;padding:32px;'>
        <h2 style='color:#00E5FF;text-align:center;'>TecnOficina</h2>
        <p style='color:#333;'>Olá $nome,</p>
        <p style='color:#333;'>Confirme seu e-mail clicando no botão abaixo para ativar sua conta:</p>
        <div style='text-align:center;margin:24px 0;'>
            <a href='$link' style='background:#00E5FF;color:#000;padding:12px 32px;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;'>Confirmar E-mail</a>
        </div>
        <p style='color:#999;font-size:14px;'>Este link expira em 24 horas. Se não foi você, ignore este e-mail.</p>
        <hr style='border:none;border-top:1px solid #eee;margin:24px 0;'>
        <p style='color:#999;font-size:12px;text-align:center;'>TecnOficina — Soluções em Tecnologia</p>
    </div></body></html>";
    enviar_email($email, 'Confirme seu e-mail — TecnOficina', $html);

    resposta(['success' => true, 'message' => 'Cadastro realizado! Enviamos um link de confirmação para seu e-mail.', 'aguardando_verificacao' => true]);
}

// ── POST login ──────────────────────────────────────────────────
if ($method === 'POST' && $action === 'login') {
    $input = json_decode(file_get_contents('php://input'), true);
    $email = trim($input['email'] ?? '');
    $senha = $input['senha'] ?? '';
    $lembrar = !empty($input['lembrar']);

    if (!email_valido($email) || !$senha) erro('E-mail e senha são obrigatórios.');

    $u = $db->querySingle("SELECT id, nome, email, senha_hash, nivel, verificado FROM usuarios WHERE email = '" . SQLite3::escapeString($email) . "'", true);
    if (!$u) erro('E-mail não encontrado.');
    if (!$u['senha_hash']) erro('Esta conta não possui senha. Vá em "Cadastrar" e use este mesmo e-mail para definir sua senha.');
    if (!password_verify($senha, $u['senha_hash'])) erro('Senha incorreta.');
    if (!$u['verificado']) erro('E-mail não verificado. Verifique sua caixa de entrada ou solicite um novo link.', 403);

    $_SESSION['usuario_id'] = $u['id'];
    $_SESSION['usuario_nome'] = $u['nome'];
    $_SESSION['usuario_email'] = $u['email'];
    $_SESSION['usuario_nivel'] = $u['nivel'];

    $db->exec("UPDATE usuarios SET ultimo_login = datetime('now','-3 hours') WHERE id = {$u['id']}");
    log_acesso($db, $u['id'], 'login');

    if ($lembrar) {
        $token = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', time() + LEMBRAR_DIAS * 86400);
        $db->exec("UPDATE usuarios SET lembrar_hash = '$token', lembrar_expira = '$expira' WHERE id = {$u['id']}");
        setcookie('to_lembrar', $token, time() + LEMBRAR_DIAS * 86400, '/', '', false, true);
    }

    resposta(['success' => true, 'message' => 'Login realizado!', 'usuario' => [
        'id' => $u['id'], 'nome' => $u['nome'], 'email' => $u['email'], 'nivel' => $u['nivel']
    ]]);
}

// ── POST logout ─────────────────────────────────────────────────
if ($method === 'POST' && $action === 'logout') {
    $uid = (int)($_SESSION['usuario_id'] ?? 0);
    if ($uid) {
        $db->exec("UPDATE usuarios SET lembrar_hash = NULL, lembrar_expira = NULL WHERE id = $uid");
        log_acesso($db, $uid, 'logout');
    }
    $_SESSION = [];
    session_destroy();
    setcookie('to_lembrar', '', time() - 3600, '/', '', false, true);
    resposta(['success' => true, 'message' => 'Desconectado.']);
}

// ── POST recuperar ──────────────────────────────────────────────
if ($method === 'POST' && $action === 'recuperar') {
    $input = json_decode(file_get_contents('php://input'), true);
    $email = trim($input['email'] ?? '');
    if (!email_valido($email)) erro('Informe um e-mail válido.');

    $u = $db->querySingle("SELECT id, nome FROM usuarios WHERE email = '" . SQLite3::escapeString($email) . "'", true);
    if (!$u) erro('E-mail não encontrado.');

    $token = bin2hex(random_bytes(32));
    $expira = date('Y-m-d H:i:s', time() + 3600);
    $db->exec("UPDATE usuarios SET recuperar_hash = '$token', recuperar_expira = '$expira' WHERE id = {$u['id']}");

    $link = "https://www.tecnoficina.com.br/redefinir-senha.html?token=$token&email=" . urlencode($email);
    $html = "
    <!DOCTYPE html><html><head><meta charset='utf-8'></head>
    <body style='font-family:Arial,sans-serif;background:#f5f5f5;padding:40px;'>
    <div style='max-width:480px;margin:0 auto;background:#fff;border-radius:12px;padding:32px;'>
        <h2 style='color:#00E5FF;text-align:center;'>TecnOficina</h2>
        <p style='color:#333;'>Olá {$u['nome']},</p>
        <p style='color:#333;'>Recebemos um pedido de redefinição de senha. Clique no botão abaixo para criar uma nova senha:</p>
        <div style='text-align:center;margin:24px 0;'>
            <a href='$link' style='background:#00E5FF;color:#000;padding:12px 32px;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;'>Redefinir Senha</a>
        </div>
        <p style='color:#999;font-size:14px;'>Este link expira em 1 hora. Se não foi você, ignore este e-mail.</p>
        <hr style='border:none;border-top:1px solid #eee;margin:24px 0;'>
        <p style='color:#999;font-size:12px;text-align:center;'>TecnOficina — Soluções em Tecnologia</p>
    </div></body></html>";

    enviar_email($email, 'Redefinição de senha — TecnOficina', $html);
    resposta(['success' => true, 'message' => 'Enviamos um link de redefinição para seu e-mail.']);
}

// ── POST redefinir ──────────────────────────────────────────────
if ($method === 'POST' && $action === 'redefinir') {
    $input = json_decode(file_get_contents('php://input'), true);
    $email = trim($input['email'] ?? '');
    $token = trim($input['token'] ?? '');
    $senha = $input['senha'] ?? '';

    if (!email_valido($email) || !$token) erro('Link inválido.');
    if (strlen($senha) < 6) erro('A senha deve ter no mínimo 6 caracteres.');

    $u = $db->querySingle("SELECT id FROM usuarios WHERE email = '" . SQLite3::escapeString($email) . "' AND recuperar_hash = '" . SQLite3::escapeString($token) . "' AND recuperar_expira > datetime('now')", true);
    if (!$u) erro('Link expirado ou inválido. Solicite uma nova redefinição.');

    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $db->exec("UPDATE usuarios SET senha_hash = '$hash', recuperar_hash = NULL, recuperar_expira = NULL WHERE id = {$u['id']}");
    resposta(['success' => true, 'message' => 'Senha redefinida com sucesso! Faça login.']);
}

// ── GET verificar_email ─────────────────────────────────────────
if ($method === 'GET' && $action === 'verificar_email') {
    $email = trim($_GET['email'] ?? '');
    $token = trim($_GET['token'] ?? '');
    if (!email_valido($email) || !$token) erro('Link inválido.');

    $u = $db->querySingle("SELECT id, verificado FROM usuarios WHERE email = '" . SQLite3::escapeString($email) . "' AND verificar_hash = '" . SQLite3::escapeString($token) . "' AND verificar_expira > datetime('now')", true);
    if (!$u) erro('Link expirado ou inválido. Solicite um novo link de verificação.', 410);

    if ($u['verificado']) {
        header('Location: /verificar-email.html?status=ja_verificado');
        exit;
    }

    $db->exec("UPDATE usuarios SET verificado = 1, verificar_hash = NULL, verificar_expira = NULL, data_verificacao = datetime('now','-3 hours') WHERE id = {$u['id']}");
    log_acesso($db, $u['id'], 'verificar_email');

    header('Location: /verificar-email.html?status=sucesso');
    exit;
}

// ── POST reenviar_verificacao ────────────────────────────────────
if ($method === 'POST' && $action === 'reenviar_verificacao') {
    $input = json_decode(file_get_contents('php://input'), true);
    $email = trim($input['email'] ?? '');
    if (!email_valido($email)) erro('Informe um e-mail válido.');

    $u = $db->querySingle("SELECT id, nome, verificado FROM usuarios WHERE email = '" . SQLite3::escapeString($email) . "'", true);
    if (!$u) resposta(['success' => true, 'message' => 'Se o e-mail estiver cadastrado, enviaremos um novo link.']);
    if ($u['verificado']) resposta(['success' => true, 'message' => 'Este e-mail já está verificado. Faça login.']);

    $token = bin2hex(random_bytes(32));
    $expira = date('Y-m-d H:i:s', time() + 86400);
    $db->exec("UPDATE usuarios SET verificar_hash = '$token', verificar_expira = '$expira' WHERE id = {$u['id']}");

    $link = "https://www.tecnoficina.com.br/sistema/auth.php?action=verificar_email&token=$token&email=" . urlencode($email);
    $nome = $u['nome'];
    $html = "
    <!DOCTYPE html><html><head><meta charset='utf-8'></head>
    <body style='font-family:Arial,sans-serif;background:#f5f5f5;padding:40px;'>
    <div style='max-width:480px;margin:0 auto;background:#fff;border-radius:12px;padding:32px;'>
        <h2 style='color:#00E5FF;text-align:center;'>TecnOficina</h2>
        <p style='color:#333;'>Olá $nome,</p>
        <p style='color:#333;'>Aqui está seu novo link de confirmação de e-mail:</p>
        <div style='text-align:center;margin:24px 0;'>
            <a href='$link' style='background:#00E5FF;color:#000;padding:12px 32px;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;'>Confirmar E-mail</a>
        </div>
        <p style='color:#999;font-size:14px;'>Este link expira em 24 horas. Se não foi você, ignore este e-mail.</p>
        <hr style='border:none;border-top:1px solid #eee;margin:24px 0;'>
        <p style='color:#999;font-size:12px;text-align:center;'>TecnOficina — Soluções em Tecnologia</p>
    </div></body></html>";
    enviar_email($email, 'Confirme seu e-mail — TecnOficina', $html);

    resposta(['success' => true, 'message' => 'Novo link de confirmação enviado para seu e-mail.']);
}

// ── GET perfil ──────────────────────────────────────────────────
if ($method === 'GET' && $action === 'perfil') {
    if (empty($_SESSION['usuario_id'])) erro('Não autenticado.', 401);
    $id = (int)$_SESSION['usuario_id'];
    $u = $db->querySingle("SELECT id, nome, email, nivel, newsletter, telefone, data_cadastro, ultimo_login FROM usuarios WHERE id = $id", true);
    if (!$u) erro('Usuário não encontrado.', 404);

    // Assinatura atual
    $assinatura = $db->querySingle("SELECT tipo, valor, status, data_inicio, data_expiracao FROM assinaturas WHERE usuario_id = $id AND status = 'ativo' ORDER BY id DESC LIMIT 1", true);

    // Total doado
    $totalDoacoes = $db->querySingle("SELECT COALESCE(SUM(valor),0) FROM doacoes WHERE usuario_id = $id AND status = 'confirmado'");

    // Downloads
    $listaDownloads = [];
    $tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='downloads'");
    if ($tables && $tables->fetchArray()) {
        $dl = $db->query("SELECT programa, data_download FROM downloads WHERE email = '" . SQLite3::escapeString($u['email']) . "' ORDER BY data_download DESC LIMIT 20");
        if ($dl) while ($d = $dl->fetchArray(SQLITE3_ASSOC)) $listaDownloads[] = $d;
    }

    resposta(['success' => true, 'usuario' => [
        'id' => $u['id'],
        'nome' => $u['nome'],
        'email' => $u['email'],
        'nivel' => $u['nivel'],
        'newsletter' => (int)$u['newsletter'],
        'telefone' => $u['telefone'],
        'data_cadastro' => $u['data_cadastro'],
        'ultimo_login' => $u['ultimo_login'],
        'assinatura' => $assinatura,
        'total_doacoes' => (float)$totalDoacoes,
        'downloads' => $listaDownloads,
    ]]);
}

// ── POST atualizar_perfil ───────────────────────────────────────
if ($method === 'POST' && $action === 'atualizar_perfil') {
    if (empty($_SESSION['usuario_id'])) erro('Não autenticado.', 401);
    $id = (int)$_SESSION['usuario_id'];
    $input = json_decode(file_get_contents('php://input'), true);
    $nome = trim($input['nome'] ?? '');
    $telefone = trim($input['telefone'] ?? '');
    $newsletter = !empty($input['newsletter']) ? 1 : 0;

    if (!$nome) erro('Informe seu nome.');

    $s = $db->prepare("UPDATE usuarios SET nome = :nome, telefone = :tel, newsletter = :news WHERE id = :id");
    $s->bindValue(':nome', $nome, SQLITE3_TEXT);
    $s->bindValue(':tel', $telefone, SQLITE3_TEXT);
    $s->bindValue(':news', $newsletter, SQLITE3_INTEGER);
    $s->bindValue(':id', $id, SQLITE3_INTEGER);
    $s->execute();

    $_SESSION['usuario_nome'] = $nome;
    resposta(['success' => true, 'message' => 'Perfil atualizado.']);
}

// ── POST alterar_senha ──────────────────────────────────────────
if ($method === 'POST' && $action === 'alterar_senha') {
    if (empty($_SESSION['usuario_id'])) erro('Não autenticado.', 401);
    $id = (int)$_SESSION['usuario_id'];
    $input = json_decode(file_get_contents('php://input'), true);
    $atual = $input['senha_atual'] ?? '';
    $nova = $input['nova_senha'] ?? '';

    $u = $db->querySingle("SELECT senha_hash FROM usuarios WHERE id = $id", true);
    if (!$u || !$u['senha_hash']) erro('Conta sem senha configurada.');
    if (!password_verify($atual, $u['senha_hash'])) erro('Senha atual incorreta.');
    if (strlen($nova) < 6) erro('A nova senha deve ter no mínimo 6 caracteres.');

    $hash = password_hash($nova, PASSWORD_DEFAULT);
    $db->exec("UPDATE usuarios SET senha_hash = '$hash' WHERE id = $id");
    resposta(['success' => true, 'message' => 'Senha alterada com sucesso.']);
}

// ── Doações (voluntárias) ───────────────────────────────────────
if ($method === 'POST' && $action === 'registrar_doacao') {
    $input = json_decode(file_get_contents('php://input'), true);
    $valor = floatval($input['valor'] ?? 0);
    $recorrente = !empty($input['recorrente']) ? 1 : 0;
    $mensagem = trim($input['mensagem'] ?? '');
    $nome = trim($input['nome'] ?? '');
    $email = trim($input['email'] ?? '');

    if ($valor < 1) erro('Valor mínimo é R$ 1,00.');

    $uid = !empty($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;

    $pixKey = '26810482000139';
    $pixName = 'Eduardo Marques Pereira';

    $s = $db->prepare("INSERT INTO doacoes (usuario_id, nome, email, valor, metodo, status, recorrente, mensagem) VALUES (:uid, :nome, :email, :valor, 'pix', 'pendente', :rec, :msg)");
    $s->bindValue(':uid', $uid, SQLITE3_INTEGER);
    $s->bindValue(':nome', $nome, SQLITE3_TEXT);
    $s->bindValue(':email', $email, SQLITE3_TEXT);
    $s->bindValue(':valor', $valor, SQLITE3_FLOAT);
    $s->bindValue(':rec', $recorrente, SQLITE3_INTEGER);
    $s->bindValue(':msg', $mensagem, SQLITE3_TEXT);
    $s->execute();

    resposta(['success' => true, 'message' => 'Obrigado pelo interesse em doar!', 'pix' => [
        'chave' => $pixKey,
        'nome' => $pixName,
        'valor' => $valor,
        'recorrente' => $recorrente,
    ]]);
}

if ($method === 'GET' && $action === 'pix_info') {
    resposta(['success' => true, 'pix' => [
        'chave' => '26810482000139',
        'nome' => 'Eduardo Marques Pereira',
        'banco' => 'Banco Inter (Inter Empresas)',
    ]]);
}

// Rota não encontrada
resposta(['success' => false, 'error' => 'Ação inválida.'], 404);
