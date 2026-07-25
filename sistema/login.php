<?php require_once 'config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = $_POST['user'] ?? '';
    $pass = $_POST['pass'] ?? '';
    if ($user === 'admin' && password_verify($pass, $admin_pass_hash)) {
        $_SESSION['logado'] = true;
        header('Location: index.php');
        exit;
    }
    $erro = 'Usuário ou senha inválidos';
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login - Sistema TecnOficina</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI',Arial,sans-serif; background:#0f0f1a; color:#e0e0e0; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .card { background:#1a1a2e; border:1px solid #2a2a4a; border-radius:12px; padding:40px; width:100%; max-width:380px; }
        h1 { font-size:1.4rem; margin-bottom:24px; text-align:center; color:#fff; }
        label { display:block; font-size:.85rem; color:#aaa; margin-bottom:4px; }
        input { width:100%; padding:10px 12px; border:1px solid #333; border-radius:8px; background:#12121f; color:#e0e0e0; font-size:.95rem; outline:none; margin-bottom:16px; }
        input:focus { border-color:#00E5FF; }
        .btn { width:100%; padding:12px; background:#00E5FF; color:#000; border:none; border-radius:8px; font-size:1rem; font-weight:600; cursor:pointer; }
        .btn:hover { opacity:.85; }
        .erro { background:rgba(255,82,82,.15); border:1px solid #FF5252; color:#FF5252; padding:10px; border-radius:8px; margin-bottom:16px; text-align:center; font-size:.9rem; }
    </style>
</head>
<body>
<div class="card">
    <h1><i class="fas fa-lock"></i> Sistema TecnOficina</h1>
    <?php if (isset($erro)): ?><div class="erro"><?= $erro ?></div><?php endif; ?>
    <form method="POST">
        <label>Usuário</label>
        <input type="text" name="user" placeholder="admin" required>
        <label>Senha</label>
        <input type="password" name="pass" placeholder="Digite a senha" required>
        <button type="submit" class="btn"><i class="fas fa-sign-in-alt"></i> Entrar</button>
    </form>
</div>
</body>
</html>
