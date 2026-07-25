<?php require_once 'config.php'; verificar_login();

$busca = $_GET['busca'] ?? '';
$filtro_programa = $_GET['programa'] ?? '';

$where = [];
$params = [];
if ($busca) {
    $where[] = "(nome LIKE :busca OR email LIKE :busca OR telefone LIKE :busca)";
    $params[':busca'] = "%$busca%";
}
if ($filtro_programa) {
    $where[] = "programa = :prog";
    $params[':prog'] = $filtro_programa;
}
$sql = "SELECT * FROM compradores";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$result = $stmt->execute($params);

$todos_programas = $db->query("SELECT DISTINCT programa FROM compradores ORDER BY programa");

$total = $db->querySingle("SELECT COUNT(*) FROM compradores");
$total_trials = $db->querySingle("SELECT COUNT(*) FROM compradores WHERE tipo='trial'");
$total_compras = $db->querySingle("SELECT COUNT(*) FROM compradores WHERE tipo='compra'");
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Compradores - TecnOficina</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI',Arial,sans-serif; background:#0f0f1a; color:#e0e0e0; padding:40px 20px; }
        .container { max-width:1200px; margin:0 auto; }
        .nav { display:flex; gap:12px; margin-bottom:24px; flex-wrap:wrap; }
        .btn { padding:10px 20px; border:none; border-radius:8px; font-size:.9rem; cursor:pointer; font-weight:600; text-decoration:none; display:inline-block; transition:opacity .2s; }
        .btn-primary { background:#00E5FF; color:#000; }
        .btn-secondary { background:#2a2a4a; color:#e0e0e0; }
        .btn-danger { background:#ff3333; color:#fff; }
        .btn-sm { padding:6px 12px; font-size:.8rem; }
        h1 { font-size:1.6rem; color:#fff; margin-bottom:4px; }
        .subtitle { color:#888; margin-bottom:24px; }
        .stats { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px,1fr)); gap:12px; margin-bottom:24px; }
        .stat-card { background:#1a1a2e; border:1px solid #2a2a4a; border-radius:10px; padding:16px; text-align:center; }
        .stat-card .num { font-size:1.8rem; font-weight:700; color:#00E5FF; }
        .stat-card .label { font-size:.8rem; color:#888; }
        .filtros { display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap; }
        .filtros input, .filtros select { padding:8px 12px; border:1px solid #333; border-radius:6px; background:#12121f; color:#e0e0e0; font-size:.9rem; }
        table { width:100%; border-collapse:collapse; background:#1a1a2e; border-radius:10px; overflow:hidden; }
        th, td { padding:10px 12px; text-align:left; border-bottom:1px solid #2a2a4a; font-size:.85rem; }
        th { background:#12121f; color:#00E5FF; font-weight:600; }
        tr:hover { background:#1f1f35; }
        .badge { display:inline-block; padding:2px 8px; border-radius:4px; font-size:.75rem; font-weight:600; }
        .badge-compra { background:rgba(0,230,118,.15); color:#00E676; }
        .badge-trial { background:rgba(255,193,7,.15); color:#FFC107; }
        .badge-cortesia { background:rgba(0,229,255,.15); color:#00E5FF; }
        .acoes { display:flex; gap:6px; }
        .vazio { text-align:center; padding:40px; color:#666; }
        .tag { display:inline-block; padding:2px 6px; border-radius:4px; font-size:.75rem; background:#2a2a4a; }
        .expirado { color:#FF5252; }
        .valido { color:#00E676; }
        @media (max-width:768px) { table { font-size:.8rem; } th, td { padding:6px 8px; } }
    </style>
</head>
<body>
<div class="container">
    <div class="nav">
        <a href="index.php" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Cadastro</a>
        <a href="admin.php" class="btn btn-secondary"><i class="fas fa-sync-alt"></i> Atualizar</a>
                        <a href="api.php?action=exportar_csv&user=admin&pass=TecnOficina2026" class="btn btn-secondary"><i class="fas fa-file-csv"></i> Exportar CSV</a>
                        <a href="logout.php" class="btn btn-secondary"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>

    <h1><i class="fas fa-users"></i> Compradores Cadastrados</h1>
    <p class="subtitle">Gerencie os registros de compras e trials dos programas</p>

    <div class="stats">
        <div class="stat-card"><div class="num"><?= $total ?></div><div class="label">Total</div></div>
        <div class="stat-card"><div class="num"><?= $total_compras ?></div><div class="label">Compras</div></div>
        <div class="stat-card"><div class="num"><?= $total_trials ?></div><div class="label">Trials</div></div>
    </div>

    <form class="filtros" method="GET">
        <input type="text" name="busca" placeholder="Buscar por nome, email, telefone..." value="<?= htmlspecialchars($busca) ?>">
        <select name="programa">
            <option value="">Todos os programas</option>
            <?php while ($p = $todos_programas->fetchArray(SQLITE3_ASSOC)): ?>
                <option value="<?= htmlspecialchars($p['programa']) ?>" <?= $filtro_programa === $p['programa'] ? 'selected' : '' ?>><?= htmlspecialchars($p['programa']) ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-secondary btn-sm">Filtrar</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nome</th>
                <th>Email</th>
                <th>Telefone</th>
                <th>Programa</th>
                <th>Plano</th>
                <th>Tipo</th>
                <th>Valor</th>
                <th>Data</th>
                <th>Expira</th>
                <th>Licenca</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php $tem_registros = false; while ($row = $result->fetchArray(SQLITE3_ASSOC)): $tem_registros = true; ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><strong><?= htmlspecialchars($row['nome']) ?></strong></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['telefone']) ?: '-' ?></td>
                    <td><span class="tag"><?= htmlspecialchars($row['programa']) ?></span></td>
                    <td><?= htmlspecialchars($row['plano']) ?: '-' ?></td>
                    <td><span class="badge badge-<?= $row['tipo'] ?>"><?= $row['tipo'] ?></span></td>
                    <td><?= $row['valor'] ? 'R$ '.htmlspecialchars($row['valor']) : '-' ?></td>
                    <td><?= formatar_data($row['data_compra']) ?></td>
                    <td class="<?= ($row['data_expiracao'] && $row['data_expiracao'] < date('Y-m-d')) ? 'expirado' : 'valido' ?>">
                        <?= formatar_data($row['data_expiracao']) ?>
                    </td>
                    <td style="font-family:monospace;font-size:.75rem;"><?= htmlspecialchars($row['chave_licenca']) ?></td>
                    <td><a href="javascript:;" onclick="if(confirm('Excluir <?= htmlspecialchars($row['nome']) ?>?')) fetch('api.php?action=deletar&user=admin&pass=TecnOficina2026',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:<?= $row['id'] ?>})}).then(()=>location.reload())" style="color:#FF5252;text-decoration:none;font-size:.8rem;"><i class="fas fa-trash"></i></a></td>
                </tr>
            <?php endwhile; if (!$tem_registros): ?>
                <tr><td colspan="12" class="vazio">Nenhum comprador cadastrado ainda.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
