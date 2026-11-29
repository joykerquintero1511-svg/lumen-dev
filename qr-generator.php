<?php
// =========================================================================
// MÓDULO INDEPENDIENTE: GENERADOR DE CÓDIGOS QR - LUMENDEV
// =========================================================================

$statsFile = __DIR__ . '/qr_stats.json';

// Inicializar contador si no existe
if (!file_exists($statsFile)) {
    file_put_contents($statsFile, json_encode(['total_generated' => 142])); // Base inicial social proof
}

// Endpoint AJAX en PHP para procesar y contar cada QR generado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate_qr') {
    header('Content-Type: application/json');

    $type = $_POST['type'] ?? 'url';
    $color = ltrim($_POST['color'] ?? '10b981', '#'); // Verde esmeralda por defecto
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

    // Incrementar contador global en el servidor
    $stats = json_decode(file_get_contents($statsFile), true);
    $stats['total_generated'] = ($stats['total_generated'] ?? 0) + 1;
    file_put_contents($statsFile, json_encode($stats));

    // Construir URL de renderizado QR de alta resolución (350x350)
    $qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&margin=10&color=" . urlencode($color) . "&bgcolor=" . urlencode($bgColor) . "&data=" . urlencode($finalData);

    echo json_encode([
        'status' => 'success',
        'qr_url' => $qrImageUrl,
        'encoded_data' => $finalData,
        'total_count' => $stats['total_generated']
    ]);
    exit;
}

// Leer contador actual para mostrar en la interfaz
$currentStats = json_decode(file_get_contents($statsFile), true);
$totalQRs = $currentStats['total_generated'] ?? 142;

// Configura aquí el WhatsApp oficial de LumenDev para los leads del Plan Pro
$lumenWhatsApp = "584120000000"; 
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generador de Códigos QR Gratis | LumenDev</title>
    <link rel="icon" href="imagenes/LogoLumenDev.png" type="image/x-icon">
    <style>
        /* Variables aisladas para que no choquen con el CSS principal al integrarse */
        :root {
            --ld-bg-dark: #090d16;
            --ld-card-bg: #111827;
            --ld-input-bg: #1f2937;
            --ld-border: #2d3748;
            --ld-emerald: #10b981;
            --ld-emerald-hover: #059669;
            --ld-text-main: #f9fafb;
            --ld-text-muted: #9ca3af;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
        body { background-color: var(--ld-bg-dark); color: var(--ld-text-main); line-height: 1.5; }

        .ld-qr-section {
            padding: 4rem 1.25rem;
            max-width: 1100px;
            margin: 0 auto;
        }

        .ld-qr-header { text-align: center; margin-bottom: 2.5rem; }
        .ld-badge {
            display: inline-block;
            background: rgba(16, 185, 129, 0.15);
            color: var(--ld-emerald);
            border: 1px solid rgba(16, 185, 129, 0.3);
            padding: 0.35rem 0.9rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
        }
        .ld-qr-header h2 { font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem; }
        .ld-qr-header h2 span { color: var(--ld-emerald); }
        .ld-qr-header p { color: var(--ld-text-muted); max-width: 600px; margin: 0 auto; }

        .ld-qr-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 2rem;
            background: var(--ld-card-bg);
            border: 1px solid var(--ld-border);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);
        }

        @media (max-width: 768px) {
            .ld-qr-grid { grid-template-columns: 1fr; padding: 1.25rem; }
        }

        /* Pestañas de tipo de QR */
        .ld-tabs { display: flex; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap; }
        .ld-tab-btn {
            flex: 1;
            min-width: 100px;
            padding: 0.7rem;
            background: var(--ld-input-bg);
            border: 1px solid var(--ld-border);
            color: var(--ld-text-muted);
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
        }
        .ld-tab-btn.active {
            background: rgba(16, 185, 129, 0.15);
            border-color: var(--ld-emerald);
            color: var(--ld-emerald);
        }

        .ld-form-group { margin-bottom: 1.25rem; }
        .ld-form-group label { display: block; font-size: 0.9rem; font-weight: 600; margin-bottom: 0.4rem; color: #e5e7eb; }
        .ld-input {
            width: 100%;
            padding: 0.8rem 1rem;
            background: var(--ld-input-bg);
            border: 1px solid var(--ld-border);
            border-radius: 8px;
            color: var(--ld-text-main);
            font-size: 0.95rem;
            outline: none;
        }
        .ld-input:focus { border-color: var(--ld-emerald); }

        .ld-colors-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem; }
        .ld-color-picker {
            display: flex; align-items: center; gap: 0.75rem;
            background: var(--ld-input-bg); padding: 0.5rem 0.75rem;
            border-radius: 8px; border: 1px solid var(--ld-border);
        }
        .ld-color-picker input[type="color"] { border: none; width: 32px; height: 32px; background: none; cursor: pointer; }

        .ld-btn-primary {
            width: 100%;
            padding: 0.95rem;
            background: var(--ld-emerald);
            color: #052e16;
            font-weight: 700;
            font-size: 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .ld-btn-primary:hover { background: var(--ld-emerald-hover); color: #fff; }

        /* Puerta de Expansión (Plan Pro) */
        .ld-pro-box {
            margin-top: 1.5rem;
            padding: 1rem;
            border-radius: 10px;
            background: linear-gradient(145deg, rgba(16,185,129,0.08), rgba(17,24,39,0.9));
            border: 1px dashed rgba(16, 185, 129, 0.4);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .ld-pro-box small { color: var(--ld-text-muted); display: block; font-size: 0.8rem; }
        .ld-btn-pro {
            background: transparent;
            border: 1px solid var(--ld-emerald);
            color: var(--ld-emerald);
            padding: 0.5rem 0.9rem;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
        }
        .ld-btn-pro:hover { background: var(--ld-emerald); color: #052e16; }

        /* Columna Derecha: Vista Previa */
        .ld-preview-card {
            background: #0d1320;
            border: 1px solid var(--ld-border);
            border-radius: 12px;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .ld-qr-frame {
            background: #ffffff;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.25rem;
            width: 230px;
            height: 230px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .ld-qr-frame img { max-width: 100%; height: auto; border-radius: 4px; }
        .ld-btn-download {
            width: 100%;
            padding: 0.8rem;
            background: #1f2937;
            color: #fff;
            border: 1px solid var(--ld-border);
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 0.75rem;
            transition: all 0.2s;
        }
        .ld-btn-download:hover { border-color: var(--ld-emerald); color: var(--ld-emerald); }
        .ld-counter { font-size: 0.8rem; color: var(--ld-text-muted); }
        .ld-counter strong { color: var(--ld-emerald); }

        /* Modal Plan Pro */
        .ld-modal-backdrop {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75);
            align-items: center; justify-content: center; z-index: 9999; padding: 1rem;
        }
        .ld-modal {
            background: var(--ld-card-bg); border: 1px solid var(--ld-emerald);
            border-radius: 14px; max-width: 440px; width: 100%; padding: 1.75rem; text-align: center;
        }
        .ld-modal h3 { margin-bottom: 0.75rem; color: var(--ld-emerald); }
        .ld-modal p { color: var(--ld-text-muted); font-size: 0.92rem; margin-bottom: 1.25rem; }
        .ld-modal-actions { display: flex; gap: 0.75rem; }
        .ld-modal-actions a, .ld-modal-actions button {
            flex: 1; padding: 0.75rem; border-radius: 8px; font-weight: 600; text-decoration: none; cursor: pointer; border: none;
        }
        .ld-btn-wa { background: var(--ld-emerald); color: #052e16; }
        .ld-btn-close { background: var(--ld-input-bg); color: #fff; }
    </style>
</head>
<body>

<section class="ld-qr-section" id="generador-qr">
    <div class="ld-qr-header">
        <span class="ld-badge">Herramienta Gratuita de LumenDev</span>
        <h2>Generador de Códigos <span>QR Instantáneo</span></h2>
        <p>Crea códigos QR listos para imprimir o compartir en segundos. Sin registros ni marcas de agua.</p>
    </div>

    <div class="ld-qr-grid">
        <!-- Panel de Configuración -->
        <div>
            <div class="ld-tabs">
                <button type="button" class="ld-tab-btn active" data-type="url">🌐 Sitio Web / URL</button>
                <button type="button" class="ld-tab-btn" data-type="whatsapp">💬 WhatsApp Directo</button>
                <button type="button" class="ld-tab-btn" data-type="text">📝 Texto / WiFi</button>
            </div>

            <form id="ld-qr-form">
                <input type="hidden" name="action" value="generate_qr">
                <input type="hidden" name="type" id="qr-type" value="url">

                <!-- Campos dinámicos según pestaña -->
                <div id="field-url" class="ld-form-group">
                    <label>Enlace de tu página, menú digital o red social</label>
                    <input type="text" name="url" class="ld-input" placeholder="Ej: lumendev.com o instagram.com/tu_marca">
                </div>

                <div id="field-whatsapp" style="display: none;">
                    <div class="ld-form-group">
                        <label>Número de WhatsApp (con código de país, sin +)</label>
                        <input type="text" name="phone" class="ld-input" placeholder="Ej: 584121234567">
                    </div>
                    <div class="ld-form-group">
                        <label>Mensaje predeterminado (Opcional)</label>
                        <input type="text" name="message" class="ld-input" placeholder="Ej: Hola, vengo de escanear su código QR...">
                    </div>
                </div>

                <div id="field-text" class="ld-form-group" style="display: none;">
                    <label>Texto libre o clave de red WiFi</label>
                    <input type="text" name="text" class="ld-input" placeholder="Escribe el contenido del QR aquí">
                </div>

                <!-- Personalización de Color -->
                <div class="ld-colors-row">
                    <div>
                        <label style="font-size:0.85rem; color:#9ca3af; display:block; margin-bottom:4px;">Color del QR</label>
                        <div class="ld-color-picker">
                            <input type="color" name="color" id="qr-color" value="#090d16">
                            <span style="font-size:0.85rem;">Código</span>
                        </div>
                    </div>
                    <div>
                        <label style="font-size:0.85rem; color:#9ca3af; display:block; margin-bottom:4px;">Color de Fondo</label>
                        <div class="ld-color-picker">
                            <input type="color" name="bg_color" id="qr-bg" value="#ffffff">
                            <span style="font-size:0.85rem;">Fondo</span>
                        </div>
                    </div>
                </div>

                <button type="submit" class="ld-btn-primary" id="btn-generate">⚡ Generar Código QR</button>
            </form>

            <!-- Puerta de Expansión (Lead Capture para LumenDev) -->
            <div class="ld-pro-box">
                <div>
                    <strong>🔒 QR Dinámico + Logo Empresarial (Plan Pro)</strong>
                    <small>Cambia el enlace sin reimprimir y mide cuántos clientes escanean tu QR.</small>
                </div>
                <button type="button" class="ld-btn-pro" id="open-pro-modal">Solicitar Pro</button>
            </div>
        </div>

        <!-- Panel de Vista Previa y Descarga -->
        <div class="ld-preview-card">
            <div class="ld-qr-frame">
                <img id="qr-preview-img" src="https://api.qrserver.com/v1/create-qr-code/?size=350x350&margin=10&color=090d16&bgcolor=ffffff&data=https://lumendev.com" alt="Código QR LumenDev">
            </div>
            <button type="button" class="ld-btn-download" id="btn-download-qr">⬇️ Descargar PNG Alta Calidad</button>
            <span class="ld-counter">✨ <strong id="qr-total-count"><?php echo number_format($totalQRs); ?></strong> códigos QR generados con LumenDev</span>
        </div>
    </div>
</section>

<!-- Modal Puerta de Expansión -->
<div class="ld-modal-backdrop" id="pro-modal">
    <div class="ld-modal">
        <h3>🚀 Potencia tu Negocio con QR Dinámicos</h3>
        <p>Con el <strong>Módulo QR Pro de LumenDev</strong> incluimos el logotipo de tu marca en el centro, estadísticas de escaneo en tiempo real y enlaces editables sin tener que volver a imprimir tus flyers o menús.</p>
        <div class="ld-modal-actions">
            <button type="button" class="ld-btn-close" id="close-pro-modal">Cerrar</button>
            <a href="https://wa.me/<?php echo $lumenWhatsApp; ?>?text=<?php echo rawurlencode('Hola LumenDev, probé su generador QR y me interesa activar el Módulo QR Dinámico con Logo.'); ?>" target="_blank" class="ld-btn-wa">Cotizar por WhatsApp</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabs = document.querySelectorAll('.ld-tab-btn');
    const typeInput = document.getElementById('qr-type');
    const fields = {
        url: document.getElementById('field-url'),
        whatsapp: document.getElementById('field-whatsapp'),
        text: document.getElementById('field-text')
    };

    // Cambio de pestañas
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

    // Envío por AJAX al backend PHP
    const form = document.getElementById('ld-qr-form');
    const previewImg = document.getElementById('qr-preview-img');
    const countLabel = document.getElementById('qr-total-count');
    const btnGenerate = document.getElementById('btn-generate');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        btnGenerate.textContent = 'Generando...';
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
                alert(result.message);
            }
        } catch (err) {
            alert('Ocurrió un error al generar el QR. Intenta nuevamente.');
        } finally {
            btnGenerate.textContent = '⚡ Generar Código QR';
            btnGenerate.disabled = false;
        }
    });

    // Descarga directa como archivo PNG limpio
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

    // Control del Modal Pro
    const modal = document.getElementById('pro-modal');
    document.getElementById('open-pro-modal').addEventListener('click', () => modal.style.display = 'flex');
    document.getElementById('close-pro-modal').addEventListener('click', () => modal.style.display = 'none');
    modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });
});
</script>

</body>
</html>