<?php
session_start();
$logado = isset($_SESSION['usuario_id']);
$nome = $_SESSION['usuario_nome'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Área do Cliente TecnOficina — Acesse seus arquivos e documentos exclusivos.">
<meta property="og:title" content="Área do Cliente - TecnOficina">
<meta property="og:description" content="Acesse seus arquivos e documentos exclusivos.">
<meta property="og:image" content="https://tecnoficina.com.br/assets/logo.png">
<meta property="og:url" content="https://tecnoficina.com.br/area-cliente.php">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Área do Cliente - TecnOficina">
<meta name="twitter:description" content="Acesse seus arquivos e documentos exclusivos.">
<meta name="twitter:image" content="https://tecnoficina.com.br/assets/logo.png">
<link rel="icon" type="image/svg+xml" href="assets/favicon.png">
<title>Área do Cliente - TecnOficina</title>
<script>(function(){var t=localStorage.getItem('tecnoficina-theme')||'dark';document.documentElement.setAttribute('data-theme',t);})();</script>
<link rel="stylesheet" href="css/style.css?v=12">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script async src="https://www.googletagmanager.com/gtag/js?id=G-T36XSRLDF6"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','G-T36XSRLDF6');</script>
<style>
.ac-header { text-align: center; padding: 120px 0 20px; }
.ac-header h1 { font-size: 2rem; margin-bottom: 8px; }
.ac-header p { color: var(--text-secondary); }
.ac-login-box { max-width: 420px; margin: 40px auto; background: var(--bg-card); border-radius: var(--border-radius-lg); padding: 40px; border: 1px solid var(--border-color); }
.ac-login-box h2 { text-align: center; margin-bottom: 24px; }
.ac-login-box .form-group { margin-bottom: 16px; }
.ac-login-box .btn { width: 100%; justify-content: center; }
.ac-msg { text-align: center; padding: 8px; border-radius: 8px; margin-bottom: 16px; display: none; font-size: 0.9rem; }
.ac-msg.erro { display: block; background: rgba(255,82,82,0.1); color: var(--danger); border: 1px solid rgba(255,82,82,0.2); }
.ac-msg.ok { display: block; background: rgba(0,230,118,0.1); color: var(--success); border: 1px solid rgba(0,230,118,0.2); }
.ac-dashboard { max-width: 900px; margin: 0 auto; padding: 20px; }
.ac-welcome { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 12px; }
.ac-welcome h2 { font-size: 1.5rem; }
.ac-logout-btn { padding: 8px 20px; border-radius: 8px; background: var(--danger); color: #fff; border: none; cursor: pointer; font-size: 0.9rem; font-weight: 600; transition: var(--transition); }
.ac-logout-btn:hover { opacity: 0.8; }
.ac-empty { text-align: center; padding: 60px 20px; color: var(--text-secondary); }
.ac-empty i { font-size: 3rem; margin-bottom: 16px; opacity: 0.4; }
.ac-file-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--border-radius); padding: 20px; display: flex; align-items: center; gap: 16px; transition: var(--transition); margin-bottom: 12px; }
.ac-file-card:hover { border-color: var(--primary); }
.ac-file-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; background: rgba(0,229,255,0.1); color: var(--primary); flex-shrink: 0; }
.ac-file-info { flex: 1; }
.ac-file-info h4 { font-size: 1rem; margin-bottom: 4px; }
.ac-file-info p { font-size: 0.85rem; color: var(--text-secondary); }
.ac-file-info .ac-file-meta { font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; }
.ac-download-btn { padding: 10px 20px; border-radius: 8px; background: var(--primary); color: var(--bg-primary); border: none; cursor: pointer; font-size: 0.85rem; font-weight: 600; transition: var(--transition); text-decoration: none; flex-shrink: 0; }
.ac-download-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 15px var(--primary-glow); }
.loading { text-align: center; padding: 60px; color: var(--text-secondary); }
.loading i { font-size: 2rem; animation: spin 1s linear infinite; display: block; margin-bottom: 12px; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
</head>
<body>
<header class="navbar"><div class="container">
<a href="index.html" class="logo"><img src="assets/logo.png" alt="TecnOficina" class="logo-img"></a>
<ul class="nav-menu" id="navMenu">
<li><a href="index.html#programas">Programas</a></li><li><a href="ferramentas/index.html">Ferramentas</a></li><li><a href="index.html#servicos">Serviços</a></li>
<li><a href="loja.html">Loja</a></li>
<li><a href="index.html#contato">Contato</a></li>
<li><a href="login.html">Entrar</a></li>
<li class="nav-footer-link"><a href="area-cliente.php">Área do Cliente</a></li>
<li class="nav-footer-link"><a href="clube-membros.html">Membros</a></li>
<li class="nav-footer-link"><a href="doar.html">Doações</a></li>
<li class="nav-footer-link"><a href="avaliacoes.html">Avaliações</a></li>
<li class="nav-footer-link"><a href="parceiros.html">Parceiros</a></li>
<li class="nav-footer-link"><a href="forum.html">Fórum</a></li>
<li class="nav-footer-link"><a href="depoimento.html">Depoimentos</a></li>
<li class="nav-footer-link"><a href="precos.html">Preços</a></li>
<li class="nav-footer-link"><a href="index.html#contato">Contato</a></li>
</ul>
<div class="nav-right">
<button class="theme-toggle" id="themeToggle" aria-label="Alternar tema"><i class="fas fa-sun icon-sun"></i><i class="fas fa-moon icon-moon"></i></button>
<div class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></div>
</div></div></header>

<main class="container">
<div class="ac-header">
<h1><i class="fas fa-user-circle" style="color:var(--primary)"></i> Área do Cliente</h1>
<p>Acesse seus arquivos, documentos e programas exclusivos.</p>
</div>

<?php if (!$logado): ?>
<div class="ac-login-box">
<h2>Entrar</h2>
<div class="ac-msg" id="acMsg"></div>
<form id="acLoginForm">
<div class="form-group"><label>E-mail</label><input type="email" name="email" id="acEmail" required placeholder="seu@email.com"></div>
<div class="form-group"><label>Senha</label><input type="password" name="senha" id="acSenha" required placeholder="Sua senha"></div>
<button type="submit" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Acessar</button>
</form>
<p style="text-align:center;margin-top:20px;font-size:0.85rem;color:var(--text-muted)">Não tem acesso? <a href="contato.html" style="color:var(--primary)">Solicite ao seu técnico</a></p>
</div>
<?php else: ?>
<div class="ac-dashboard">
<div class="ac-welcome">
<h2><i class="fas fa-hand-wave" style="color:var(--primary)"></i> Olá, <?= htmlspecialchars($nome) ?>!</h2>
<button class="ac-logout-btn" id="acLogoutBtn"><i class="fas fa-sign-out-alt"></i> Sair</button>
</div>
<div id="acArquivos"><div class="loading"><i class="fas fa-spinner"></i> Carregando seus arquivos...</div></div>
</div>
<?php endif; ?>
</main>

<footer class="footer"><div class="container">
<div class="footer-navbar">
<a href="clube-membros.html" class="fn-item fn-gold">Membros</a>
<a href="doar.html" class="fn-item fn-primary">Doações</a>
<a href="avaliacoes.html" class="fn-item">Avaliações</a>
<a href="parceiros.html" class="fn-item">Parceiros</a>
<a href="forum.html" class="fn-item">Fórum</a>
<a href="depoimento.html" class="fn-item">Depoimentos</a>
<a href="precos.html" class="fn-item fn-primary">Preços</a>
<a href="index.html#contato" class="fn-item">Contato</a>
<a href="index.html#sobre" class="fn-item">Sobre</a>
<a href="area-cliente.php" class="fn-item">Área do Cliente</a>
</div>
<div class="footer-extras">
<div class="footer-social">
<a href="https://wa.me/5521989755488" target="_blank" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
<a href="mailto:contato@tecnoficina.com.br" title="E-mail"><i class="fas fa-envelope"></i></a>
<a href="https://www.instagram.com/tecnoficina4475/" target="_blank" title="Instagram"><i class="fab fa-instagram"></i></a>
<a href="#" target="_blank" title="GitHub"><i class="fab fa-github"></i></a>
</div>
<div class="footer-payments">
<i class="fab fa-pix" title="PIX"></i>
<i class="fab fa-cc-visa" title="Visa"></i>
<i class="fab fa-cc-mastercard" title="Mastercard"></i>
<i class="fas fa-barcode" title="Boleto"></i>
</div>
</div>
<div class="footer-bottom">
<p>&copy; 2026 TecnOficina — Todos os direitos reservados.</p>
<p>Desenvolvido por Eduardo Marques | <a href="sistema/login.php" style="color: var(--text-muted); font-size: 0.8rem; text-decoration: none;">Admin</a> | <span style="color: var(--text-muted); font-size: 0.8rem;"><i class="fas fa-eye"></i>
<span id="visitCount">...</span> | <i class="fas fa-users"></i>
<span id="uniqueCount">...</span></span></p>
</div>
</div></footer>

<script src="js/main.js?v=4"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Alternar tema
    var themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            var theme = document.documentElement.getAttribute('data-theme');
            var novo = theme === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', novo);
            localStorage.setItem('tecnoficina-theme', novo);
        });
    }

    var menuToggle = document.getElementById('menuToggle');
    var navMenu = document.getElementById('navMenu');
    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
        });
    }

    // Login
    var loginForm = document.getElementById('acLoginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var msg = document.getElementById('acMsg');
            var email = document.getElementById('acEmail').value.trim();
            var senha = document.getElementById('acSenha').value;
            if (!email || !senha) { msg.className = 'ac-msg erro'; msg.textContent = 'Preencha todos os campos.'; return; }
            msg.className = 'ac-msg'; msg.style.display = 'none';
            fetch('sistema/area_cliente_api.php?action=login', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'email=' + encodeURIComponent(email) + '&senha=' + encodeURIComponent(senha)
            })
            .then(function(r) { return r.json(); })
            .then(function(resp) {
                if (resp.ok) {
                    location.reload();
                } else {
                    msg.className = 'ac-msg erro';
                    msg.textContent = resp.erro || 'Erro ao fazer login.';
                }
            })
            .catch(function() {
                msg.className = 'ac-msg erro';
                msg.textContent = 'Erro de conexão. Tente novamente.';
            });
        });
    }

    // Carregar arquivos
    var acArquivos = document.getElementById('acArquivos');
    if (acArquivos) {
        fetch('sistema/area_cliente_api.php?action=meus_arquivos')
        .then(function(r) { return r.json(); })
        .then(function(arquivos) {
            if (!Array.isArray(arquivos) || arquivos.length === 0) {
                acArquivos.innerHTML = '<div class="ac-empty"><i class="fas fa-folder-open"></i><h3>Nenhum arquivo disponível</h3><p>Seu técnico ainda não liberou arquivos para você.</p></div>';
                return;
            }
            var html = '';
            arquivos.forEach(function(arq) {
                var icon = arq.tipo === 'link' ? 'fa-link' : arq.tipo === 'documento' ? 'fa-file-alt' : 'fa-file';
                html += '<div class="ac-file-card"><div class="ac-file-icon"><i class="fas ' + icon + '"></i></div>';
                html += '<div class="ac-file-info"><h4>' + escapeHtml(arq.nome_arquivo) + '</h4>';
                if (arq.descricao) html += '<p>' + escapeHtml(arq.descricao) + '</p>';
                html += '<div class="ac-file-meta"><i class="fas fa-calendar"></i> ' + (arq.data_envio || '').substring(0,10) + (arq.tamanho ? ' | ' + arq.tamanho : '') + '</div></div>';
                html += '<a href="' + escapeHtml(arq.url) + '" target="_blank" class="ac-download-btn" rel="noopener"><i class="fas fa-download"></i> Acessar</a></div>';
            });
            acArquivos.innerHTML = html;
        })
        .catch(function() {
            acArquivos.innerHTML = '<div class="ac-empty"><i class="fas fa-exclamation-triangle" style="color:var(--danger)"></i><h3>Erro ao carregar</h3><p>Não foi possível carregar seus arquivos. Tente novamente mais tarde.</p></div>';
        });
    }

    // Logout
    var logoutBtn = document.getElementById('acLogoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function() {
            fetch('sistema/area_cliente_api.php?action=logout')
            .then(function() { location.reload(); });
        });
    }

    function escapeHtml(text) {
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(text));
        return d.innerHTML;
    }
});
</script>
<a href="https://wa.me/5521989755488" target="_blank" class="whatsapp-float" aria-label="Fale conosco pelo WhatsApp" rel="noopener"><i class="fab fa-whatsapp"></i></a>
</body>
</html>
