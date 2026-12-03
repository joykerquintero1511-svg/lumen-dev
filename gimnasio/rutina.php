<?php
// =============================================================================
// rutina.php — Paso 2: registrar las series de la máquina escaneada
// =============================================================================
// Flujo:
//   escanear.php  →  rutina.php?sesion=ID   (o rutina.php?maquina=ID)
// Aquí el socio marca las series (S1..S4) y el avance se guarda en MySQL
// mediante api/entrenamiento.php.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

requerirLogin('login.php');
requerirRol(['usuario']);

$usuario = usuarioSesion();
$preview = !baseDatosLista($pdo);

// --- Vista previa: no se puede entrenar sin base de datos -------------------
if ($preview) {
    $titulo = 'Mi rutina';
    $activo = 'rutina';
    include __DIR__ . '/partials/head.php';
    include __DIR__ . '/partials/topbar.php';
    ?>
    <main class="gym-main" id="contenido">
        <div class="gym-banner" role="status">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <div>
                <strong>La rutina en vivo necesita la base de datos.</strong>
                Todavía no está instalada, así que no hay sesiones que mostrar.
                <a href="instalar.php">Abrir la guía de instalación</a>.
            </div>
        </div>

        <section class="gym-placeholder gym-anim" style="max-width: none">
            <div class="gym-placeholder__icon">
                <i class="fa-solid fa-dumbbell" aria-hidden="true"></i>
            </div>
            <h1>Tu rutina aparecerá aquí</h1>
            <p>
                Cuando importes <span class="gym-code">gimnasio/sql/gimnasio.sql</span> y escanees
                una máquina, esta pantalla te deja marcar tus series y guardar el avance del día.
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
    </main>
    <?php
    include __DIR__ . '/partials/foot.php';
    exit;
}

// --- Flujo corto: rutina.php?maquina=ID (desde una tarjeta del panel) -------
$socioId   = (int) $usuario['id'];
$maquinaId = (int) ($_GET['maquina'] ?? 0);

if ($maquinaId > 0) {
    $maquina = obtenerMaquina($pdo, $maquinaId);

    if ($maquina !== null) {
        $resultado = iniciarSesionMaquina($pdo, $socioId, $maquinaId);

        if ($resultado['sesion'] !== null) {
            $destino = 'rutina.php?sesion=' . (int) $resultado['sesion']['id'];
            if ($resultado['nueva']) {
                $destino .= '&nueva=1';
            }
            redirigir($destino);
        }
    }

    redirigir('escanear.php');
}

// --- Cargar la sesión a editar ----------------------------------------------
$sesionId = (int) ($_GET['sesion'] ?? 0);
$sesion   = $sesionId > 0 ? obtenerSesionConMaquina($pdo, $sesionId, $socioId) : null;

if ($sesion === null) {
    redirigir('escanear.php');
}

$resumen   = resumenSesion($sesion);
$nueva     = isset($_GET['nueva']);
$total     = $resumen['series_total'];
$completadas = $resumen['series_completadas'];

$maquinaNombre = (string) ($sesion['maquina_nombre'] ?? 'Máquina');
$codigoQr      = (string) ($sesion['codigo_qr'] ?? '');
$funcion       = trim((string) ($sesion['funcion'] ?? ''));
$zona          = trim((string) ($sesion['zona'] ?? ''));
$musculos      = listarMusculos($sesion['musculos'] ?? '');

$horaInicio = '';
if (!empty($sesion['creado_en'])) {
    try {
        $horaInicio = (new DateTimeImmutable((string) $sesion['creado_en']))->format('H:i');
    } catch (Exception $e) {
        $horaInicio = '';
    }
}

// Sesiones del día (para el resumen inferior).
$sesionesDelDia = sesionesHoy($pdo, $socioId);
$otras = array_values(array_filter($sesionesDelDia, static function (array $fila) use ($sesion): bool {
    return (int) $fila['id'] !== (int) $sesion['id'];
}));

$seriesDelDia = 0;
$totalDelDia  = 0;
foreach ($sesionesDelDia as $fila) {
    $seriesDelDia += (int) $fila['series_completadas'];
    $totalDelDia  += max(1, (int) $fila['series_total']);
}

$titulo = 'Rutina · ' . $maquinaNombre;
$activo = 'rutina';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/topbar.php';
?>
<main class="gym-main" id="contenido">

    <nav class="gym-breadcrumb" aria-label="Ruta de navegación">
        <a href="index.php"><i class="fa-solid fa-house" aria-hidden="true"></i> Mi panel</a>
        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        <a href="escanear.php"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Escanear</a>
        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        <span><?= e($maquinaNombre) ?></span>
    </nav>

    <section
        class="gym-tracker gym-anim"
        id="tracker"
        data-sesion="<?= (int) $resumen['id'] ?>"
        data-total="<?= (int) $total ?>"
        data-completadas="<?= (int) $completadas ?>"
        data-endpoint="api/entrenamiento.php"
        data-csrf="<?= e(csrfToken()) ?>"
        data-nueva="<?= $nueva ? '1' : '0' ?>"
    >
        <div class="gym-tracker__head">
            <div class="gym-tracker__info">
                <p class="gym-eyebrow">
                    Sesión de hoy<?= $horaInicio !== '' ? ' · desde las ' . e($horaInicio) : '' ?>
                </p>
                <h1 class="gym-title"><?= e($maquinaNombre) ?></h1>

                <div class="gym-tracker__meta">
                    <span class="gym-chip"><?= e($codigoQr) ?></span>
                    <?php if ($zona !== ''): ?>
                        <span class="gym-pill">
                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                            <?= e($zona) ?>
                        </span>
                    <?php endif; ?>
                    <span class="gym-pill">
                        <i class="fa-solid fa-repeat" aria-hidden="true"></i>
                        <?= (int) $total ?> series × <?= (int) $resumen['repeticiones'] ?> reps
                    </span>
                </div>

                <?php if ($musculos !== []): ?>
                    <ul class="gym-tags" aria-label="Músculos que trabaja">
                        <?php foreach ($musculos as $musculo): ?>
                            <li class="gym-tag"><?= e($musculo) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if ($funcion !== ''): ?>
                    <p class="gym-tracker__desc"><?= e($funcion) ?></p>
                <?php endif; ?>
            </div>

            <div class="gym-tracker__progress">
                <div class="gym-ring gym-ring--xl" id="tracker-ring" style="--pct: <?= (int) $resumen['porcentaje'] ?>">
                    <div class="gym-ring__value">
                        <strong id="tracker-count"><?= (int) $completadas ?></strong>
                        <small id="tracker-count-label">de <?= (int) $total ?> series</small>
                    </div>
                </div>
                <p class="gym-tracker__percent" id="tracker-percent"><?= (int) $resumen['porcentaje'] ?>% completado</p>
            </div>
        </div>

        <div class="gym-series" id="tracker-series" role="group" aria-label="Series de la máquina">
            <?php for ($serie = 1; $serie <= $total; $serie++): ?>
                <button
                    class="gym-serie<?= $serie <= $completadas ? ' is-done' : '' ?>"
                    type="button"
                    data-valor="<?= $serie ?>"
                    aria-pressed="<?= $serie <= $completadas ? 'true' : 'false' ?>"
                >
                    <span class="gym-serie__num">S<?= $serie ?></span>
                    <span class="gym-serie__rep"><?= (int) $resumen['repeticiones'] ?> reps</span>
                    <span class="gym-serie__check" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
                </button>
            <?php endfor; ?>
        </div>

        <p class="gym-tracker__hint" id="tracker-hint">
            Toca una serie para marcarla completa. Toca la última marcada para deshacer.
        </p>

        <div class="gym-tracker__actions">
            <button class="gym-btn gym-btn--primary" type="button" id="btn-completar">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                Marcar serie
            </button>
            <button class="gym-btn gym-btn--ghost" type="button" id="btn-deshacer">
                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                Deshacer
            </button>
            <button class="gym-btn gym-btn--ghost" type="button" id="btn-reiniciar">
                <i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i>
                Reiniciar
            </button>
        </div>

        <div class="gym-tracker__done" id="tracker-done" <?= $resumen['completada'] ? '' : 'hidden' ?>>
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <div>
                <strong>¡Rutina completada!</strong>
                <span>Marcaste las <?= (int) $total ?> series. Buen trabajo.</span>
            </div>
        </div>

        <div class="gym-tracker__foot">
            <a class="gym-btn gym-btn--ghost" href="escanear.php">
                <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                Escanear otra máquina
            </a>
            <a class="gym-btn gym-btn--primary" href="index.php#rutina">
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                Volver al panel
            </a>
        </div>
    </section>

    <section class="gym-section" aria-labelledby="dia-titulo">
        <div class="gym-section__head">
            <div>
                <p class="gym-eyebrow">Resumen del día</p>
                <h2 class="gym-title" id="dia-titulo">Entrenamiento de hoy</h2>
            </div>
            <span class="gym-section__count">
                <?= (int) $seriesDelDia ?> / <?= (int) $totalDelDia ?> series en total
            </span>
        </div>

        <div class="gym-today">
            <?php foreach ($sesionesDelDia as $fila): ?>
                <?php
                $pctFila = ((int) $fila['series_total'] > 0)
                    ? (int) round((int) $fila['series_completadas'] / (int) $fila['series_total'] * 100)
                    : 0;
                $esActual = (int) $fila['id'] === (int) $sesion['id'];
                ?>
                <a
                    class="gym-today__item<?= $esActual ? ' is-current' : '' ?>"
                    href="rutina.php?sesion=<?= (int) $fila['id'] ?>"
                >
                    <span class="gym-today__icon"><i class="fa-solid fa-dumbbell" aria-hidden="true"></i></span>
                    <span class="gym-today__body">
                        <strong><?= e($fila['maquina_nombre'] ?? 'Máquina') ?></strong>
                        <span class="gym-today__bar gym-bar">
                            <span class="gym-bar__fill" style="--value: <?= $pctFila ?>%"></span>
                        </span>
                    </span>
                    <span class="gym-today__count">
                        <?= (int) $fila['series_completadas'] ?>/<?= (int) $fila['series_total'] ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<div class="gym-toast" id="gym-toast" role="status" aria-live="polite"></div>

<?php
$scriptsExtra = ['rutina.js'];
include __DIR__ . '/partials/foot.php';
?>
