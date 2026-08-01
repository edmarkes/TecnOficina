/* ============================================================
   TECNOFICINA - Main JavaScript (Enhanced UX)
   ============================================================ */
/* cache-break */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // ============================================================
    // THEME TOGGLE (Dark / Light)
    // ============================================================
    function initTheme() {
        const savedTheme = localStorage.getItem('tecnoficina-theme') || 'dark';
        document.documentElement.setAttribute('data-theme', savedTheme);
    }

    function toggleTheme() {
        const current = document.documentElement.getAttribute('data-theme');
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('tecnoficina-theme', next);
    }

    initTheme();

    // ============================================================
    // MOBILE MENU
    // ============================================================
    const menuToggle = document.getElementById('menuToggle');
    const navMenu = document.getElementById('navMenu');

    if (menuToggle && navMenu) {
        function openMenu() {
            navMenu.classList.add('active');
            menuToggle.querySelector('i').className = 'fas fa-times';
        }

        function closeMenu() {
            navMenu.classList.remove('active');
            menuToggle.querySelector('i').className = 'fas fa-bars';
        }

        menuToggle.addEventListener('click', function() {
            if (navMenu.classList.contains('active')) {
                closeMenu();
            } else {
                openMenu();
            }
        });

        // Close on link click
        document.querySelectorAll('.nav-menu a').forEach(link => {
            link.addEventListener('click', closeMenu);
        });

        // Close on Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && navMenu.classList.contains('active')) {
                closeMenu();
            }
        });
    }

    // ============================================================
    // THEME TOGGLE BUTTON (dynamically created if exists)
    // ============================================================
    const themeBtn = document.getElementById('themeToggle');
    if (themeBtn) {
        themeBtn.addEventListener('click', function(e) {
            e.preventDefault();
            toggleTheme();
            createRipple(e, themeBtn);
        });
    }

    // ============================================================
    // NAVBAR SCROLL EFFECT
    // ============================================================    
    const navbar = document.querySelector('.navbar');
    let lastScroll = 0;

    window.addEventListener('scroll', function() {
        const currentScroll = window.pageYOffset;

        if (currentScroll > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });

    // ============================================================
    // BACK TO TOP BUTTON
    // ============================================================
    const backToTop = document.getElementById('backToTop');

    if (backToTop) {
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 400) {
                backToTop.classList.add('visible');
            } else {
                backToTop.classList.remove('visible');
            }
        });

        backToTop.addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
            createRipple(e, backToTop);
        });
    }

    // ============================================================
    // READING PROGRESS BAR
    // ============================================================
    const progressBar = document.getElementById('readingProgress');

    if (progressBar) {
        window.addEventListener('scroll', function() {
            const scrollTop = window.pageYOffset;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            const progress = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
            progressBar.style.width = progress + '%';
        });
    }

    // ============================================================
    // COOKIE CONSENT BANNER
    // ============================================================
    const cookieBanner = document.getElementById('cookieBanner');

    if (cookieBanner) {
        const cookieConsent = localStorage.getItem('tecnoficina-cookies');

        if (!cookieConsent) {
            setTimeout(function() {
                cookieBanner.classList.add('show');
            }, 1000);
        }

        function acceptCookies() {
            localStorage.setItem('tecnoficina-cookies', 'accepted');
            cookieBanner.classList.remove('show');
        }

        function rejectCookies() {
            localStorage.setItem('tecnoficina-cookies', 'rejected');
            cookieBanner.classList.remove('show');
        }

        const acceptBtn = cookieBanner.querySelector('.cookie-btn-accept');
        const rejectBtn = cookieBanner.querySelector('.cookie-btn-reject');

        if (acceptBtn) {
            acceptBtn.addEventListener('click', function() {
                acceptCookies();
            });
        }
        if (rejectBtn) {
            rejectBtn.addEventListener('click', function() {
                rejectCookies();
            });
        }
    }

    // ============================================================
    // ACTIVE NAV LINK ON SCROLL
    // ============================================================
    const sections = document.querySelectorAll('section[id]');
    const navLinks = document.querySelectorAll('.nav-menu a:not(.nav-cta)');

    window.addEventListener('scroll', function() {
        let current = '';
        sections.forEach(section => {
            const sectionTop = section.offsetTop - 150;
            if (window.pageYOffset >= sectionTop) {
                current = section.getAttribute('id');
            }
        });

        navLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href') === '#' + current) {
                link.classList.add('active');
            }
        });
    });

    // ============================================================
    // SMOOTH SCROLL
    // ============================================================
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href && href !== '#') {
                e.preventDefault();
                const target = document.querySelector(href);
                if (target) {
                    const offsetTop = target.offsetTop - 80;
                    window.scrollTo({
                        top: offsetTop,
                        behavior: 'smooth'
                    });
                }
            }
        });
    });

    // ============================================================
    // ENHANCED SCROLL REVEAL ANIMATIONS
    // ============================================================
    const revealElements = document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale, .reveal-stagger');

    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');

                // Parallax effect on hero elements
                if (entry.target.classList.contains('hero-content') || 
                    entry.target.closest('.hero-content')) {
                    entry.target.style.transition = 'opacity 1s ease, transform 1.2s ease';
                }
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });

    revealElements.forEach(el => revealObserver.observe(el));

    // ============================================================
    // PARALLAX EFFECT ON HERO BANNER
    // ============================================================
    const heroBanner = document.querySelector('.hero-banner');
    if (heroBanner) {
        window.addEventListener('scroll', function() {
            const scrollPos = window.pageYOffset;
            if (scrollPos < window.innerHeight) {
                heroBanner.style.transform = `translateY(${scrollPos * 0.05}px)`;
            }
        });
    }

    // ============================================================
    // RIPPLE EFFECT
    // ============================================================
    function createRipple(e, element) {
        const ripple = document.createElement('span');
        ripple.className = 'ripple';

        const rect = element.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = (e.clientX || e.touches?.[0]?.clientX || rect.left + rect.width/2) - rect.left - size/2;
        const y = (e.clientY || e.touches?.[0]?.clientY || rect.top + rect.height/2) - rect.top - size/2;

        ripple.style.width = ripple.style.height = size + 'px';
        ripple.style.left = x + 'px';
        ripple.style.top = y + 'px';

        element.appendChild(ripple);
        ripple.addEventListener('animationend', () => ripple.remove());
    }

    // Apply ripple to all interactive elements
    document.querySelectorAll('.btn, .btn-details, .btn-submit, .tab-btn, .cookie-btn').forEach(el => {
        el.addEventListener('click', function(e) {
            createRipple(e, this);
        });
    });

    // ============================================================
    // CONTACT FORM (Enhanced)
    // ============================================================
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        // Real-time validation
        const formInputs = contactForm.querySelectorAll('input, select, textarea');
        formInputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            input.addEventListener('input', function() {
                if (this.closest('.form-group')?.classList.contains('has-error') ||
                    this.closest('.form-group')?.classList.contains('has-success')) {
                    validateField(this);
                }
            });
        });

        function validateField(field) {
            const group = field.closest('.form-group');
            if (!group) return true;

            const value = field.value.trim();
            let valid = true;

            if (field.hasAttribute('required') && !value) {
                valid = false;
            } else if (field.type === 'email' && value && !isValidEmail(value)) {
                valid = false;
            } else if (field.tagName === 'SELECT' && !value) {
                valid = false;
            }

            group.classList.remove('has-error', 'has-success');
            if (value && valid) {
                group.classList.add('has-success');
            } else if (!valid) {
                group.classList.add('has-error');
            }

            return valid;
        }

        function validateForm() {
            let isValid = true;
            formInputs.forEach(input => {
                if (!validateField(input)) {
                    isValid = false;
                }
            });
            return isValid;
        }

        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();

            if (!validateForm()) {
                showToast('Por favor, corrija os campos destacados antes de enviar.', 'error');
                return;
            }

            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const subject = document.getElementById('subject').value;
            const message = document.getElementById('message').value.trim();

            // Button loading state
            const submitBtn = this.querySelector('.btn-submit');
            submitBtn.classList.add('loading');

            const subjectLabels = {
                'hermes': 'Dúvida sobre Hermes Messenger',
                'arbor': 'Dúvida sobre Navigatio Arbor',
                'killzap': 'Dúvida sobre KillZap',
                'aleator': 'Dúvida sobre Aleator',
                'senes': 'Dúvida sobre Senes',
                'suporte': 'Suporte técnico',
                'orcamento': 'Solicitar orçamento',
                'outro': 'Outro assunto'
            };

            const subjectText = subjectLabels[subject] || 'Contato via site';
            const whatsappText = `Olá! Me chamo ${name}.%0A%0A**Assunto:** ${subjectText}%0A**E-mail:** ${email}%0A%0A${message}`;
            const whatsappUrl = `https://wa.me/5521989755488?text=${whatsappText}`;

            // Simulate send delay
            setTimeout(() => {
                submitBtn.classList.remove('loading');
                showToast('Mensagem enviada! Redirecionando para o WhatsApp...', 'success');

                setTimeout(() => {
                    window.open(whatsappUrl, '_blank');
                }, 1000);

                contactForm.reset();
                // Clear validation states
                formInputs.forEach(input => {
                    const group = input.closest('.form-group');
                    if (group) {
                        group.classList.remove('has-error', 'has-success');
                    }
                });
            }, 800);
        });
    }

    // ============================================================
    // TOAST NOTIFICATION (Enhanced)
    // ============================================================
    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toastMessage');

        if (!toast || !toastMessage) return;

        // Clear previous timeout
        if (toast._timeout) {
            clearTimeout(toast._timeout);
        }

        toast.className = 'toast';
        toast.classList.add(type);

        const icon = toast.querySelector('i');
        if (type === 'success') icon.className = 'fas fa-check-circle';
        else if (type === 'error') icon.className = 'fas fa-exclamation-circle';
        else icon.className = 'fas fa-info-circle';

        toastMessage.textContent = message;
        toast.classList.add('show');

        toast._timeout = setTimeout(() => {
            toast.classList.remove('show');
        }, 4000);
    }

    // ============================================================
    // UTILITY: Email validation
    // ============================================================
    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    // ============================================================
    // BUY BUTTONS - WhatsApp tracking
    // ============================================================
    document.querySelectorAll('.btn-comprar, .btn-success').forEach(btn => {
        btn.addEventListener('click', function(e) {
            // Don't interfere with ripple effect
            if (this.tagName === 'A' && this.href && this.href.includes('wa.me')) {
                const programName = this.href.match(/adquirir%20([^%(]+)/);
                if (programName) {
                    console.log(`[TecnOficina] Clique em comprar: ${decodeURIComponent(programName[1])}`);
                }
            }
        });
    });

    // ============================================================
    // TABS (for program detail pages)
    // ============================================================
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const tabGroup = this.closest('.tabs');
            const tabId = this.getAttribute('data-tab');

            tabGroup.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            const container = tabGroup.parentElement;
            container.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            const target = container.querySelector('#' + tabId);
            if (target) {
                target.classList.add('active');
                // Animate tab content
                target.style.animation = 'none';
                target.offsetHeight; // Trigger reflow
                target.style.animation = 'fadeInUp 0.4s ease';
            }
        });
    });

    // ============================================================
    // SCREENSHOT LIGHTBOX (click to expand)
    // ============================================================
    const screenshotItems = document.querySelectorAll('.screenshot-item');
    screenshotItems.forEach(item => {
        item.addEventListener('click', function() {
            const img = this.querySelector('img');
            if (img && img.src && !img.src.includes('placeholder')) {
                window.open(img.src, '_blank');
            }
        });
    });

    // ============================================================
    // PAGE TRANSITION (fade-in on load)
    // ============================================================
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity 0.4s ease';
    requestAnimationFrame(() => {
        document.body.style.opacity = '1';
    });

    console.log('%cðŸ§° TecnOficina v2.0 - Site atualizado!', 
        'background: #00E5FF; color: #000; padding: 8px 16px; border-radius: 4px; font-weight: bold;');
    console.log('%cDesenvolvido por Eduardo Marques', 
        'color: #00E5FF; font-style: italic;');
});
