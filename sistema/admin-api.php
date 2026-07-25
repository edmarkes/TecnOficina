<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$ADMIN_PASS = 'Rodin#6691&2814$TO';
$action = $_GET['action'] ?? '';
$pass = $_GET['pass'] ?? '';

if ($pass !== $ADMIN_PASS) {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado']);
    exit;
}

$db_path = __DIR__ . '/db/downloads.sqlite';
if (!file_exists($db_path)) {
    echo json_encode(['error' => 'Banco não encontrado']);
    exit;
}
$db = new SQLite3($db_path);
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

switch ($action) {
    case 'dashboard':
        echo json_encode([
            'total_usuarios' => $db->querySingle("SELECT COUNT(*) FROM usuarios"),
            'total_verificados' => $db->querySingle("SELECT COUNT(*) FROM usuarios WHERE verificado = 1"),
            'total_assinaturas' => $db->querySingle("SELECT COUNT(*) FROM assinaturas WHERE status = 'ativo'"),
            'total_doacoes' => $db->querySingle("SELECT COUNT(*) FROM doacoes"),
            'total_confirmadas' => $db->querySingle("SELECT COUNT(*) FROM doacoes WHERE status = 'confirmado'"),
            'soma_doacoes' => $db->querySingle("SELECT COALESCE(SUM(valor),0) FROM doacoes WHERE status = 'confirmado'"),
            'com_senha' => $db->querySingle("SELECT COUNT(*) FROM usuarios WHERE senha_hash IS NOT NULL AND senha_hash != ''"),
            'ultimos_cadastros' => $db->query("SELECT id, nome, email, nivel, verificado, data_cadastro FROM usuarios ORDER BY data_cadastro DESC LIMIT 10")->fetchArray(SQLITE3_ASSOC) ?: []
        ]);
        break;

    case 'usuarios':
        $page = max(1, (int)($_GET['page'] ?? 1));
        $busca = $_GET['busca'] ?? '';
        $perPage = 50;
        $where = '';
        if ($busca) {
            $b = SQLite3::escapeString($busca);
            $where = " WHERE email LIKE '%$b%' OR nome LIKE '%$b%'";
        }
        $total = $db->querySingle("SELECT COUNT(*) FROM usuarios$where");
        $offset = ($page - 1) * $perPage;
        $rows = $db->query("SELECT * FROM usuarios$where ORDER BY data_cadastro DESC LIMIT $perPage OFFSET $offset");
        $usuarios = [];
        while ($r = $rows->fetchArray(SQLITE3_ASSOC)) $usuarios[] = $r;
        echo json_encode(['usuarios' => $usuarios, 'total' => $total, 'page' => $page, 'pages' => ceil($total / $perPage)]);
        break;

    case 'doacoes':
        $rows = $db->query("SELECT d.*, u.nome as unome, u.email as uemail FROM doacoes d LEFT JOIN usuarios u ON d.usuario_id = u.id ORDER BY d.data_doacao DESC LIMIT 100");
        $doacoes = [];
        while ($r = $rows->fetchArray(SQLITE3_ASSOC)) $doacoes[] = $r;
        echo json_encode(['doacoes' => $doacoes]);
        break;

    case 'assinaturas':
        $rows = $db->query("SELECT a.*, u.nome, u.email FROM assinaturas a LEFT JOIN usuarios u ON a.usuario_id = u.id ORDER BY a.data_inicio DESC LIMIT 100");
        $assinaturas = [];
        while ($r = $rows->fetchArray(SQLITE3_ASSOC)) $assinaturas[] = $r;
        echo json_encode(['assinaturas' => $assinaturas]);
        break;

    case 'logs':
        $rows = $db->query("SELECT l.*, u.nome, u.email FROM log_acessos l LEFT JOIN usuarios u ON l.usuario_id = u.id ORDER BY l.data DESC LIMIT 200");
        $logs = [];
        while ($r = $rows->fetchArray(SQLITE3_ASSOC)) $logs[] = $r;
        echo json_encode(['logs' => $logs]);
        break;

    case 'parceiros':
        $rows = $db->query("SELECT * FROM parceiros WHERE ativo = 1 ORDER BY ordem ASC, nome ASC");
        $parceiros = [];
        while ($r = $rows->fetchArray(SQLITE3_ASSOC)) $parceiros[] = $r;
        echo json_encode(['parceiros' => $parceiros]);
        break;

    case 'parceiros_admin':
        $rows = $db->query("SELECT * FROM parceiros ORDER BY ordem ASC, nome ASC");
        $parceiros = [];
        while ($r = $rows->fetchArray(SQLITE3_ASSOC)) $parceiros[] = $r;
        echo json_encode(['parceiros' => $parceiros]);
        break;

    case 'parceiro_salvar':
        $input = json_decode(file_get_contents('php://input'), true);
        $id = (int)($input['id'] ?? 0);
        $nome = SQLite3::escapeString($input['nome'] ?? '');
        $url = SQLite3::escapeString($input['url'] ?? '');
        $logo = SQLite3::escapeString($input['logo'] ?? '');
        $descrição = SQLite3::escapeString($input['descrição'] ?? '');
        $categoria = SQLite3::escapeString($input['categoria'] ?? '');
        $whatsapp = SQLite3::escapeString($input['whatsapp'] ?? '');
        $ordem = (int)($input['ordem'] ?? 0);
        $ativo = !empty($input['ativo']) ? 1 : 0;
        if (!$nome || !$url) { echo json_encode(['error' => 'Nome e URL são obrigatórios']); exit; }
        if ($id > 0) {
            $db->exec("UPDATE parceiros SET nome='$nome', url='$url', logo='$logo', descrição='$descrição', categoria='$categoria', whatsapp='$whatsapp', ordem=$ordem, ativo=$ativo WHERE id=$id");
        } else {
            $db->exec("INSERT INTO parceiros (nome, url, logo, descrição, categoria, whatsapp, ordem, ativo) VALUES ('$nome', '$url', '$logo', '$descrição', '$categoria', '$whatsapp', $ordem, $ativo)");
        }
        echo json_encode(['success' => true]);
        break;

    case 'parceiro_deletar':
        $id = (int)($_GET['id'] ?? 0);
        if ($id) $db->exec("DELETE FROM parceiros WHERE id = $id");
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['error' => 'Ação inválida']);
}
