<?php
// =============================================================================
// index.php — Panel del socio
// =============================================================================
// Muestra el resumen de la cuota, las asistencias, el turno, las máquinas con
// su QR y los avisos del salón.
//
// Si la base de datos todavía no está instalada, la página se dibuja igual con
// datos de ejemplo ("vista previa"): así se puede revisar el diseño completo.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

requerirLogin('login.php');

$usuario  = usuarioSesion();
$esAdmin  = $usuario['rol'] === 'administrador';

// El panel de socio es solo para cuentas con rol usuario (socio).
if ($usuario['rol'] !== 'usuario') {
    redirigirPorRol($usuario['rol']);
}
$preview  = !baseDatosLista($pdo);

if ($preview) {
    $demo     = datosVistaPrevia();
    $socio    = $demo['socio'];
    $maquinas = $demo['maquinas'];
    $avisos   = $demo['avisos'];
    $progreso = [];

    // Respeta el nombre con el que se entró en modo vista previa.
    if ($usuario['nombre'] !== '') {
        $socio['nombre'] = $usuario['nombre'];
    }
} else {
    $socio = obtenerSocio($pdo, (int) $usuario['id']);

    // Si la sesión apunta a un socio que ya no existe, se cierra por seguridad.
    if ($socio === null) {
        cerrarSesion('login.php');
    }

    $maquinas = obtenerMaquinas($pdo);
    $avisos   = obtenerAvisos($pdo, 4);
    $progreso = progresoRutina($pdo, (int) $usuario['id']);
}

$nombre       = (string) ($socio['nombre'] ?? $usuario['nombre']);
$vencimiento  = (string) ($socio['vencimiento_cuota'] ?? '');
$cuota        = estadoCuota($vencimiento);
$asistencias  = progresoAsistencias((int) ($socio['asistencias_mes'] ?? 0));
$totalMaquinas = count($maquinas);

$numeroSocio = 'GYM-' . str_pad((string) max(1, (int) ($socio['id'] ?? 1)), 4, '0', STR_PAD_LEFT);

// "Lun a Vie · 07:00 AM" → ["Lun a Vie", "07:00 AM"]
$horario        = trim((string) ($socio['horario_turno'] ?? ''));
$partesHorario  = array_map('trim', explode('·', $horario));
$horarioDia     = $partesHorario[0] ?? 'Sin turno asignado';
$horarioHora    = $partesHorario[1] ?? ($horario !== '' ? $horario : 'Por asignar');

$claseCuota = [
    'vigente'    => 'gym-pill--success',
    'por_vencer' => 'gym-pill--warning',
    'vencida'    => 'gym-pill--danger',
][$cuota['estado']] ?? '';

$iconoCuota = [
    'vigente'    => 'fa-circle-check',
    'por_vencer' => 'fa-hourglass-half',
    'vencida'    => 'fa-triangle-exclamation',
][$cuota['estado']] ?? 'fa-wallet';

$rolTexto = [
    'administrador' => 'Administrador',
    'entrenador'    => 'Entrenador',
][$usuario['rol']] ?? 'Socio';

$titulo = 'Mi panel';
$activo = 'inicio';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/topbar.php';
?>
<main class="gym-main" id="contenido">

    <?php if ($preview): ?>
        <div class="gym-banner gym-anim" role="status">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <div>
                <strong>Vista previa del diseño.</strong>
                La base de datos no está instalada todavía, así que se muestran datos de ejemplo
                (Socio Demo). Importa <span class="gym-code">gimnasio.sql</span> y todo pasa a datos reales.
                <a href="instalar.php">Abrir la guía de instalación</a>.
            </div>
        </div>
    <?php endif; ?>

    <!-- ===================== BIENVENIDA + CREDENCIAL ===================== -->
    <section class="gym-hero gym-anim" aria-labelledby="saludo">
        <div class="gym-hero__content">
            <p class="gym-eyebrow"><?= e(fechaLargaHoy()) ?></p>
            <h1 class="gym-hero__title" id="saludo">Hola, <span><?= e(primerNombre($nombre)) ?></span></h1>
            <p class="gym-hero__sub">
                Este es tu resumen de hoy: el estado de tu cuota, tu turno y la rutina
                que puedes registrar en cada máquina del salón.
            </p>

            <div class="gym-hero__meta">
                <span class="gym-pill <?= e($claseCuota) ?>">
                    <i class="fa-solid <?= e($iconoCuota) ?>" aria-hidden="true"></i>
                    <?= e($cuota['texto']) ?>
                </span>
                <span class="gym-pill">
                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    <?= e($horario !== '' ? $horario : 'Turno por asignar') ?>
                </span>
                <span class="gym-pill">
                    <i class="fa-solid fa-dumbbell" aria-hidden="true"></i>
                    <?= (int) $totalMaquinas ?> máquina<?= $totalMaquinas === 1 ? '' : 's' ?> con QR
                </span>
            </div>

            <div class="gym-hero__actions">
                <a class="gym-btn gym-btn--primary" href="escanear.php">
                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                    Escanear QR
                </a>
                <a class="gym-btn gym-btn--ghost" href="#rutina">
                    <i class="fa-solid fa-dumbbell" aria-hidden="true"></i>
                    Ver mi rutina
                </a>
            </div>
        </div>

        <aside class="gym-pass" aria-label="Credencial de socio">
            <div class="gym-pass__top">
                <span class="gym-pass__label">Credencial de socio</span>
                <span class="gym-pass__chip"><?= $cuota['vencida'] ? 'Vencida' : 'Activa' ?></span>
            </div>

            <div class="gym-pass__body">
                <span class="gym-pass__avatar" aria-hidden="true"><?= e(iniciales($nombre)) ?></span>
                <div>
                    <p class="gym-pass__name"><?= e($nombre) ?></p>
                    <p class="gym-pass__role"><?= e($rolTexto) ?></p>
                </div>
            </div>

            <div class="gym-pass__grid">
                <div class="gym-pass__item">
                    <small>Socio N°</small>
                    <strong><?= e($numeroSocio) ?></strong>
                </div>
                <div class="gym-pass__item">
                    <small>Vence</small>
                    <strong><?= e($vencimiento !== '' ? fechaCorta($vencimiento) : '—') ?></strong>
                </div>
            </div>

            <div class="gym-pass__bars" aria-hidden="true">
                <?php for ($barra = 1; $barra <= 9; $barra++): ?>
                    <span style="--i: <?= (int) $barra ?>"></span>
                <?php endfor; ?>
            </div>
        </aside>
    </section>

    <!-- ===================== ESTADÍSTICAS ===================== -->
    <section class="gym-stats" aria-label="Resumen de tu membresía">

        <article class="gym-stat gym-anim gym-anim--d1">
            <div class="gym-stat__head">
                <span class="gym-stat__label">Cuota mensual</span>
                <span class="gym-stat__icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
            </div>
            <div>
                <p class="gym-stat__value">
                    <?php if ($cuota['dias'] > 0): ?>
                        <?= (int) $cuota['dias'] ?> <small>días</small>
                    <?php elseif ($cuota['dias'] === 0 && $cuota['estado'] !== 'sin_datos'): ?>
                        Vence hoy
                    <?php elseif ($cuota['vencida']): ?>
                        Vencida
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </p>
                <p class="gym-stat__hint">
                    <?= e(($cuota['vencida'] ? 'Venció el ' : 'Vence el ') . fechaBonita($vencimiento)) ?>
                </p>
            </div>
            <div class="gym-bar <?= $cuota['vencida'] ? 'gym-bar--danger' : ($cuota['estado'] === 'por_vencer' ? 'gym-bar--warning' : '') ?>">
                <span class="gym-bar__fill" style="--value: <?= (int) $cuota['porcentaje'] ?>%"></span>
            </div>
        </article>

        <article class="gym-stat gym-stat--ring gym-stat--energy gym-anim gym-anim--d2">
            <div class="gym-ring" style="--pct: <?= (int) $asistencias['porcentaje'] ?>">
                <div class="gym-ring__value">
                    <strong><?= (int) $asistencias['actual'] ?></strong>
                    <small>de <?= (int) $asistencias['meta'] ?></small>
                </div>
            </div>
            <div>
                <p class="gym-stat__label">Asistencias · mes</p>
                <p class="gym-stat__value" style="font-size: 1.2rem">
                    <?= (int) $asistencias['porcentaje'] ?>% <small>de la meta</small>
                </p>
                <p class="gym-stat__hint">
                    <?php if ($asistencias['restantes'] > 0): ?>
                        Te faltan <?= (int) $asistencias['restantes'] ?> visitas para completarla.
                    <?php else: ?>
                        ¡Meta del mes completada! 🎉
                    <?php endif; ?>
                </p>
            </div>
        </article>

        <article class="gym-stat gym-anim gym-anim--d3">
            <div class="gym-stat__head">
                <span class="gym-stat__label">Tu turno</span>
                <span class="gym-stat__icon"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
            </div>
            <div>
                <p class="gym-stat__value"><?= e($horarioHora) ?></p>
                <p class="gym-stat__hint"><?= e($horarioDia) ?></p>
            </div>
            <p class="gym-stat__hint">Puedes cambiarlo en recepción.</p>
        </article>

        <article class="gym-stat gym-anim gym-anim--d4">
            <div class="gym-stat__head">
                <span class="gym-stat__label">Máquinas activas</span>
                <span class="gym-stat__icon"><i class="fa-solid fa-dumbbell" aria-hidden="true"></i></span>
            </div>
            <div>
                <p class="gym-stat__value"><?= (int) $totalMaquinas ?> <small>equipos</small></p>
                <p class="gym-stat__hint">Cada una con su código QR pegado en el equipo.</p>
            </div>
            <p class="gym-stat__hint">Escanea el QR para registrar tu rutina del día.</p>
        </article>
    </section>

    <!-- ===================== RUTINA / MÁQUINAS QR ===================== -->
    <section class="gym-section" id="rutina" data-reveal>
        <div class="gym-section__head">
            <div>
                <p class="gym-eyebrow">Sesión de hoy</p>
                <h2 class="gym-title">Tu rutina en el salón</h2>
                <p class="gym-subtitle">
                    Cada máquina tiene un código QR. Escanéalo para cargar sus series,
                    repeticiones y llevar el control de tu entrenamiento.
                </p>
            </div>
            <span class="gym-section__count"><?= (int) $totalMaquinas ?> máquinas</span>
        </div>

        <ol class="gym-steps">
            <li class="gym-step">
                <span class="gym-step__num">1</span>
                <div>
                    <strong>Escanea el QR</strong>
                    <small>Apunta la cámara del teléfono al código de la máquina.</small>
                </div>
            </li>
            <li class="gym-step">
                <span class="gym-step__num">2</span>
                <div>
                    <strong>Revisa la rutina</strong>
                    <small>El sistema carga sus series y repeticiones recomendadas.</small>
                </div>
            </li>
            <li class="gym-step">
                <span class="gym-step__num">3</span>
                <div>
                    <strong>Marca tus series</strong>
                    <small>Suma cada serie completada y guarda tu avance del día.</small>
                </div>
            </li>
        </ol>

        <p class="gym-note">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <span>
                Ya está activo: abre <a href="escanear.php">Escanear QR</a> y apunta la cámara al
                código de la máquina, o escribe el código impreso en el equipo.
                Tus series se guardan al instante.
            </span>
        </p>

        <?php if ($maquinas === []): ?>
            <p class="gym-empty">
                Todavía no hay máquinas cargadas en el sistema.
                <?php if ($esAdmin): ?>Puedes agregarlas desde el panel de administración.<?php endif; ?>
            </p>
        <?php else: ?>
            <div class="gym-machines">
                <?php foreach ($maquinas as $indice => $maquina): ?>
                    <?php
                    $maquinaId = (int) ($maquina['id'] ?? 0);
                    $codigoQr  = (string) ($maquina['codigo_qr'] ?? '');
                    $prog      = $progreso[$maquinaId] ?? null;
                    $qrUrl     = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=0&data=' . rawurlencode(urlQrMaquina($codigoQr));
                    $musculos  = listarMusculos($maquina['musculos'] ?? '');
                    $zona      = trim((string) ($maquina['zona'] ?? ''));
                    ?>
                    <article class="gym-machine">
                        <div class="gym-machine__head">
                            <div class="gym-machine__qr">
                                <img
                                    src="<?= e($qrUrl) ?>"
                                    alt="Código QR de <?= e($maquina['nombre'] ?? 'la máquina') ?>"
                                    width="74"
                                    height="74"
                                    loading="lazy"
                                >
                            </div>
                            <div class="gym-machine__id">
                                <span class="gym-chip"><?= e($codigoQr) ?></span>
                                <h3 class="gym-machine__title"><?= e($maquina['nombre'] ?? 'Máquina sin nombre') ?></h3>
                                <?php if ($zona !== ''): ?>
                                    <p class="gym-machine__zone">
                                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                        <?= e($zona) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <p class="gym-machine__desc"><?= e($maquina['funcion'] ?? 'Sin descripción registrada.') ?></p>

                        <?php if ($musculos !== []): ?>
                            <ul class="gym-tags" aria-label="Músculos que trabaja">
                                <?php foreach ($musculos as $musculo): ?>
                                    <li class="gym-tag"><?= e($musculo) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <div class="gym-machine__foot">
                            <?php if ($prog !== null): ?>
                                <?php
                                $pctProg = $prog['total'] > 0
                                    ? (int) min(100, round($prog['completadas'] / $prog['total'] * 100))
                                    : 0;
                                ?>
                                <span class="gym-machine__progress">
                                    <?= (int) $prog['completadas'] ?>/<?= (int) $prog['total'] ?> series
                                    <span class="gym-bar"><span class="gym-bar__fill" style="--value: <?= $pctProg ?>%"></span></span>
                                </span>
                            <?php else: ?>
                                <span class="gym-machine__routine">
                                    <i class="fa-solid fa-repeat" aria-hidden="true"></i>
                                    4 series × 12 reps
                                </span>
                            <?php endif; ?>

                            <?php if ($prog !== null): ?>
                                <a
                                    class="gym-btn gym-btn--small gym-btn--primary"
                                    href="rutina.php?sesion=<?= (int) $prog['sesion_id'] ?>"
                                >
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    Continuar
                                </a>
                            <?php else: ?>
                                <a
                                    class="gym-btn gym-btn--small gym-btn--ghost"
                                    href="escanear.php?qr=<?= rawurlencode($codigoQr) ?>"
                                >
                                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                                    Escanear
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- ===================== AVISOS ===================== -->
    <section class="gym-section" id="avisos" data-reveal>
        <div class="gym-section__head">
            <div>
                <p class="gym-eyebrow">Comunicación</p>
                <h2 class="gym-title">Avisos del salón</h2>
                <p class="gym-subtitle">Recordatorios de pago, novedades y cambios de horario.</p>
            </div>
            <span class="gym-section__count"><?= count($avisos) ?> avisos</span>
        </div>

        <?php if ($avisos === []): ?>
            <p class="gym-empty">No hay avisos publicados por ahora.</p>
        <?php else: ?>
            <div class="gym-avisos">
                <?php foreach ($avisos as $aviso): ?>
                    <?php
                    $tipo     = strtolower((string) ($aviso['tipo'] ?? 'novedad'));
                    $fijado   = (int) ($aviso['fijado'] ?? 0) === 1;
                    $claseTipo = $tipo === 'pago' ? 'gym-aviso--pago' : '';
                    $iconoTipo = $tipo === 'pago' ? 'fa-wallet' : 'fa-bullhorn';
                    $fecha     = (string) ($aviso['creado_en'] ?? '');
                    ?>
                    <article class="gym-aviso <?= e($claseTipo) ?>">
                        <div class="gym-aviso__top">
                            <span class="gym-aviso__badge">
                                <i class="fa-solid <?= e($iconoTipo) ?>" aria-hidden="true"></i>
                                <?= $tipo === 'pago' ? 'Pago' : 'Novedad' ?>
                            </span>
                            <?php if ($fijado): ?>
                                <span class="gym-aviso__pin">
                                    <i class="fa-solid fa-thumbtack" aria-hidden="true"></i>
                                    Fijado
                                </span>
                            <?php endif; ?>
                        </div>

                        <h3 class="gym-aviso__title"><?= e($aviso['titulo'] ?? 'Aviso') ?></h3>
                        <p class="gym-aviso__text"><?= e($aviso['mensaje'] ?? '') ?></p>

                        <?php if ($fecha !== ''): ?>
                            <time class="gym-aviso__date" datetime="<?= e(substr($fecha, 0, 10)) ?>">
                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                <?= e(fechaCorta($fecha)) ?>
                            </time>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/partials/foot.php'; ?>
