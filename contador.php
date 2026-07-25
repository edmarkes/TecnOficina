<?php
$db_path = __DIR__ . '/sistema/db/visitas.sqlite';
$db_dir = dirname($db_path);
if (!is_dir($db_dir)) mkdir($db_dir, 0755, true);
$db = new SQLite3($db_path);

$db->exec("CREATE TABLE IF NOT EXISTS visitas (id INTEGER PRIMARY KEY, data TEXT UNIQUE, total INTEGER DEFAULT 0, unicos INTEGER DEFAULT 0)");
$db->exec("CREATE TABLE IF NOT EXISTS visitas_ip (ip TEXT, data TEXT, ultima_visita TEXT, PRIMARY KEY (ip, data))");
// Add unicos column if missing from old table
$cols = $db->query("PRAGMA table_info(visitas)");
$tem_unicos = false;
while ($c = $cols->fetchArray(SQLITE3_ASSOC)) { if ($c['name'] === 'unicos') $tem_unicos = true; }
if (!$tem_unicos) {
    $db->exec("ALTER TABLE visitas ADD COLUMN unicos INTEGER DEFAULT 0");
}
$db->exec("UPDATE visitas SET unicos = 0 WHERE unicos IS NULL");

$hoje = date('Y-m-d');
$agora = date('Y-m-d H:i:s');
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

$db->exec("INSERT OR IGNORE INTO visitas (data, total, unicos) VALUES ('$hoje', 0, 0)");
$db->exec("UPDATE visitas SET total = total + 1 WHERE data = '$hoje'");

$intervalo = 30; // minutos para considerar nova visita unica
$ultima = $db->querySingle("SELECT ultima_visita FROM visitas_ip WHERE ip = '$ip' AND data = '$hoje'");
if (!$ultima) {
    $db->exec("INSERT INTO visitas_ip (ip, data, ultima_visita) VALUES ('$ip', '$hoje', '$agora')");
    $db->exec("UPDATE visitas SET unicos = unicos + 1 WHERE data = '$hoje'");
} else {
    $min_diff = (strtotime($agora) - strtotime($ultima)) / 60;
    if ($min_diff > $intervalo) {
        $db->exec("UPDATE visitas_ip SET ultima_visita = '$agora' WHERE ip = '$ip' AND data = '$hoje'");
        $db->exec("UPDATE visitas SET unicos = unicos + 1 WHERE data = '$hoje'");
    }
}

// Limpa IPs antigos (mais de 7 dias)
$db->exec("DELETE FROM visitas_ip WHERE data < date('now', '-7 days')");

$total = (int)$db->querySingle("SELECT SUM(total) FROM visitas");
$hoje_total = (int)$db->querySingle("SELECT total FROM visitas WHERE data = '$hoje'");
$total_unicos = (int)$db->querySingle("SELECT SUM(unicos) FROM visitas");
$hoje_unicos = (int)$db->querySingle("SELECT unicos FROM visitas WHERE data = '$hoje'");

header('Content-Type: application/json');
echo json_encode([
    'total' => $total,
    'hoje' => $hoje_total,
    'unicos_total' => $total_unicos,
    'unicos_hoje' => $hoje_unicos
]);
