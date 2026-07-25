<?php
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function auth() {
    global $admin_pass_hash;
    $user = $_SERVER['PHP_AUTH_USER'] ?? $_POST['user'] ?? $_GET['user'] ?? '';
    $pass = $_SERVER['PHP_AUTH_PW'] ?? $_POST['pass'] ?? $_GET['pass'] ?? '';
    if ($user !== 'admin' || !password_verify($pass, $admin_pass_hash)) {
        http_response_code(401);
        echo json_encode(['erro' => 'Autenticação necessaria']);
        exit;
    }
}

if ($action === 'listar' || ($action === '' && $method === 'GET')) {
    auth();
    global $db;
    $busca = $_GET['busca'] ?? '';
    $programa = $_GET['programa'] ?? '';
    $sql = "SELECT * FROM compradores";
    $clauses = [];
    if ($busca) { $b = SQLite3::escapeString($busca); $clauses[] = "(nome LIKE '%$b%' OR email LIKE '%$b%')"; }
    if ($programa) { $p = SQLite3::escapeString($programa); $clauses[] = "programa = '$p'"; }
    if ($clauses) $sql .= " WHERE " . implode(' AND ', $clauses);
    $sql .= " ORDER BY created_at DESC";
    $res = $db->query($sql);
    $dados = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) $dados[] = $row;
    echo json_encode(['total' => count($dados), 'dados' => $dados], JSON_UNESCAPED_UNICODE);
}
elseif ($action === 'adicionar' && $method === 'POST') {
    auth();
    global $db;
    $req = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $obrigatorios = ['nome','email','programa'];
    foreach ($obrigatorios as $c) {
        if (empty($req[$c])) { http_response_code(400); echo json_encode(['erro' => "Campo $c obrigatorio"]); exit; }
    }
    $stmt = $db->prepare("INSERT INTO compradores (nome, email, telefone, programa, plano, valor, tipo, data_compra, data_expiracao, chave_licenca, observacoes) VALUES (:nome, :email, :telefone, :programa, :plano, :valor, :tipo, :data_compra, :data_expiracao, :chave_licenca, :observacoes)");
    $stmt->bindValue(':nome', $req['nome'], SQLITE3_TEXT);
    $stmt->bindValue(':email', $req['email'], SQLITE3_TEXT);
    $stmt->bindValue(':telefone', $req['telefone'] ?? '', SQLITE3_TEXT);
    $stmt->bindValue(':programa', $req['programa'], SQLITE3_TEXT);
    $stmt->bindValue(':plano', $req['plano'] ?? '', SQLITE3_TEXT);
    $stmt->bindValue(':valor', $req['valor'] ?? '', SQLITE3_TEXT);
    $stmt->bindValue(':tipo', $req['tipo'] ?? 'compra', SQLITE3_TEXT);
    $stmt->bindValue(':data_compra', $req['data_compra'] ?: date('Y-m-d'), SQLITE3_TEXT);
    $stmt->bindValue(':data_expiracao', $req['data_expiracao'] ?? '', SQLITE3_TEXT);
    $chave = $req['chave_licenca'] ?: strtoupper(substr(md5(uniqid()), 0, 20));
    $stmt->bindValue(':chave_licenca', $chave, SQLITE3_TEXT);
    $stmt->bindValue(':observacoes', $req['observacoes'] ?? '', SQLITE3_TEXT);
    $stmt->execute();
    $id = $db->lastInsertRowID();
    echo json_encode(['ok' => true, 'id' => $id, 'chave_licenca' => $chave], JSON_UNESCAPED_UNICODE);
}
elseif ($action === 'deletar' && $method === 'POST') {
    auth();
    global $db;
    $req = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $id = intval($req['id'] ?? 0);
    if ($id <= 0) { http_response_code(400); echo json_encode(['erro' => 'ID invalido']); exit; }
    $db->exec("DELETE FROM compradores WHERE id = $id");
    echo json_encode(['ok' => true, 'id' => $id]);
}
elseif ($action === 'exportar_csv') {
    auth();
    global $db;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="compradores_tecnoficina_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, ['ID','Nome','Email','Telefone','Programa','Plano','Valor','Tipo','Data Compra','Data Expiracao','Chave Licenca','Observacoes','Cadastrado em']);
    $res = $db->query("SELECT * FROM compradores ORDER BY created_at DESC");
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) fputcsv($output, $row);
    fclose($output);
    exit;
}
elseif ($action === 'stats') {
    auth();
    global $db;
    echo json_encode([
        'total' => $db->querySingle("SELECT COUNT(*) FROM compradores"),
        'compras' => $db->querySingle("SELECT COUNT(*) FROM compradores WHERE tipo='compra'"),
        'trials' => $db->querySingle("SELECT COUNT(*) FROM compradores WHERE tipo='trial'")
    ]);
}
else {
    http_response_code(404);
    echo json_encode(['erro' => 'Acao nao encontrada']);
}
