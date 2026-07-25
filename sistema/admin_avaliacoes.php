<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

// ── Configuração ────────────────────────────────────────────────
$ADMIN_SENHA = 'Rodin#6691&2814$TO';

// Proteção: só permite se senha via GET ou sessão válida
$senha = $_GET['senha'] ?? '';
$autenticado = false;

if ($senha === $ADMIN_SENHA) {
    $_SESSION['admin_autenticado'] = true;
    $autenticado = true;
} elseif (isset($_SESSION['admin_autenticado']) && $_SESSION['admin_autenticado'] === true) {
    $autenticado = true;
}

if (!$autenticado) {
    header('HTTP/1.1 401 Unauthorized');
    ?>
    <!DOCTYPE html>
    <html lang="pt-br">
    <head>
        <meta charset="UTF-8">
        <title>Acesso Restrito</title>
        <style>
            body{font-family:Arial,sans-serif;background:#1a1a2e;color:#eee;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
            .box{background:#16213e;padding:2rem;border-radius:12px;text-align:center;border:1px solid #0f3460}
            input{padding:8px 12px;border-radius:6px;border:none;background:#0f3460;color:#eee}
            button{padding:8px 16px;margin-left:8px;border:none;border-radius:6px;background:#00E5FF;color:#1a1a2e;font-weight:bold;cursor:pointer}
        </style>
    </head>
    <body>
        <div class="box">
            <h2>🔒 Área Administrativa</h2>
            <p>Digite a senha para acessar o painel de avaliações.</p>
            <form method="GET">
                <input type="password" name="senha" placeholder="Senha" required autofocus>
                <button type="submit">Entrar</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ── Banco de dados ──────────────────────────────────────────────
$db_path = __DIR__ . '/db/downloads.sqlite';
$db = new SQLite3($db_path);

// Tabela de avaliações (cria se não existir)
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

// Ações POST: aprovar / rejeitar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id   = intval($_POST['id'] ?? 0);

    if ($id > 0) {
        if ($acao === 'aprovar') {
            $stmt = $db->prepare("UPDATE avaliacoes SET verificado = 1, data_aprovacao = datetime('now','-3 hours') WHERE id = :id");
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->execute();
        } elseif ($acao === 'rejeitar') {
            $stmt = $db->prepare("DELETE FROM avaliacoes WHERE id = :id");
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->execute();
        }
    }
    // Redireciona para limpar POST
    header('Location: admin_avaliacoes.php?senha=' . urlencode($ADMIN_SENHA));
    exit;
}

// Buscar avaliações
$pendentes = $db->query("SELECT * FROM avaliacoes WHERE verificado = 0 ORDER BY data_envio DESC");
$aprovadas = $db->query("SELECT * FROM avaliacoes WHERE verificado = 1 ORDER BY data_aprovacao DESC LIMIT 50");
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — Avaliações TecnOficina</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root{--bg:#0f0f1a;--card:#1a1a2e;--border:#2a2a4a;--text:#eaeaea;--muted:#888;--primary:#00E5FF;--success:#00E676;--danger:#FF5252}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;padding:2rem}
        .container{max-width:1000px;margin:0 auto}
        h1{font-size:1.8rem;margin-bottom:1.5rem;color:var(--primary)}
        .card{background:var(--card);border:1px solid var(--border);border-radius:12px;padding:1.5rem;margin-bottom:1rem}
        .card-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1rem;flex-wrap:wrap;gap:8px}
        .card-title{font-weight:600;font-size:1.1rem}
        .badge{padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600}
        .badge-pendente{background:rgba(255,193,7,0.2);color:#FFC107}
        .badge-aprovado{background:rgba(0,230,118,0.2);color:var(--success)}
        .info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:1rem;font-size:0.9rem}
        .info-item{display:flex;flex-direction:column}
        .info-label{color:var(--muted);font-size:0.75rem;text-transform:uppercase;margin-bottom:2px}
        .info-value{font-weight:500}
        .texto{background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:1rem;margin-bottom:1rem;white-space:pre-wrap;line-height:1.6}
        .actions{display:flex;gap:8px}
        .btn{padding:8px 16px;border:none;border-radius:6px;font-weight:600;font-size:0.85rem;cursor:pointer;transition:opacity .2s}
        .btn:hover{opacity:.85}
        .btn-primary{background:var(--primary);color:#1a1a2e}
        .btn-success{background:var(--success);color:#1a1a2e}
        .btn-danger{background:var(--danger);color:#fff}
        .section{margin-bottom:2.5rem}
        .section-title{font-size:1.2rem;margin-bottom:1rem;color:var(--muted);font-weight:500}
        .empty{text-align:center;padding:3rem;color:var(--muted)}
        .logout{position:fixed;top:1rem;right:1rem}
        .logout a{color:var(--muted);text-decoration:none;font-size:0.85rem}
        .logout a:hover{color:var(--primary)}
    </style>
</head>
<body>
    <div class="logout"><a href="admin_avaliacoes.php">🔓 Sair</a></div>
    <div class="container">
        <h1><i class="fas fa-star"></i> Painel de Avaliações</h1>

        <!-- Pendentes -->
        <div class="section">
            <h2 class="section-title">⏳ Pendentes de Aprovação</h2>
            <?php
            $temPendentes = false;
            while ($row = $pendentes->fetchArray(SQLITE3_ASSOC)) {
                $temPendentes = true;
            ?>
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><?= htmlspecialchars($row['nome'] ?? 'Anônimo') ?></div>
                    <span class="badge badge-pendente">Pendente</span>
                </div>
                <div class="info-grid">
                    <div class="info-item"><span class="info-label">E-mail</span><span class="info-value"><?= htmlspecialchars($row['email']) ?></span></div>
                    <div class="info-item"><span class="info-label">WhatsApp</span><span class="info-value"><?= htmlspecialchars($row['whatsapp'] ?: '—') ?></span></div>
                    <div class="info-item"><span class="info-label">Empresa</span><span class="info-value"><?= htmlspecialchars($row['empresa'] ?: '—') ?></span></div>
                    <div class="info-item"><span class="info-label">Produto/Serviço</span><span class="info-value"><?= htmlspecialchars($row['produto'] ?: 'Geral') ?></span></div>
                    <div class="info-item"><span class="info-label">Nota</span><span class="info-value"><?= str_repeat('★', $row['nota']) . str_repeat('☆', 5 - $row['nota']) ?></span></div>
                    <div class="info-item"><span class="info-label">Enviado em</span><span class="info-value"><?= date('d/m/Y H:i', strtotime($row['data_envio'])) ?></span></div>
                </div>
                <div class="texto"><?= htmlspecialchars($row['texto']) ?></div>
                <div class="actions">
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <input type="hidden" name="acao" value="aprovar">
                        <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Aprovar</button>
                    </form>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Tem certeza que deseja rejeitar esta avaliação?')">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <input type="hidden" name="acao" value="rejeitar">
                        <button type="submit" class="btn btn-danger"><i class="fas fa-times"></i> Rejeitar</button>
                    </form>
                </div>
            </div>
            <?php } ?>
            <?php if (!$temPendentes): ?>
                <div class="card empty"><i class="fas fa-check-circle" style="font-size:2rem;margin-bottom:8px"></i><p>Nenhuma avaliação pendente.</p></div>
            <?php endif; ?>
        </div>

        <!-- Aprovadas -->
        <div class="section">
            <h2 class="section-title">✅ Aprovadas (últimas 50)</h2>
            <?php
            $temAprovadas = false;
            while ($row = $aprovadas->fetchArray(SQLITE3_ASSOC)) {
                $temAprovadas = true;
            ?>
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><?= htmlspecialchars($row['nome'] ?? 'Anônimo') ?></div>
                    <span class="badge badge-aprovado">Aprovada</span>
                </div>
                <div class="info-grid">
                    <div class="info-item"><span class="info-label">E-mail</span><span class="info-value"><?= htmlspecialchars($row['email']) ?></span></div>
                    <div class="info-item"><span class="info-label">Produto/Serviço</span><span class="info-value"><?= htmlspecialchars($row['produto'] ?: 'Geral') ?></span></div>
                    <div class="info-item"><span class="info-label">Nota</span><span class="info-value"><?= str_repeat('★', $row['nota']) . str_repeat('☆', 5 - $row['nota']) ?></span></div>
                    <div class="info-item"><span class="info-label">Aprovada em</span><span class="info-value"><?= date('d/m/Y H:i', strtotime($row['data_aprovacao'])) ?></span></div>
                </div>
                <div class="texto"><?= htmlspecialchars($row['texto']) ?></div>
            </div>
            <?php } ?>
            <?php if (!$temAprovadas): ?>
                <div class="card empty"><p>Nenhuma avaliação aprovada ainda.</p></div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>