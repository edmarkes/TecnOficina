<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$ADMIN_PASS = 'Rodin#6691&2814$TO';
$db_path = __DIR__ . '/db/downloads.sqlite';
$db = new SQLite3($db_path);

// Tabelas de notificacoes
$db->exec("CREATE TABLE IF NOT EXISTS notificacoes_programas (
  slug TEXT PRIMARY KEY,
  nome TEXT NOT NULL,
  versao_notificada TEXT NOT NULL DEFAULT '',
  ultimo_titulo TEXT DEFAULT '',
  notificado_em TEXT DEFAULT (datetime('now','-3 hours'))
)");

$db->exec("CREATE TABLE IF NOT EXISTS notificacoes_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  slug TEXT NOT NULL,
  versao TEXT NOT NULL,
  tipo TEXT NOT NULL,
  detalhes TEXT DEFAULT '',
  destinatarios INTEGER DEFAULT 0,
  criado_em TEXT DEFAULT (datetime('now','-3 hours'))
)");

$action = $_GET['action'] ?? $_POST['action'] ?? '';

function senha_valida($ADMIN_PASS) {
    return hash_equals($ADMIN_PASS, (string)($_POST['senha'] ?? $_GET['senha'] ?? ''));
}

// STATUS: ultima versao notificada por programa
if ($action === 'status') {
    if (!senha_valida($ADMIN_PASS)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Senha invalida']);
        exit;
    }
    $res = $db->query("SELECT slug, nome, versao_notificada, ultimo_titulo, notificado_em FROM notificacoes_programas ORDER BY nome");
    $programas = [];
    while ($r = $res->fetchArray(SQLITE3_ASSOC)) $programas[] = $r;
    echo json_encode(['success' => true, 'programas' => $programas]);
    exit;
}

// HISTORICO: ultimas notificacoes
if ($action === 'historico') {
    if (!senha_valida($ADMIN_PASS)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Senha invalida']);
        exit;
    }
    $res = $db->query("SELECT * FROM notificacoes_log ORDER BY id DESC LIMIT 50");
    $logs = [];
    while ($r = $res->fetchArray(SQLITE3_ASSOC)) $logs[] = $r;
    echo json_encode(['success' => true, 'historico' => $logs]);
    exit;
}

// NOTIFICAR: publica no forum + email aos membros (somente quando a versao muda)
if ($action === 'notificar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!senha_valida($ADMIN_PASS)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Senha invalida']);
        exit;
    }

    $slug    = trim($_POST['slug'] ?? '');
    $nome    = trim($_POST['nome'] ?? '');
    $versao  = trim($_POST['versao'] ?? '');
    $titulo  = trim($_POST['titulo'] ?? '');
    $texto   = trim($_POST['texto'] ?? '');
    $link    = trim($_POST['link'] ?? '');

    if (!$slug || !$versao || !$titulo) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Informe slug, versao e titulo']);
        exit;
    }
    if (!$nome) $nome = $slug;

    // Regra: nao notificar se a versao ja foi notificada (correcoes nao alteram versao)
    $anterior = $db->querySingle("SELECT versao_notificada FROM notificacoes_programas WHERE slug = '" . SQLite3::escapeString($slug) . "'");
    if ($anterior === $versao) {
        echo json_encode(['success' => false, 'motivo' => 'sem_mudanca', 'message' => 'Versao ' . $versao . ' de ' . $nome . ' ja foi notificada anteriormente']);
        exit;
    }

    // 1) Garantir tabelas do forum + categoria Novidades
    $db->exec("CREATE TABLE IF NOT EXISTS forum_categorias (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      nome TEXT NOT NULL UNIQUE,
      slug TEXT UNIQUE,
      descricao TEXT,
      icon TEXT DEFAULT 'fas fa-comments'
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS forum_topicos (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      categoria_id INTEGER,
      usuario_id INTEGER,
      autor TEXT NOT NULL,
      titulo TEXT NOT NULL,
      descricao TEXT NOT NULL,
      tags TEXT DEFAULT '',
      visualizacoes INTEGER DEFAULT 0,
      status TEXT DEFAULT 'ativo',
      criado_em TEXT DEFAULT (datetime('now','-3 hours')),
      atualizado_em TEXT
    )");
    $db->exec("INSERT OR IGNORE INTO forum_categorias (nome, slug, descricao, icon) VALUES ('Novidades', 'novidades', 'Novos programas e atualizacoes de versao', 'fas fa-bullhorn')");
    $cat_id = $db->querySingle("SELECT id FROM forum_categorias WHERE slug = 'novidades'");

    // 2) Criar topico no forum
    $prefixo = ($anterior === false || $anterior === null) ? '[Novo Programa] ' : '[Atualizacao] ';
    $titulo_topico = (strpos($titulo, '[Novo Programa]') !== false || strpos($titulo, '[Atualizacao]') !== false) ? $titulo : $prefixo . $titulo;
    if ($texto && $link) {
        $descricao = $texto . "\n\nBaixar: " . $link;
    } else {
        $descricao = $texto ?: $titulo_topico;
    }
    $stmt = $db->prepare("INSERT INTO forum_topicos (categoria_id, usuario_id, autor, titulo, descricao, tags) VALUES (?, NULL, 'TecnOficina', ?, ?, ?)");
    $stmt->bindValue(1, (int)$cat_id, SQLITE3_INTEGER);
    $stmt->bindValue(2, $titulo_topico, SQLITE3_TEXT);
    $stmt->bindValue(3, $descricao, SQLITE3_TEXT);
    $stmt->bindValue(4, $slug, SQLITE3_TEXT);
    $stmt->execute();
    $topico_id = $db->lastInsertRowid();

    // 3) Enviar email aos membros do clube (newsletter ativa + nivel membro/premium)
    $lista = [];
    if ($db->querySingle("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='usuarios'")
        && $db->querySingle("SELECT COUNT(*) FROM pragma_table_info('usuarios') WHERE name = 'newsletter'")) {
        $membros = $db->query("SELECT nome, email, whatsapp, telefone FROM usuarios WHERE newsletter = 1 AND nivel IN ('membro', 'premium') AND verificado = 1");
        if ($membros) {
            while ($m = $membros->fetchArray(SQLITE3_ASSOC)) $lista[] = $m;
        }
    }
    $enviados = 0;
    $falhas = 0;

    $from = 'contato@tecnoficina.com.br';
    $assunto_email = $nome . ' ' . $versao . ' - Novidade TecnOficina';
    $corpo_titulo = $titulo_topico;
    $corpo_texto = nl2br(htmlspecialchars($texto));
    $corpo_link = $link;

    foreach ($lista as $m) {
        $nome_membro = htmlspecialchars($m['nome'] ?: 'Clube de Membros');
        $wpp = '';
        if (!empty($m['whatsapp'])) {
            $digits = preg_replace('/\D/', '', $m['whatsapp']);
            if (strlen($digits) >= 10) {
                if (strlen($digits) === 10) $digits = '55' . $digits;
                if (strlen($digits) === 11 && substr($digits, 0, 2) !== '55') $digits = '55' . $digits;
                $msg_wpp = 'Olá! Acabou de sair: ' . $titulo_topico . '. ' . ($corpo_link ? $corpo_link : '');
                $wpp = '<p><a href="https://wa.me/' . $digits . '?text=' . rawurlencode($msg_wpp) . '" style="background:#25D366;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none;">Compartilhar no WhatsApp</a></p>';
            }
        }
        $corpo = "
        <html>
        <head>
        <meta charset='UTF-8'>
        <style>
          body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
          .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f5f5f5; border-radius: 8px; }
          .header { background: #00E5FF; color: #000; padding: 20px; border-radius: 8px 8px 0 0; text-align: center; }
          .content { background: #fff; padding: 20px; }
          .footer { background: #333; color: #fff; padding: 15px; text-align: center; font-size: 12px; border-radius: 0 0 8px 8px; }
          .botao { display: inline-block; background: #00E5FF; color: #000; padding: 12px 20px; border-radius: 6px; text-decoration: none; font-weight: bold; }
        </style>
        </head>
        <body>
        <div class='container'>
          <div class='header'>
            <h1>" . htmlspecialchars($corpo_titulo) . "</h1>
            <p style='margin:0;'><strong>" . htmlspecialchars($nome) . " " . htmlspecialchars($versao) . "</strong></p>
          </div>
          <div class='content'>
            <p>Olá <strong>" . $nome_membro . "</strong>,</p>
            <p>Acabamos de publicar uma novidade no Clube de Membros da TecnOficina:</p>
            <div style='background:#f9f9f9; padding:15px; border-radius:6px; margin:20px 0; border-left:3px solid #00E5FF;'>
              " . $corpo_texto . "
            </div>
            " . ($corpo_link ? "<p style='text-align:center;'><a href='" . htmlspecialchars($corpo_link) . "' class='botao'>Baixar agora</a></p>" : '') . "
            <p style='text-align:center;'><a href='https://tecnoficina.com.br/forum.html' style='color:#00B8D4;'>Ver no fórum da TecnOficina</a></p>
            " . $wpp . "
            <p style='color:#666; font-size:12px; margin-top:30px;'>Você recebeu este e-mail porque é membro do Clube de Membros TecnOficina e aceitou receber comunicações. Se não quiser mais receber, desative a opção de newsletter na sua conta.</p>
          </div>
          <div class='footer'>
            <p>TecnOficina © " . date('Y') . " | www.tecnoficina.com.br</p>
          </div>
        </div>
        </body>
        </html>
        ";
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: TecnOficina <" . $from . ">\r\n";
        $headers .= "Reply-To: " . $from . "\r\n";
        if (@mail($m['email'], $assunto_email, $corpo, $headers)) {
            $enviados++;
        } else {
            $falhas++;
        }
    }

    // 4) Registrar versao notificada
    $stmt = $db->prepare("INSERT INTO notificacoes_programas (slug, nome, versao_notificada, ultimo_titulo) VALUES (?, ?, ?, ?) ON CONFLICT(slug) DO UPDATE SET nome = excluded.nome, versao_notificada = excluded.versao_notificada, ultimo_titulo = excluded.ultimo_titulo, notificado_em = datetime('now','-3 hours')");
    $stmt->bindValue(1, $slug, SQLITE3_TEXT);
    $stmt->bindValue(2, $nome, SQLITE3_TEXT);
    $stmt->bindValue(3, $versao, SQLITE3_TEXT);
    $stmt->bindValue(4, $titulo_topico, SQLITE3_TEXT);
    $stmt->execute();

    // 5) Log
    $stmt = $db->prepare("INSERT INTO notificacoes_log (slug, versao, tipo, detalhes, destinatarios) VALUES (?, ?, 'forum+email', ?, ?)");
    $stmt->bindValue(1, $slug, SQLITE3_TEXT);
    $stmt->bindValue(2, $versao, SQLITE3_TEXT);
    $stmt->bindValue(3, 'Topico #' . $topico_id . '; emails: ' . $enviados . ' enviado(s), ' . $falhas . ' falha(s)', SQLITE3_TEXT);
    $stmt->bindValue(4, $enviados + $falhas, SQLITE3_INTEGER);
    $stmt->execute();

    echo json_encode([
        'success' => true,
        'message' => 'Novidade publicada: topico #' . $topico_id . ' no forum e ' . $enviados . ' e-mail(s) enviado(s)',
        'topico_id' => $topico_id,
        'emails_enviados' => $enviados,
        'emails_falhas' => $falhas,
        'membros_total' => count($lista),
        'versao_registrada' => $versao
    ]);
    exit;
}

http_response_code(404);
echo json_encode(['success' => false, 'message' => 'Acao nao encontrada']);
exit;
