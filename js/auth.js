/* ============================================================
   auth.js â€” AutenticaÃ§Ã£o de usuÃ¡rios (frontend)
   ============================================================ */
(function () {
    'use strict';

    var API = 'sistema/auth.php';

    function api(action, data, cb, method) {
        method = method || (data ? 'POST' : 'GET');
        var xhr = new XMLHttpRequest();
        var url = API + '?action=' + action;
        xhr.open(method, url, true);
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.onload = function () {
            try { cb(JSON.parse(xhr.responseText)); }
            catch (e) { cb({ success: false, error: 'Erro de conexÃ£o.' }); }
        };
        xhr.onerror = function () { cb({ success: false, error: 'Erro de conexÃ£o.' }); };
        xhr.send(data ? JSON.stringify(data) : null);
    }

    // â”€â”€ Estado global â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    var estado = { logado: false, usuario: null };

    function authUpdateUI() {
        var links = document.querySelectorAll('.nav-auth');
        links.forEach(function (el) {
            if (estado.logado) {
                var nome = estado.usuario ? estado.usuario.nome.split(' ')[0] : 'Conta';
                el.innerHTML = '<div class="nav-auth-dropdown"><span class="nav-auth-trigger"><i class="fas fa-user"></i> ' + nome + ' <i class="fas fa-caret-down"></i></span><div class="nav-auth-menu"><a href="minha-conta.html"><i class="fas fa-user"></i> Minha Conta</a><a href="#" id="navAuthSair"><i class="fas fa-sign-out-alt"></i> Sair</a></div></div>';
                el.href = 'javascript:void(0)';
                el.classList.add('nav-auth-logado');
                el.classList.remove('nav-cta');
            } else {
                el.innerHTML = '<i class="fas fa-sign-in-alt"></i> Entrar';
                el.href = 'login.html';
                el.classList.remove('nav-auth-logado');
            }
        });
        // Dropdown toggle
        document.querySelectorAll('.nav-auth-trigger').forEach(function(t) {
            t.onclick = function(e) {
                e.preventDefault();
                var m = this.nextElementSibling;
                if (m) m.classList.toggle('active');
            };
        });
        // Sair
        var sairBtn = document.getElementById('navAuthSair');
        if (sairBtn) sairBtn.onclick = function(e) {
            e.preventDefault();
            logout(function() { window.location.href = 'index.html'; });
        };
        // Fechar ao clicar fora
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.nav-auth-dropdown')) {
                document.querySelectorAll('.nav-auth-menu.active').forEach(function(m) { m.classList.remove('active'); });
            }
        });
    }

    function checkAuth(callback) {
        api('check', null, function (res) {
            if (res.success && res.logado) {
                estado.logado = true;
                estado.usuario = res.usuario;
            } else {
                estado.logado = false;
                estado.usuario = null;
            }
            authUpdateUI();
            if (callback) callback(estado);
        });
    }

    function register(nome, email, senha, newsletter, callback) {
        api('register', { nome: nome, email: email, senha: senha, newsletter: newsletter ? 1 : 0 }, function (res) {
            if (callback) callback(res);
        });
    }

    function login(email, senha, lembrar, callback) {
        api('login', { email: email, senha: senha, lembrar: lembrar ? 1 : 0 }, function (res) {
            if (res.success) {
                estado.logado = true;
                estado.usuario = res.usuario;
                authUpdateUI();
            }
            if (callback) callback(res);
        });
    }

    function logout(callback) {
        api('logout', {}, function (res) {
            estado.logado = false;
            estado.usuario = null;
            authUpdateUI();
            if (callback) callback(res);
        });
    }

    // â”€â”€ Inicializar â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    document.addEventListener('DOMContentLoaded', function () {
        checkAuth();
    });

    window.Auth = {
        check: checkAuth,
        register: register,
        login: login,
        logout: logout,
        estado: estado,
        getEstado: function () { return estado; },
        onReady: function (cb) { checkAuth(cb); }
    };
})();
