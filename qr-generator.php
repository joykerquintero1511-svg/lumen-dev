<?php
require_once __DIR__ . '/config.php';

// =========================================================================
// MÓDULO INDEPENDIENTE: GENERADOR DE CÓDIGOS QR - LUMENDEV
// =========================================================================

$statsFile = __DIR__ . '/qr_stats.json';

if (!file_exists($statsFile)) {
    file_put_contents($statsFile, json_encode(['total_generated' => 142]));
}

// Endpoint AJAX en PHP para procesar y contar cada QR generado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate_qr') {
    header('Content-Type: application/json');

    $type = $_POST['type'] ?? 'url';
    $color = ltrim($_POST['color'] ?? '00ff88', '#');
    $bgColor = ltrim($_POST['bg_color'] ?? 'ffffff', '#');
    $finalData = '';

    if ($type === 'url') {
        $url = trim($_POST['url'] ?? '');
        if (empty($url)) {
            echo json_encode(['status' => 'error', 'message' => 'Por favor ingresa una URL válida.']);
            exit;
        }
        if (!preg_match("~^(?:f|ht)tps?://~i", $url)) {
            $url = "https://" . $url;
        }
        $finalData = $url;
    } elseif ($type === 'whatsapp') {
        $phone = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
        $msg = trim($_POST['message'] ?? '');
        if (empty($phone)) {
            echo json_encode(['status' => 'error', 'message' => 'Ingresa un número de WhatsApp con código de país (ej. 58412...).']);
            exit;
        }
        $finalData = "https://wa.me/" . $phone . (!empty($msg) ? "?text=" . rawurlencode($msg) : "");
    } else {
        $text = trim($_POST['text'] ?? '');
        if (empty($text)) {
            echo json_encode(['status' => 'error', 'message' => 'Escribe el texto que deseas convertir a QR.']);
            exit;
        }
        $finalData = $text;
    }

    $stats = json_decode(file_get_contents($statsFile), true);
    $stats['total_generated'] = ($stats['total_generated'] ?? 0) + 1;
    file_put_contents($statsFile, json_encode($stats));

    $qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&margin=10&color=" . urlencode($color) . "&bgcolor=" . urlencode($bgColor) . "&data=" . urlencode($finalData);

    echo json_encode([
        'status' => 'success',
        'qr_url' => $qrImageUrl,
        'encoded_data' => $finalData,
        'total_count' => $stats['total_generated']
    ]);
    exit;
}

$currentStats = json_decode(file_get_contents($statsFile), true);
$totalQRs = $currentStats['total_generated'] ?? 142;
$whatsappHref = $canalesContacto['whatsapp_url'] ?? 'https://wa.me/584120000000';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generador de Códigos QR Gratis | LumenDev</title>

    <!-- Hereda exactamente la hoja de estilos y fuentes de LumenDev -->
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" href="imagenes/LogoLumenDev.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        /* Estilos específicos del módulo acoplados a las variables de css/styles.css */
        .qr-page-wrapper {
            padding: 130px 5% 80px;
            max-width: 1150px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }

        .qr-grid-container {
            display: grid;
            grid-template-columns: 1.25fr 0.75fr;
            gap: 2rem;
            background: var(--card-bg, rgba(18, 24, 38, 0.85));
            border: 1px solid var(--border-color, rgba(0, 255, 136, 0.2));
            border-radius: 16px;
            padding: 2rem;
            backdrop-filter: blur(12px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.35);
        }

        @media (max-width: 820px) {
            .qr-grid-container {
                grid-template-columns: 1fr;
                padding: 1.4rem;
            }
        }

        /* Pestañas */
        .qr-tabs {
            display: flex;
            gap: 0.6rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .qr-tab-btn {
            flex: 1;
            min-width: 120px;
            padding: 0.75rem 1rem;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-color, rgba(255, 255, 255, 0.12));
            color: var(--text-color, #e2e8f0);
            border-radius: 10px;
            cursor: pointer;
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 600;
            font-size: 0.92rem;
            transition: all 0.25s ease;
        }

        .qr-tab-btn:hover {
            border-color: var(--primary-color, #00ff88);
        }

        .qr-tab-btn.active {
            background: rgba(0, 255, 136, 0.15);
            border-color: var(--primary-color, #00ff88);
            color: var(--primary-color, #00ff88);
            box-shadow: 0 0 15px rgba(0, 255, 136, 0.15);
        }

        /* Inputs heredando estética del formulario de contacto */
        .qr-field {
            margin-bottom: 1.2rem;
        }

        .qr-field label {
            display: block;
            margin-bottom: 0.45rem;
            font-weight: 500;
            font-size: 0.92rem;
            color: var(--text-color, #f8fafc);
        }

        .qr-input {
            width: 100%;
            padding: 0.85rem 1rem;
            border-radius: 10px;
            border: 1px solid var(--border-color, rgba(255, 255, 255, 0.15));
            background: rgba(10, 15, 25, 0.65);
            color: #ffffff;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.25s;
        }

        body.light-mode .qr-input,
        body.light-theme .qr-input {
            background: #ffffff;
            color: #111827;
            border-color: #cbd5e1;
        }

        .qr-input:focus {
            border-color: var(--primary-color, #00ff88);
        }

        /* Selectores de color */
        .qr-colors-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .qr-color-box {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.55rem 0.85rem;
            border-radius: 10px;
            border: 1px solid var(--border-color, rgba(255, 255, 255, 0.15));
            background: rgba(10, 15, 25, 0.45);
        }

        body.light-mode .qr-color-box,
        body.light-theme .qr-color-box {
            background: #f8fafc;
            border-color: #cbd5e1;
        }

        .qr-color-box input[type="color"] {
            width: 34px;
            height: 34px;
            border: none;
            background: transparent;
            cursor: pointer;
        }

        /* Puerta de Expansión (Plan Pro) */
        .qr-pro-banner {
            margin-top: 1.5rem;
            padding: 1rem 1.2rem;
            border-radius: 12px;
            border: 1px dashed var(--primary-color, #00ff88);
            background: rgba(0, 255, 136, 0.06);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .qr-pro-banner strong {
            color: var(--primary-color, #00ff88);
            font-family: 'Space Grotesk', sans-serif;
            display: block;
            font-size: 0.98rem;
        }

        .qr-pro-banner small {
            opacity: 0.85;
            font-size: 0.82rem;
        }

        /* Vista previa derecha */
        .qr-preview-panel {
            background: rgba(10, 14, 23, 0.6);
            border: 1px solid var(--border-color, rgba(255, 255, 255, 0.12));
            border-radius: 14px;
            padding: 1.75rem 1.25rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        body.light-mode .qr-preview-panel,
        body.light-theme .qr-preview-panel {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }

        .qr-canvas-box {
            background: #ffffff;
            padding: 1rem;
            border-radius: 12px;
            width: 230px;
            height: 230px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.25);
        }

        .qr-canvas-box img {
            max-width: 100%;
            height: auto;
        }

        .qr-stats-text {
            margin-top: 0.9rem;
            font-size: 0.82rem;
            opacity: 0.85;
        }

        .qr-stats-text strong {
            color: var(--primary-color, #00ff88);
        }

        /* Modal Plan Pro */
        .qr-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .qr-modal-card {
            background: var(--card-bg, #111827);
            border: 1px solid var(--primary-color, #00ff88);
            border-radius: 16px;
            max-width: 450px;
            width: 100%;
            padding: 2rem;
            text-align: center;
        }

        .qr-modal-card h3 {
            font-family: 'Space Grotesk', sans-serif;
            color: var(--primary-color, #00ff88);
            margin-bottom: 0.75rem;
        }

        .qr-modal-card p {
            font-size: 0.92rem;
            margin-bottom: 1.5rem;
            opacity: 0.9;
        }

        .qr-modal-btns {
            display: flex;
            gap: 0.75rem;
            justify-content: center;
        }
    </style>
</head>
<body>
    <canvas id="neonCanvas"></canvas>

    <!-- MENÚ DE NAVEGACIÓN INTEGRADO CON LUMENDEV -->
    <header class="header">
        <div class="logo-container">
            <img src="imagenes/LogoLumenDevblanco.png" alt="Logo LumenDev" class="logo">
            <span class="brand-text">LUMEN <strong>DEV</strong></span>
        </div>

        <nav class="navbar">
            <a href="index.php#inicio">Inicio</a>
            <a href="index.php#portafolio">Portafolio</a>
            <a href="index.php#servicios">Servicios</a>
            <a href="qr-generator.php" class="highlight">Generador QR</a>
            <a href="index.php#sobre-mi">Nosotros</a>
            <a href="index.php#contacto">Contacto</a>
            <button id="theme-toggle" class="theme-btn" type="button" aria-label="Cambiar tema">☀️</button>
        </nav>

        <div class="header-spacer"></div>
    </header>

    <!-- CONTENIDO DEL GENERADOR QR -->
    <main class="qr-page-wrapper">
        <h1 class="section-title">Generador <span>QR Gratis</span></h1>
        <p style="text-align: center; max-width: 620px; margin: 0 auto 2.5rem; opacity: 0.9;">
            Crea códigos QR de alta calidad para tu menú digital, WhatsApp o redes sociales en segundos. Sin registros ni marcas de agua.
        </p>

        <div class="qr-grid-container reveal">
            <!-- Columna Izquierda: Configuración -->
            <div>
                <div class="qr-tabs">
                    <button type="button" class="qr-tab-btn active" data-type="url">
                        <i class="fa-solid fa-globe"></i> Sitio Web / URL
                    </button>
                    <button type="button" class="qr-tab-btn" data-type="whatsapp">
                        <i class="fa-brands fa-whatsapp"></i> WhatsApp
                    </button>
                    <button type="button" class="qr-tab-btn" data-type="text">
                        <i class="fa-solid fa-align-left"></i> Texto / WiFi
                    </button>
                </div>

                <form id="ld-qr-form">
                    <input type="hidden" name="action" value="generate_qr">
                    <input type="hidden" name="type" id="qr-type" value="url">

                    <div id="field-url" class="qr-field">
                        <label for="input-url">Enlace de tu página web, catálogo o red social</label>
                        <input type="text" id="input-url" name="url" class="qr-input" placeholder="Ej: lumendev.com o instagram.com/lumendev_ve">
                    </div>

                    <div id="field-whatsapp" style="display: none;">
                        <div class="qr-field">
                            <label for="input-phone">Número de WhatsApp (con código de país, sin +)</label>
                            <input type="text" id="input-phone" name="phone" class="qr-input" placeholder="Ej: 584121234567">
                        </div>
                        <div class="qr-field">
                            <label for="input-msg">Mensaje predefinido (Opcional)</label>
                            <input type="text" id="input-msg" name="message" class="qr-input" placeholder="Ej: Hola, vengo de escanear su código QR...">
                        </div>
                    </div>

                    <div id="field-text" class="qr-field" style="display: none;">
                        <label for="input-text">Texto libre o datos de conexión</label>
                        <input type="text" id="input-text" name="text" class="qr-input" placeholder="Escribe el contenido aquí">
                    </div>

                    <div class="qr-colors-grid">
                        <div>
                            <label style="font-size:0.85rem; display:block; margin-bottom:5px;">Color del QR</label>
                            <div class="qr-color-box">
                                <input type="color" name="color" id="qr-color" value="#0a0f1c">
                                <span style="font-size:0.88rem;">Código</span>
                            </div>
                        </div>
                        <div>
                            <label style="font-size:0.85rem; display:block; margin-bottom:5px;">Color de Fondo</label>
                            <div class="qr-color-box">
                                <input type="color" name="bg_color" id="qr-bg" value="#ffffff">
                                <span style="font-size:0.88rem;">Fondo</span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" id="btn-generate" style="width: 100%;">
                        <i class="fa-solid fa-bolt"></i> Generar Código QR
                    </button>
                </form>

                <!-- Puerta de Expansión (Plan Pro) -->
                <div class="qr-pro-banner">
                    <div>
                        <strong><i class="fa-solid fa-lock"></i> QR Dinámico + Logo Empresarial (Plan Pro)</strong>
                        <small>Cambia el destino sin reimprimir y mide cuántos clientes escanean tu código.</small>
                    </div>
                    <button type="button" class="btn btn-secondary" id="open-pro-modal" style="padding: 0.55rem 1rem; font-size: 0.85rem;">
                        Solicitar Pro
                    </button>
                </div>
            </div>

            <!-- Columna Derecha: Vista Previa -->
            <div class="qr-preview-panel">
                <div class="qr-canvas-box">
                    <img id="qr-preview-img" src="https://api.qrserver.com/v1/create-qr-code/?size=350x350&margin=10&color=0a0f1c&bgcolor=ffffff&data=https://lumendev.com" alt="Código QR LumenDev">
                </div>

                <button type="button" class="btn btn-secondary" id="btn-download-qr" style="width: 100%;">
                    <i class="fa-solid fa-download"></i> Descargar PNG Alta Calidad
                </button>

                <div class="qr-stats-text">
                    <i class="fa-solid fa-sparkles"></i> <strong id="qr-total-count"><?= number_format($totalQRs) ?></strong> códigos QR generados en LumenDev
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Puerta de Expansión -->
    <div class="qr-modal-overlay" id="pro-modal">
        <div class="qr-modal-card">
            <h3><i class="fa-solid fa-rocket"></i> Potencia tu Negocio con QR Dinámicos</h3>
            <p>Con el <strong>Módulo QR Pro de LumenDev</strong> insertamos el logotipo de tu marca en el centro, activamos estadísticas de escaneo y enlaces editables sin volver a imprimir.</p>
            <div class="qr-modal-btns">
                <button type="button" class="btn btn-secondary" id="close-pro-modal">Cerrar</button>
                <a href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary">
                    Cotizar por WhatsApp
                </a>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="footer-content">
            <p>&copy; 2026 <strong>LUMEN<span>DEV</span></strong>. Todos los derechos reservados.</p>
            <p class="footer-sub">Diseño y Desarrollo Web por Joyker Quintero.</p>
        </div>
    </footer>

    <!-- Scripts globales de LumenDev (incluye fondo neón y cambio de tema) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="app.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const tabs = document.querySelectorAll('.qr-tab-btn');
        const typeInput = document.getElementById('qr-type');
        const fields = {
            url: document.getElementById('field-url'),
            whatsapp: document.getElementById('field-whatsapp'),
            text: document.getElementById('field-text')
        };

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                const selected = tab.dataset.type;
                typeInput.value = selected;

                Object.keys(fields).forEach(key => {
                    fields[key].style.display = (key === selected) ? 'block' : 'none';
                });
            });
        });

        const form = document.getElementById('ld-qr-form');
        const previewImg = document.getElementById('qr-preview-img');
        const countLabel = document.getElementById('qr-total-count');
        const btnGenerate = document.getElementById('btn-generate');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const originalHTML = btnGenerate.innerHTML;
            btnGenerate.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Generando...';
            btnGenerate.disabled = true;

            try {
                const formData = new FormData(form);
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.status === 'success') {
                    previewImg.src = result.qr_url;
                    countLabel.textContent = Number(result.total_count).toLocaleString();
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'warning', title: 'Atención', text: result.message, confirmButtonColor: '#00ff88' });
                    } else {
                        alert(result.message);
                    }
                }
            } catch (err) {
                alert('Ocurrió un error al generar el QR. Intenta nuevamente.');
            } finally {
                btnGenerate.innerHTML = originalHTML;
                btnGenerate.disabled = false;
            }
        });

        document.getElementById('btn-download-qr').addEventListener('click', async () => {
            try {
                const response = await fetch(previewImg.src);
                const blob = await response.blob();
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'codigo-qr-lumendev.png';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            } catch (error) {
                window.open(previewImg.src, '_blank');
            }
        });

        const modal = document.getElementById('pro-modal');
        document.getElementById('open-pro-modal').addEventListener('click', () => modal.style.display = 'flex');
        document.getElementById('close-pro-modal').addEventListener('click', () => modal.style.display = 'none');
        modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });
    });
    </script>
</body>
</html>