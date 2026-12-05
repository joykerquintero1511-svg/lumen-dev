document.addEventListener('DOMContentLoaded', () => {
    /* ==========================================
       1. EFECTO DE INCLINACIÓN 3D (3D Tilt)
       ========================================== */
    const tiltElements = document.querySelectorAll('.servicio-card, .portafolio-item');

    tiltElements.forEach((el) => {
        el.addEventListener('mousemove', (e) => {
            const rect = el.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;

            const rotateX = ((y - centerY) / centerY) * -10;
            const rotateY = ((x - centerX) / centerX) * 10;

            el.style.transition = 'none';
            el.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`;
        });

        el.addEventListener('mouseleave', () => {
            el.style.transition = 'transform 0.5s ease';
            el.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
        });
    });

    /* ==========================================
       2. SCROLL REVEAL (Aparición progresiva)
       ========================================== */
    const revealElements = document.querySelectorAll('.reveal');

    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                observer.unobserve(entry.target);
            }
        });
    }, {
        root: null,
        threshold: 0.15,
        rootMargin: '0px 0px -50px 0px',
    });

    revealElements.forEach((el) => revealObserver.observe(el));

    /* ==========================================
       3. PARTÍCULAS NEÓN FLOTANTES (Canvas)
       ========================================== */
    const canvas = document.getElementById('neonCanvas');
    if (canvas) {
        const ctx = canvas.getContext('2d');

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        const particlesArray = [];
        const numberOfParticles = 40;

        class Particle {
            constructor() {
                this.x = Math.random() * canvas.width;
                this.y = Math.random() * canvas.height;
                this.size = Math.random() * 2 + 0.5;
                this.speedY = Math.random() * -0.5 - 0.2;
                this.opacity = Math.random() * 0.5 + 0.1;
            }

            update() {
                this.y += this.speedY;
                if (this.y < 0) {
                    this.y = canvas.height;
                    this.x = Math.random() * canvas.width;
                }
            }

            draw() {
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(14, 165, 233, ${this.opacity})`;
                ctx.shadowBlur = 10;
                ctx.shadowColor = '#0EA5E9';
                ctx.fill();
            }
        }

        function initParticles() {
            for (let i = 0; i < numberOfParticles; i++) {
                particlesArray.push(new Particle());
            }
        }

        function animateParticles() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            for (let i = 0; i < particlesArray.length; i++) {
                particlesArray[i].update();
                particlesArray[i].draw();
            }
            requestAnimationFrame(animateParticles);
        }

        initParticles();
        animateParticles();
    }

    /* ==========================================
       4. MODO OSCURO / CLARO
       ========================================== */
    const themeToggle = document.getElementById('theme-toggle');
    const body = document.body;
    const savedTheme = localStorage.getItem('theme');

    function actualizarLogosTema(esClaro) {
        const logos = document.querySelectorAll('.theme-logo');
        logos.forEach((logo) => {
            logo.src = esClaro
                ? 'imagenes/LogoLumenDevnegro.png'
                : 'imagenes/LogoLumenDevblanco.png';
        });
    }

    if (savedTheme === 'light') {
        body.classList.add('light-mode');
        if (themeToggle) themeToggle.innerText = '☽ ';
        actualizarLogosTema(true);
    } else {
        actualizarLogosTema(false);
    }

    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            body.classList.toggle('light-mode');
            const esClaro = body.classList.contains('light-mode');

            if (esClaro) {
                themeToggle.innerText = '☽ ';
                localStorage.setItem('theme', 'light');
            } else {
                themeToggle.innerText = '☼';
                localStorage.setItem('theme', 'dark');
            }

            actualizarLogosTema(esClaro);
        });
    }

    /* ==========================================
       MENÚ HAMBURGUESA MÓVIL
       ========================================== */
    const menuToggle = document.getElementById('menu-toggle');
    const navbar = document.querySelector('.navbar');

    if (menuToggle && navbar) {
        const cerrarMenuMovil = () => {
            menuToggle.classList.remove('is-open');
            navbar.classList.remove('is-open');
            menuToggle.setAttribute('aria-expanded', 'false');
        };

        menuToggle.addEventListener('click', () => {
            const estaAbierto = navbar.classList.toggle('is-open');
            menuToggle.classList.toggle('is-open', estaAbierto);
            menuToggle.setAttribute('aria-expanded', String(estaAbierto));
        });

        navbar.querySelectorAll('a').forEach((enlace) => {
            enlace.addEventListener('click', cerrarMenuMovil);
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                cerrarMenuMovil();
            }
        });
    }

    /* ==========================================
       5. COTIZADOR INTERACTIVO (Sincronizado con PHP)
       ========================================== */
    const checkboxesServicios = document.querySelectorAll('.servicio-cb');
    const totalTexto = document.getElementById('total-precio');

    function actualizarCotizador() {
        if (!totalTexto) return;

        let total = 0;
        let hayEvaluacion = false;

        checkboxesServicios.forEach((cb) => {
            if (cb.checked) {
                const precio = parseFloat(cb.dataset.precio || '0');
                const evaluar = cb.dataset.evaluar === 'true';
                total += Number.isNaN(precio) ? 0 : precio;
                if (evaluar) hayEvaluacion = true;
            }
        });

        totalTexto.innerText = hayEvaluacion
            ? `$${total} + Previa evaluación`
            : `$${total}`;
    }

    if (checkboxesServicios.length > 0) {
        checkboxesServicios.forEach((cb) => {
            cb.addEventListener('change', actualizarCotizador);
        });
        actualizarCotizador();
    }

    /* ==========================================
       6. FORMULARIO DE CONTACTO -> PHP
       ========================================== */
    const formContacto = document.getElementById('form-contacto');

    if (formContacto) {
        formContacto.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            const formData = new FormData(formContacto);

            checkboxesServicios.forEach((cb) => {
                if (cb.checked) {
                    formData.append('servicios[]', cb.value);
                }
            });

            const esModoClaro = document.body.classList.contains('light-mode');
            const colorFondo = esModoClaro ? '#FFFFFF' : '#16223F';
            const colorTexto = esModoClaro ? '#1E293B' : '#F8FAFC';

            try {
                const respuesta = await fetch(formContacto.action, {
                    method: formContacto.method || 'POST',
                    body: formData,
                });

                const data = await respuesta.json();

                if (respuesta.ok && data.ok) {
                    Swal.fire({
                        title: '¡Mensaje Enviado!',
                        text: data.mensaje,
                        icon: 'success',
                        confirmButtonText: '¡Genial!',
                        confirmButtonColor: '#0EA5E9',
                        background: colorFondo,
                        color: colorTexto,
                    }).then(() => {
                        formContacto.reset();
                        checkboxesServicios.forEach((cb) => {
                            cb.checked = false;
                        });
                        actualizarCotizador();
                    });
                } else {
                    Swal.fire({
                        title: '¡Ups!',
                        text: data.mensaje || 'Hubo un problema al enviar el mensaje. Intenta de nuevo.',
                        icon: 'error',
                        confirmButtonColor: '#0EA5E9',
                        background: colorFondo,
                        color: colorTexto,
                    });
                }
            } catch (error) {
                console.error('Error de conexión con PHP:', error);
                Swal.fire({
                    title: 'Error de conexión',
                    text: 'No se pudo comunicar con el servidor PHP.',
                    icon: 'error',
                    confirmButtonColor: '#0EA5E9',
                    background: colorFondo,
                    color: colorTexto,
                });
            }
        });
    }

    /* ==========================================
       7. MÉTRICAS DE VISTAS Y CLICS (data-track)
       ========================================== */
    const endpointMetrica = 'registrar_metrica.php';
    const rutaActualMetrica = window.location.pathname + window.location.search;

    function enviarMetrica(payload) {
        const body = JSON.stringify({
            ...payload,
            ruta: payload.ruta || rutaActualMetrica,
        });

        if (navigator.sendBeacon && payload.usarBeacon) {
            const blob = new Blob([body], { type: 'application/json' });
            navigator.sendBeacon(endpointMetrica, blob);
            return;
        }

        fetch(endpointMetrica, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body,
            keepalive: true,
        }).catch(() => {});
    }

    const etiquetaPagina = document.body.dataset.pageTrack || document.title || rutaActualMetrica;
    enviarMetrica({
        tipo: 'vista_pagina',
        etiqueta: etiquetaPagina,
    });

    document.addEventListener('click', (e) => {
        const objetivo = e.target.closest('[data-track]');
        if (!objetivo) return;

        const etiqueta = (objetivo.dataset.track || '').trim();
        if (!etiqueta) return;

        const esEnlace = objetivo.tagName === 'A' && objetivo.href;
        enviarMetrica({
            tipo: 'clic',
            etiqueta,
            usarBeacon: Boolean(esEnlace),
        });
    });

    window.registrarBusquedaMetrica = (termino, resultados = 0) => {
        enviarMetrica({
            accion: 'busqueda',
            termino,
            resultados,
        });
    };

    /* ==========================================
       8. FLUJO ESCALONADO: LOGIN -> REGISTRO -> VERIFICAR
       ========================================== */
    const stepLogin = document.getElementById('step-login');
    const stepRegistro = document.getElementById('step-registro');
    const stepVerificar = document.getElementById('step-verificar');
    const authSubtitle = document.getElementById('auth-subtitle');
    const verifEmailInput = document.getElementById('verif-email');
    const loginEmailInput = document.getElementById('login-email');

    function mostrarPasoAuth(paso, correoPrefill = '') {
        [stepLogin, stepRegistro, stepVerificar].forEach((el) => {
            if (el) el.classList.remove('is-active');
        });

        if (paso === 'registro' && stepRegistro) {
            stepRegistro.classList.add('is-active');
            if (authSubtitle) authSubtitle.textContent = 'Crea tu cuenta para comenzar en LumenDev.';
        } else if (paso === 'verificar' && stepVerificar) {
            stepVerificar.classList.add('is-active');
            if (correoPrefill && verifEmailInput) verifEmailInput.value = correoPrefill;
            if (authSubtitle) authSubtitle.textContent = 'Confirma tu correo electrónico para activar tu cuenta.';
        } else if (stepLogin) {
            stepLogin.classList.add('is-active');
            if (correoPrefill && loginEmailInput) loginEmailInput.value = correoPrefill;
            if (authSubtitle) authSubtitle.textContent = 'Ingresa con tu cuenta para acceder a las funciones de LumenDev.';
        }
    }

    const btnIrRegistro = document.getElementById('ir-a-registro');
    const btnIrLoginDesdeReg = document.getElementById('ir-a-login-desde-reg');
    const btnIrLoginDesdeVerif = document.getElementById('ir-a-login-desde-verif');

    if (btnIrRegistro) btnIrRegistro.addEventListener('click', () => mostrarPasoAuth('registro'));
    if (btnIrLoginDesdeReg) btnIrLoginDesdeReg.addEventListener('click', () => mostrarPasoAuth('login'));
    if (btnIrLoginDesdeVerif) btnIrLoginDesdeVerif.addEventListener('click', () => mostrarPasoAuth('login'));

    const formVerificar = document.getElementById('form-verificar');
    const verifAccionInput = document.getElementById('verif-accion');
    const btnReenviar = document.getElementById('btn-reenviar-codigo');

    if (formVerificar) {
        if (btnReenviar && verifAccionInput) {
            btnReenviar.addEventListener('click', () => {
                verifAccionInput.value = 'reenviar';
                formVerificar.requestSubmit();
            });
        }

        formVerificar.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            const esModoClaro = document.body.classList.contains('light-mode');
            const colorFondo = esModoClaro ? '#FFFFFF' : '#16223F';
            const colorTexto = esModoClaro ? '#1E293B' : '#F8FAFC';
            const formData = new FormData(formVerificar);
            const correoVerif = (formData.get('email') || '').toString();
            const esVerificacionFinal = (verifAccionInput ? verifAccionInput.value : 'verificar') === 'verificar';

            try {
                const respuesta = await fetch(formVerificar.action, {
                    method: formVerificar.method || 'POST',
                    body: formData,
                });
                const data = await respuesta.json();

                if (respuesta.ok && data.ok) {
                    Swal.fire({
                        title: '¡Listo!',
                        text: data.mensaje,
                        icon: 'success',
                        confirmButtonText: esVerificacionFinal ? 'Iniciar sesión' : 'Aceptar',
                        confirmButtonColor: '#0EA5E9',
                        background: colorFondo,
                        color: colorTexto,
                    }).then(() => {
                        if (esVerificacionFinal) {
                            mostrarPasoAuth('login', correoVerif);
                        }
                    });
                } else {
                    Swal.fire({
                        title: '¡Atención!',
                        text: data.mensaje || 'No se pudo verificar el código.',
                        icon: 'error',
                        confirmButtonColor: '#0EA5E9',
                        background: colorFondo,
                        color: colorTexto,
                    });
                }
            } catch (error) {
                console.error('Error al verificar correo:', error);
                Swal.fire({
                    title: 'Error de conexión',
                    text: 'No se pudo comunicar con el servidor.',
                    icon: 'error',
                    confirmButtonColor: '#0EA5E9',
                    background: colorFondo,
                    color: colorTexto,
                });
            } finally {
                if (verifAccionInput) verifAccionInput.value = 'verificar';
            }
        });
    }

    function configurarAuthForm(formId, esLogin) {
        const form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            const esModoClaro = document.body.classList.contains('light-mode');
            const colorFondo = esModoClaro ? '#FFFFFF' : '#16223F';
            const colorTexto = esModoClaro ? '#1E293B' : '#F8FAFC';
            const formData = new FormData(form);
            const correoEnviado = (formData.get('email') || '').toString();

            try {
                const respuesta = await fetch(form.action, {
                    method: form.method || 'POST',
                    body: formData,
                });

                const data = await respuesta.json();

                if (respuesta.ok && data.ok) {
                    if (!esLogin && data.requiere_verif) {
                        Swal.fire({
                            title: '¡Cuenta Creada!',
                            text: data.mensaje,
                            icon: 'success',
                            confirmButtonText: 'Verificar correo',
                            confirmButtonColor: '#0EA5E9',
                            background: colorFondo,
                            color: colorTexto,
                        }).then(() => {
                            mostrarPasoAuth('verificar', data.email || correoEnviado);
                        });
                    } else {
                        Swal.fire({
                            title: esLogin ? '¡Bienvenido!' : '¡Listo!',
                            text: data.mensaje,
                            icon: 'success',
                            confirmButtonText: 'Continuar',
                            confirmButtonColor: '#0EA5E9',
                            background: colorFondo,
                            color: colorTexto,
                        }).then(() => {
                            window.location.reload();
                        });
                    }
                } else {
                    Swal.fire({
                        title: '¡Atención!',
                        text: data.mensaje || 'No se pudo completar la operación.',
                        icon: 'warning',
                        confirmButtonColor: '#0EA5E9',
                        background: colorFondo,
                        color: colorTexto,
                    }).then(() => {
                        if (data.requiere_verif) {
                            mostrarPasoAuth('verificar', data.email || correoEnviado);
                        }
                    });
                }
            } catch (error) {
                console.error('Error de autenticación:', error);
                Swal.fire({
                    title: 'Error de conexión',
                    text: 'No se pudo comunicar con el servidor.',
                    icon: 'error',
                    confirmButtonColor: '#0EA5E9',
                    background: colorFondo,
                    color: colorTexto,
                });
            }
        });
    }

    configurarAuthForm('form-login', true);
    configurarAuthForm('form-registro', false);
});