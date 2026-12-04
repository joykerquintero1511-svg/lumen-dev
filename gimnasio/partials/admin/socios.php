<?php
// partials/admin/socios.php — Gestión de socios (incluido por admin.php)
$cuentasAcceso = cuentasDeSocios($pdo);

$mostrarFormulario = $nuevoSocio || $socioEditando !== null;
$accesoEmailActual = $socioEditando !== null
    ? (string) ($cuentasAcceso[(int) $socioEditando['id']] ?? '')
    : '';
$valores = [
    'nombre'            => (string) ($socioEditando['nombre'] ?? ''),
    'email'             => (string) ($socioEditando['email'] ?? ''),
    'telefono'          => (string) ($socioEditando['telefono'] ?? ''),
    'horario_turno'     => (string) ($socioEditando['horario_turno'] ?? ''),
    'vencimiento_cuota' => (string) ($socioEditando['vencimiento_cuota'] ?? hoyGimnasio()->modify('+30 days')->format('Y-m-d')),
    'asistencias_mes'   => (int) ($socioEditando['asistencias_mes'] ?? 0),
];
$activoFormulario = $socioEditando !== null ? (int) ($socioEditando['activo'] ?? 1) === 1 : true;
?>
<section class="gym-admin__toolbar">
    <form class="gym-search" method="GET" action="admin.php">
        <input type="hidden" name="seccion" value="socios">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input
            class="gym-input"
            type="search"
            name="q"
            value="<?= e($busqueda) ?>"
            placeholder="Buscar por nombre, correo o teléfono"
            aria-label="Buscar socios"
        >
        <button class="gym-btn gym-btn--ghost gym-btn--small" type="submit">Buscar</button>
        <?php if ($busqueda !== ''): ?>
            <a class="gym-btn gym-btn--ghost gym-btn--small" href="admin.php?seccion=socios">Limpiar</a>
        <?php endif; ?>
    </form>

    <a class="gym-btn gym-btn--primary" href="admin.php?seccion=socios&amp;nuevo_socio=1">
        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
        Nuevo socio
    </a>
</section>

<?php if ($mostrarFormulario): ?>
    <section class="gym-panel gym-admin__form">
        <h2 class="gym-scan__title">
            <i class="fa-solid <?= $socioEditando !== null ? 'fa-user-pen' : 'fa-user-plus' ?>" aria-hidden="true"></i>
            <?= $socioEditando !== null ? 'Editar socio' : 'Nuevo socio' ?>
        </h2>

        <form class="gym-form-grid" method="POST" action="admin.php?seccion=socios">
            <?= csrfCampo() ?>
            <input type="hidden" name="accion" value="socio_guardar">
            <input type="hidden" name="socio_id" value="<?= (int) ($socioEditando['id'] ?? 0) ?>">

            <div class="gym-field">
                <label for="socio-nombre">Nombre completo *</label>
                <input class="gym-input" id="socio-nombre" name="nombre" type="text" required maxlength="120"
                       value="<?= e($valores['nombre']) ?>" placeholder="Ej. María Fernández">
            </div>

            <div class="gym-field">
                <label for="socio-email">Correo electrónico</label>
                <input class="gym-input" id="socio-email" name="email" type="email" maxlength="180"
                       value="<?= e($valores['email']) ?>" placeholder="socio@correo.com">
            </div>

            <div class="gym-field">
                <label for="socio-telefono">Teléfono</label>
                <input class="gym-input" id="socio-telefono" name="telefono" type="text" maxlength="30"
                       value="<?= e($valores['telefono']) ?>" placeholder="0414-0000000">
            </div>

            <div class="gym-field">
                <label for="socio-turno">Turno / horario *</label>
                <input class="gym-input" id="socio-turno" name="horario_turno" type="text" required maxlength="100"
                       value="<?= e($valores['horario_turno']) ?>" placeholder="Lun a Vie · 07:00 AM">
            </div>

            <div class="gym-field">
                <label for="socio-vencimiento">Vencimiento de cuota *</label>
                <input class="gym-input" id="socio-vencimiento" name="vencimiento_cuota" type="date" required
                       value="<?= e($valores['vencimiento_cuota']) ?>">
            </div>

            <div class="gym-field">
                <label for="socio-asistencias">Asistencias del mes</label>
                <input class="gym-input" id="socio-asistencias" name="asistencias_mes" type="number" min="0" step="1"
                       value="<?= (int) $valores['asistencias_mes'] ?>">
            </div>

            <div class="gym-field">
                <label for="socio-acceso-email">Correo de acceso (login)</label>
                <input class="gym-input" id="socio-acceso-email" name="acceso_email" type="email" maxlength="180"
                       value="<?= e($accesoEmailActual) ?>" placeholder="socio@correo.com">
                <small class="gym-field__hint">Opcional: con este correo el socio inicia sesión.</small>
            </div>

            <div class="gym-field">
                <label for="socio-acceso-pass">Contraseña de acceso</label>
                <input class="gym-input" id="socio-acceso-pass" name="acceso_password" type="password" minlength="8"
                       autocomplete="new-password"
                       placeholder="<?= $accesoEmailActual !== '' ? 'Dejar vacío para no cambiarla' : 'Mínimo 8 caracteres' ?>">
                <small class="gym-field__hint">
                    <?= $accesoEmailActual !== '' ? 'Solo se cambia si escribes una nueva.' : 'Obligatoria al crear el acceso del socio.' ?>
                </small>
            </div>

            <div class="gym-field gym-form-grid__full">
                <label class="gym-check">
                    <input type="checkbox" name="activo" value="1" <?= $activoFormulario ? 'checked' : '' ?>>
                    <span>Socio activo (puede iniciar sesión y escanear máquinas)</span>
                </label>
            </div>

            <div class="gym-form-grid__full gym-form-actions">
                <button class="gym-btn gym-btn--primary" type="submit">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <?= $socioEditando !== null ? 'Guardar cambios' : 'Crear socio' ?>
                </button>
                <a class="gym-btn gym-btn--ghost" href="admin.php?seccion=socios">Cancelar</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<section class="gym-panel">
    <div class="gym-panel__head">
        <h2 class="gym-scan__title">
            <i class="fa-solid fa-users" aria-hidden="true"></i>
            <?= $busqueda !== '' ? 'Resultados de búsqueda' : 'Socios registrados' ?>
        </h2>
        <span class="gym-section__count"><?= count($socios) ?> socios</span>
    </div>

    <?php if ($socios === []): ?>
        <p class="gym-empty">
            <?= $busqueda !== ''
                ? 'No se encontraron socios con «' . e($busqueda) . '».'
                : 'Todavía no hay socios registrados. Usa «Nuevo socio» para empezar.' ?>
        </p>
    <?php else: ?>
        <div class="gym-table-wrap">
            <table class="gym-table gym-table--socios">
                <thead>
                    <tr>
                        <th>Socio</th>
                        <th>Turno</th>
                        <th>Cuota</th>
                        <th class="gym-table__num">Asist.</th>
                        <th class="gym-table__actions">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($socios as $socioFila): ?>
                        <?php
                        $estado = estadoCuota((string) ($socioFila['vencimiento_cuota'] ?? ''));
                        $socioActivo = (int) ($socioFila['activo'] ?? 1) === 1;
                        $claseEstado = $socioActivo ? ($estado['vencida'] ? 'danger' : ($estado['estado'] === 'por_vencer' ? 'warning' : 'success')) : 'neutral';
                        $emailAcceso = (string) ($cuentasAcceso[(int) $socioFila['id']] ?? '');
                        ?>
                        <tr class="<?= $socioActivo ? '' : 'is-off' ?>">
                            <td>
                                <strong><?= e($socioFila['nombre']) ?></strong>
                                <span class="gym-pill gym-pill--<?= $claseEstado ?>" style="margin-left: 8px">
                                    <?= $socioActivo ? 'Activo' : 'Inactivo' ?>
                                </span>
                                <span class="gym-pill <?= $emailAcceso !== '' ? 'gym-pill--success' : 'gym-pill--neutral' ?>" style="margin-left: 6px">
                                    <?= $emailAcceso !== '' ? 'Acceso' : 'Sin acceso' ?>
                                </span>
                                <?php if (!empty($socioFila['email']) || !empty($socioFila['telefono'])): ?>
                                    <small class="gym-table__sub">
                                        <?= e($socioFila['email'] ?? '') ?><?= !empty($socioFila['email']) && !empty($socioFila['telefono']) ? ' · ' : '' ?><?= e($socioFila['telefono'] ?? '') ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?= e($socioFila['horario_turno'] ?? '') ?></td>
                            <td>
                                <span class="gym-pill gym-pill--<?= $estado['vencida'] ? 'danger' : ($estado['estado'] === 'por_vencer' ? 'warning' : 'success') ?>">
                                    <?= e($estado['texto']) ?>
                                </span>
                                <small class="gym-table__sub"><?= e(fechaBonita($socioFila['vencimiento_cuota'] ?? '')) ?></small>
                            </td>
                            <td class="gym-table__num"><?= (int) ($socioFila['asistencias_mes'] ?? 0) ?></td>
                            <td class="gym-table__actions">
                                <div class="gym-table__actions-row">
                                    <a class="gym-icon-btn gym-icon-btn--sm" href="admin.php?seccion=socios&amp;editar_socio=<?= (int) $socioFila['id'] ?>" title="Editar socio" aria-label="Editar socio">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </a>

                                    <form method="POST" action="admin.php?seccion=socios">
                                        <?= csrfCampo() ?>
                                        <input type="hidden" name="accion" value="socio_renovar">
                                        <input type="hidden" name="socio_id" value="<?= (int) $socioFila['id'] ?>">
                                        <input type="hidden" name="dias" value="30">
                                        <button class="gym-icon-btn gym-icon-btn--sm" type="submit" title="Renovar 30 días" aria-label="Renovar cuota 30 días">
                                            <i class="fa-solid fa-arrow-rotate-right" aria-hidden="true"></i>
                                        </button>
                                    </form>

                                    <form method="POST" action="admin.php?seccion=socios">
                                        <?= csrfCampo() ?>
                                        <input type="hidden" name="accion" value="socio_estado">
                                        <input type="hidden" name="socio_id" value="<?= (int) $socioFila['id'] ?>">
                                        <input type="hidden" name="activo" value="<?= $socioActivo ? 0 : 1 ?>">
                                        <button class="gym-icon-btn gym-icon-btn--sm" type="submit"
                                                title="<?= $socioActivo ? 'Desactivar socio' : 'Reactivar socio' ?>"
                                                aria-label="<?= $socioActivo ? 'Desactivar socio' : 'Reactivar socio' ?>">
                                            <i class="fa-solid <?= $socioActivo ? 'fa-user-slash' : 'fa-user-check' ?>" aria-hidden="true"></i>
                                        </button>
                                    </form>

                                    <form method="POST" action="admin.php?seccion=socios">
                                        <?= csrfCampo() ?>
                                        <input type="hidden" name="accion" value="socio_eliminar">
                                        <input type="hidden" name="socio_id" value="<?= (int) $socioFila['id'] ?>">
                                        <button
                                            class="gym-icon-btn gym-icon-btn--sm gym-icon-btn--danger"
                                            type="submit"
                                            title="Eliminar socio"
                                            aria-label="Eliminar socio"
                                            data-confirm="¿Eliminar a «<?= e($socioFila['nombre']) ?>»? Se borrará también su historial de rutinas. Esta acción no se puede deshacer."
                                        >
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
