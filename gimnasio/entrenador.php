<?php
// =============================================================================
// entrenador.php — Panel del entrenador (Paso 3, solo lectura)
// =============================================================================
// Muestra cómo va el día: qué socios entrenaron, cuántas series llevan y qué
// máquinas se están usando. No modifica datos: la administración es del admin.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

requerirRol(['entrenador', 'administrador']);

$usuario = usuarioSesion();
$dbLista = baseDatosLista($pdo);
$flash   = tomarFlash();

$busqueda    = limpiarTexto($_GET['q'] ?? '', 60);
$socios      = $dbLista ? sociosConProgresoHoy($pdo, $busqueda) : [];
$maquinasHoy = $dbLista ? maquinasConUsoHoy($pdo) : [];

$conActividad = 0;
$seriesHoy    = 0;
foreach ($socios as $socioFila) {
    if ((int) $socioFila['series_hoy'] > 0) {
        $conActividad++;
    }
    $seriesHoy += (int) $socioFila['series_hoy'];
}

$sesionesHoy = 0;
foreach ($maquinasHoy as $maquinaFila) {
    $sesionesHoy += (int) $maquinaFila['sesiones'];
}

$titulo = 'Panel del entrenador';
$activo = 'entrenador';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/topbar.php';
?>
<main class="gym-main" id="contenido">

    <?php if (!$dbLista): ?>
        <div class="gym-banner" role="status">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <div>
                <strong>El panel necesita la base de datos.</strong>
                Importa <span class="gym-code">sql/gimnasio.sql</span> para ver la actividad del salón.
                <a href="instalar.php">Abrir la guía de instalación</a>.
            </div>
        </div>
    <?php endif; ?>

    <?php if ($flash !== null): ?>
        <div class="gym-alert <?= $flash['tipo'] === 'ok' ? 'gym-alert--ok' : 'gym-alert--info' ?>" role="status">
            <i class="fa-solid <?= $flash['tipo'] === 'ok' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>" aria-hidden="true"></i>
            <span><?= e($flash['mensaje']) ?></span>
        </div>
    <?php endif; ?>

    <div class="gym-admin__head">
        <div>
            <p class="gym-eyebrow">Paso 3 · Entrenamiento</p>
            <h1 class="gym-title">Panel del entrenador</h1>
            <p class="gym-subtitle">
                Hola, <?= e(primerNombre($usuario['nombre'])) ?>. Aquí ves cómo va el día:
                quién está entrenando, cuántas series lleva y qué máquinas se están usando.
            </p>
        </div>
        <div class="gym-admin__head-actions">
            <a class="gym-btn gym-btn--ghost" href="index.php">
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                Mi panel
            </a>
        </div>
    </div>

    <section class="gym-stats" aria-label="Resumen del día">
        <article class="gym-stat">
            <div class="gym-stat__head">
                <span class="gym-stat__label">Socios activos</span>
                <span class="gym-stat__icon"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
            </div>
            <div>
                <p class="gym-stat__value"><?= count($socios) ?></p>
                <p class="gym-stat__hint"><?= $conActividad ?> con actividad registrada hoy</p>
            </div>
        </article>

        <article class="gym-stat gym-stat--energy">
            <div class="gym-stat__head">
                <span class="gym-stat__label">Series completadas hoy</span>
                <span class="gym-stat__icon"><i class="fa-solid fa-check-double" aria-hidden="true"></i></span>
            </div>
            <div>
                <p class="gym-stat__value"><?= $seriesHoy ?></p>
                <p class="gym-stat__hint">entre todos los socios del salón</p>
            </div>
        </article>

        <article class="gym-stat">
            <div class="gym-stat__head">
                <span class="gym-stat__label">Sesiones de rutina</span>
                <span class="gym-stat__icon"><i class="fa-solid fa-dumbbell" aria-hidden="true"></i></span>
            </div>
            <div>
                <p class="gym-stat__value"><?= $sesionesHoy ?></p>
                <p class="gym-stat__hint">máquinas abiertas por los socios hoy</p>
            </div>
        </article>

        <article class="gym-stat">
            <div class="gym-stat__head">
                <span class="gym-stat__label">Máquinas en uso</span>
                <span class="gym-stat__icon"><i class="fa-solid fa-table-cells-large" aria-hidden="true"></i></span>
            </div>
            <div>
                <p class="gym-stat__value"><?= count($maquinasHoy) ?></p>
                <p class="gym-stat__hint">equipos con actividad hoy</p>
            </div>
        </article>
    </section>

    <section class="gym-admin__toolbar" style="margin-top: 26px">
        <form class="gym-search" method="GET" action="entrenador.php">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input
                class="gym-input"
                type="search"
                name="q"
                value="<?= e($busqueda) ?>"
                placeholder="Buscar socio por nombre"
                aria-label="Buscar socios"
            >
            <button class="gym-btn gym-btn--ghost gym-btn--small" type="submit">Buscar</button>
            <?php if ($busqueda !== ''): ?>
                <a class="gym-btn gym-btn--ghost gym-btn--small" href="entrenador.php">Limpiar</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="gym-panel" aria-labelledby="avance-titulo">
        <div class="gym-panel__head">
            <h2 class="gym-scan__title" id="avance-titulo">
                <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                Avance de los socios hoy
            </h2>
            <span class="gym-section__count"><?= count($socios) ?> socios</span>
        </div>

        <?php if ($socios === []): ?>
            <p class="gym-empty">
                <?= $busqueda !== ''
                    ? 'No se encontraron socios con «' . e($busqueda) . '».'
                    : 'No hay socios activos registrados todavía.' ?>
            </p>
        <?php else: ?>
            <div class="gym-table-wrap">
                <table class="gym-table">
                    <thead>
                        <tr>
                            <th>Socio</th>
                            <th>Turno</th>
                            <th>Cuota</th>
                            <th class="gym-table__num">Asist. mes</th>
                            <th>Avance de hoy</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($socios as $socioFila): ?>
                            <?php
                            $estado = estadoCuota((string) ($socioFila['vencimiento_cuota'] ?? ''));
                            $seriesHoySocio = (int) $socioFila['series_hoy'];
                            $metaSocio = (int) $socioFila['series_meta'];
                            $pctSocio = $metaSocio > 0 ? (int) round($seriesHoySocio / $metaSocio * 100) : 0;
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e($socioFila['nombre']) ?></strong>
                                    <?php if ((int) $socioFila['maquinas_hoy'] > 0): ?>
                                        <small class="gym-table__sub">
                                            <?= (int) $socioFila['maquinas_hoy'] ?> máquina<?= (int) $socioFila['maquinas_hoy'] === 1 ? '' : 's' ?> hoy
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($socioFila['horario_turno'] ?? '') ?></td>
                                <td>
                                    <span class="gym-pill gym-pill--<?= $estado['vencida'] ? 'danger' : ($estado['estado'] === 'por_vencer' ? 'warning' : 'success') ?>">
                                        <?= e($estado['texto']) ?>
                                    </span>
                                </td>
                                <td class="gym-table__num"><?= (int) $socioFila['asistencias_mes'] ?></td>
                                <td>
                                    <?php if ($seriesHoySocio > 0): ?>
                                        <span class="gym-table__avance">
                                            <strong><?= $seriesHoySocio ?>/<?= $metaSocio ?></strong> series
                                            <span class="gym-bar">
                                                <span class="gym-bar__fill" style="--value: <?= $pctSocio ?>%"></span>
                                            </span>
                                        </span>
                                    <?php else: ?>
                                        <span class="gym-table__sub">Sin actividad todavía</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="gym-panel" style="margin-top: 20px" aria-labelledby="maquinas-titulo">
        <div class="gym-panel__head">
            <h2 class="gym-scan__title" id="maquinas-titulo">
                <i class="fa-solid fa-dumbbell" aria-hidden="true"></i>
                Máquinas con actividad hoy
            </h2>
            <span class="gym-section__count"><?= count($maquinasHoy) ?> equipos</span>
        </div>

        <?php if ($maquinasHoy === []): ?>
            <p class="gym-empty">Todavía no hay máquinas usadas hoy. El primer escaneo aparece aquí.</p>
        <?php else: ?>
            <div class="gym-today">
                <?php foreach ($maquinasHoy as $maquinaFila): ?>
                    <div class="gym-today__item">
                        <span class="gym-today__icon"><i class="fa-solid fa-dumbbell" aria-hidden="true"></i></span>
                        <span class="gym-today__body">
                            <strong><?= e($maquinaFila['nombre']) ?></strong>
                            <span class="gym-chip"><?= e($maquinaFila['codigo_qr']) ?></span>
                        </span>
                        <span class="gym-today__count">
                            <?= (int) $maquinaFila['sesiones'] ?> ses. · <?= (int) $maquinaFila['series'] ?> series
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <p class="gym-admin__hint" style="margin-top: 22px">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        Este panel es de solo lectura. Para dar de alta socios, renovar cuotas o editar máquinas,
        usa el panel del administrador.
    </p>
</main>

<?php include __DIR__ . '/partials/foot.php'; ?>
