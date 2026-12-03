/* =============================================================================
   LUMENDEV · SISTEMA DE GIMNASIO — INTERACCIONES
   =============================================================================
   Sin dependencias. Todo el HTML funciona aunque este archivo no cargue:
   el tema queda en oscuro, el menú móvil oculto y el botón de copiar SQL es
   una mejora progresiva.
   ============================================================================= */
(function () {
    'use strict';

    var CLAVE_TEMA = 'theme'; // misma clave que usa app.js en el sitio principal

    // -------------------------------------------------------------------------
    // 1. Tema claro / oscuro (compartido con lumendev.one)
    // -------------------------------------------------------------------------
    function pintarIconoTema() {
        var boton = document.getElementById('gym-theme');
        if (!boton) {
            return;
        }

        var claro = document.body.classList.contains('light-mode');
        boton.innerHTML = claro
            ? '<i class="fa-solid fa-moon" aria-hidden="true"></i>'
            : '<i class="fa-solid fa-sun" aria-hidden="true"></i>';
        boton.setAttribute('aria-label', claro ? 'Cambiar a tema oscuro' : 'Cambiar a tema claro');
    }

    function configurarTema() {
        var boton = document.getElementById('gym-theme');
        pintarIconoTema();

        if (!boton) {
            return;
        }

        boton.addEventListener('click', function () {
            var claro = document.body.classList.toggle('light-mode');

            try {
                localStorage.setItem(CLAVE_TEMA, claro ? 'light' : 'dark');
            } catch (e) { /* modo privado: no se guarda */ }

            var meta = document.querySelector('meta[name="theme-color"]');
            if (meta) {
                meta.setAttribute('content', claro ? '#F8FAFC' : '#0B132B');
            }

            pintarIconoTema();
        });
    }

    // -------------------------------------------------------------------------
    // 2. Menú móvil
    // -------------------------------------------------------------------------
    function configurarMenu() {
        var boton = document.getElementById('gym-burger');
        var menu = document.getElementById('gym-mobile-nav');

        if (!boton || !menu) {
            return;
        }

        function cerrar() {
            menu.classList.remove('is-open');
            boton.setAttribute('aria-expanded', 'false');
            boton.innerHTML = '<i class="fa-solid fa-bars" aria-hidden="true"></i>';
        }

        boton.addEventListener('click', function () {
            var abierto = menu.classList.toggle('is-open');
            boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            boton.innerHTML = abierto
                ? '<i class="fa-solid fa-xmark" aria-hidden="true"></i>'
                : '<i class="fa-solid fa-bars" aria-hidden="true"></i>';
        });

        menu.addEventListener('click', function (evento) {
            if (evento.target.closest('a')) {
                cerrar();
            }
        });

        document.addEventListener('keydown', function (evento) {
            if (evento.key === 'Escape') {
                cerrar();
            }
        });
    }

    // -------------------------------------------------------------------------
    // 3. Aparición suave de las secciones al hacer scroll
    // -------------------------------------------------------------------------
    function configurarApariciones() {
        var elementos = document.querySelectorAll('[data-reveal]');

        if (!elementos.length) {
            return;
        }

        if (!('IntersectionObserver' in window)) {
            elementos.forEach(function (el) {
                el.classList.add('is-visible');
            });
            return;
        }

        var observador = new IntersectionObserver(function (entradas) {
            entradas.forEach(function (entrada) {
                if (entrada.isIntersecting) {
                    entrada.target.classList.add('is-visible');
                    observador.unobserve(entrada.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

        elementos.forEach(function (el) {
            observador.observe(el);
        });
    }

    // -------------------------------------------------------------------------
    // 4. Copiar el SQL de instalación al portapapeles
    // -------------------------------------------------------------------------
    function configurarCopiarSql() {
        var boton = document.getElementById('gym-copiar-sql');

        if (!boton) {
            return;
        }

        boton.addEventListener('click', function () {
            fetch(boton.getAttribute('data-origen') || 'sql/gimnasio.sql')
                .then(function (respuesta) {
                    if (!respuesta.ok) {
                        throw new Error('No se pudo leer el archivo SQL');
                    }
                    return respuesta.text();
                })
                .then(function (texto) {
                    return navigator.clipboard.writeText(texto).then(function () {
                        var original = boton.innerHTML;
                        boton.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> ¡Copiado!';
                        boton.disabled = true;
                        setTimeout(function () {
                            boton.innerHTML = original;
                            boton.disabled = false;
                        }, 2400);
                    });
                })
                .catch(function () {
                    var original = boton.innerHTML;
                    boton.innerHTML = '<i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Selecciona y copia a mano';
                    setTimeout(function () {
                        boton.innerHTML = original;
                    }, 3200);
                });
        });
    }

    // -------------------------------------------------------------------------
    // 5. Confirmación para acciones destructivas (data-confirm)
    // -------------------------------------------------------------------------
    function configurarConfirmaciones() {
        document.querySelectorAll('form').forEach(function (form) {
            var boton = form.querySelector('[data-confirm]');

            if (!boton) {
                return;
            }

            form.addEventListener('submit', function (evento) {
                var mensaje = boton.getAttribute('data-confirm');

                if (mensaje && !window.confirm(mensaje)) {
                    evento.preventDefault();
                    evento.stopPropagation();
                }
            });
        });
    }

    // -------------------------------------------------------------------------
    // 6. Si el QR externo no carga, se muestra un ícono en su lugar
    // -------------------------------------------------------------------------
    function configurarQr() {
        document.querySelectorAll('.gym-machine__qr img, .gym-maquina-admin__qr img').forEach(function (imagen) {
            imagen.addEventListener('error', function () {
                var contenedor = imagen.parentElement;
                if (!contenedor) {
                    return;
                }
                contenedor.innerHTML = '<div class="gym-machine__qr-fallback"><i class="fa-solid fa-qrcode" aria-hidden="true"></i></div>';
            });
        });
    }

    function iniciar() {
        configurarTema();
        configurarMenu();
        configurarApariciones();
        configurarCopiarSql();
        configurarConfirmaciones();
        configurarQr();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
