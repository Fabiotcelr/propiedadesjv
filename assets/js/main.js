/**
 * Inmobiliaria JV — JS principal
 */
(function () {
    'use strict';

    var header = document.getElementById('site-header');
    var navToggle = document.getElementById('nav-toggle');
    var siteNav = document.getElementById('site-nav');

    /* Header scroll — inicio: transparente → navy */
    function onScroll() {
        if (!header || !document.body.classList.contains('page-home')) return;
        var umbral = window.matchMedia('(max-width: 768px)').matches ? 24 : 80;
        header.classList.toggle('is-scrolled', window.scrollY > umbral);
    }

    if (document.body.classList.contains('page-home')) {
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* Mobile nav */
    if (navToggle && siteNav) {
        navToggle.addEventListener('click', function () {
            var open = siteNav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.body.style.overflow = open ? 'hidden' : '';
        });

        siteNav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                siteNav.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            });
        });
    }

    /* Animación suave al entrar en viewport */
    var revealEls = document.querySelectorAll('.properties-grid .property-card, .service-card, .testimonial, .stat, .value-card');
    if ('IntersectionObserver' in window && revealEls.length) {
        revealEls.forEach(function (el) {
            el.style.opacity = '0';
            el.style.transform = 'translateY(16px)';
            el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        });

        var obs = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

        revealEls.forEach(function (el) { obs.observe(el); });
    }

    /* Modal contactar — tarjetas de propiedad */
    var modal = document.getElementById('modal-contact');
    if (modal) {
        var form = document.getElementById('form-contact-modal');
        var titleEl = document.getElementById('modal-contact-title');
        var idInput = document.getElementById('modal-propiedad-id');
        var politica = document.getElementById('modal-politica');
        var submitBtn = document.getElementById('modal-submit');
        var msgEl = document.getElementById('modal-contact-msg');

        function validarModal() {
            if (!form || !submitBtn || !politica) return;
            var ok = form.checkValidity() && politica.checked;
            submitBtn.disabled = !ok;
            submitBtn.classList.toggle('is-ready', ok);
        }

        function abrirModal(id, titulo) {
            if (idInput) idInput.value = id;
            if (titleEl) titleEl.textContent = titulo;
            if (form) form.reset();
            if (idInput) idInput.value = id;
            if (msgEl) { msgEl.hidden = true; msgEl.className = 'modal-contact__msg'; }
            validarModal();
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            var first = document.getElementById('modal-nombre');
            if (first) setTimeout(function () { first.focus(); }, 100);
        }

        function cerrarModal() {
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        document.querySelectorAll('.js-open-contact').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                abrirModal(btn.getAttribute('data-propiedad-id'), btn.getAttribute('data-propiedad-titulo'));
            });
        });

        modal.querySelectorAll('[data-close-modal]').forEach(function (el) {
            el.addEventListener('click', cerrarModal);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.hidden) cerrarModal();
        });

        if (form) {
            form.addEventListener('input', validarModal);
            form.addEventListener('change', validarModal);

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!submitBtn.classList.contains('is-ready')) return;

                submitBtn.disabled = true;
                var fd = new FormData(form);

                fetch('api/contactar-propiedad.php', { method: 'POST', body: fd })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (msgEl) {
                            msgEl.hidden = false;
                            msgEl.textContent = data.mensaje || data.error || 'Error';
                            msgEl.className = 'modal-contact__msg ' + (data.ok ? 'is-ok' : 'is-err');
                        }
                        if (data.ok) {
                            form.querySelectorAll('input:not([type=hidden]), select').forEach(function (el) {
                                if (el.type !== 'checkbox') el.disabled = true;
                            });
                            politica.disabled = true;
                        } else {
                            submitBtn.disabled = false;
                            validarModal();
                        }
                    })
                    .catch(function () {
                        if (msgEl) {
                            msgEl.hidden = false;
                            msgEl.textContent = 'Error de conexión. Intenta de nuevo.';
                            msgEl.className = 'modal-contact__msg is-err';
                        }
                        submitBtn.disabled = false;
                        validarModal();
                    });
            });
        }
    }

    /* Modal ficha: Llamar / Hablar */
    var fichaModal = document.getElementById('modal-ficha-contacto');
    if (fichaModal) {
        var fichaForm = document.getElementById('form-ficha-contacto');
        var fichaTipo = document.getElementById('ficha-tipo-accion');
        var fichaTitle = document.getElementById('modal-ficha-title');
        var fichaHint = document.getElementById('modal-ficha-hint');
        var fichaMsg = document.getElementById('ficha-contacto-msg');
        var fichaSubmit = document.getElementById('ficha-submit');
        var fichaHints = {
            llamar: 'Deja tus datos y te llamamos sobre esta propiedad.',
            contactar: 'Deja tus datos y te contactamos por esta propiedad.'
        };

        function setFichaTipo(tipo) {
            tipo = tipo === 'llamar' ? 'llamar' : 'contactar';
            if (fichaTipo) fichaTipo.value = tipo;
            if (fichaTitle) fichaTitle.textContent = tipo === 'llamar' ? 'Llamar' : 'Hablar';
            if (fichaHint) fichaHint.textContent = fichaHints[tipo];
            fichaModal.querySelectorAll('[data-ficha-tipo]').forEach(function (chip) {
                chip.classList.toggle('is-active', chip.getAttribute('data-ficha-tipo') === tipo);
            });
        }

        function openFichaModal(tipo) {
            if (fichaForm) fichaForm.reset();
            if (fichaMsg) {
                fichaMsg.hidden = true;
                fichaMsg.className = 'modal-contact__msg';
            }
            fichaForm.querySelectorAll('input:not([type=hidden])').forEach(function (el) {
                el.disabled = false;
            });
            if (fichaSubmit) {
                fichaSubmit.disabled = false;
                fichaSubmit.textContent = 'Enviar';
            }
            setFichaTipo(tipo);
            fichaModal.hidden = false;
            fichaModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            var first = document.getElementById('ficha-nombre');
            if (first) setTimeout(function () { first.focus(); }, 80);
        }

        function closeFichaModal() {
            fichaModal.hidden = true;
            fichaModal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        document.querySelectorAll('[data-open-ficha-contacto]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openFichaModal(btn.getAttribute('data-open-ficha-contacto'));
            });
        });

        fichaModal.querySelectorAll('[data-ficha-tipo]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                setFichaTipo(chip.getAttribute('data-ficha-tipo'));
            });
        });

        fichaModal.querySelectorAll('[data-close-ficha]').forEach(function (el) {
            el.addEventListener('click', closeFichaModal);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !fichaModal.hidden) {
                closeFichaModal();
            }
        });

        if (fichaForm) {
            fichaForm.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!fichaForm.checkValidity()) {
                    fichaForm.reportValidity();
                    return;
                }
                if (fichaSubmit) fichaSubmit.disabled = true;
                fetch('api/contacto-ficha.php', { method: 'POST', body: new FormData(fichaForm) })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (fichaMsg) {
                            fichaMsg.hidden = false;
                            fichaMsg.textContent = data.mensaje || data.error || 'Error';
                            fichaMsg.className = 'modal-contact__msg ' + (data.ok ? 'is-ok' : 'is-err');
                        }
                        if (data.ok) {
                            fichaForm.querySelectorAll('input:not([type=hidden])').forEach(function (el) {
                                el.disabled = true;
                            });
                            if (fichaSubmit) fichaSubmit.textContent = 'Enviado';
                            if (data.tipo_accion === 'llamar' && data.tel) {
                                window.location.href = 'tel:' + data.tel;
                            }
                        } else if (fichaSubmit) {
                            fichaSubmit.disabled = false;
                        }
                    })
                    .catch(function () {
                        if (fichaMsg) {
                            fichaMsg.hidden = false;
                            fichaMsg.textContent = 'Error de conexión. Intenta de nuevo.';
                            fichaMsg.className = 'modal-contact__msg is-err';
                        }
                        if (fichaSubmit) fichaSubmit.disabled = false;
                    });
            });
        }
    }

    /* Modal login */
    var loginModal = document.getElementById('modal-login');
    if (loginModal) {
        function openLoginModal(e) {
            if (e) {
                e.preventDefault();
            }
            loginModal.hidden = false;
            loginModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            var first = document.getElementById('login-modal-email');
            if (first) {
                first.focus();
            }
            if (siteNav && siteNav.classList.contains('is-open') && navToggle) {
                siteNav.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        }

        function closeLoginModal() {
            loginModal.hidden = true;
            loginModal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        document.querySelectorAll('[data-open-login]').forEach(function (el) {
            el.addEventListener('click', openLoginModal);
        });

        loginModal.querySelectorAll('[data-close-login]').forEach(function (el) {
            el.addEventListener('click', closeLoginModal);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !loginModal.hidden) {
                closeLoginModal();
            }
        });

        var params = new URLSearchParams(window.location.search);
        if (loginModal.getAttribute('data-open-on-load') === '1' || params.get('login') === '1' || params.get('expired') === '1') {
            openLoginModal();
        }
    }

    /* Carrusel horizontal (destacadas) */
    document.querySelectorAll('[data-carousel]').forEach(function (root) {
        var track = root.querySelector('[data-carousel-track]');
        var prev = root.querySelector('[data-carousel-prev]');
        var next = root.querySelector('[data-carousel-next]');
        if (!track) return;

        function step() {
            var card = track.querySelector('.property-card');
            if (!card) return 280;
            var styles = window.getComputedStyle(track);
            var gap = parseFloat(styles.columnGap || styles.gap) || 20;
            return card.getBoundingClientRect().width + gap;
        }

        if (prev) {
            prev.addEventListener('click', function () {
                track.scrollBy({ left: -step(), behavior: 'smooth' });
            });
        }
        if (next) {
            next.addEventListener('click', function () {
                track.scrollBy({ left: step(), behavior: 'smooth' });
            });
        }
    });
})();
