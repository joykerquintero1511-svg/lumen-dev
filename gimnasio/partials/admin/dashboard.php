<?php
// partials/admin/dashboard.php — Resumen del gimnasio (incluido por admin.php)
$maxSesiones = 0;
foreach ($uso as $filaUso) {
    $maxSesiones = max($maxSesiones, (int) $filaUso['sesiones']);
}
?>
<section class="gym-stats" aria-label="Resumen del gimnasio">
    <article class="gym-stat">
        <div class="gym-stat__head">
            <span class="gym-stat__label">Socios activos</span>
            <span class="gym-stat__icon"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
        </div>
        <div>
            <p class="gym-stat__value"><?= (int) $resumen['socios_activos'] ?></p>
            <p class="gym-stat__hint">de <?= (int) $resumen['socios_total'] ?> registrados en el sistema</p>
        </div>
    </article>

    <article class="gym-stat">
        <div class="gym-stat__head">
            <span class="gym-stat__label">Cuotas vencidas</span>
            <span class="gym-stat__icon"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i></span>
        </div>
        <div>
            <p class="gym-stat__value"><?= (int) $resumen['socios_vencidos'] ?></p>
            <p class="gym-stat__hint">socios que necesitan renovar para seguir entrenando</p>
        </div>
    </article>

    <article class="gym-stat">
        <div class="gym-stat__head">
            <span class="gym-stat__label">Por vencer · 7 días</span>
            <span class="gym-stat__icon"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
        </div>
        <div>
            <p class="gym-stat__value"><?= (int) $resumen['socios_por_vencer'] ?></p>
            <p class="gym-stat__hint">conviene recordarles antes de que se atrasen</p>
        </div>
    </article>

    <article class="gym-stat gym-stat--energy">
        <div class="gym-stat__head">
            <span class="gym-stat__label">Asistencias del mes</span>
            <span class="gym-stat__icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></span>
        </div>
        <div>
            <p class="gym-stat__value"><?= (int) $resumen['asistencias_mes'] ?></p>
            <p class="gym-stat__hint">visitas contabilizadas entre todos los socios</p>
        </div>
    </article>
</section>

<p class="gym-admin__today">
    <i class="fa-solid fa-bolt" aria-hidden="true"></i>
    Hoy: <strong><?= (int) $resumen['sesiones_hoy'] ?></strong> sesiones de rutina ·
    <strong><?= (int) $resumen['series_hoy'] ?></strong> series completadas ·
    <strong><?= (int) $resumen['maquinas_activas'] ?></strong> máquinas activas ·
    <strong><?= (int) $resumen['avisos_activos'] ?></strong> avisos publicados.
</p>

<div class="gym-admin__grid">
    <section class="gym-panel">
        <div class="gym-panel__head">
            <h2 class="gym-scan__title">
                <i class="fa-solid fa-calendar-day" aria-hidden="true"></i>
                Vencimientos próximos
            </h2>
            <a class="gym-btn gym-btn--small gym-btn--ghost" href="admin.php?seccion=socios">
                Ver socios <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>

        <?php if ($vencimientos === []): ?>
            <p class="gym-empty">No hay cuotas por vencer en los próximos 7 días. 🎉</p>
        <?php else: ?>
            <div class="gym-table-wrap">
                <table class="gym-table">
                    <thead>
                        <tr>
                            <th>Cuota</th>
                            <th>Socio</th>
                            <th class="gym-table__num">Asist.</th>
                            <th class="gym-table__actions">Renovar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vencimientos as $vence): ?>
                            <?php $estado = estadoCuota((string) $vence['vencimiento_cuota']); ?>
                            <tr>
                                <td>
                                    <span class="gym-pill gym-pill--<?= $estado['vencida'] ? 'danger' : 'warning' ?>">
                                        <?= e($estado['texto']) ?>
                                    </span>
                                    <small class="gym-table__sub"><?= e(fechaBonita($vence['vencimiento_cuota'])) ?></small>
                                </td>
                                <td>
                                    <strong><?= e($vence['nombre']) ?></strong>
                                    <?php if (!empty($vence['telefono'])): ?>
                                        <small class="gym-table__sub"><?= e($vence['telefono']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="gym-table__num"><?= (int) $vence['asistencias_mes'] ?></td>
                                <td class="gym-table__actions">
                                    <form method="POST" action="admin.php?seccion=dashboard">
                                        <?= csrfCampo() ?>
                                        <input type="hidden" name="accion" value="socio_renovar">
                                        <input type="hidden" name="socio_id" value="<?= (int) $vence['id'] ?>">
                                        <input type="hidden" name="dias" value="30">
                                        <button class="gym-btn gym-btn--small gym-btn--primary" type="submit" title="Sumar 30 días de cuota">
                                            +30 días
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="gym-panel">
        <div class="gym-panel__head">
            <h2 class="gym-scan__title">
                <i class="fa-solid fa-chart-simple" aria-hidden="true"></i>
                Uso de máquinas · 30 días
            </h2>
            <a class="gym-btn gym-btn--small gym-btn--ghost" href="admin.php?seccion=maquinas">
                Ver máquinas <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>

        <?php if ($uso === []): ?>
            <p class="gym-empty">Todavía no hay máquinas registradas.</p>
        <?php else: ?>
            <div class="gym-table-wrap">
                <table class="gym-table">
                    <thead>
                        <tr>
                            <th>Máquina</th>
                            <th class="gym-table__num">Sesiones</th>
                            <th class="gym-table__num">Series</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($uso as $filaUso): ?>
                            <?php
                            $sesiones = (int) $filaUso['sesiones'];
                            $ancho = $maxSesiones > 0 ? (int) round($sesiones / $maxSesiones * 100) : 0;
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e($filaUso['nombre']) ?></strong>
                                    <span class="gym-chip"><?= e($filaUso['codigo_qr']) ?></span>
                                    <span class="gym-bar" style="margin-top: 8px">
                                        <span class="gym-bar__fill" style="--value: <?= $ancho ?>%"></span>
                                    </span>
                                </td>
                                <td class="gym-table__num"><?= $sesiones ?></td>
                                <td class="gym-table__num"><?= (int) $filaUso['series'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
