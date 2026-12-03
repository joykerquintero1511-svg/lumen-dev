<?php
// =============================================================================
// escanear.php — Paso 2: escanear el QR de una máquina
// =============================================================================
// Tres formas de abrir una rutina:
//   1. Cámara del teléfono/navegador (js/escanear.js).
//   2. QR físico con URL:  escanear.php?qr=QR-PRESS-PECHO  (se resuelve aquí).
//   3. Código escrito a mano o elegido de la lista.
//
// Al resolver una máquina se crea (si hace falta) la sesión del día y se
// redirige a rutina.php.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

requerirLogin('login.php');
requerirRol(['usuario']);

$usuario = usuarioSesion();
$preview = !baseDatosLista($pdo);
$errorCodigo = '';
$codigoEntrada = '';

if (!$preview) {
    $codigoEntrada = normalizarCodigoQr((string) ($_GET['qr'] ?? $_POST['codigo'] ?? ''));

    if ($codigoEntrada !== '') {
        $maquina = buscarMaquinaPorCodigo($pdo, $codigoEntrada);

        if ($maquina === null) {
            $errorCodigo = 'No encontramos ninguna máquina con el código «' . $codigoEntrada . '».'
                . ' Revisa que esté escrito igual que en la etiqueta del equipo.';
        } else {
            $resultado = iniciarSesionMaquina($pdo, (int) $usuario['id'], (int) $maquina['id']);

            if ($resultado['sesion'] !== null) {
                $destino = 'rutina.php?sesion=' . (int) $resultado['sesion']['id'];
                if ($resultado['nueva']) {
                    $destino .= '&nueva=1';
                }
                redirigir($destino);
            }

            $errorCodigo = 'No se pudo abrir la rutina de esa máquina. Intenta de nuevo.';
        }
    }
}

$maquinas = $preview ? datosVistaPrevia()['maquinas'] : obtenerMaquinas($pdo);

// La cámara del navegador solo funciona en HTTPS (o localhost).
$esHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
    || in_array(strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')), ['localhost', '127.0.0.1'], true)
    || strpos((string) ($_SERVER['HTTP_HOST'] ?? ''), 'localhost:') === 0
    || strpos((string) ($_SERVER['HTTP_HOST'] ?? ''), '127.0.0.1:') === 0;

$titulo = 'Escanear QR';
$activo = 'escanear';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/topbar.php';
?>
<main class="gym-main" id="contenido">

    <?php if ($preview): ?>
        <div class="gym-banner" role="status">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <div>
                <strong>El escaneo necesita la base de datos.</strong>
                Todavía no está instalada, así que esta pantalla no puede crear sesiones
                ni guardar series. <a href="instalar.php">Abrir la guía de instalación</a>.
            </div>
        </div>
    <?php endif; ?>

    <div class="gym-section__head" style="margin-bottom: 8px">
        <div>
            <p class="gym-eyebrow">Paso 2 · Entrenamiento</p>
            <h1 class="gym-title">Escanea el QR de la máquina</h1>
            <p class="gym-subtitle">
                Apunta la cámara al código del equipo, escribe el código o elige la máquina
                de la lista. El sistema abre su rutina de hoy y te deja marcar las series.
            </p>
        </div>
        <span class="gym-pill">
            <i class="fa-solid fa-dumbbell" aria-hidden="true"></i>
            <?= (int) count($maquinas) ?> máquinas
        </span>
    </div>

    <?php if ($errorCodigo !== ''): ?>
        <div class="gym-alert" role="alert" style="margin: 18px 0 0">
            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
            <span><?= e($errorCodigo) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($preview): ?>
        <section class="gym-placeholder gym-anim" style="max-width: none">
            <div class="gym-placeholder__icon">
                <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
            </div>
            <h2>Escaneo listo para cuando importes las tablas</h2>
            <p>
                Importa <span class="gym-code">gimnasio/sql/gimnasio.sql</span> en phpMyAdmin y recarga
                esta página. La cámara, el código manual y el registro de series se activan solos.
            </p>
            <div class="gym-placeholder__actions">
                <a class="gym-btn gym-btn--primary" href="instalar.php">
                    <i class="fa-solid fa-database" aria-hidden="true"></i>
                    Ver estado e instalar
                </a>
                <a class="gym-btn gym-btn--ghost" href="index.php">
                    <i class="fa-solid fa-house" aria-hidden="true"></i>
                    Volver al panel
                </a>
            </div>
        </section>
    <?php else: ?>
        <div class="gym-scan-layout">

            <!-- Cámara -->
            <section class="gym-panel gym-scan" aria-labelledby="scan-titulo">
                <div class="gym-scan__head">
                    <h2 class="gym-scan__title" id="scan-titulo">
                        <i class="fa-solid fa-camera" aria-hidden="true"></i>
                        Cámara
                    </h2>
                    <span class="gym-pill gym-pill--success" id="scan-badge" hidden>
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        Escaneando
                    </span>
                </div>

                <div class="gym-scan__video-wrap" id="scan-video-wrap">
                    <video id="scan-video" playsinline muted></video>
                    <canvas id="scan-canvas" hidden></canvas>

                    <div class="gym-scan__overlay" id="scan-overlay" hidden aria-hidden="true">
                        <span class="gym-scan__corner gym-scan__corner--tl"></span>
                        <span class="gym-scan__corner gym-scan__corner--tr"></span>
                        <span class="gym-scan__corner gym-scan__corner--bl"></span>
                        <span class="gym-scan__corner gym-scan__corner--br"></span>
                        <span class="gym-scan__laser"></span>
                    </div>

                    <div class="gym-scan__placeholder" id="scan-placeholder">
                        <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                        <p>Activa la cámara y apunta al QR de la máquina</p>
                    </div>
                </div>

                <p class="gym-scan__status" id="scan-estado" role="status" aria-live="polite">
                    La cámara está apagada. Pulsa «Activar cámara» para empezar.
                </p>

                <div class="gym-scan__actions">
                    <button
                        class="gym-btn gym-btn--primary"
                        id="btn-camara"
                        type="button"
                        data-url="escanear.php"
                    >
                        <i class="fa-solid fa-camera" aria-hidden="true"></i>
                        Activar cámara
                    </button>
                    <a class="gym-btn gym-btn--ghost" href="#manual">
                        <i class="fa-solid fa-keyboard" aria-hidden="true"></i>
                        Escribir código
                    </a>
                </div>

                <?php if (!$esHttps): ?>
                    <div class="gym-alert gym-alert--info" style="margin-top: 16px">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <span>
                            La cámara solo funciona en <strong>HTTPS</strong>. En el hosting ya tienes
                            certificado; si pruebas en red local, usa <span class="gym-code">localhost</span>
                            o escribe el código a mano.
                        </span>
                    </div>
                <?php endif; ?>

                <noscript>
                    <div class="gym-alert gym-alert--info" style="margin-top: 16px">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        <span>Sin JavaScript no hay cámara, pero puedes escribir el código o elegir la máquina.</span>
                    </div>
                </noscript>
            </section>

            <!-- Entrada manual + lista -->
            <aside class="gym-panel gym-scan__side" id="manual">
                <h2 class="gym-scan__title">
                    <i class="fa-solid fa-keyboard" aria-hidden="true"></i>
                    Código de la máquina
                </h2>

                <form class="gym-form" method="POST" action="escanear.php">
                    <?= csrfCampo() ?>
                    <div class="gym-field">
                        <label for="codigo">Código impreso debajo del QR</label>
                        <input
                            class="gym-input gym-code-input"
                            id="codigo"
                            name="codigo"
                            type="text"
                            placeholder="QR-PRESS-PECHO"
                            autocomplete="off"
                            autocapitalize="characters"
                            spellcheck="false"
                            required
                        >
                    </div>
                    <button class="gym-btn gym-btn--primary gym-btn--block" type="submit">
                        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                        Abrir rutina
                    </button>
                </form>

                <h2 class="gym-scan__title" style="margin-top: 26px">
                    <i class="fa-solid fa-list" aria-hidden="true"></i>
                    O elige una máquina
                </h2>

                <?php if ($maquinas === []): ?>
                    <p class="gym-empty" style="margin-top: 12px">
                        No hay máquinas cargadas. Un administrador debe registrarlas.
                    </p>
                <?php else: ?>
                    <ul class="gym-machine-pick">
                        <?php foreach ($maquinas as $maquina): ?>
                            <?php $codigo = (string) ($maquina['codigo_qr'] ?? ''); ?>
                            <li>
                                <a class="gym-machine-pick__item" href="escanear.php?qr=<?= rawurlencode($codigo) ?>">
                                    <span class="gym-machine-pick__name"><?= e($maquina['nombre'] ?? 'Máquina') ?></span>
                                    <span class="gym-chip"><?= e($codigo) ?></span>
                                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </aside>
        </div>
    <?php endif; ?>
</main>

<?php
$scriptsExtra = $preview ? [] : ['escanear.js'];
include __DIR__ . '/partials/foot.php';
?>
