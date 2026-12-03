<?php
require_once __DIR__ . '/config.php';

$usuarioActual = function_exists('usuarioActual') ? usuarioActual() : null;
$esAdminActual = function_exists('esAdmin') ? esAdmin() : false;
$tieneProActual = function_exists('tieneAccesoPro') ? tieneAccesoPro() : false;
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
    <meta name="description" content="Desarrollo web, diseño gráfico, identidad visual y sistemas a medida en LumenDev.">
    <link rel="canonical" href="https://lumendev.one/">

    <style>
        .nav-login-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 8px;
            background: rgba(14, 165, 233, 0.16);
            border: 1px solid var(--accent-cyan, #0EA5E9);
            color: #F8FAFC !important;
            font-size: 0.88rem !important;
            font-weight: 600;
            transition: all 0.25s ease;
        }

        .nav-login-btn:hover {
            background: var(--accent-cyan, #0EA5E9);
            color: #0B132B !important;
            transform: translateY(-1px);
        }

        .nav-user-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(14, 165, 233, 0.14);
            border: 1px solid rgba(14, 165, 233, 0.45);
            color: #E0F2FE;
            font-size: 0.82rem;
            font-weight: 600;
        }
    </style>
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
            <a href="#inicio" data-track="nav_inicio">Inicio</a>
            <a href="#portafolio" data-track="nav_portafolio">Portafolio</a>
            <a href="#servicios" data-track="nav_servicios">Servicios</a>
            <a href="#sobre-mi" data-track="nav_nosotros">Nosotros</a>
            <a href="#contacto" data-track="nav_contacto">Contacto</a>
            <?php if ($esAdminActual): ?>
                <a href="panel_admin.php" data-track="nav_panel_admin">Panel Admin</a>
                <a href="admin_estadistica.php" data-track="nav_estadisticas_admin">Estadísticas</a>
            <?php endif; ?>
            <?php if ($usuarioActual !== null): ?>
                <span class="nav-user-badge">
                    <i class="fa-solid fa-user-check"></i>
                    <?= htmlspecialchars($usuarioActual['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($tieneProActual): ?>· PRO<?php endif; ?>
                </span>
                <a href="logout.php" class="nav-login-btn" data-track="nav_logout">
                    <i class="fa-solid fa-right-from-bracket"></i> Salir
                </a>
            <?php else: ?>
                <a href="acceso.php" id="btn-nav-login" class="nav-login-btn" data-track="nav_iniciar_sesion">
                    <i class="fa-solid fa-right-to-bracket"></i> Iniciar sesión
                </a>
            <?php endif; ?>
            <button id="theme-toggle" class="theme-btn" type="button" aria-label="Cambiar tema" data-track="btn_cambiar_tema">☀️</button>
        </nav>

        <div class="header-spacer"></div>
    </header>

    <!-- SECCIÓN HERO (INICIO) -->
    <section id="inicio" class="hero">
        <div class="hero-content">
            <h1>Soluciones Digitales que <span class="highlight">Iluminan</span> tu Marca</h1>
            <p>Somos LumenDev, transformamos ideas en identidades visuales y desarrollamos sistemas web de alto rendimiento.</p>
            <div class="hero-buttons">
                <a href="#portafolio" class="btn btn-primary" data-track="hero_ver_portafolio">Ver Portafolio</a>
                <a href="#cotizador" class="btn btn-secondary" data-track="hero_cotizar_proyecto">Cotizar proyecto</a>
                <?php if ($usuarioActual === null): ?>
                    <a href="acceso.php" id="btn-hero-login" class="btn btn-secondary" data-track="hero_iniciar_sesion">
                        <i class="fa-solid fa-right-to-bracket"></i> Iniciar sesión
                    </a>
                <?php elseif ($esAdminActual): ?>
                    <a href="panel_admin.php" class="btn btn-secondary" data-track="hero_panel_admin">
                        <i class="fa-solid fa-shield-halved"></i> Panel Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- SECCIÓN PORTAFOLIO -->
    <section id="portafolio" class="portafolio">
        <h2 class="section-title">Por<span>tafolio</span></h2>

        <div class="portafolio-grid">
            <a href="../sistemrestaurante/admin-restaurante.html" target="_blank" rel="noopener noreferrer" class="portafolio-item reveal" data-track="portafolio_demo_restaurante">
                <img src="imagenes/identidad.gif" alt="Demo de Restaurante">
                <div class="overlay">
                    <h3>Demo de Restaurante</h3>
                    <p>Sistema y interfaz de gestión</p>
                </div>
            </a>

            <div class="portafolio-item reveal" data-track="portafolio_identidad_visual">
                <img src="imagenes/identidad.gif" alt="Identidad Visual">
                <div class="overlay">
                    <h3>Identidad Visual</h3>
                    <p>Páginas a Medida</p>
                </div>
            </div>

            <div class="portafolio-item reveal" data-track="portafolio_transformacion_logos">
                <img src="imagenes/logos.gif" alt="Transformación de logos">
                <div class="overlay">
                    <h3>Transformación de logos</h3>
                    <p>Rediseño de logotipos para empresas</p>
                </div>
            </div>

            <div class="portafolio-item reveal" data-track="portafolio_landing_page">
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
            <div class="servicio-card reveal" data-track="servicio_diseno_grafico">
                <h3>🎨 Diseño Gráfico Integral</h3>
                <p>Creación de flyers, identidad visual, branding y material para redes sociales con Adobe Illustrator y herramientas modernas.</p>
            </div>
            <div class="servicio-card reveal" data-track="servicio_desarrollo_frontend">
                <h3>💻 Desarrollo Web Front-End</h3>
                <p>Páginas web responsivas, landing pages y portafolios optimizados utilizando HTML5, CSS y JavaScript moderno.</p>
            </div>
            <div class="servicio-card reveal" data-track="servicio_sistemas_web">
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
                        $idHtml     = htmlspecialchars($servicio['id'], ENT_QUOTES, 'UTF-8');
                        $nombreHtml = htmlspecialchars($servicio['nombre'], ENT_QUOTES, 'UTF-8');
                        $precio     = (float) $servicio['precio'];
                        $evaluar    = !empty($servicio['evaluar']);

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
                            data-track="cotizador_item_<?= $idHtml ?>"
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
                <div class="skill-card" data-track="skill_html5">
                    <img src="imagenes/logos/html.png" alt="HTML5 Logo">
                    <span>HTML5</span>
                </div>
                <div class="skill-card" data-track="skill_css">
                    <img src="imagenes/logos/css.png" alt="CSS3 Logo">
                    <span>CSS</span>
                </div>
                <div class="skill-card" data-track="skill_javascript">
                    <img src="imagenes/logos/js.png" alt="JavaScript Logo">
                    <span>JavaScript</span>
                </div>
                <div class="skill-card" data-track="skill_php">
                    <img src="imagenes/logos/php.png" alt="PHP Logo">
                    <span>PHP</span>
                </div>
                <div class="skill-card" data-track="skill_illustrator">
                    <img src="imagenes/logos/illustrator.png" alt="Adobe Illustrator Logo">
                    <span>Illustrator</span>
                </div>
                <div class="skill-card" data-track="skill_vscode">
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

                <button type="submit" class="btn btn-primary btn-block" data-track="btn_enviar_contacto">Enviar Mensaje</button>
            </form>

            <div class="contacto-info">
                <h3>Canales de Comunicación</h3>

                <a href="<?= htmlspecialchars($canalesContacto['whatsapp_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="info-card" data-track="canal_whatsapp">
                    <i class="fa-brands fa-whatsapp info-icon whatsapp-icon"></i>
                    <div>
                        <h4>WhatsApp / Chat Directo</h4>
                        <p>Respuesta rápida y personal</p>
                    </div>
                </a>

                <a href="<?= htmlspecialchars($canalesContacto['instagram_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="info-card" data-track="canal_instagram">
                    <i class="fa-brands fa-instagram info-icon instagram-icon"></i>
                    <div>
                        <h4>Instagram</h4>
                        <p>@lumendev_ve</p>
                    </div>
                </a>

                <a href="<?= htmlspecialchars($canalesContacto['tiktok_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="info-card" data-track="canal_tiktok">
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

    <?php
    $qrStatsFile = __DIR__ . '/qr_stats.json';
    $qrInitialCount = 142;
    if (file_exists($qrStatsFile)) {
        $qrDecoded = json_decode(file_get_contents($qrStatsFile), true);
        $qrInitialCount = $qrDecoded['total_generated'] ?? 142;
    }
    $qrWaLink = $canalesContacto['whatsapp_url'] ?? 'https://wa.me/584120000000';
    ?>

    <style>
        .ld-qr-fab {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9980;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 13px 20px;
            border-radius: 999px;
            border: 1px solid var(--primary-color, #00ff88);
            background: rgba(10, 15, 25, 0.92);
            color: #ffffff;
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 0.92rem;
            cursor: pointer;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45), 0 0 18px rgba(0, 255, 136, 0.25);
            backdrop-filter: blur(10px);
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        }

        .ld-qr-fab:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 32px rgba(0, 0, 0, 0.55), 0 0 24px rgba(0, 255, 136, 0.4);
        }

        .ld-qr-fab-badge {
            background: var(--primary-color, #00ff88);
            color: #052e16;
            font-size: 0.7rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .ld-qr-window {
            display: none;
            position: fixed;
            bottom: 88px;
            right: 24px;
            width: 410px;
            max-width: calc(100vw - 32px);
            max-height: calc(100vh - 115px);
            overflow-y: auto;
            z-index: 9990;
            border-radius: 16px;
            border: 1px solid var(--primary-color, #00ff88);
            background: var(--card-bg, #0e1525);
            color: var(--text-color, #f8fafc);
            box-shadow: 0 22px 50px rgba(0, 0, 0, 0.65);
            padding: 1.25rem;
            font-family: 'Poppins', sans-serif;
        }

        .ld-qr-window.is-open {
            display: block;
            animation: ldQrPop 0.2s ease-out;
        }

        @keyframes ldQrPop {
            from { opacity: 0; transform: translateY(12px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @media (max-width: 768px) {
            .ld-qr-fab {
                bottom: 16px;
                right: 16px;
                padding: 12px 16px;
                font-size: 0.86rem;
            }

            .ld-qr-window {
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                width: 100%;
                max-width: 100%;
                height: 100dvh;
                max-height: 100dvh;
                border-radius: 0;
                border: none;
                padding: 1rem 1rem 2rem;
                z-index: 10000;
            }
        }

        .ld-qr-win-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding-bottom: 0.75rem;
            margin-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        }

        .ld-qr-win-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.05rem;
            font-weight: 700;
            margin: 0;
        }

        .ld-qr-win-title span {
            color: var(--primary-color, #00ff88);
        }

        .ld-qr-win-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .ld-qr-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(255, 255, 255, 0.06);
            color: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.85rem;
        }

        .ld-qr-icon-btn:hover {
            border-color: var(--primary-color, #00ff88);
            color: var(--primary-color, #00ff88);
        }

        .ld-qr-mini-tabs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
            margin-bottom: 0.9rem;
        }

        .ld-qr-mini-tab {
            padding: 7px 6px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.04);
            color: inherit;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
        }

        .ld-qr-mini-tab.active {
            border-color: var(--primary-color, #00ff88);
            background: rgba(0, 255, 136, 0.15);
            color: var(--primary-color, #00ff88);
        }

        .ld-qr-mini-field {
            margin-bottom: 0.8rem;
        }

        .ld-qr-mini-field label {
            display: block;
            font-size: 0.78rem;
            margin-bottom: 4px;
            opacity: 0.9;
        }

        .ld-qr-mini-input {
            width: 100%;
            padding: 8px 10px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(8, 12, 20, 0.75);
            color: #ffffff;
            font-size: 0.86rem;
            outline: none;
        }

        .ld-qr-mini-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 0.9rem;
        }

        .ld-qr-mini-color {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 5px 8px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(8, 12, 20, 0.55);
            font-size: 0.78rem;
        }

        .ld-qr-mini-color input[type="color"] {
            width: 26px;
            height: 26px;
            border: none;
            background: transparent;
            cursor: pointer;
        }

        .ld-qr-mini-preview {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 0.75rem;
        }

        .ld-qr-mini-box {
            background: #ffffff;
            padding: 8px;
            border-radius: 10px;
            width: 165px;
            height: 165px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .ld-qr-mini-box img {
            max-width: 100%;
            height: auto;
        }

        .ld-qr-mini-footer {
            font-size: 0.76rem;
            opacity: 0.8;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            gap: 8px;
            flex-wrap: wrap;
        }

        .ld-qr-mini-footer a {
            color: var(--primary-color, #00ff88);
            text-decoration: none;
            font-weight: 600;
        }
    </style>

    <button type="button" class="ld-qr-fab" id="ldQrFabBtn" aria-expanded="false" aria-controls="ldQrWindow" data-track="fab_generador_qr">
        <i class="fa-solid fa-qrcode"></i>
        <span>Generador QR</span>
        <span class="ld-qr-fab-badge">Gratis</span>
    </button>

    <aside class="ld-qr-window" id="ldQrWindow" aria-label="Generador de Códigos QR LumenDev">
        <div class="ld-qr-win-header">
            <h2 class="ld-qr-win-title">Generador <span>QR</span></h2>
            <div class="ld-qr-win-actions">
                <a href="qr-generator.php" class="ld-qr-icon-btn" title="Abrir vista completa" aria-label="Abrir vista completa" data-track="qr_vista_completa">
                    <i class="fa-solid fa-up-right-and-down-left-from-center"></i>
                </a>
                <button type="button" class="ld-qr-icon-btn" id="ldQrCloseBtn" title="Cerrar" aria-label="Cerrar" data-track="qr_cerrar">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <div class="ld-qr-mini-tabs">
            <button type="button" class="ld-qr-mini-tab active" data-qr-type="url" data-track="qr_tab_url">URL</button>
            <button type="button" class="ld-qr-mini-tab" data-qr-type="whatsapp" data-track="qr_tab_whatsapp">WhatsApp</button>
            <button type="button" class="ld-qr-mini-tab" data-qr-type="text" data-track="qr_tab_texto">Texto</button>
        </div>

        <form id="ldQrWidgetForm">
            <input type="hidden" name="action" value="generate_qr">
            <input type="hidden" name="type" id="ldQrWidgetType" value="url">

            <div id="ldQrFieldUrl" class="ld-qr-mini-field">
                <label for="ldQrInputUrl">Enlace (web, menú o red social)</label>
                <input type="text" id="ldQrInputUrl" name="url" class="ld-qr-mini-input" placeholder="Ej: lumendev.com">
            </div>

            <div id="ldQrFieldWa" style="display:none;">
                <div class="ld-qr-mini-field">
                    <label for="ldQrInputPhone">WhatsApp (código país + número)</label>
                    <input type="text" id="ldQrInputPhone" name="phone" class="ld-qr-mini-input" placeholder="Ej: 584121234567">
                </div>
                <div class="ld-qr-mini-field">
                    <label for="ldQrInputMsg">Mensaje inicial (opcional)</label>
                    <input type="text" id="ldQrInputMsg" name="message" class="ld-qr-mini-input" placeholder="Hola, vi su QR...">
                </div>
            </div>

            <div id="ldQrFieldText" class="ld-qr-mini-field" style="display:none;">
                <label for="ldQrInputText">Texto o clave WiFi</label>
                <input type="text" id="ldQrInputText" name="text" class="ld-qr-mini-input" placeholder="Escribe aquí">
            </div>

            <div class="ld-qr-mini-row">
                <label class="ld-qr-mini-color">
                    <input type="color" name="color" id="ldQrWidgetColor" value="#0a0f1c">
                    <span>Color QR</span>
                </label>
                <label class="ld-qr-mini-color">
                    <input type="color" name="bg_color" id="ldQrWidgetBg" value="#ffffff">
                    <span>Fondo</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary" id="ldQrWidgetSubmit" style="width:100%; padding:10px;" data-track="qr_generar">
                Generar QR
            </button>
        </form>

        <div class="ld-qr-mini-preview">
            <div class="ld-qr-mini-box">
                <img id="ldQrWidgetImg" src="https://api.qrserver.com/v1/create-qr-code/?size=350x350&margin=10&color=0a0f1c&bgcolor=ffffff&data=https://lumendev.com" alt="Vista previa QR">
            </div>
            <button type="button" class="btn btn-secondary" id="ldQrWidgetDownload" style="width:100%; padding:9px;" data-track="qr_descargar_png">
                Descargar PNG
            </button>
            <div class="ld-qr-mini-footer">
                <span><strong id="ldQrWidgetCount"><?= number_format($qrInitialCount) ?></strong> QRs creados</span>
                <a href="<?= htmlspecialchars($qrWaLink, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" data-track="qr_pro_whatsapp">QR Pro / Logo →</a>
            </div>
        </div>
    </aside>

    <script>
    function enviarMetrica(payload) {
        const body = JSON.stringify({
            ...payload,
            ruta: window.location.pathname || '/index.php'
        });

        if (navigator.sendBeacon) {
            const blob = new Blob([body], { type: 'application/json' });
            navigator.sendBeacon('registrar_metrica.php', blob);
        } else {
            fetch('registrar_metrica.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body,
                keepalive: true
            }).catch(() => {});
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        enviarMetrica({
            accion: 'evento',
            tipo: 'vista_pagina',
            etiqueta: document.title || 'index.php'
        });

        document.addEventListener('click', (e) => {
            const el = e.target.closest('[data-track]');
            if (!el) return;
            enviarMetrica({
                accion: 'evento',
                tipo: 'clic',
                etiqueta: el.getAttribute('data-track')
            });
        });

        const fab = document.getElementById('ldQrFabBtn');
        const win = document.getElementById('ldQrWindow');
        const closeBtn = document.getElementById('ldQrCloseBtn');

        function toggleWindow(forceState) {
            const shouldOpen = typeof forceState === 'boolean' ? forceState : !win.classList.contains('is-open');
            win.classList.toggle('is-open', shouldOpen);
            fab.setAttribute('aria-expanded', String(shouldOpen));
            if (window.innerWidth <= 768) {
                document.body.style.overflow = shouldOpen ? 'hidden' : '';
            }
        }

        fab.addEventListener('click', () => toggleWindow());
        closeBtn.addEventListener('click', () => toggleWindow(false));
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) document.body.style.overflow = '';
        });

        const miniTabs = document.querySelectorAll('.ld-qr-mini-tab');
        const typeField = document.getElementById('ldQrWidgetType');
        const boxes = {
            url: document.getElementById('ldQrFieldUrl'),
            whatsapp: document.getElementById('ldQrFieldWa'),
            text: document.getElementById('ldQrFieldText')
        };

        miniTabs.forEach(btn => {
            btn.addEventListener('click', () => {
                miniTabs.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                const selected = btn.dataset.qrType;
                typeField.value = selected;
                Object.keys(boxes).forEach(k => {
                    boxes[k].style.display = (k === selected) ? 'block' : 'none';
                });
            });
        });

        const widgetForm = document.getElementById('ldQrWidgetForm');
        const widgetImg = document.getElementById('ldQrWidgetImg');
        const widgetCount = document.getElementById('ldQrWidgetCount');
        const widgetSubmit = document.getElementById('ldQrWidgetSubmit');

        widgetForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            widgetSubmit.disabled = true;
            widgetSubmit.textContent = 'Generando...';

            try {
                const resp = await fetch('qr-generator.php', {
                    method: 'POST',
                    body: new FormData(widgetForm)
                });
                const data = await resp.json();
                if (data.status === 'success') {
                    widgetImg.src = data.qr_url;
                    widgetCount.textContent = Number(data.total_count).toLocaleString();
                } else {
                    alert(data.message || 'Revisa los datos ingresados.');
                }
            } catch (err) {
                alert('No se pudo conectar con el generador QR.');
            } finally {
                widgetSubmit.disabled = false;
                widgetSubmit.textContent = 'Generar QR';
            }
        });

        document.getElementById('ldQrWidgetDownload').addEventListener('click', async () => {
            try {
                const resp = await fetch(widgetImg.src);
                const blob = await resp.blob();
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'codigo-qr-lumendev.png';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            } catch (err) {
                alert('No se pudo descargar el QR.');
            }
        });
    });
    </script>
</body>
</html>