<?php
session_start();
$ADMIN_PASS = 'Rodin#6691&2814$TO';
$db_path = __DIR__ . '/db/downloads.sqlite';
$db = new SQLite3($db_path);

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['senha'])) {
    if ($_POST['senha'] === $ADMIN_PASS) {
        $_SESSION['admin_logado'] = true;
    } else {
        $erro_login = 'Senha incorreta.';
    }
}
if (isset($_GET['logout'])) {
    $_SESSION['admin_logado'] = false;
    session_destroy();
}
if (empty($_SESSION['admin_logado'])) {
    echo '<!DOCTYPE html><html lang="pt-br"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Admin - TecnOficina</title><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"><style>*{margin:0;padding:0;box-sizing:border-box}body{font-family:Segoe UI,Arial,sans-serif;background:#0f0f1a;color:#e0e0e0;display:flex;align-items:center;justify-content:center;min-height:100vh}.login-box{background:#1a1a2e;padding:40px;border-radius:12px;width:360px;border:1px solid #2a2a4a}.login-box h1{color:#00E5FF;font-size:1.4rem;margin-bottom:4px}.login-box p{color:#888;margin-bottom:24px;font-size:.9rem}.login-box input{width:100%;padding:12px;border:1px solid #333;border-radius:8px;background:#12121f;color:#e0e0e0;font-size:1rem;margin-bottom:16px}.login-box button{width:100%;padding:12px;background:#00E5FF;color:#000;border:none;border-radius:8px;font-size:1rem;font-weight:700;cursor:pointer}.erro{color:#FF5252;margin-bottom:12px;font-size:.9rem}</style></head><body><div class="login-box"><h1><i class="fas fa-lock"></i> Painel Administrativo</h1><p>Acesso restrito</p>';
    if (isset($erro_login)) echo '<div class="erro"><i class="fas fa-exclamation-circle"></i> ' . $erro_login . '</div>';
    echo '<form method="POST"><input type="password" name="senha" placeholder="Senha de administrador" autofocus required><button type="submit"><i class="fas fa-sign-in-alt"></i> Entrar</button></form></div></body></html>';
    exit;
}

// Ações
$action = $_GET['action'] ?? '';
if ($action === 'verificar_usuario' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("UPDATE usuarios SET verificado = 1, data_verificacao = datetime('now','-3 hours') WHERE id = $id");
    header('Location: admin-painel.php?tab=usuarios');
    exit;
}
if ($action === 'nivel_usuario' && isset($_GET['id']) && isset($_GET['nivel'])) {
    $id = (int)$_GET['id'];
    $nivel = $_GET['nivel'];
    $db->exec("UPDATE usuarios SET nivel = '$nivel' WHERE id = $id");
    header('Location: admin-painel.php?tab=usuarios');
    exit;
}
if ($action === 'deletar_usuario' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("DELETE FROM usuarios WHERE id = $id");
    $db->exec("DELETE FROM assinaturas WHERE usuario_id = $id");
    $db->exec("DELETE FROM doacoes WHERE usuario_id = $id");
    $db->exec("DELETE FROM log_acessos WHERE usuario_id = $id");
    header('Location: admin-painel.php?tab=usuarios');
    exit;
}
if ($action === 'confirmar_doacao' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("UPDATE doacoes SET status = 'confirmado' WHERE id = $id");
    header('Location: admin-painel.php?tab=doacoes');
    exit;
}
if ($action === 'deletar_doacao' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("DELETE FROM doacoes WHERE id = $id");
    header('Location: admin-painel.php?tab=doacoes');
    exit;
}

// Ferramentas
if ($action === 'deletar_ferramenta' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("DELETE FROM ferramentas WHERE id = $id");
    header('Location: admin-painel.php?tab=ferramentas');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_ferramenta'])) {
    $id = (int)($_POST['id'] ?? 0);
    $nome = SQLite3::escapeString($_POST['nome'] ?? '');
    $slug = SQLite3::escapeString($_POST['slug'] ?? '');
    $descrição = SQLite3::escapeString($_POST['descrição'] ?? '');
    $tipo = $_POST['tipo'] === 'membro' ? 'membro' : 'free';
    $arquivo_url = SQLite3::escapeString($_POST['arquivo_url'] ?? '');
    $versao = SQLite3::escapeString($_POST['versao'] ?? '1.0.0');
    if ($id > 0) {
        $db->exec("UPDATE ferramentas SET nome='$nome', slug='$slug', descrição='$descrição', tipo='$tipo', arquivo_url='$arquivo_url', versao='$versao' WHERE id=$id");
    } else {
        $db->exec("INSERT INTO ferramentas (nome, slug, descrição, tipo, arquivo_url, versao) VALUES ('$nome', '$slug', '$descrição', '$tipo', '$arquivo_url', '$versao')");
    }
    echo '<script>location.href="?tab=ferramentas"</script>';
    exit;
}

// Reports (bug reports)
if ($action === 'resolver_report' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("UPDATE bug_reports SET status='resolvido' WHERE id=$id");
    header('Location: admin-painel.php?tab=reports');
    exit;
}
if ($action === 'deletar_report' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("DELETE FROM bug_reports WHERE id=$id");
    header('Location: admin-painel.php?tab=reports');
    exit;
}

// Consultoria
if ($action === 'responder_consulta' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("UPDATE consultoria SET status='respondido' WHERE id=$id");
    header('Location: admin-painel.php?tab=consultoria');
    exit;
}
if ($action === 'publicar_consulta' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("UPDATE consultoria SET status='publicado' WHERE id=$id");
    header('Location: admin-painel.php?tab=consultoria');
    exit;
}
if ($action === 'arquivar_consulta' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("UPDATE consultoria SET status='arquivado' WHERE id=$id");
    header('Location: admin-painel.php?tab=consultoria');
    exit;
}
if ($action === 'deletar_consulta' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("DELETE FROM consultoria WHERE id=$id");
    header('Location: admin-painel.php?tab=consultoria');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_resposta'])) {
    $id = (int)($_POST['id'] ?? 0);
    $resposta = SQLite3::escapeString($_POST['resposta'] ?? '');
    $respondido_por = SQLite3::escapeString($_POST['respondido_por'] ?? 'Admin');
    $db->exec("UPDATE consultoria SET resposta='$resposta', respondido_por='$respondido_por', status='respondido', data_resposta=datetime('now','-3 hours') WHERE id=$id");
    echo '<script>location.href="?tab=consultoria"</script>';
    exit;
}

// Contatos
if ($action === 'deletar_contato' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("DELETE FROM contatos WHERE id=$id");
    header('Location: admin-painel.php?tab=contatos');
    exit;
}

// Depoimentos
if ($action === 'aprovar_depoimento' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("UPDATE depoimentos SET status='aprovado', data_aprovacao=datetime('now','-3 hours') WHERE id=$id");
    header('Location: admin-painel.php?tab=depoimentos');
    exit;
}
if ($action === 'rejeitar_depoimento' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("UPDATE depoimentos SET status='rejeitado' WHERE id=$id");
    header('Location: admin-painel.php?tab=depoimentos');
    exit;
}
if ($action === 'deletar_depoimento' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("DELETE FROM depoimentos WHERE id=$id");
    header('Location: admin-painel.php?tab=depoimentos');
    exit;
}

// Indicações
if ($action === 'aprovar_indicacao' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("UPDATE indicações SET status='aprovada', data_aprovacao=datetime('now','-3 hours') WHERE id=$id");
    // Criar recompensa automaticamente
    $ind = $db->querySingle("SELECT * FROM indicações WHERE id=$id", true);
    if ($ind) {
        $valor = $ind['valor_venda'] * 0.1;
        $db->exec("INSERT INTO recompensas (usuario_id, indicacao_id, tipo, valor, descrição, status) VALUES ({$ind['indicador_id']}, $id, 'comissao', $valor, 'Comissão por indicação aprovada', 'pendente')");
    }
    header('Location: admin-painel.php?tab=indicações');
    exit;
}
if ($action === 'rejeitar_indicacao' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("UPDATE indicações SET status='rejeitada' WHERE id=$id");
    header('Location: admin-painel.php?tab=indicações');
    exit;
}
if ($action === 'deletar_indicacao' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("DELETE FROM indicações WHERE id=$id");
    header('Location: admin-painel.php?tab=indicações');
    exit;
}

$tab = $_GET['tab'] ?? 'dashboard';

// Criar tabelas auxiliares se não existirem
$db->exec("CREATE TABLE IF NOT EXISTS ferramentas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    slug TEXT NOT NULL,
    descrição TEXT DEFAULT '',
    tipo TEXT DEFAULT 'free',
    arquivo_url TEXT DEFAULT '',
    versao TEXT DEFAULT '1.0.0',
    ativo INTEGER DEFAULT 1,
    data_criacao TEXT DEFAULT (datetime('now','-3 hours'))
)");
$db->exec("CREATE TABLE IF NOT EXISTS bug_reports (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    programa TEXT NOT NULL,
    email TEXT DEFAULT '',
    descrição TEXT NOT NULL,
    status TEXT DEFAULT 'pendente',
    data TEXT DEFAULT (datetime('now','-3 hours'))
)");
$db->exec("CREATE TABLE IF NOT EXISTS consultoria (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titulo TEXT NOT NULL,
    pergunta TEXT NOT NULL,
    autor_nome TEXT NOT NULL,
    autor_email TEXT DEFAULT '',
    resposta TEXT DEFAULT '',
    respondido_por TEXT DEFAULT '',
    status TEXT DEFAULT 'aberto',
    data_pergunta TEXT DEFAULT (datetime('now','-3 hours')),
    data_resposta TEXT DEFAULT NULL
)");

// Estatísticas
$total_usuarios = $db->querySingle("SELECT COUNT(*) FROM usuarios");
$total_verificados = $db->querySingle("SELECT COUNT(*) FROM usuarios WHERE verificado = 1");
$total_doacoes = $db->querySingle("SELECT COUNT(*) FROM doacoes");
$total_confirmadas = $db->querySingle("SELECT COUNT(*) FROM doacoes WHERE status = 'confirmado'");
$total_assinaturas = $db->querySingle("SELECT COUNT(*) FROM assinaturas WHERE status = 'ativo'");
$soma_doacoes = $db->querySingle("SELECT COALESCE(SUM(valor),0) FROM doacoes WHERE status = 'confirmado'");
$com_senha = $db->querySingle("SELECT COUNT(*) FROM usuarios WHERE senha_hash IS NOT NULL AND senha_hash != ''");
$sem_senha = $total_usuarios - $com_senha;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin — TecnOficina</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI',Arial,sans-serif; background:#0f0f1a; color:#e0e0e0; }
        .topo { background:#1a1a2e; border-bottom:1px solid #2a2a4a; padding:16px 24px; display:flex; align-items:center; justify-content:space-between; }
        .topo h1 { font-size:1.2rem; color:#00E5FF; display:flex; align-items:center; gap:10px; }
        .topo .user-info { font-size:.85rem; color:#888; display:flex; align-items:center; gap:16px; }
        .topo a { color:#FF5252; text-decoration:none; font-size:.85rem; }
        .container { max-width:1400px; margin:0 auto; padding:24px; }
        .tabs { display:flex; gap:4px; margin-bottom:24px; flex-wrap:wrap; }
        .tab { padding:10px 20px; border-radius:8px 8px 0 0; cursor:pointer; font-size:.9rem; font-weight:600; background:#1a1a2e; color:#888; border:1px solid #2a2a4a; border-bottom:none; text-decoration:none; transition:all .2s; }
        .tab:hover { background:#1f1f35; color:#e0e0e0; }
        .tab.active { background:#12121f; color:#00E5FF; border-color:#00E5FF; }
        .stats { display:grid; grid-template-columns:repeat(auto-fit, minmax(160px,1fr)); gap:12px; margin-bottom:24px; }
        .stat-card { background:#1a1a2e; border:1px solid #2a2a4a; border-radius:10px; padding:16px; text-align:center; }
        .stat-card .num { font-size:1.8rem; font-weight:700; color:#00E5FF; }
        .stat-card .label { font-size:.8rem; color:#888; margin-top:4px; }
        table { width:100%; border-collapse:collapse; background:#1a1a2e; border-radius:10px; overflow:hidden; }
        th, td { padding:8px 10px; text-align:left; border-bottom:1px solid #2a2a4a; font-size:.82rem; }
        th { background:#12121f; color:#00E5FF; font-weight:600; white-space:nowrap; }
        tr:hover { background:#1f1f35; }
        .badge { display:inline-block; padding:2px 8px; border-radius:4px; font-size:.75rem; font-weight:600; }
        .badge-verificado { background:rgba(0,230,118,.15); color:#00E676; }
        .badge-pendente { background:rgba(255,193,7,.15); color:#FFC107; }
        .badge-admin { background:rgba(0,229,255,.15); color:#00E5FF; }
        .badge-gratuito { background:rgba(136,136,136,.15); color:#888; }
        .badge-membro { background:rgba(156,39,176,.15); color:#CE93D8; }
        .badge-premium { background:rgba(255,215,0,.15); color:#FFD700; }
        .badge-contribuidor { background:rgba(33,150,243,.15); color:#64B5F6; }
        .badge-moderador { background:rgba(255,152,0,.15); color:#FFB74D; }
        .badge-confirmado { background:rgba(0,230,118,.15); color:#00E676; }
        .badge-pendente-pag { background:rgba(255,193,7,.15); color:#FFC107; }
        .acoes { display:flex; gap:6px; flex-wrap:wrap; }
        .btn { padding:5px 12px; border:none; border-radius:6px; font-size:.78rem; cursor:pointer; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:4px; transition:opacity .2s; }
        .btn:hover { opacity:.8; }
        .btn-sm { padding:3px 8px; font-size:.72rem; }
        .btn-primary { background:#00E5FF; color:#000; }
        .btn-success { background:#00E676; color:#000; }
        .btn-danger { background:#FF5252; color:#fff; }
        .btn-warning { background:#FFC107; color:#000; }
        .btn-outline { background:transparent; border:1px solid #444; color:#e0e0e0; }
        .vazio { text-align:center; padding:40px; color:#666; }
        .mono { font-family:monospace; font-size:.75rem; }
        .tag { display:inline-block; padding:2px 6px; border-radius:4px; font-size:.72rem; background:#2a2a4a; }
        .pagination { margin-top:16px; display:flex; gap:6px; justify-content:center; }
        .pagination a { padding:6px 12px; border-radius:6px; background:#1a1a2e; color:#888; text-decoration:none; font-size:.85rem; }
        .pagination a.active { background:#00E5FF; color:#000; font-weight:600; }
        .busca { display:flex; gap:8px; margin-bottom:16px; flex-wrap:wrap; }
        .busca input, .busca select { padding:8px 12px; border:1px solid #333; border-radius:6px; background:#12121f; color:#e0e0e0; font-size:.85rem; }
        .busca button { padding:8px 16px; background:#00E5FF; color:#000; border:none; border-radius:6px; cursor:pointer; font-weight:600; }
        @media (max-width:768px) { table { font-size:.75rem; } th, td { padding:5px 6px; } .stats { grid-template-columns:repeat(2,1fr); } }
    </style>
</head>
<body>
<div class="topo">
    <h1><i class="fas fa-shield-alt"></i> Painel TecnOficina</h1>
    <div class="user-info">
        <span><i class="fas fa-database"></i> <?= $total_usuarios ?> usuários</span>
        <a href="?logout=1"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>
</div>
<div class="container">
    <div class="tabs">
        <a href="?tab=dashboard" class="tab <?= $tab === 'dashboard' ? 'active' : '' ?>"><i class="fas fa-chart-pie"></i> Dashboard</a>
        <a href="?tab=usuarios" class="tab <?= $tab === 'usuarios' ? 'active' : '' ?>"><i class="fas fa-users"></i> Usuários</a>
        <a href="?tab=doacoes" class="tab <?= $tab === 'doacoes' ? 'active' : '' ?>"><i class="fas fa-heart"></i> Doações</a>
        <a href="?tab=assinaturas" class="tab <?= $tab === 'assinaturas' ? 'active' : '' ?>"><i class="fas fa-crown"></i> Assinaturas</a>
        <a href="?tab=parceiros" class="tab <?= $tab === 'parceiros' ? 'active' : '' ?>"><i class="fas fa-handshake"></i> Parceiros</a>
        <a href="?tab=ferramentas" class="tab <?= $tab === 'ferramentas' ? 'active' : '' ?>"><i class="fas fa-tools"></i> Ferramentas</a>
        <a href="?tab=reports" class="tab <?= $tab === 'reports' ? 'active' : '' ?>"><i class="fas fa-bug"></i> Reports</a>
        <a href="?tab=consultoria" class="tab <?= $tab === 'consultoria' ? 'active' : '' ?>"><i class="fas fa-comments"></i> Consultoria</a>
        <a href="?tab=depoimentos" class="tab <?= $tab === 'depoimentos' ? 'active' : '' ?>"><i class="fas fa-quote-left"></i> Depoimentos</a>
<a href="?tab=indicações" class="tab <?= $tab === 'indicações' ? 'active' : '' ?>"><i class="fas fa-share-nodes"></i> Indicações</a>
<a href="?tab=contatos" class="tab <?= $tab === 'contatos' ? 'active' : '' ?>"><i class="fas fa-envelope"></i> Contatos</a>
<a href="?tab=logs" class="tab <?= $tab === 'logs' ? 'active' : '' ?>"><i class="fas fa-history"></i> Logs</a>
        <a href="?tab=notificacoes" class="tab <?= $tab === 'notificacoes' ? 'active' : '' ?>"><i class="fas fa-bullhorn"></i> Notificações</a>
    </div>

<?php if ($tab === 'dashboard'): ?>
    <div class="stats">
        <div class="stat-card"><div class="num"><?= $total_usuarios ?></div><div class="label">Total Usuários</div></div>
        <div class="stat-card"><div class="num"><?= $total_verificados ?></div><div class="label">E-mails Verificados</div></div>
        <div class="stat-card"><div class="num"><?= $total_assinaturas ?></div><div class="label">Assinaturas Ativas</div></div>
        <div class="stat-card"><div class="num"><?= $total_confirmadas ?></div><div class="label">Doações Confirmadas</div></div>
        <div class="stat-card"><div class="num">R$ <?= number_format($soma_doacoes, 2, ',', '.') ?></div><div class="label">Total Arrecadado</div></div>
        <div class="stat-card"><div class="num"><?= $com_senha ?></div><div class="label">Com Senha</div></div>
        <div class="stat-card"><div class="num"><?= $sem_senha ?></div><div class="label">Sem Senha (gate)</div></div>
        <div class="stat-card"><div class="num"><?= $db->querySingle("SELECT COUNT(*) FROM ferramentas") ?></div><div class="label">Ferramentas</div></div>
        <div class="stat-card"><div class="num"><?= $db->querySingle("SELECT COUNT(*) FROM bug_reports WHERE status='pendente'") ?></div><div class="label">Reports Pendentes</div></div>
        <div class="stat-card"><div class="num"><?= $db->querySingle("SELECT COUNT(*) FROM consultoria WHERE status='aberto' OR status='respondido'") ?></div><div class="label">Consultas Abertas</div></div>
    </div>

    <div style="background:#1a1a2e;border:1px solid #2a2a4a;border-radius:10px;padding:20px;">
        <h3 style="margin-bottom:12px;color:#00E5FF;"><i class="fas fa-clock"></i> Últimos cadastros</h3>
        <table>
            <thead><tr><th>ID</th><th>Nome</th><th>Email</th><th>Nível</th><th>Verificado</th><th>Data</th></tr></thead>
            <tbody>
            <?php $ultimos = $db->query("SELECT id, nome, email, nivel, verificado, data_cadastro FROM usuarios ORDER BY data_cadastro DESC LIMIT 10"); ?>
            <?php while ($u = $ultimos->fetchArray(SQLITE3_ASSOC)): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['nome'] ?? '') ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><span class="badge badge-<?= $u['nivel'] ?>"><?= $u['nivel'] ?></span></td>
                    <td><span class="badge badge-<?= $u['verificado'] ? 'verificado' : 'pendente' ?>"><?= $u['verificado'] ? 'Sim' : 'Não' ?></span></td>
                    <td><?= $u['data_cadastro'] ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'usuarios'): ?>
    <?php
    $busca = $_GET['busca'] ?? '';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 50;
    $where = '';
    $params = [];
    if ($busca) {
        $where = " WHERE email LIKE '%" . SQLite3::escapeString($busca) . "%' OR nome LIKE '%" . SQLite3::escapeString($busca) . "%'";
    }
    $total = $db->querySingle("SELECT COUNT(*) FROM usuarios$where");
    $offset = ($page - 1) * $perPage;
    $pages = ceil($total / $perPage);
    $usuarios = $db->query("SELECT * FROM usuarios$where ORDER BY data_cadastro DESC LIMIT $perPage OFFSET $offset");
    ?>
    <form class="busca" method="GET">
        <input type="hidden" name="tab" value="usuarios">
        <input type="text" name="busca" placeholder="Buscar por nome ou email..." value="<?= htmlspecialchars($busca) ?>">
        <button type="submit"><i class="fas fa-search"></i> Buscar</button>
    </form>
    <table>
        <thead><tr><th>ID</th><th>Nome</th><th>Email</th><th>WhatsApp</th><th>Nível</th><th>Verificado</th><th>News</th><th>Cadastro</th><th>Último Login</th><th>Ações</th></tr></thead>
        <tbody>
        <?php $tem = false; while ($u = $usuarios->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><strong><?= htmlspecialchars($u['nome'] ?? '') ?></strong></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['whatsapp'] ?? '') ?: '-' ?></td>
                <td>
                    <span class="badge badge-<?= $u['nivel'] ?>"><?= $u['nivel'] ?></span>
                    <div style="margin-top:4px;display:flex;gap:4px;flex-wrap:wrap;">
                        <a href="?tab=usuarios&action=nivel_usuario&id=<?= $u['id'] ?>&nivel=gratuito" class="btn btn-sm btn-outline">Gratuito</a>
                        <a href="?tab=usuarios&action=nivel_usuario&id=<?= $u['id'] ?>&nivel=membro" class="btn btn-sm btn-outline">Membro</a>
                        <a href="?tab=usuarios&action=nivel_usuario&id=<?= $u['id'] ?>&nivel=contribuidor" class="btn btn-sm btn-outline">Contribuidor</a>
                        <a href="?tab=usuarios&action=nivel_usuario&id=<?= $u['id'] ?>&nivel=moderador" class="btn btn-sm btn-outline">Moderador</a>
                        <a href="?tab=usuarios&action=nivel_usuario&id=<?= $u['id'] ?>&nivel=admin" class="btn btn-sm btn-outline">Admin</a>
                    </div>
                </td>
                <td>
                    <?php if ($u['verificado']): ?>
                        <span class="badge badge-verificado">Sim</span>
                    <?php else: ?>
                        <span class="badge badge-pendente">Não</span>
                        <a href="?tab=usuarios&action=verificar_usuario&id=<?= $u['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Verificar <?= htmlspecialchars(addslashes($u['email'])) ?>?')"><i class="fas fa-check"></i> Verificar</a>
                    <?php endif; ?>
                </td>
                <td><?= $u['newsletter'] ? 'Sim' : 'Não' ?></td>
                <td><?= $u['data_cadastro'] ?></td>
                <td><?= $u['ultimo_login'] ?: '-' ?></td>
                <td class="acoes">
                    <a href="?tab=usuarios&action=deletar_usuario&id=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir usuário <?= htmlspecialchars(addslashes($u['email'])) ?> e todos os dados relacionados?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
        <?php endwhile; if (!$tem): ?><tr><td colspan="10" class="vazio">Nenhum usuário encontrado.</td></tr><?php endif; ?>
        </tbody>
    </table>
    <?php if ($pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="?tab=usuarios&busca=<?= urlencode($busca) ?>&page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

<?php elseif ($tab === 'doacoes'): ?>
    <?php
    $doacoes = $db->query("SELECT d.*, u.nome as unome, u.email as uemail FROM doacoes d LEFT JOIN usuarios u ON d.usuario_id = u.id ORDER BY d.data_doacao DESC LIMIT 100");
    ?>
    <table>
        <thead><tr><th>ID</th><th>Usuário</th><th>Email</th><th>Valor</th><th>Status</th><th>Recorrente</th><th>Mensagem</th><th>Data</th><th>Ações</th></tr></thead>
        <tbody>
        <?php $tem = false; while ($d = $doacoes->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
            <tr>
                <td><?= $d['id'] ?></td>
                <td><?= htmlspecialchars($d['unome'] ?? $d['nome'] ?? '-') ?></td>
                <td><?= htmlspecialchars($d['uemail'] ?? $d['email'] ?? '-') ?></td>
                <td><strong>R$ <?= number_format($d['valor'], 2, ',', '.') ?></strong></td>
                <td><span class="badge badge-<?= $d['status'] === 'confirmado' ? 'confirmado' : 'pendente-pag' ?>"><?= $d['status'] ?></span></td>
                <td><?= $d['recorrente'] ? 'Sim' : 'Não' ?></td>
                <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($d['mensagem'] ?? '') ?: '-' ?></td>
                <td><?= $d['data_doacao'] ?></td>
                <td class="acoes">
                    <?php if ($d['status'] !== 'confirmado'): ?>
                        <a href="?tab=doacoes&action=confirmar_doacao&id=<?= $d['id'] ?>" class="btn btn-sm btn-success"><i class="fas fa-check"></i></a>
                    <?php endif; ?>
                    <a href="?tab=doacoes&action=deletar_doacao&id=<?= $d['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir doação?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
        <?php endwhile; if (!$tem): ?><tr><td colspan="9" class="vazio">Nenhuma doação registrada.</td></tr><?php endif; ?>
        </tbody>
    </table>

<?php elseif ($tab === 'assinaturas'): ?>
    <?php
    $assinaturas = $db->query("SELECT a.*, u.nome, u.email FROM assinaturas a LEFT JOIN usuarios u ON a.usuario_id = u.id ORDER BY a.data_inicio DESC LIMIT 100");
    ?>
    <table>
        <thead><tr><th>ID</th><th>Usuário</th><th>Email</th><th>Tipo</th><th>Valor</th><th>Status</th><th>Início</th><th>Expira</th></tr></thead>
        <tbody>
        <?php $tem = false; while ($a = $assinaturas->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
            <tr>
                <td><?= $a['id'] ?></td>
                <td><?= htmlspecialchars($a['nome'] ?? '-') ?></td>
                <td><?= htmlspecialchars($a['email'] ?? '-') ?></td>
                <td><?= htmlspecialchars($a['tipo']) ?></td>
                <td>R$ <?= number_format($a['valor'], 2, ',', '.') ?></td>
                <td><span class="badge badge-<?= $a['status'] === 'ativo' ? 'verificado' : 'pendente' ?>"><?= $a['status'] ?></span></td>
                <td><?= $a['data_inicio'] ?></td>
                <td><?= $a['data_expiracao'] ?? '-' ?></td>
            </tr>
        <?php endwhile; if (!$tem): ?><tr><td colspan="8" class="vazio">Nenhuma assinatura registrada.</td></tr><?php endif; ?>
        </tbody>
    </table>

<?php elseif ($tab === 'logs'): ?>
    <?php
    $logs = $db->query("SELECT l.*, u.nome, u.email FROM log_acessos l LEFT JOIN usuarios u ON l.usuario_id = u.id ORDER BY l.data DESC LIMIT 200");
    ?>
    <table>
        <thead><tr><th>ID</th><th>Usuário</th><th>Ação</th><th>IP</th><th>Data</th></tr></thead>
        <tbody>
        <?php $tem = false; while ($l = $logs->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
            <tr>
                <td><?= $l['id'] ?></td>
                <td><?= htmlspecialchars($l['nome'] ?? 'ID:' . $l['usuario_id']) ?></td>
                <td><span class="tag"><?= htmlspecialchars($l['acao']) ?></span></td>
                <td class="mono"><?= $l['ip'] ?></td>
                <td><?= $l['data'] ?></td>
            </tr>
        <?php endwhile; if (!$tem): ?><tr><td colspan="5" class="vazio">Nenhum log registrado.</td></tr><?php endif; ?>
        </tbody>
    </table>
<?php elseif ($tab === 'parceiros'): ?>
    <?php
    $db->exec("CREATE TABLE IF NOT EXISTS parceiros (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nome TEXT NOT NULL,
        url TEXT NOT NULL,
        logo TEXT DEFAULT '',
        descrição TEXT DEFAULT '',
        categoria TEXT DEFAULT '',
        ordem INTEGER DEFAULT 0,
        whatsapp TEXT DEFAULT '',
        ativo INTEGER DEFAULT 1,
        data_criacao TEXT DEFAULT (datetime('now','-3 hours'))
    )");
    // Salvar
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_parceiro'])) {
        $id = (int)($_POST['id'] ?? 0);
        $nome = SQLite3::escapeString($_POST['nome'] ?? '');
        $url = SQLite3::escapeString($_POST['url'] ?? '');
        $logo = SQLite3::escapeString($_POST['logo'] ?? '');
        $descrição = SQLite3::escapeString($_POST['descrição'] ?? '');
        $categoria = SQLite3::escapeString($_POST['categoria'] ?? '');
        $whatsapp = SQLite3::escapeString($_POST['whatsapp'] ?? '');
        $ordem = (int)($_POST['ordem'] ?? 0);
        $ativo = !empty($_POST['ativo']) ? 1 : 0;
        if ($id > 0) {
            $db->exec("UPDATE parceiros SET nome='$nome', url='$url', logo='$logo', descrição='$descrição', categoria='$categoria', whatsapp='$whatsapp', ordem=$ordem, ativo=$ativo WHERE id=$id");
        } else {
            $db->exec("INSERT INTO parceiros (nome, url, logo, descrição, categoria, whatsapp, ordem, ativo) VALUES ('$nome', '$url', '$logo', '$descrição', '$categoria', '$whatsapp', $ordem, $ativo)");
        }
        echo '<script>location.href="?tab=parceiros"</script>';
        exit;
    }
    if (isset($_GET['deletar'])) {
        $id = (int)$_GET['deletar'];
        $db->exec("DELETE FROM parceiros WHERE id = $id");
        echo '<script>location.href="?tab=parceiros"</script>';
        exit;
    }
    $parceiros = $db->query("SELECT * FROM parceiros ORDER BY ordem ASC, nome ASC");
    $edit = null;
    if (isset($_GET['editar'])) $edit = $db->querySingle("SELECT * FROM parceiros WHERE id = " . (int)$_GET['editar'], true);
    ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div style="background:#1a1a2e;border:1px solid #2a2a4a;border-radius:10px;padding:16px;">
            <h3 style="color:#00E5FF;margin-bottom:12px;"><i class="fas fa-<?= $edit ? 'edit' : 'plus' ?>"></i> <?= $edit ? 'Editar' : 'Novo' ?> Parceiro</h3>
            <form method="POST">
                <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
                <div style="display:grid;gap:8px;">
                    <input type="text" name="nome" placeholder="Nome do parceiro" value="<?= htmlspecialchars($edit['nome'] ?? '') ?>" required style="padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                    <input type="url" name="url" placeholder="URL do site" value="<?= htmlspecialchars($edit['url'] ?? '') ?>" required style="padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                    <input type="text" name="logo" placeholder="URL do logo (opcional)" value="<?= htmlspecialchars($edit['logo'] ?? '') ?>" style="padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                    <textarea name="descrição" placeholder="Descrição curta" style="padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;min-height:60px;"><?= htmlspecialchars($edit['descrição'] ?? '') ?></textarea>
                    <div style="display:flex;gap:8px;">
                        <input type="text" name="categoria" placeholder="Categoria (ex: 3d, alimentos)" value="<?= htmlspecialchars($edit['categoria'] ?? '') ?>" style="flex:1;padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                        <input type="number" name="ordem" placeholder="Ordem" value="<?= $edit['ordem'] ?? 0 ?>" style="width:80px;padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                    </div>
                    <input type="text" name="whatsapp" placeholder="WhatsApp (opcional)" value="<?= htmlspecialchars($edit['whatsapp'] ?? '') ?>" style="padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                    <label style="display:flex;align-items:center;gap:8px;color:#e0e0e0;font-size:.85rem;">
                        <input type="checkbox" name="ativo" value="1" <?= !isset($edit) || $edit['ativo'] ? 'checked' : '' ?>> Ativo
                    </label>
                    <button type="submit" name="salvar_parceiro" style="padding:10px;background:#00E5FF;color:#000;border:none;border-radius:6px;font-weight:700;cursor:pointer;">
                        <i class="fas fa-save"></i> <?= $edit ? 'Atualizar' : 'Criar' ?> Parceiro
                    </button>
                </div>
            </form>
        </div>
        <div style="background:#1a1a2e;border:1px solid #2a2a4a;border-radius:10px;padding:16px;">
            <h3 style="color:#00E5FF;margin-bottom:12px;"><i class="fas fa-list"></i> Parceiros Cadastrados</h3>
            <?php $tem = false; while ($p = $parceiros->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
                <div style="display:flex;align-items:center;gap:12px;padding:10px;border-bottom:1px solid #2a2a4a;">
                    <?php if ($p['logo']): ?><img src="<?= htmlspecialchars($p['logo']) ?>" style="width:36px;height:36px;border-radius:6px;object-fit:cover;"><?php endif; ?>
                    <div style="flex:1;">
                        <strong style="color:#e0e0e0;"><?= htmlspecialchars($p['nome']) ?></strong>
                        <span style="color:#888;font-size:.8rem;"> — <?= htmlspecialchars($p['categoria']) ?></span>
                        <span style="color:#888;font-size:.8rem;display:block;"><?= htmlspecialchars($p['url']) ?></span>
                    </div>
                    <span class="badge badge-<?= $p['ativo'] ? 'verificado' : 'pendente' ?>"><?= $p['ativo'] ? 'Ativo' : 'Inativo' ?></span>
                    <a href="?tab=parceiros&editar=<?= $p['id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-edit"></i></a>
                    <a href="?tab=parceiros&deletar=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir <?= htmlspecialchars(addslashes($p['nome'])) ?>?')"><i class="fas fa-trash"></i></a>
                </div>
            <?php endwhile; if (!$tem): ?><p style="color:#666;text-align:center;padding:20px;">Nenhum parceiro cadastrado.</p><?php endif; ?>
        </div>
    </div>

<?php elseif ($tab === 'ferramentas'): ?>
    <?php
    $db->exec("CREATE TABLE IF NOT EXISTS ferramentas (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nome TEXT NOT NULL,
        slug TEXT NOT NULL,
        descrição TEXT DEFAULT '',
        tipo TEXT DEFAULT 'free',
        arquivo_url TEXT DEFAULT '',
        versao TEXT DEFAULT '1.0.0',
        ativo INTEGER DEFAULT 1,
        data_criacao TEXT DEFAULT (datetime('now','-3 hours'))
    )");
    if (isset($_GET['editar'])) $edit_fer = $db->querySingle("SELECT * FROM ferramentas WHERE id = " . (int)$_GET['editar'], true);
    $ferramentas = $db->query("SELECT * FROM ferramentas ORDER BY nome ASC");
    ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div style="background:#1a1a2e;border:1px solid #2a2a4a;border-radius:10px;padding:16px;">
            <h3 style="color:#00E5FF;margin-bottom:12px;"><i class="fas fa-<?= isset($edit_fer) ? 'edit' : 'plus' ?>"></i> <?= isset($edit_fer) ? 'Editar' : 'Nova' ?> Ferramenta</h3>
            <form method="POST">
                <input type="hidden" name="id" value="<?= $edit_fer['id'] ?? 0 ?>">
                <div style="display:grid;gap:8px;">
                    <input type="text" name="nome" placeholder="Nome da ferramenta" value="<?= htmlspecialchars($edit_fer['nome'] ?? '') ?>" required style="padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                    <input type="text" name="slug" placeholder="slug-da-ferramenta" value="<?= htmlspecialchars($edit_fer['slug'] ?? '') ?>" required style="padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                    <textarea name="descrição" placeholder="Descrição" style="padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;min-height:60px;"><?= htmlspecialchars($edit_fer['descrição'] ?? '') ?></textarea>
                    <div style="display:flex;gap:8px;">
                        <select name="tipo" style="flex:1;padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                            <option value="free" <?= (isset($edit_fer) && $edit_fer['tipo'] === 'free') ? 'selected' : '' ?>>Free</option>
                            <option value="membro" <?= (isset($edit_fer) && $edit_fer['tipo'] === 'membro') ? 'selected' : '' ?>>Membros</option>
                        </select>
                        <input type="text" name="versao" placeholder="Versão" value="<?= htmlspecialchars($edit_fer['versao'] ?? '1.0.0') ?>" style="width:100px;padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                    </div>
                    <input type="url" name="arquivo_url" placeholder="URL do download (opcional)" value="<?= htmlspecialchars($edit_fer['arquivo_url'] ?? '') ?>" style="padding:8px 12px;border:1px solid #333;border-radius:6px;background:#12121f;color:#e0e0e0;">
                    <button type="submit" name="salvar_ferramenta" style="padding:10px;background:#00E5FF;color:#000;border:none;border-radius:6px;font-weight:700;cursor:pointer;">
                        <i class="fas fa-save"></i> <?= isset($edit_fer) ? 'Atualizar' : 'Criar' ?> Ferramenta
                    </button>
                </div>
            </form>
        </div>
        <div style="background:#1a1a2e;border:1px solid #2a2a4a;border-radius:10px;padding:16px;">
            <h3 style="color:#00E5FF;margin-bottom:12px;"><i class="fas fa-list"></i> Ferramentas</h3>
            <?php $tem = false; while ($f = $ferramentas->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
                <div style="display:flex;align-items:center;gap:12px;padding:10px;border-bottom:1px solid #2a2a4a;">
                    <div style="flex:1;">
                        <strong style="color:#e0e0e0;"><?= htmlspecialchars($f['nome']) ?></strong>
                        <span class="badge badge-<?= $f['tipo'] === 'free' ? 'verificado' : 'premium' ?>"><?= $f['tipo'] === 'free' ? 'Free' : 'Membros' ?></span>
                        <span style="color:#888;font-size:.8rem;display:block;">/ferramentas/<?= htmlspecialchars($f['slug']) ?>.html</span>
                    </div>
                    <span style="color:#666;font-size:.8rem;">v<?= htmlspecialchars($f['versao']) ?></span>
                    <a href="?tab=ferramentas&editar=<?= $f['id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-edit"></i></a>
                    <a href="?tab=ferramentas&action=deletar_ferramenta&id=<?= $f['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir <?= htmlspecialchars(addslashes($f['nome'])) ?>?')"><i class="fas fa-trash"></i></a>
                </div>
            <?php endwhile; if (!$tem): ?><p style="color:#666;text-align:center;padding:20px;">Nenhuma ferramenta cadastrada.</p><?php endif; ?>
        </div>
    </div>

<?php elseif ($tab === 'reports'): ?>
    <?php
    $db->exec("CREATE TABLE IF NOT EXISTS bug_reports (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        programa TEXT NOT NULL,
        email TEXT DEFAULT '',
        descrição TEXT NOT NULL,
        status TEXT DEFAULT 'pendente',
        data TEXT DEFAULT (datetime('now','-3 hours'))
    )");
    $reports = $db->query("SELECT * FROM bug_reports ORDER BY data DESC LIMIT 100");
    ?>
    <table>
        <thead><tr><th>ID</th><th>Programa</th><th>Email</th><th>Descrição</th><th>Status</th><th>Data</th><th>Ações</th></tr></thead>
        <tbody>
        <?php $tem = false; while ($r = $reports->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td><span class="tag"><?= htmlspecialchars($r['programa']) ?></span></td>
                <td><?= htmlspecialchars($r['email'] ?: '-') ?></td>
                <td style="max-width:300px;"><?= htmlspecialchars($r['descrição']) ?></td>
                <td><span class="badge badge-<?= $r['status'] === 'resolvido' ? 'verificado' : 'pendente' ?>"><?= $r['status'] ?></span></td>
                <td><?= $r['data'] ?></td>
                <td class="acoes">
                    <?php if ($r['status'] !== 'resolvido'): ?>
                        <a href="?tab=reports&action=resolver_report&id=<?= $r['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Marcar como resolvido?')"><i class="fas fa-check"></i></a>
                    <?php endif; ?>
                    <a href="?tab=reports&action=deletar_report&id=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir report?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
        <?php endwhile; if (!$tem): ?><tr><td colspan="7" class="vazio">Nenhum report recebido.</td></tr><?php endif; ?>
        </tbody>
    </table>

<?php elseif ($tab === 'consultoria'): ?>
    <?php
    $db->exec("CREATE TABLE IF NOT EXISTS consultoria (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        titulo TEXT NOT NULL,
        pergunta TEXT NOT NULL,
        autor_nome TEXT NOT NULL,
        autor_email TEXT DEFAULT '',
        resposta TEXT DEFAULT '',
        respondido_por TEXT DEFAULT '',
        status TEXT DEFAULT 'aberto',
        data_pergunta TEXT DEFAULT (datetime('now','-3 hours')),
        data_resposta TEXT DEFAULT NULL
    )");
    $consultas = $db->query("SELECT * FROM consultoria ORDER BY data_pergunta DESC LIMIT 100");
    ?>
    <table>
        <thead><tr><th>ID</th><th>Título</th><th>Autor</th><th>Resposta</th><th>Status</th><th>Data</th><th>Ações</th></tr></thead>
        <tbody>
        <?php $tem = false; while ($c = $consultas->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
            <tr>
                <td><?= $c['id'] ?></td>
                <td style="max-width:200px;"><strong><?= htmlspecialchars($c['titulo']) ?></strong></td>
                <td><?= htmlspecialchars($c['autor_nome']) ?><br><span style="color:#888;font-size:.75rem;"><?= htmlspecialchars($c['autor_email'] ?: '-') ?></span></td>
                <td style="max-width:250px;font-size:.8rem;">
                    <?php if ($c['resposta']): ?>
                        <div style="background:#12121f;padding:8px;border-radius:6px;"><?= htmlspecialchars(substr($c['resposta'], 0, 150)) ?><?= strlen($c['resposta']) > 150 ? '...' : '' ?></div>
                        <span style="color:#888;font-size:.7rem;">por <?= htmlspecialchars($c['respondido_por'] ?: '-') ?></span>
                    <?php else: ?>
                        <span style="color:#666;">—</span>
                    <?php endif; ?>
                </td>
                <td><span class="badge badge-<?= $c['status'] === 'publicado' ? 'verificado' : ($c['status'] === 'respondido' ? 'premium' : ($c['status'] === 'arquivado' ? 'pendente' : 'pendente-pag')) ?>"><?= $c['status'] ?></span></td>
                <td style="font-size:.75rem;"><?= $c['data_pergunta'] ?></td>
                <td class="acoes" style="flex-direction:column;gap:4px;">
                    <?php if ($c['status'] === 'aberto' || $c['status'] === 'respondido'): ?>
                        <?php if ($c['status'] === 'respondido'): ?>
                            <a href="?tab=consultoria&action=publicar_consulta&id=<?= $c['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Publicar resposta?')"><i class="fas fa-check"></i> Publicar</a>
                        <?php endif; ?>
                        <a href="?tab=consultoria&action=arquivar_consulta&id=<?= $c['id'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-archive"></i> Arquivar</a>
                    <?php endif; ?>
                    <a href="?tab=consultoria&action=deletar_consulta&id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
            <?php if (!$c['resposta']): ?>
            <tr style="background:#12121f;">
                <td colspan="7" style="padding:12px;">
                    <form method="POST" style="display:flex;gap:8px;align-items:flex-start;">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <textarea name="resposta" placeholder="Escrever resposta..." style="flex:1;padding:8px 12px;border:1px solid #333;border-radius:6px;background:#0f0f1a;color:#e0e0e0;min-height:40px;font-size:.85rem;" required></textarea>
                        <input type="text" name="respondido_por" placeholder="Seu nome" value="Admin" style="width:120px;padding:8px 12px;border:1px solid #333;border-radius:6px;background:#0f0f1a;color:#e0e0e0;font-size:.85rem;">
                        <button type="submit" name="salvar_resposta" class="btn btn-sm btn-primary" style="white-space:nowrap;"><i class="fas fa-reply"></i> Responder</button>
                    </form>
                </td>
            </tr>
            <?php endif; ?>
        <?php endwhile; if (!$tem): ?><tr><td colspan="7" class="vazio">Nenhuma consulta recebida.</td></tr><?php endif; ?>
        </tbody>
    </table>

<?php elseif ($tab === 'depoimentos'): ?>
    <?php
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
    $depoimentos = $db->query("SELECT * FROM depoimentos ORDER BY data_submissao DESC LIMIT 100");
    ?>
    <table>
        <thead><tr><th>ID</th><th>Nome</th><th>Empresa</th><th>Serviço</th><th>Rating</th><th>Depoimento</th><th>Status</th><th>Data</th><th>Ações</th></tr></thead>
        <tbody>
        <?php $tem = false; while ($d = $depoimentos->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
            <tr>
                <td><?= $d['id'] ?></td>
                <td><strong><?= htmlspecialchars($d['nome']) ?></strong><br><span style="color:#888;font-size:.75rem;"><?= htmlspecialchars($d['email']) ?></span></td>
                <td><?= htmlspecialchars($d['empresa'] ?: '-') ?></td>
                <td><span class="tag"><?= htmlspecialchars($d['servico']) ?></span></td>
                <td><span style="font-size:1.2rem;color:#FFD700;"><?= str_repeat('⭐', $d['rating']) ?></span></td>
                <td style="max-width:300px;font-size:.85rem;"><?= htmlspecialchars(substr($d['texto'], 0, 100)) ?><?= strlen($d['texto']) > 100 ? '...' : '' ?></td>
                <td><span class="badge badge-<?= $d['status'] === 'aprovado' ? 'verificado' : 'pendente' ?>"><?= $d['status'] ?></span></td>
                <td style="font-size:.75rem;"><?= substr($d['data_submissao'], 0, 10) ?></td>
                <td class="acoes">
                    <?php if ($d['status'] === 'pendente'): ?>
                        <a href="?tab=depoimentos&action=aprovar_depoimento&id=<?= $d['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Aprovar depoimento?')"><i class="fas fa-check"></i></a>
                        <a href="?tab=depoimentos&action=rejeitar_depoimento&id=<?= $d['id'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                    <a href="?tab=depoimentos&action=deletar_depoimento&id=<?= $d['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
        <?php endwhile; if (!$tem): ?><tr><td colspan="9" class="vazio">Nenhum depoimento recebido.</td></tr><?php endif; ?>
        </tbody>
    </table>

<?php elseif ($tab === 'indicações'): ?>
    <?php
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
    $indicações = $db->query("SELECT * FROM indicações ORDER BY data_indicacao DESC LIMIT 100");
    ?>
    <table>
        <thead><tr><th>ID</th><th>Indicador</th><th>Cliente Novo</th><th>Serviço</th><th>Valor</th><th>Status</th><th>Data</th><th>Ações</th></tr></thead>
        <tbody>
        <?php $tem = false; while ($i = $indicações->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
            <tr>
                <td><?= $i['id'] ?></td>
                <td><span class="tag"><?= htmlspecialchars($i['indicador_nome']) ?></span></td>
                <td><?= htmlspecialchars($i['cliente_nome']) ?><br><span style="color:#888;font-size:.75rem;"><?= htmlspecialchars($i['email_cliente'] ?: '-') ?></span></td>
                <td><?= htmlspecialchars($i['servico']) ?></td>
                <td><strong><?= $i['valor_venda'] ? 'R$ ' . number_format($i['valor_venda'], 2, ',', '.') : '-' ?></strong></td>
                <td><span class="badge badge-<?= $i['status'] === 'aprovada' ? 'verificado' : ($i['status'] === 'rejeitada' ? 'pendente' : 'premium') ?>"><?= $i['status'] ?></span></td>
                <td style="font-size:.75rem;"><?= substr($i['data_indicacao'], 0, 10) ?></td>
                <td class="acoes">
                    <?php if ($i['status'] === 'pendente'): ?>
                        <a href="?tab=indicações&action=aprovar_indicacao&id=<?= $i['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Aprovar indicação?')"><i class="fas fa-check"></i></a>
                        <a href="?tab=indicações&action=rejeitar_indicacao&id=<?= $i['id'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                    <a href="?tab=indicações&action=deletar_indicacao&id=<?= $i['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
        <?php endwhile; if (!$tem): ?><tr><td colspan="8" class="vazio">Nenhuma indicação recebida.</td></tr><?php endif; ?>
        </tbody>
    </table>

<?php elseif ($tab === 'contatos'): ?>
    <?php
    $db->exec("CREATE TABLE IF NOT EXISTS contatos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nome TEXT NOT NULL,
        email TEXT NOT NULL,
        telefone TEXT DEFAULT '',
        assunto TEXT NOT NULL,
        mensagem TEXT NOT NULL,
        status TEXT DEFAULT 'novo',
        data_envio TEXT DEFAULT (datetime('now','-3 hours')),
        data_resposta TEXT DEFAULT NULL,
        resposta_texto TEXT DEFAULT NULL
    )");
    $contatos = $db->query("SELECT * FROM contatos ORDER BY data_envio DESC LIMIT 100");
    ?>
    <table>
        <thead><tr><th>ID</th><th>Nome</th><th>Email</th><th>Assunto</th><th>Data</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        <?php $tem = false; while ($c = $contatos->fetchArray(SQLITE3_ASSOC)): $tem = true; ?>
            <tr>
                <td>#<?= $c['id'] ?></td>
                <td><strong><?= htmlspecialchars($c['nome']) ?></strong></td>
                <td><?= htmlspecialchars($c['email']) ?></td>
                <td><?= htmlspecialchars(substr($c['assunto'], 0, 40)) ?></td>
                <td style="font-size:.75rem;"><?= substr($c['data_envio'], 0, 10) ?></td>
                <td><span class="badge badge-<?= $c['status'] === 'respondido' ? 'verificado' : 'pendente' ?>"><?= $c['status'] ?></span></td>
                <td class="acoes">
                    <button class="btn btn-sm btn-primary" onclick="expandirContato(<?= $c['id'] ?>)"><i class="fas fa-eye"></i> Ver</button>
                    <a href="?tab=contatos&action=deletar_contato&id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
            <tr id="contato-<?= $c['id'] ?>" style="display:none;background:#12121f;">
                <td colspan="7" style="padding:16px;">
                    <div style="margin-bottom:12px;">
                        <p><strong>Email:</strong> <?= htmlspecialchars($c['email']) ?></p>
                        <p><strong>Telefone:</strong> <?= htmlspecialchars($c['telefone'] ?: 'Não informado') ?></p>
                        <p><strong>Mensagem:</strong></p>
                        <div style="background:#0f0f1a;padding:12px;border-radius:6px;margin:8px 0;border-left:3px solid #00E5FF;">
                            <?= nl2br(htmlspecialchars($c['mensagem'])) ?>
                        </div>
                    </div>
                </td>
            </tr>
        <?php endwhile; if (!$tem): ?><tr><td colspan="7" class="vazio">Nenhum contato recebido.</td></tr><?php endif; ?>
        </tbody>
    </table>

    <script>
    function expandirContato(id) {
        const row = document.getElementById('contato-' + id);
        if (row.style.display === 'none') {
            row.style.display = 'table-row';
        } else {
            row.style.display = 'none';
        }
    }
    </script>

<?php elseif ($tab === 'notificacoes'): ?>
    <?php
    $api_url = 'https://tecnoficina.com.br/sistema/notificacoes_api.php';
    $ADMIN_PASS_API = 'Rodin#6691&2814$TO';
    $msg_notificacao = '';
    $erro_notificacao = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_notificacao'])) {
        $dados = [
            'action' => 'notificar',
            'senha'  => $ADMIN_PASS_API,
            'slug'   => trim($_POST['n_slug'] ?? ''),
            'nome'   => trim($_POST['n_nome'] ?? ''),
            'versao' => trim($_POST['n_versao'] ?? ''),
            'titulo' => trim($_POST['n_titulo'] ?? ''),
            'texto'  => trim($_POST['n_texto'] ?? ''),
            'link'   => trim($_POST['n_link'] ?? ''),
            'tipo'   => trim($_POST['n_tipo'] ?? 'programa')
        ];
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($dados),
            'timeout' => 30
        ]]);
        $resposta = @file_get_contents($api_url, false, $ctx);
        $json = $resposta ? json_decode($resposta, true) : null;
        if ($json && !empty($json['success'])) {
            $msg_notificacao = $json['message'];
        } else {
            $erro_notificacao = ($json['message'] ?? 'Falha ao chamar a API de notificações') . ($json['motivo'] === 'sem_mudanca' ? ' (regra: versão já notificada)' : '');
        }
    }

    $status = @json_decode(@file_get_contents($api_url . '?action=status&senha=' . urlencode($ADMIN_PASS_API)), true);
    $historico = @json_decode(@file_get_contents($api_url . '?action=historico&senha=' . urlencode($ADMIN_PASS_API)), true);
    ?>

    <h3 style="margin-bottom:12px;color:#00E5FF;"><i class="fas fa-bullhorn"></i> Publicar novidade</h3>
    <p style="color:#888;margin-bottom:16px;">Publica um tópico no fórum (categoria Novidades) e envia e-mail aos membros do clube. Só dispara se a <strong>versão</strong> for diferente da última notificada — correções pontuais que não mudam a versão são ignoradas.</p>

    <?php if ($msg_notificacao): ?><div class="msg-ok" style="background:rgba(0,200,83,.12);color:#69F0AE;padding:12px;border-radius:8px;margin-bottom:16px;"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg_notificacao) ?></div><?php endif; ?>
    <?php if ($erro_notificacao): ?><div style="background:rgba(255,82,82,.12);color:#FF8A80;padding:12px;border-radius:8px;margin-bottom:16px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($erro_notificacao) ?></div><?php endif; ?>

    <form method="POST" style="background:#1a1a2e;border:1px solid #2a2a4a;border-radius:10px;padding:20px;margin-bottom:24px;">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
            <div>
                <label style="color:#888;font-size:.85rem;">Tipo de novidade</label>
                <select name="n_tipo" style="width:100%;padding:10px;border:1px solid #333;border-radius:8px;background:#12121f;color:#e0e0e0;">
                    <option value="programa">Programa / App</option>
                    <option value="servico">Serviço</option>
                    <option value="ferramenta">Ferramenta</option>
                    <option value="loja">Item da Loja</option>
                </select>
            </div>
            <div>
                <label style="color:#888;font-size:.85rem;">Slug (ex.: senes)</label>
                <input type="text" name="n_slug" required style="width:100%;padding:10px;border:1px solid #333;border-radius:8px;background:#12121f;color:#e0e0e0;">
            </div>
            <div>
                <label style="color:#888;font-size:.85rem;">Nome (ex.: Senes)</label>
                <input type="text" name="n_nome" required style="width:100%;padding:10px;border:1px solid #333;border-radius:8px;background:#12121f;color:#e0e0e0;">
            </div>
            <div>
                <label style="color:#888;font-size:.85rem;">Versão (ex.: v1.1.0)</label>
                <input type="text" name="n_versao" required style="width:100%;padding:10px;border:1px solid #333;border-radius:8px;background:#12121f;color:#e0e0e0;">
            </div>
            <div>
                <label style="color:#888;font-size:.85rem;">Link de download</label>
                <input type="text" name="n_link" style="width:100%;padding:10px;border:1px solid #333;border-radius:8px;background:#12121f;color:#e0e0e0;">
            </div>
        </div>
        <div style="margin-bottom:12px;">
            <label style="color:#888;font-size:.85rem;">Título do tópico (ex.: Senes v1.1.0)</label>
            <input type="text" name="n_titulo" required style="width:100%;padding:10px;border:1px solid #333;border-radius:8px;background:#12121f;color:#e0e0e0;">
        </div>
        <div style="margin-bottom:12px;">
            <label style="color:#888;font-size:.85rem;">Texto da novidade (o que mudou)</label>
            <textarea name="n_texto" rows="5" required style="width:100%;padding:10px;border:1px solid #333;border-radius:8px;background:#12121f;color:#e0e0e0;"></textarea>
        </div>
        <button type="submit" name="enviar_notificacao" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Publicar novidade</button>
    </form>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div style="background:#1a1a2e;border:1px solid #2a2a4a;border-radius:10px;padding:20px;">
            <h3 style="margin-bottom:12px;color:#00E5FF;"><i class="fas fa-tags"></i> Últimas versões notificadas</h3>
            <table>
                <thead><tr><th>Programa</th><th>Versão notificada</th><th>Data</th></tr></thead>
                <tbody>
                <?php if ($status && !empty($status['programas'])): foreach ($status['programas'] as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['nome']) ?></strong> <span style="color:#666;">(<?= htmlspecialchars($p['slug']) ?>)</span></td>
                        <td><?= htmlspecialchars($p['versao_notificada']) ?></td>
                        <td style="font-size:.75rem;"><?= substr($p['notificado_em'], 0, 16) ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="3" class="vazio">Nenhuma versão notificada ainda.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div style="background:#1a1a2e;border:1px solid #2a2a4a;border-radius:10px;padding:20px;">
            <h3 style="margin-bottom:12px;color:#00E5FF;"><i class="fas fa-history"></i> Histórico de notificações</h3>
            <table>
                <thead><tr><th>Programa</th><th>Versão</th><th>Detalhes</th><th>Data</th></tr></thead>
                <tbody>
                <?php if ($historico && !empty($historico['historico'])): foreach (array_slice($historico['historico'], 0, 10) as $h): ?>
                    <tr>
                        <td><?= htmlspecialchars($h['slug']) ?></td>
                        <td><?= htmlspecialchars($h['versao']) ?></td>
                        <td style="font-size:.75rem;"><?= htmlspecialchars($h['detalhes']) ?></td>
                        <td style="font-size:.75rem;"><?= substr($h['criado_em'], 0, 16) ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="4" class="vazio">Nenhuma notificação enviada.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php endif; ?>
</div>
</body>
</html>
