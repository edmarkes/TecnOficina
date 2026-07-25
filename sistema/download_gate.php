<?php
/**
 * download_gate.php
 * API de cadastro + verificacao de e-mail para liberar downloads.
 *
 * Endpoints (GET):
 *   ?action=status  — Retorna se o usuario atual tem acesso liberado
 *
 * Endpoints (POST, JSON body):
 *   ?action=cadastrar  — { "email": "..." }  → envia codigo
 *   ?action=verificar  — { "email": "...", "codigo": "..." }  → valida codigo
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

// ── Configuracoes ────────────────────────────────────────────────
define('CODIGO_EXPIRA_SEGUNDOS', 900); // 15 minutos
$db_path = __DIR__ . '/db/downloads.sqlite';
$db_dir = dirname($db_path);
if (!is_dir($db_dir)) mkdir($db_dir, 0755, true);

// ── Banco de dados ───────────────────────────────────────────────
$db = new SQLite3($db_path);

// Tabela de avaliacoes (cria se nao existir)
$db->exec("CREATE TABLE IF NOT EXISTS avaliacoes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    nome TEXT,
    whatsapp TEXT,
    empresa TEXT,
    produto TEXT,
    nota INTEGER,
    texto TEXT,
    verificado INTEGER DEFAULT 0,
    data_envio TEXT DEFAULT (datetime('now','-3 hours')),
    data_aprovacao TEXT
)");

$db->exec("CREATE TABLE IF NOT EXISTS usuarios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT UNIQUE NOT NULL,
    nome TEXT,
    whatsapp TEXT,
    empresa TEXT,
    codigo TEXT,
    codigo_expira TEXT,
    verificado INTEGER DEFAULT 0,
    data_cadastro TEXT DEFAULT (datetime('now','-3 hours')),
    data_verificacao TEXT
)");
$db->exec("CREATE TABLE IF NOT EXISTS downloads (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    programa TEXT,
    data_download TEXT DEFAULT (datetime('now','-3 hours'))
)");

// Corrige schema de tabelas existentes (colunas adicionadas depois)
@$db->exec("ALTER TABLE usuarios ADD COLUMN whatsapp TEXT DEFAULT ''");
@$db->exec("ALTER TABLE usuarios ADD COLUMN empresa TEXT DEFAULT ''");

// ── Funções auxiliares ──────────────────────────────────────────

function gerar_codigo($tamanho = 6) {
    $digitos = '0123456789';
    $codigo = '';
    for ($i = 0; $i < $tamanho; $i++) {
        $codigo .= $digitos[random_int(0, strlen($digitos) - 1)];
    }
    return $codigo;
}

function enviar_email($para, $assunto, $mensagem_html) {
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=utf-8\r\n";
    $headers .= "From: TecnOficina <contato@tecnoficina.com.br>\r\n";
    $headers .= "Reply-To: contato@tecnoficina.com.br\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    return mail($para, $assunto, $mensagem_html, $headers);
}

function resposta($dados, $status = 200) {
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function erro($mensagem, $status = 400) {
    resposta(['success' => false, 'error' => $mensagem], $status);
}

function email_valido($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// ── Rotas ───────────────────────────────────────────────────────

$action = $_GET['action'] ?? '';

// GET: status da sessao
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'status') {
    $liberado = isset($_SESSION['download_liberado']) && $_SESSION['download_liberado'] === true;
    $email = $_SESSION['download_email'] ?? '';
    resposta([
        'success' => true,
        'liberado' => $liberado,
        'email' => $email,
    ]);
}

// POST: cadastrar (enviar codigo)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'cadastrar') {
    $input = json_decode(file_get_contents('php://input'), true);
    $email = trim($input['email'] ?? '');
    $nome = trim($input['nome'] ?? '');
    $whatsapp = trim($input['whatsapp'] ?? '');
    $empresa = trim($input['empresa'] ?? '');

    if (!email_valido($email)) {
        erro('Informe um e-mail válido.');
    }
    if (!$nome) {
        erro('Informe seu nome completo.');
    }

    $codigo = gerar_codigo();
    $expira = date('Y-m-d H:i:s', time() + CODIGO_EXPIRA_SEGUNDOS);

    $existe = $db->querySingle("SELECT id FROM usuarios WHERE email = '" . SQLite3::escapeString($email) . "'");
    if ($existe) {
        $stmt = $db->prepare("UPDATE usuarios SET nome = :nome, whatsapp = :whatsapp, empresa = :empresa, codigo = :codigo, codigo_expira = :expira, verificado = 0 WHERE email = :email");
    } else {
        $stmt = $db->prepare("INSERT INTO usuarios (email, nome, whatsapp, empresa, codigo, codigo_expira, verificado) VALUES (:email, :nome, :whatsapp, :empresa, :codigo, :expira, 0)");
    }
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->bindValue(':nome', $nome, SQLITE3_TEXT);
    $stmt->bindValue(':whatsapp', $whatsapp, SQLITE3_TEXT);
    $stmt->bindValue(':empresa', $empresa, SQLITE3_TEXT);
    $stmt->bindValue(':codigo', $codigo, SQLITE3_TEXT);
    $stmt->bindValue(':expira', $expira, SQLITE3_TEXT);
    $stmt->execute();

    // Envia e-mail
    $assunto = "Seu codigo de verificacao — TecnOficina";
    $mensagem = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='utf-8'></head>
    <body style='font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px;'>
        <div style='max-width: 480px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 32px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);'>
            <div style='text-align: center; margin-bottom: 24px;'>
                <h2 style='color: #00E5FF; margin: 0;'>TecnOficina</h2>
                <p style='color: #666; font-size: 14px;'>Verificação de e-mail</p>
            </div>
            <p style='color: #333; font-size: 16px;'>Seu código de verificação é:</p>
            <div style='text-align: center; margin: 24px 0;'>
                <span style='font-size: 36px; font-weight: bold; letter-spacing: 8px; color: #00E5FF; background: #f0f0f0; padding: 12px 24px; border-radius: 8px; display: inline-block;'>$codigo</span>
            </div>
            <p style='color: #666; font-size: 14px;'>Este código expira em 15 minutos.</p>
            <p style='color: #666; font-size: 14px;'>Se você não solicitou este cadastro, ignore este e-mail.</p>
            <hr style='border: none; border-top: 1px solid #eee; margin: 24px 0;'>
            <p style='color: #999; font-size: 12px; text-align: center;'>TecnOficina — Soluções em Tecnologia<br>contato@tecnoficina.com.br</p>
        </div>
    </body>
    </html>";

    $enviado = enviar_email($email, $assunto, $mensagem);

    if ($enviado) {
        resposta([
            'success' => true,
            'message' => 'Código enviado para ' . $email . '. Verifique sua caixa de entrada (e o spam).',
        ]);
    } else {
        error_log("Falha ao enviar e-mail para $email");
        resposta([
            'success' => false,
            'error' => 'Não foi possível enviar o código. Tente novamente mais tarde.',
        ]);
    }
}

// POST: verificar codigo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'verificar') {
    $input = json_decode(file_get_contents('php://input'), true);
    $email = trim($input['email'] ?? '');
    $codigo = trim($input['codigo'] ?? '');

    if (!email_valido($email) || !$codigo) {
        erro('E-mail e código são obrigatórios.');
    }

    $usuario = $db->querySingle("SELECT * FROM usuarios WHERE email = '" . SQLite3::escapeString($email) . "'", true);

    if (!$usuario) {
        erro('E-mail não encontrado. Cadastre-se primeiro.', 404);
    }

    if ($usuario['verificado']) {
        // Já verificado, re-libera
        $_SESSION['download_liberado'] = true;
        $_SESSION['download_email'] = $email;
        resposta(['success' => true, 'message' => 'E-mail já verificado! Redirecionando para download...']);
    }

    if ($usuario['codigo'] !== $codigo) {
        erro('Código incorreto. Tente novamente.');
    }

    $expira = strtotime($usuario['codigo_expira']);
    if (time() > $expira) {
        erro('Código expirado. Solicite um novo código.');
    }

    // Código válido!
    $stmt = $db->prepare("UPDATE usuarios SET verificado = 1, data_verificacao = datetime('now','-3 hours'), codigo = NULL WHERE email = :email");
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->execute();

    $_SESSION['download_liberado'] = true;
    $_SESSION['download_email'] = $email;

    resposta([
        'success' => true,
        'message' => 'E-mail verificado com sucesso! Seu download será liberado.',
    ]);
}

// POST: reenviar código
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'reenviar') {
    $input = json_decode(file_get_contents('php://input'), true);
    $email = trim($input['email'] ?? '');

    if (!email_valido($email)) {
        erro('Informe um e-mail válido.');
    }

    $usuario = $db->querySingle("SELECT id FROM usuarios WHERE email = '" . SQLite3::escapeString($email) . "'");
    if (!$usuario) {
        erro('E-mail não encontrado. Cadastre-se primeiro.', 404);
    }

    $codigo = gerar_codigo();
    $expira = date('Y-m-d H:i:s', time() + CODIGO_EXPIRA_SEGUNDOS);

    $stmt = $db->prepare("UPDATE usuarios SET codigo = :codigo, codigo_expira = :expira, verificado = 0 WHERE email = :email");
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->bindValue(':codigo', $codigo, SQLITE3_TEXT);
    $stmt->bindValue(':expira', $expira, SQLITE3_TEXT);
    $stmt->execute();

    $assunto = "Novo código de verificação — TecnOficina";
    $mensagem = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='utf-8'></head>
    <body style='font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px;'>
        <div style='max-width: 480px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 32px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);'>
            <div style='text-align: center; margin-bottom: 24px;'>
                <h2 style='color: #00E5FF; margin: 0;'>TecnOficina</h2>
                <p style='color: #666; font-size: 14px;'>Novo código de verificação</p>
            </div>
            <p style='color: #333; font-size: 16px;'>Seu novo código de verificação é:</p>
            <div style='text-align: center; margin: 24px 0;'>
                <span style='font-size: 36px; font-weight: bold; letter-spacing: 8px; color: #00E5FF; background: #f0f0f0; padding: 12px 24px; border-radius: 8px; display: inline-block;'>$codigo</span>
            </div>
            <p style='color: #666; font-size: 14px;'>Este código expira em 15 minutos.</p>
            <hr style='border: none; border-top: 1px solid #eee; margin: 24px 0;'>
            <p style='color: #999; font-size: 12px; text-align: center;'>TecnOficina — Soluções em Tecnologia<br>contato@tecnoficina.com.br</p>
        </div>
    </body>
    </html>";

    $enviado = enviar_email($email, $assunto, $mensagem);

    if ($enviado) {
        resposta(['success' => true, 'message' => 'Novo código enviado para ' . $email]);
    } else {
        resposta(['success' => false, 'error' => 'Não foi possível enviar o código. Tente novamente.']);
    }
}

// POST: cadastrar_avaliacao — salva avaliacao pendente (precisa de email verificado)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'cadastrar_avaliacao') {
    $input = json_decode(file_get_contents('php://input'), true);
    $email = trim($input['email'] ?? '');
    $nome  = trim($input['nome'] ?? '');
    $whatsapp = trim($input['whatsapp'] ?? '');
    $empresa  = trim($input['empresa'] ?? '');
    $produto  = trim($input['produto'] ?? '');
    $nota     = intval($input['nota'] ?? 0);
    $texto    = trim($input['texto'] ?? '');

    if (!email_valido($email)) erro('E-mail inválido.');
    if (!$nome) erro('Informe seu nome.');
    if ($nota < 1 || $nota > 5) erro('Nota deve ser entre 1 e 5.');
    if (!$texto) erro('Escreva um comentário.');

    // Verifica se email já foi verificado no sistema de download
    $usuario = $db->querySingle("SELECT verificado FROM usuarios WHERE email = '" . SQLite3::escapeString($email) . "'");
    if (!$usuario || $usuario['verificado'] == 0) {
        erro('Verifique seu e-mail primeiro (use o cadastro de download).');
    }

    $stmt = $db->prepare("INSERT INTO avaliacoes (email, nome, whatsapp, empresa, produto, nota, texto, verificado) VALUES (:email, :nome, :whatsapp, :empresa, :produto, :nota, :texto, 0)");
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->bindValue(':nome', $nome, SQLITE3_TEXT);
    $stmt->bindValue(':whatsapp', $whatsapp, SQLITE3_TEXT);
    $stmt->bindValue(':empresa', $empresa, SQLITE3_TEXT);
    $stmt->bindValue(':produto', $produto, SQLITE3_TEXT);
    $stmt->bindValue(':nota', $nota, SQLITE3_INTEGER);
    $stmt->bindValue(':texto', $texto, SQLITE3_TEXT);
    $stmt->execute();

    resposta(['success' => true, 'message' => 'Avaliação enviada! Aguarde aprovação do administrador.']);
}

// GET: listar_avaliacoes_aprovadas — retorna avaliações aprovadas
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'listar_avaliacoes_aprovadas') {
    $result = $db->query("SELECT nome, produto, nota, texto, data_aprovacao FROM avaliacoes WHERE verificado = 1 ORDER BY data_aprovacao DESC LIMIT 50");
    $avaliacoes = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $avaliacoes[] = [
            'cliente' => $row['nome'],
            'produto_servico' => $row['produto'] ?: 'Geral',
            'nota' => $row['nota'],
            'texto' => $row['texto'],
            'data_publicacao' => $row['data_aprovacao']
        ];
    }
    resposta($avaliacoes);
}

// Rota nao encontrada
resposta(['success' => false, 'error' => 'Acao invalida.'], 404);