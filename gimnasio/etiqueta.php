<?php
// =============================================================================
// etiqueta.php — Etiquetas QR imprimibles para las máquinas (Paso 3)
// =============================================================================
// Uso:
//   etiqueta.php?id=3    → una etiqueta
//   etiqueta.php?todas=1 → todas las máquinas activas (una por página)
//
// El QR codifica la URL de escaneo del sistema, así el socio puede usar la
// cámara nativa del teléfono o la cámara interna de escanear.php.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

requerirRol(['administrador']);

if (!baseDatosLista($pdo)) {
    redirigir('admin.php');
}

$maquinaId = (int) ($_GET['id'] ?? 0);
$todas     = isset($_GET['todas']);
$maquinas  = [];

if ($todas) {
    // obtenerMaquinas() ya devuelve únicamente las máquinas activas.
    $maquinas = obtenerMaquinas($pdo);
} elseif ($maquinaId > 0) {
    $maquina = obtenerMaquina($pdo, $maquinaId);

    if ($maquina !== null && (int) ($maquina['activo'] ?? 1) === 1) {
        $maquinas = [$maquina];
    }
}

if ($maquinas === []) {
    redirigir('admin.php?seccion=maquinas');
}

$titulo      = 'Etiquetas QR';
$cuerpoClase = 'gym-body--print';
include __DIR__ . '/partials/head.php';
?>
<main class="gym-main gym-print">
    <div class="gym-print__toolbar">
        <a class="gym-btn gym-btn--ghost" href="admin.php?seccion=maquinas">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            Volver al panel
        </a>
        <button class="gym-btn gym-btn--primary" type="button" onclick="window.print()">
            <i class="fa-solid fa-print" aria-hidden="true"></i>
            Imprimir
        </button>
        <span class="gym-print__hint">
            <?= count($maquinas) ?> etiqueta<?= count($maquinas) === 1 ? '' : 's' ?> ·
            una por página · pega cada QR en su máquina
        </span>
    </div>

    <div class="gym-labels">
        <?php foreach ($maquinas as $maquina): ?>
            <?php
            $codigoQr = (string) ($maquina['codigo_qr'] ?? '');
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=420x420&margin=10&data=' . rawurlencode(urlQrMaquina($codigoQr));
            ?>
            <article class="gym-label">
                <div class="gym-label__brand">
                    <img src="../imagenes/LogoLumenDevnegro.png" alt="LumenDev">
                    <span>LUMEN <strong>DEV</strong> · GIMNASIO</span>
                </div>

                <div class="gym-label__qr">
                    <img src="<?= e($qrUrl) ?>" alt="Código QR de <?= e($maquina['nombre']) ?>" width="420" height="420">
                </div>

                <h1 class="gym-label__name"><?= e($maquina['nombre']) ?></h1>

                <div class="gym-label__meta">
                    <span class="gym-chip"><?= e($codigoQr) ?></span>
                    <?php if (!empty($maquina['zona'])): ?>
                        <span class="gym-tag"><?= e($maquina['zona']) ?></span>
                    <?php endif; ?>
                </div>

                <p class="gym-label__musculos"><?= e($maquina['musculos'] ?? '') ?></p>

                <p class="gym-label__cta">
                    Escanea este código con la cámara del teléfono<br>
                    para abrir tu rutina y registrar las series.
                </p>

                <p class="gym-label__url"><?= e(urlQrMaquina($codigoQr)) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</main>
</body>
</html>
