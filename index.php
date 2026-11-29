<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LumenDev | Portafolio y Desarrollo Web</title>

    <!-- Estilos y fuentes -->
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" href="imagenes/LogoLumenDev.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Open Graph -->
    <meta property="og:title" content="LumenDev | Portafolio Profesional">
    <meta property="og:description" content="Explora mis proyectos de desarrollo web, identidad visual y diseño UI/UX.">
    <meta property="og:image" content="https://joykerquintero1511-svg.github.io/lumen-dev/imagenes/preview.png">
    <meta property="og:url" content="https://joykerquintero1511-svg.github.io/lumen-dev/">
    <meta property="og:type" content="website">

    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="LumenDev | Portafolio Profesional">
    <meta name="twitter:description" content="Explora mis proyectos de desarrollo web, identidad visual y diseño UI/UX.">
    <meta name="twitter:image" content="https://joykerquintero1511-svg.github.io/lumen-dev/imagenes/preview.png">
</head>
<body>
    <canvas id="neonCanvas"></canvas>

    <!-- MENÚ DE NAVEGACIÓN -->
    <header class="header">
        <div class="logo-container">
            <img src="imagenes/LogoLumenDevblanco.png" alt="Logo LumenDev" class="logo">
            <span class="brand-text">LUMEN <strong>DEV</strong></span>
        </div>
<nav class="navbar">
            <a href="#inicio">Inicio</a>
            <a href="#portafolio">Portafolio</a>
            <a href="#servicios">Servicios</a>
            <a href="qr-generator.php">Generador QR</a> 
            <a href="#sobre-mi">Nosotros</a>
            <a href="#contacto">Contacto</a>
            <button id="theme-toggle" class="theme-btn" type="button" aria-label="Cambiar tema">☀️</button>
        </nav>

        <nav class="navbar">
            <a href="#inicio">Inicio</a>
            <a href="#portafolio">Portafolio</a>
            <a href="#servicios">Servicios</a>
            <a href="#sobre-mi">Nosotros</a>
            <a href="#contacto">Contacto</a>
            <button id="theme-toggle" class="theme-btn" type="button" aria-label="Cambiar tema">☀️</button>
        </nav>

        <div class="header-spacer"></div>
    </header>

    <!-- SECCIÓN HERO (INICIO) -->
    <section id="inicio" class="hero">
        <div class="hero-content">
            <h1>Soluciones Digitales que <span class="highlight">Iluminan</span> tu Marca</h1>
            <p>Somos LumenDev, transformamos ideas en identidades visuales y desarrollamos sistemas web de alto rendimiento.</p>
            <div class="hero-buttons">
                <a href="#portafolio" class="btn btn-primary">Ver Portafolio</a>
                <a href="#cotizador" class="btn btn-secondary">Cotizar proyecto</a>
            </div>
        </div>
    </section>

    <!-- SECCIÓN PORTAFOLIO -->
    <section id="portafolio" class="portafolio">
        <h2 class="section-title">Por<span>tafolio</span></h2>

        <div class="portafolio-grid">
            <a href="../sistemrestaurante/admin-restaurante.html" target="_blank" rel="noopener noreferrer" class="portafolio-item reveal">
                <img src="imagenes/identidad.gif" alt="Demo de Restaurante">
                <div class="overlay">
                    <h3>Demo de Restaurante</h3>
                    <p>Sistema y interfaz de gestión</p>
                </div>
            </a>

            <div class="portafolio-item reveal">
                <img src="imagenes/identidad.gif" alt="Identidad Visual">
                <div class="overlay">
                    <h3>Identidad Visual</h3>
                    <p>Páginas a Medida</p>
                </div>
            </div>

            <div class="portafolio-item reveal">
                <img src="imagenes/logos.gif" alt="Transformación de logos">
                <div class="overlay">
                    <h3>Transformación de logos</h3>
                    <p>Rediseño de logotipos para empresas</p>
                </div>
            </div>

            <div class="portafolio-item reveal">
                <img src="imagenes/landing.gif" alt="Landing Page">
                <div class="overlay">
                    <h3>Landing Page</h3>
                    <p>Diseño Web Responsivo</p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN SERVICIOS -->
    <section id="servicios" class="servicios">
        <h2 class="section-title">Serv<span>icios</span></h2>
        <div class="servicios-grid">
            <div class="servicio-card reveal">
                <h3>🎨 Diseño Gráfico Integral</h3>
                <p>Creación de flyers, identidad visual, branding y material para redes sociales con Adobe Illustrator y herramientas modernas.</p>
            </div>
            <div class="servicio-card reveal">
                <h3>💻 Desarrollo Web Front-End</h3>
                <p>Páginas web responsivas, landing pages y portafolios optimizados utilizando HTML5, CSS y JavaScript moderno.</p>
            </div>
            <div class="servicio-card reveal">
                <h3>⚙️ Sistemas Web y Lógica</h3>
                <p>Desarrollo de herramientas digitales, automatizaciones y software a medida utilizando lenguajes como PHP y JS.</p>
            </div>
        </div>

        <!-- SECCIÓN DE COTIZADOR INTERACTIVO (RENDERIZADO DESDE PHP) -->
        <div id="cotizador" class="cotizador-container reveal">
            <h3>🧮 Cotiza tu proyecto con LumenDev</h3>
            <p>Selecciona los servicios que necesitas para ver un estimado:</p>

            <div class="opciones-servicios">
                <?php foreach ($serviciosCotizador as $servicio): ?>
                    <?php
                        $idHtml    = htmlspecialchars($servicio['id'], ENT_QUOTES, 'UTF-8');
                        $nombreHtml = htmlspecialchars($servicio['nombre'], ENT_QUOTES, 'UTF-8');
                        $precio    = (float) $servicio['precio'];
                        $evaluar   = !empty($servicio['evaluar']);

                        if ($evaluar) {
                            $etiqueta = $nombreHtml . ' (Previa evaluación)';
                        } else {
                            $etiqueta = $nombreHtml . ' ($' . $precio . ')';
                        }
                    ?>
                    <label>
                        <input
                            type="checkbox"
                            class="servicio-cb"
                            name="servicios[]"
                            value="<?= $idHtml ?>"
                            data-precio="<?= $precio ?>"
                            data-evaluar="<?= $evaluar ? 'true' : 'false' ?>"
                        >
                        <?= $etiqueta ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="total-presupuesto">
                Total estimado: <span id="total-precio">$0</span>
            </div>
        </div>
    </section>

    <!-- SECCIÓN NUESTRO PROCESO -->
    <section id="proceso" class="proceso">
        <h2 class="section-title">Nuestro <span>Proceso</span></h2>
        <p class="section-subtitle" style="text-align: center; margin-bottom: 60px;">De la idea a la realidad digital en 4 pasos estratégicos.</p>

        <div class="timeline">
            <div class="circuit-line"></div>

            <div class="timeline-item left reveal">
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <div class="icon-container">🔍</div>
                    <div class="text-container">
                        <h3>1. Descubrimiento y Estrategia</h3>
                        <p>Analizamos tus necesidades, evaluamos a tu competencia y definimos la arquitectura ideal para tu proyecto web.</p>
                    </div>
                </div>
            </div>

            <div class="timeline-item right reveal">
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <div class="icon-container">🎨</div>
                    <div class="text-container">
                        <h3>2. Diseño UI/UX</h3>
                        <p>Creamos interfaces modernas y prototipos visuales para que apruebes el look antes de programar.</p>
                    </div>
                </div>
            </div>

            <div class="timeline-item left reveal">
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <div class="icon-container">💻</div>
                    <div class="text-container">
                        <h3>3. Desarrollo Web y Lógica</h3>
                        <p>Escribimos código limpio y optimizado. Integramos bases de datos y aseguramos el funcionamiento en cualquier dispositivo.</p>
                    </div>
                </div>
            </div>

            <div class="timeline-item right reveal">
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <div class="icon-container">🚀</div>
                    <div class="text-container">
                        <h3>4. Lanzamiento y Soporte</h3>
                        <p>Subimos tu proyecto al servidor, realizamos pruebas de velocidad y te entregamos las llaves de tu nuevo sistema digital.</p>
                    </div>
                </div>
            </div>

            <div class="timeline-end reveal">
                <img src="imagenes/LogoLumenDev.png" alt="Logo LumenDev" class="proceso-logo">
            </div>
        </div>
    </section>

    <!-- SECCIÓN NOSOTROS -->
    <section id="sobre-mi" class="sobre-mi">
        <h2 class="section-title">Nos<span>otros</span></h2>
        <div class="sobre-mi-contenido">
            <div class="perfil-texto">
                <p>Detrás de <strong>LumenDev</strong> hay un equipo sólido conformado por apasionados estudiantes de informática. <strong>Juntos, combinamos la lógica estructurada de la programación</strong> con la creatividad del diseño gráfico para construir soluciones digitales de alto nivel.</p>

                <p>Nuestra experiencia en el mundo real abarca desde el diseño de <strong>identidad visual corporativa</strong> para diversas empresas, hasta el desarrollo de <strong>landing pages atractivas y páginas web a medida</strong>. Además, nos especializamos en la lógica backend, habiendo desarrollado con éxito <strong>sistemas web de gestión complejos y plataformas dedicadas para escuelas</strong>.</p>

                <p>Abordamos cada proyecto con una visión integral de 360 grados, dominando todo el ecosistema de herramientas de diseño, maquetación y lenguajes de programación que verás a continuación para garantizar que tu marca destaque tanto en estética como en rendimiento técnico.</p>
            </div>

            <div class="skills-grid">
                <div class="skill-card">
                    <img src="imagenes/logos/html.png" alt="HTML5 Logo">
                    <span>HTML5</span>
                </div>
                <div class="skill-card">
                    <img src="imagenes/logos/css.png" alt="CSS3 Logo">
                    <span>CSS</span>
                </div>
                <div class="skill-card">
                    <img src="imagenes/logos/js.png" alt="JavaScript Logo">
                    <span>JavaScript</span>
                </div>
                <div class="skill-card">
                    <img src="imagenes/logos/php.png" alt="PHP Logo">
                    <span>PHP</span>
                </div>
                <div class="skill-card">
                    <img src="imagenes/logos/illustrator.png" alt="Adobe Illustrator Logo">
                    <span>Illustrator</span>
                </div>
                <div class="skill-card">
                    <img src="imagenes/logos/vscode.png" alt="VS Code Logo">
                    <span>VS Code</span>
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN CONTACTO -->
    <section id="contacto" class="contacto">
        <h2 class="section-title">Trabajemos <span>Juntos</span></h2>
        <p class="contacto-sub">¿Tienes una idea o proyecto en mente? Envíame un mensaje y lo hacemos realidad.</p>

        <div class="contacto-container">
            <form id="form-contacto" class="contacto-form" action="procesar_contacto.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="name" placeholder="Tu nombre o empresa" required>
                </div>

                <div class="form-group">
                    <label for="email">Correo Electrónico</label>
                    <input type="email" id="email" name="email" placeholder="tu@email.com" required>
                </div>

                <div class="form-group">
                    <label for="mensaje">Mensaje</label>
                    <textarea id="mensaje" name="message" rows="5" placeholder="Escribe los detalles de tu proyecto..." required></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Enviar Mensaje</button>
            </form>

            <div class="contacto-info">
                <h3>Canales de Comunicación</h3>

                <a href="<?= htmlspecialchars($canalesContacto['whatsapp_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="info-card">
                    <i class="fa-brands fa-whatsapp info-icon whatsapp-icon"></i>
                    <div>
                        <h4>WhatsApp / Chat Directo</h4>
                        <p>Respuesta rápida y personal</p>
                    </div>
                </a>

                <a href="<?= htmlspecialchars($canalesContacto['instagram_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="info-card">
                    <i class="fa-brands fa-instagram info-icon instagram-icon"></i>
                    <div>
                        <h4>Instagram</h4>
                        <p>@lumendev_ve</p>
                    </div>
                </a>

                <a href="<?= htmlspecialchars($canalesContacto['tiktok_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="info-card">
                    <i class="fa-brands fa-tiktok info-icon tiktok-icon"></i>
                    <div>
                        <h4>TikTok</h4>
                        <p>@lumendev_ve</p>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="footer-content">
            <p>&copy; 2026 <strong>LUMEN<span>DEV</span></strong>. Todos los derechos reservados.</p>
            <p class="footer-sub">Diseño y Desarrollo Web por Joyker Quintero.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="app.js"></script>
</body>
</html>