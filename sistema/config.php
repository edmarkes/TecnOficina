<?php
session_start();
$db_path = __DIR__ . '/db/compras.sqlite';
$db_dir = dirname($db_path);
if (!is_dir($db_dir)) mkdir($db_dir, 0755, true);
$db = new SQLite3($db_path);
$db->exec("CREATE TABLE IF NOT EXISTS compradores (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    email TEXT NOT NULL,
    telefone TEXT,
    programa TEXT NOT NULL,
    plano TEXT,
    valor TEXT,
    tipo TEXT DEFAULT 'compra',
    data_compra TEXT NOT NULL,
    data_expiracao TEXT,
    chave_licenca TEXT,
    observacoes TEXT,
    created_at TEXT DEFAULT (datetime('now','-3 hours'))
)");
$admin_user = 'admin';
$admin_pass_hash = password_hash('TecnOficina2026', PASSWORD_DEFAULT);
function verificar_login() {
    if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
        header('Location: login.php');
        exit;
    }
}
function formatar_data($data) {
    if (!$data || $data == '') return '-';
    $d = DateTime::createFromFormat('Y-m-d', $data);
    return $d ? $d->format('d/m/Y') : $data;
}
