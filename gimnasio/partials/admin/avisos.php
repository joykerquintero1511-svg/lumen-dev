<?php
// partials/admin/avisos.php — Publicación de avisos (incluido por admin.php)
$mostrarFormulario = $nuevoAviso || $avisoEditando !== null;
$valores = [
    'tipo'    => (string) ($avisoEditando['tipo'] ?? 'novedad'),
    'titulo'  => (string) ($avisoEditando['titulo'] ?? ''),
    'mensaje' => (string) ($avisoEditando['mensaje'] ?? ''),
];
$fijadoFormulario = $avisoEditando !== null ? (int) ($avisoEditando['fijado'] ?? 0) === 1 : false;
$activoFormulario = $avisoEditando !== null ? (int) ($avisoEditando['activo'] ?? 1) === 1 : true;
?>
<section class="gym-admin__toolbar">
    <p class="gym-admin__hint">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        Los avisos activos se muestran en el panel de todos los socios. Los fijados aparecen primero.
    </p>

    <a class="gym-btn gym-btn--primary" href="admin.php?seccion=avisos&amp;nuevo_aviso=1">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        Nuevo aviso
    </a>
</section>

<?php if ($mostrarFormulario): ?>
    <section class="gym-panel gym-admin__form">
        <h2 class="gym-scan__title">
            <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
            <?= $avisoEditando !== null ? 'Editar aviso' : 'Nuevo aviso' ?>
        </h2>

        <form class="gym-form-grid" method="POST" action="admin.php?seccion=avisos">
            <?= csrfCampo() ?>
            <input type="hidden" name="accion" value="aviso_guardar">
            <input type="hidden" name="aviso_id" value="<?= (int) ($avisoEditando['id'] ?? 0) ?>">

            <div class="gym-field">
                <label for="aviso-tipo">Tipo de aviso</label>
                <select class="gym-select" id="aviso-tipo" name="tipo">
                    <option value="novedad" <?= $valores['tipo'] === 'novedad' ? 'selected' : '' ?>>Novedad</option>
                    <option value="pago" <?= $valores['tipo'] === 'pago' ? 'selected' : '' ?>>Recordatorio de pago</option>
                </select>
            </div>

            <div class="gym-field">
                <label for="aviso-titulo">Título *</label>
                <input class="gym-input" id="aviso-titulo" name="titulo" type="text" required maxlength="140"
                       value="<?= e($valores['titulo']) ?>" placeholder="Ej. Nuevo horario de fin de semana">
            </div>

            <div class="gym-field gym-form-grid__full">
                <label for="aviso-mensaje">Mensaje *</label>
                <textarea class="gym-textarea" id="aviso-mensaje" name="mensaje" rows="3" required
                          placeholder="Escribe el mensaje que verán los socios en su panel."><?= e($valores['mensaje']) ?></textarea>
            </div>

            <div class="gym-field gym-form-grid__full gym-checks-row">
                <label class="gym-check">
                    <input type="checkbox" name="fijado" value="1" <?= $fijadoFormulario ? 'checked' : '' ?>>
                    <span>Fijar arriba</span>
                </label>
                <label class="gym-check">
                    <input type="checkbox" name="activo" value="1" <?= $activoFormulario ? 'checked' : '' ?>>
                    <span>Publicado (visible para los socios)</span>
                </label>
            </div>

            <div class="gym-form-grid__full gym-form-actions">
                <button class="gym-btn gym-btn--primary" type="submit">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <?= $avisoEditando !== null ? 'Guardar cambios' : 'Publicar aviso' ?>
                </button>
                <a class="gym-btn gym-btn--ghost" href="admin.php?seccion=avisos">Cancelar</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<?php if ($avisos === []): ?>
    <p class="gym-empty">No hay avisos publicados. Crea el primero con «Nuevo aviso».</p>
<?php else: ?>
    <div class="gym-avisos">
        <?php foreach ($avisos as $avisoFila): ?>
            <?php
            $tipo = strtolower((string) ($avisoFila['tipo'] ?? 'novedad'));
            $fijado = (int) ($avisoFila['fijado'] ?? 0) === 1;
            $activo = (int) ($avisoFila['activo'] ?? 1) === 1;
            ?>
            <article class="gym-aviso <?= $tipo === 'pago' ? 'gym-aviso--pago' : '' ?><?= $activo ? '' : ' is-off' ?>">
                <div class="gym-aviso__top">
                    <span class="gym-aviso__badge">
                        <i class="fa-solid <?= $tipo === 'pago' ? 'fa-wallet' : 'fa-bullhorn' ?>" aria-hidden="true"></i>
                        <?= $tipo === 'pago' ? 'Pago' : 'Novedad' ?>
                    </span>
                    <span class="gym-aviso__pin">
                        <?php if ($fijado): ?>
                            <i class="fa-solid fa-thumbtack" aria-hidden="true"></i> Fijado
                        <?php endif; ?>
                        <?php if (!$activo): ?>
                            <i class="fa-solid fa-eye-slash" aria-hidden="true"></i> Oculto
                        <?php endif; ?>
                    </span>
                </div>

                <h3 class="gym-aviso__title"><?= e($avisoFila['titulo'] ?? 'Aviso') ?></h3>
                <p class="gym-aviso__text"><?= e($avisoFila['mensaje'] ?? '') ?></p>

                <?php if (!empty($avisoFila['creado_en'])): ?>
                    <time class="gym-aviso__date" datetime="<?= e(substr((string) $avisoFila['creado_en'], 0, 10)) ?>">
                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                        <?= e(fechaCorta((string) $avisoFila['creado_en'])) ?>
                    </time>
                <?php endif; ?>

                <div class="gym-aviso__actions">
                    <a class="gym-btn gym-btn--small gym-btn--ghost" href="admin.php?seccion=avisos&amp;editar_aviso=<?= (int) $avisoFila['id'] ?>">
                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                        Editar
                    </a>

                    <form method="POST" action="admin.php?seccion=avisos">
                        <?= csrfCampo() ?>
                        <input type="hidden" name="accion" value="aviso_alternar">
                        <input type="hidden" name="aviso_id" value="<?= (int) $avisoFila['id'] ?>">
                        <input type="hidden" name="campo" value="fijado">
                        <input type="hidden" name="valor" value="<?= $fijado ? 0 : 1 ?>">
                        <button class="gym-btn gym-btn--small gym-btn--ghost" type="submit">
                            <i class="fa-solid fa-thumbtack" aria-hidden="true"></i>
                            <?= $fijado ? 'Soltar' : 'Fijar' ?>
                        </button>
                    </form>

                    <form method="POST" action="admin.php?seccion=avisos">
                        <?= csrfCampo() ?>
                        <input type="hidden" name="accion" value="aviso_alternar">
                        <input type="hidden" name="aviso_id" value="<?= (int) $avisoFila['id'] ?>">
                        <input type="hidden" name="campo" value="activo">
                        <input type="hidden" name="valor" value="<?= $activo ? 0 : 1 ?>">
                        <button class="gym-btn gym-btn--small gym-btn--ghost" type="submit">
                            <i class="fa-solid <?= $activo ? 'fa-eye-slash' : 'fa-eye' ?>" aria-hidden="true"></i>
                            <?= $activo ? 'Ocultar' : 'Publicar' ?>
                        </button>
                    </form>

                    <form method="POST" action="admin.php?seccion=avisos">
                        <?= csrfCampo() ?>
                        <input type="hidden" name="accion" value="aviso_eliminar">
                        <input type="hidden" name="aviso_id" value="<?= (int) $avisoFila['id'] ?>">
                        <button class="gym-btn gym-btn--small gym-btn--ghost gym-btn--danger" type="submit"
                                data-confirm="¿Eliminar el aviso «<?= e($avisoFila['titulo'] ?? '') ?>»?">
                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                            Eliminar
                        </button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
