<?php require_once 'config.php'; verificar_login(); ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Compradores - TecnOficina</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #0f0f1a; color: #e0e0e0; padding: 40px 20px; }
        .container { max-width: 700px; margin: 0 auto; }
        h1 { font-size: 1.8rem; margin-bottom: 8px; color: #fff; }
        .subtitle { color: #888; margin-bottom: 32px; }
        .card { background: #1a1a2e; border: 1px solid #2a2a4a; border-radius: 12px; padding: 32px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .full { grid-column: 1 / -1; }
        label { display: block; font-size: 0.85rem; color: #aaa; margin-bottom: 4px; }
        input, select, textarea {
            width: 100%; padding: 10px 12px; border: 1px solid #333; border-radius: 8px;
            background: #12121f; color: #e0e0e0; font-size: 0.95rem; outline: none;
        }
        input:focus, select:focus, textarea:focus { border-color: #00E5FF; }
        textarea { resize: vertical; }
        .btn {
            padding: 12px 24px; border: none; border-radius: 8px; font-size: 1rem;
            cursor: pointer; font-weight: 600; transition: opacity .2s;
        }
        .btn-primary { background: #00E5FF; color: #000; }
        .btn-primary:hover { opacity: .85; }
        .btn-secondary { background: #2a2a4a; color: #e0e0e0; text-decoration: none; display: inline-block; }
        .btn-danger { background: #ff3333; color: #fff; }
        .nav { display: flex; gap: 12px; margin-bottom: 24px; }
        .msg { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; }
        .msg-success { background: rgba(0,230,118,.15); border: 1px solid #00E676; color: #00E676; }
        .msg-error { background: rgba(255,82,82,.15); border: 1px solid #FF5252; color: #FF5252; }
    </style>
</head>
<body>
<div class="container">
    <div class="nav">
        <a href="index.php" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Cadastro</a>
        <a href="admin.php" class="btn btn-secondary"><i class="fas fa-list"></i> Listar Compradores</a>
        <a href="logout.php" class="btn btn-secondary"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>

    <h1><i class="fas fa-user-plus"></i> Cadastrar Comprador</h1>
    <p class="subtitle">Registre um comprador e gere a licença do programa</p>

    <?php if (isset($_GET['ok'])): ?>
        <div class="msg msg-success"><i class="fas fa-check-circle"></i> Comprador cadastrado com sucesso!</div>
    <?php elseif (isset($_GET['erro'])): ?>
        <div class="msg msg-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($_GET['erro']) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="salvar.php">
            <div class="form-grid">
                <div class="full">
                    <label>Nome completo *</label>
                    <input type="text" name="nome" required placeholder="Nome do comprador">
                </div>
                <div>
                    <label>E-mail *</label>
                    <input type="email" name="email" required placeholder="email@provedor.com">
                </div>
                <div>
                    <label>Telefone / WhatsApp</label>
                    <input type="text" name="telefone" placeholder="(21) 99999-9999">
                </div>
                <div>
                    <label>Programa *</label>
                    <select name="programa" required>
                        <option value="">Selecione...</option>
                        <option value="Hermes Messenger">Hermes Messenger</option>
                        <option value="Navigatio Arbor">Navigatio Arbor</option>
                        <option value="KillZap">KillZap</option>
                        <option value="Aleator">Aleator</option>
                        <option value="Collectio">Collectio</option>
                        <option value="CompiladorM">CompiladorM</option>
                        <option value="DBF Viewer">DBF Viewer</option>
                        <option value="InstalaTudo">InstalaTudo</option>
                    </select>
                </div>
                <div>
                    <label>Plano</label>
                    <select name="plano">
                        <option value="">Selecione...</option>
                        <option value="Trial 30 dias">Trial 30 dias</option>
                        <option value="30 dias">30 dias</option>
                        <option value="90 dias">90 dias</option>
                        <option value="180 dias">180 dias</option>
                        <option value="360 dias">360 dias</option>
                        <option value="Vitalicia">Vitalícia</option>
                    </select>
                </div>
                <div>
                    <label>Valor pago (R$)</label>
                    <input type="text" name="valor" placeholder="Ex: 97,00">
                </div>
                <div>
                    <label>Tipo</label>
                    <select name="tipo">
                        <option value="compra">Compra</option>
                        <option value="trial">Trial</option>
                        <option value="cortesia">Cortesia</option>
                    </select>
                </div>
                <div>
                    <label>Data da compra</label>
                    <input type="date" name="data_compra" value="<?= date('Y-m-d') ?>">
                </div>
                <div>
                    <label>Data de expiração</label>
                    <input type="date" name="data_expiracao">
                </div>
                <div class="full">
                    <label>Chave de licença (opcional)</label>
                    <input type="text" name="chave_licenca" placeholder="Deixe em branco para gerar automaticamente">
                </div>
                <div class="full">
                    <label>Observações</label>
                    <textarea name="observacoes" rows="3" placeholder="Informações adicionais..."></textarea>
                </div>
            </div>
            <div style="margin-top: 24px; text-align: right;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar Cadastro</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
