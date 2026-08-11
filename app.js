document.addEventListener('DOMContentLoaded', () => {
    
    /* ==========================================
       1. EFECTO DE INCLINACIÓN 3D (3D Tilt)
       ========================================== */
    const tiltElements = document.querySelectorAll('.servicio-card, .portafolio-item');

    tiltElements.forEach(el => {
        el.addEventListener('mousemove', (e) => {
            const rect = el.getBoundingClientRect();
            // Calcula la posición del cursor respecto al centro de la tarjeta
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            
            // Intensidad de la inclinación (10 grados máximo)
            const rotateX = ((y - centerY) / centerY) * -10;
            const rotateY = ((x - centerX) / centerX) * 10;

            el.style.transition = 'none'; // Quita la transición durante el movimiento
            el.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`;
        });

        el.addEventListener('mouseleave', () => {
            // Devuelve la tarjeta a su posición original suavemente
            el.style.transition = 'transform 0.5s ease';
            el.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
        });
    });

    /* ==========================================
       2. SCROLL REVEAL (Aparición progresiva)
       ========================================== */
    const revealElements = document.querySelectorAll('.reveal');

    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                observer.unobserve(entry.target); // Deja de observar una vez que aparece
            }
        });
    }, {
        root: null,
        threshold: 0.15, // Se activa cuando el 15% del elemento es visible
        rootMargin: "0px 0px -50px 0px"
    });

    revealElements.forEach(el => revealObserver.observe(el));

    /* ==========================================
       3. PARTÍCULAS NEÓN FLOTANTES (Canvas)
       ========================================== */
    const canvas = document.getElementById('neonCanvas');
    const ctx = canvas.getContext('2d');
    
    // Ajustar tamaño del canvas
    function resizeCanvas() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    window.addEventListener('resize', resizeCanvas);
    resizeCanvas();

    const particlesArray = [];
    const numberOfParticles = 40; // Cantidad de destellos de luz

    class Particle {
        constructor() {
            this.x = Math.random() * canvas.width;
            this.y = Math.random() * canvas.height;
            this.size = Math.random() * 2 + 0.5; // Tamaño del destello
            this.speedY = Math.random() * -0.5 - 0.2; // Velocidad de subida
            this.opacity = Math.random() * 0.5 + 0.1;
        }
        
        update() {
            this.y += this.speedY;
            // Si la partícula sube más allá de la pantalla, reaparece abajo
            if (this.y < 0) {
                this.y = canvas.height;
                this.x = Math.random() * canvas.width;
            }
        }
        
        draw() {
            ctx.beginPath();
            ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
            // Color verde neón basado en tu variable --accent-color (#10B981)
            ctx.fillStyle = `rgba(16, 185, 129, ${this.opacity})`;
            ctx.shadowBlur = 10;
            ctx.shadowColor = '#10B981';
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
});

// --- ANIMACIONES DE SCROLL (Intersection Observer) ---

// 1. Seleccionamos todos los elementos que tengan la clase 'reveal'
const reveals = document.querySelectorAll('.reveal');

// 2. Creamos el observador
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        // Si el elemento entra en la pantalla...
        if (entry.isIntersecting) {
            // Le agregamos la clase 'active' para que aparezca
            entry.target.classList.add('active');
            
            // (Opcional) Dejamos de observarlo para que la animación solo ocurra una vez
            observer.unobserve(entry.target);
        }
    });
}, {
    threshold: 0.15 // Se activa cuando el 15% del elemento ya es visible
});

// 3. Le decimos al observador que vigile cada elemento de la lista
reveals.forEach(reveal => {
    observer.observe(reveal);
});

// --- MODO OSCURO / CLARO ---

const themeToggle = document.getElementById('theme-toggle');
const body = document.body;

// 1. Revisar si el usuario ya tenía una preferencia guardada en su navegador (localStorage)
const currentTheme = localStorage.getItem('theme');

// Si la preferencia era el modo claro, se lo aplicamos de inmediato al cargar la página
if (currentTheme === 'light') {
    body.classList.add('light-mode');
    themeToggle.innerText = '🌙'; // Cambiamos el icono a la luna
}

// 2. Escuchar cuando el usuario hace clic en el botón
themeToggle.addEventListener('click', () => {
    // Alternamos la clase 'light-mode' en el body
    body.classList.toggle('light-mode');
    
    // 3. Revisamos qué modo quedó activo para cambiar el icono y guardar en localStorage
    if (body.classList.contains('light-mode')) {
        themeToggle.innerText = ' Oscuro 🌙'; // Modo claro activo, mostramos la luna
        localStorage.setItem('theme', 'light'); // Guardamos la preferencia
    } else {
        themeToggle.innerText = 'Claro ☀️'; // Modo oscuro activo, mostramos el sol
        localStorage.setItem('theme', 'dark'); // Guardamos la preferencia
    }
});

// --- ALERTAS DEL FORMULARIO DE CONTACTO (VERSIÓN FORMSPREE) ---

const formContacto = document.querySelector('form');

if (formContacto) {
    formContacto.addEventListener('submit', async function(evento) {
        // 1. Detenemos el viaje forzado a la página de Formspree
        evento.preventDefault(); 

        // 2. Empaquetamos los datos que el usuario escribió
        const datos = new FormData(formContacto);

        try {
            // 3. Enviamos los datos a Formspree silenciosamente en segundo plano
            const respuesta = await fetch(formContacto.action, {
                method: formContacto.method,
                body: datos,
                headers: {
                    'Accept': 'application/json'
                }
            });

            // 4. Si Formspree nos confirma que recibió el correo con éxito...
            if (respuesta.ok) {
                // Preparamos los colores según el modo activo
                const esModoClaro = document.body.classList.contains('light-mode');
                const colorFondo = esModoClaro ? '#ffffff' : '#161b22';
                const colorTexto = esModoClaro ? '#111827' : '#ffffff';

                // Lanzamos la alerta moderna de LumenDev
                Swal.fire({
                    title: '¡Mensaje Enviado!',
                    text: 'Gracias por enviar tu idea. Me pondré en contacto contigo muy pronto.',
                    icon: 'success',
                    confirmButtonText: '¡Genial!',
                    confirmButtonColor: '#00ffcc', 
                    background: colorFondo,
                    color: colorTexto
                }).then(() => {
                    formContacto.reset(); // Limpiamos las casillas al cerrar la alerta
                });
            } else {
                // Si Formspree reporta algún problema (ej. campo faltante)
                Swal.fire({
                    title: '¡Ups!',
                    text: 'Hubo un problema al enviar el mensaje. Intenta de nuevo.',
                    icon: 'error',
                    confirmButtonColor: '#00ffcc'
                });
            }
        } catch (error) {
            console.error("Error de conexión:", error);
        }
    });
}

// --- CALCULADORA DE PRESUPUESTOS ---

// Seleccionamos todos los checkboxes de los servicios y el texto donde va el total
const checkboxesServicios = document.querySelectorAll('.servicio-cb');
const totalTexto = document.getElementById('total-precio');

if (checkboxesServicios.length > 0) {
    // Le agregamos un "escuchador" a cada casilla
    checkboxesServicios.forEach(checkbox => {
        checkbox.addEventListener('change', () => {
            let total = 0;
            
            // Cada vez que haya un cambio, revisamos cuáles están marcados y los sumamos
            checkboxesServicios.forEach(cb => {
                if (cb.checked) {
                    // Convertimos el valor (String) a Número (Float) para poder sumar matemáticamente
                    total += parseFloat(cb.value);
                }
            });
            
            // Mostramos el resultado en la pantalla
            totalTexto.innerText = total;
        });
    });
}