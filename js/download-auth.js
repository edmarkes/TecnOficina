/* ============================================================
   download-auth.js v3 â€” Cadastro obrigatorio para downloads
   ============================================================ */
(function() {
    'use strict';

    var API = 'sistema/download_gate.php';
    var email = '', url = '';

    // â”€â”€ Criar modal â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    function criarModal() {
        var d = document.createElement('div');
        d.className = 'dg-overlay';
        d.innerHTML =
            '<div class="dg-modal">' +
                '<div class="dg-header">' +
                    '<button class="dg-close" id="dgFechar">&times;</button>' +
                    '<div class="dg-icon"><i class="fas fa-download"></i></div>' +
                    '<h3>Download de Programa</h3>' +
                    '<p>Cadastre-se com seu e-mail para liberar o download. Enviaremos um c&oacute;digo de verifica&ccedil;&atilde;o.</p>' +
                '</div>' +
                '<div class="dg-body">' +
                    '<div class="dg-error" id="dgErro"></div>' +

                    '<!-- Step 1: Cadastro -->' +
                    '<div class="dg-step active" id="dgPassoEmail">' +
                        '<div class="dg-group">' +
                            '<label for="dgNome">Nome Completo</label>' +
                            '<input type="text" id="dgNome" placeholder="Nome" required />' +
                        '</div>' +
                        '<div class="dg-group">' +
                            '<label for="dgEmail">Seu e-mail</label>' +
                            '<input type="email" id="dgEmail" placeholder="seu@email.com" autocomplete="email" required />' +
                        '</div>' +
                        '<div class="dg-group" style="padding-top:8px;">' +
                            '<label for="dgWhats">WhatsApp <span style="color:var(--text-muted);font-weight:400;">(opcional)</span></label>' +
                            '<input type="tel" id="dgWhats" placeholder="(11) 99999-9999" />' +
                        '</div>' +
                        '<div class="dg-group">' +
                            '<label for="dgEmpl">Empresa <span style="color:var(--text-muted);font-weight:400;">(opcional)</span></label>' +
                            '<input type="text" id="dgEmpl" placeholder="Empresa" />' +
                        '</div>' +
                        '<button class="dg-btn dg-btn-primary" id="dgBtnEmail">' +
                            '<i class="fas fa-paper-plane"></i> Receber c&oacute;digo no e-mail' +
                        '</button>' +
                    '</div>' +

                    '<!-- Step 2: Code -->' +
                    '<div class="dg-step" id="dgPassoCodigo">' +
                        '<div class="dg-group">' +
                            '<label for="dgCodigo">Digite o c&oacute;digo enviado para <strong id="dgEmailMostrar"></strong></label>' +
                            '<input type="text" class="dg-code" id="dgCodigo" maxlength="6" placeholder="000000" inputmode="numeric" />' +
                        '</div>' +
                        '<button class="dg-btn dg-btn-primary" id="dgBtnCodigo">' +
                            '<i class="fas fa-check"></i> Verificar c&oacute;digo' +
                        '</button>' +
                        '<div class="dg-links">' +
                            'N&atilde;o recebeu? <a href="#" id="dgReenviar">Reenviar</a>' +
                            ' &middot; <a href="#" id="dgTrocarEmail">Trocar e-mail</a>' +
                        '</div>' +
                    '</div>' +

                    '<!-- Step 3: Success -->' +
                    '<div class="dg-step" id="dgPassoSucesso">' +
                        '<div class="dg-success-step">' +
                            '<div class="dg-success-icon"><i class="fas fa-check-circle"></i></div>' +
                            '<p style="font-size:1.1rem; font-weight:600; margin:0 0 4px;">E-mail verificado!</p>' +
                            '<p style="color:var(--text-secondary,#999); margin:0 0 16px;">Seu download vai come&ccedil;ar...</p>' +
                            '<button class="dg-btn dg-btn-success" id="dgBtnBaixar">' +
                                '<i class="fas fa-download"></i> Baixar agora' +
                            '</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="dg-footer">' +
                    '<i class="fas fa-lock"></i> Seus dados n&atilde;o ser&atilde;o compartilhados' +
                '</div>' +
            '</div>';
        document.body.appendChild(d);
        return d;
    }

    // â”€â”€ Helpers â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    function id(n) { return document.getElementById(n); }

    function mostrarErro(msg) {
        var el = id('dgErro');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('show');
    }

    function limparErro() {
        var el = id('dgErro');
        if (el) el.classList.remove('show');
    }

    function irPara(passo) {
        document.querySelectorAll('.dg-step').forEach(function(s) { s.classList.remove('active'); });
        var alvo = id('dgPasso' + passo);
        if (alvo) alvo.classList.add('active');
        limparErro();
        if (passo === 'Email') setTimeout(function() { var e = id('dgEmail'); if (e) e.focus(); }, 200);
        if (passo === 'Codigo') setTimeout(function() { var e = id('dgCodigo'); if (e) e.focus(); }, 200);
    }

    function api(action, data, cb) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', API + '?action=' + action, true);
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.onload = function() {
            try { cb(JSON.parse(xhr.responseText)); }
            catch(e) { cb({ success: false, error: 'Erro de conexão.' }); }
        };
        xhr.onerror = function() { cb({ success: false, error: 'Erro de conexão.' }); };
        xhr.send(JSON.stringify(data));
    }

    function bloquearBtn(idBool, idBtn) {
        var el = id(idBtn);
        if (el) el.disabled = idBool;
    }

    // â”€â”€ Abrir modal â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    function abrir(downloadUrl) {
        url = downloadUrl;
        email = '';
        limparErro();

        var xhrLogado = new XMLHttpRequest();
        xhrLogado.open('GET', 'sistema/auth.php?action=check', true);
        xhrLogado.setRequestHeader('Content-Type', 'application/json');
        xhrLogado.onload = function() {
            try {
                var sessao = JSON.parse(xhrLogado.responseText);
                if (sessao.success && sessao.logado) {
                    if (!sessao.usuario.verificado) {
                        // Logado mas nao verificado â€” mostrar alerta e gate
                        var overlay = document.querySelector('.dg-overlay');
                        if (!overlay) overlay = criarModal();
                        overlay.classList.add('active');
                        document.body.style.overflow = 'hidden';
                        mostrarErro('Sua conta ainda n\u00e3o foi verificada. Verifique seu e-mail para baixar programas.');
                        irPara('Email');
                        id('dgBtnEmail').textContent = 'Reenviar link de confirma\u00e7\u00e3o';
                        id('dgNome').value = sessao.usuario.nome || '';
                        id('dgEmail').value = sessao.usuario.email || '';
                        id('dgWhats').parentElement.style.display = 'none';
                        id('dgEmpl').parentElement.style.display = 'none';
                        id('dgBtnEmail').onclick = function() {
                            var xhr = new XMLHttpRequest();
                            xhr.open('POST', 'sistema/auth.php?action=reenviar_verificacao', true);
                            xhr.setRequestHeader('Content-Type', 'application/json');
                            xhr.onload = function() {
                                try { var r = JSON.parse(xhr.responseText); mostrarErro(r.message || 'Link reenviado!'); } catch(e) { mostrarErro('Erro de conexão.'); }
                            };
                            xhr.send(JSON.stringify({ email: sessao.usuario.email }));
                        };
                        return;
                    }
                    if (url) window.open(url, '_blank');
                    return;
                }
            } catch(e) {}
            api('status', {}, function(res) {
                if (res.liberado) {
                    irPara('Sucesso');
                } else {
                    irPara('Email');
                }
                var overlay = document.querySelector('.dg-overlay');
                if (!overlay) overlay = criarModal();
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
                setTimeout(function() { var e = id('dgEmail'); if (e) e.focus(); }, 300);
            });
        };
        xhrLogado.onerror = function() {
            api('status', {}, function(res) {
                if (res.liberado) {
                    irPara('Sucesso');
                } else {
                    irPara('Email');
                }
                var overlay = document.querySelector('.dg-overlay');
                if (!overlay) overlay = criarModal();
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
                setTimeout(function() { var e = id('dgEmail'); if (e) e.focus(); }, 300);
            });
        };
        xhrLogado.send();
    }

    // â”€â”€ Eventos â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    document.addEventListener('DOMContentLoaded', function() {
        // Inicializar modal
        criarModal();

        var overlay = document.querySelector('.dg-overlay');

        // Fechar
        id('dgFechar').addEventListener('click', function() {
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        // Step 1: Enviar codigo
        id('dgBtnEmail').addEventListener('click', function() {
            var nome = id('dgNome').value.trim();
            var val = id('dgEmail').value.trim();
            var whats = id('dgWhats').value.trim();
            var empl = id('dgEmpl').value.trim();
            if (!nome) {
                mostrarErro('Informe seu nome completo.');
                return;
            }
            if (!val || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                mostrarErro('Informe um e-mail vÃ¡lido.');
                return;
            }
            limparErro();
            bloquearBtn(true, 'dgBtnEmail');
            id('dgBtnEmail').innerHTML = '<i class="fas fa-spinner fa-pulse"></i> Enviando...';

            api('cadastrar', { email: val, nome: nome, whatsapp: whats, empresa: empl }, function(res) {
                bloquearBtn(false, 'dgBtnEmail');
                id('dgBtnEmail').innerHTML = '<i class="fas fa-paper-plane"></i> Receber c\u00f3digo no e-mail';
                if (res.success) {
                    email = val;
                    id('dgEmailMostrar').textContent = email;
                    irPara('Codigo');
                } else {
                    mostrarErro(res.error || 'Erro ao enviar codigo.');
                }
            });
        });

        // Enter no campo email
        id('dgEmail').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') id('dgBtnEmail').click();
        });

        // Step 2: Verificar codigo
        id('dgBtnCodigo').addEventListener('click', function() {
            var cod = id('dgCodigo').value.trim();
            if (!cod || cod.length < 4) {
                mostrarErro('Digite o codigo recebido no e-mail.');
                return;
            }
            limparErro();
            bloquearBtn(true, 'dgBtnCodigo');
            id('dgBtnCodigo').innerHTML = '<i class="fas fa-spinner fa-pulse"></i> Verificando...';

            api('verificar', { email: email, codigo: cod }, function(res) {
                bloquearBtn(false, 'dgBtnCodigo');
                id('dgBtnCodigo').innerHTML = '<i class="fas fa-check"></i> Verificar c\u00f3digo';
                if (res.success) {
                    irPara('Sucesso');
                    setTimeout(function() { id('dgBtnBaixar').click(); }, 2000);
                } else {
                    mostrarErro(res.error || 'Codigo invalido.');
                }
            });
        });

        // Enter no campo codigo
        id('dgCodigo').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') id('dgBtnCodigo').click();
        });

        // Auto-avancar ao digitar 6 digitos
        id('dgCodigo').addEventListener('input', function() {
            if (this.value.length >= 6) id('dgBtnCodigo').click();
        });

        // Reenviar
        id('dgReenviar').addEventListener('click', function(e) {
            e.preventDefault();
            if (!email) return;
            api('reenviar', { email: email }, function(res) {
                if (res.success) {
                    var el = id('dgErro');
                    el.textContent = 'Novo codigo enviado para ' + email;
                    el.style.color = 'var(--success,#00E676)';
                    el.style.background = 'rgba(0,230,118,0.1)';
                    el.style.borderColor = 'rgba(0,230,118,0.2)';
                    el.classList.add('show');
                    setTimeout(function() {
                        el.classList.remove('show');
                        el.style.color = '';
                        el.style.background = '';
                        el.style.borderColor = '';
                    }, 4000);
                } else {
                    mostrarErro(res.error || 'Erro ao reenviar.');
                }
            });
        });

        // Trocar email
        id('dgTrocarEmail').addEventListener('click', function(e) {
            e.preventDefault();
            irPara('Email');
        });

        // Step 3: Baixar
        id('dgBtnBaixar').addEventListener('click', function() {
            if (url) window.open(url, '_blank');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    });

    // â”€â”€ Expor função para botoes â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    window.DG = { abrir: abrir };

    // â”€â”€ Vincular botoes de download â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-download-url]').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                abrir(btn.getAttribute('data-download-url'));
            });
        });
    });

})();