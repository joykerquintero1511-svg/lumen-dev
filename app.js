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

    if (savedTheme === 'light') {
        body.classList.add('light-mode');
        if (themeToggle) themeToggle.innerText = '🌙';
    }

    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            body.classList.toggle('light-mode');
            if (body.classList.contains('light-mode')) {
                themeToggle.innerText = '🌙';
                localStorage.setItem('theme', 'light');
            } else {
                themeToggle.innerText = '☀️';
                localStorage.setItem('theme', 'dark');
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
       7. LOGIN Y REGISTRO DE CUENTA -> PHP
       ========================================== */
    function configurarAuthForm(formId, esLogin) {
        const form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            const esModoClaro = document.body.classList.contains('light-mode');
            const colorFondo = esModoClaro ? '#FFFFFF' : '#16223F';
            const colorTexto = esModoClaro ? '#1E293B' : '#F8FAFC';

            try {
                const respuesta = await fetch(form.action, {
                    method: form.method || 'POST',
                    body: new FormData(form),
                });

                const data = await respuesta.json();

                if (respuesta.ok && data.ok) {
                    Swal.fire({
                        title: esLogin ? '¡Bienvenido!' : '¡Cuenta Creada!',
                        text: data.mensaje,
                        icon: 'success',
                        confirmButtonText: 'Continuar',
                        confirmButtonColor: '#0EA5E9',
                        background: colorFondo,
                        color: colorTexto,
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        title: '¡Atención!',
                        text: data.mensaje || 'No se pudo completar la operación.',
                        icon: 'error',
                        confirmButtonColor: '#0EA5E9',
                        background: colorFondo,
                        color: colorTexto,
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