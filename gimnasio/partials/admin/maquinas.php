<?php
// partials/admin/maquinas.php — Gestión de máquinas y QR (incluido por admin.php)
$mostrarFormulario = $nuevaMaquina || $maquinaEditando !== null;
$valores = [
    'codigo_qr' => (string) ($maquinaEditando['codigo_qr'] ?? ''),
    'nombre'    => (string) ($maquinaEditando['nombre'] ?? ''),
    'funcion'   => (string) ($maquinaEditando['funcion'] ?? ''),
    'musculos'  => (string) ($maquinaEditando['musculos'] ?? ''),
    'zona'      => (string) ($maquinaEditando['zona'] ?? ''),
];
$activoFormulario = $maquinaEditando !== null ? (int) ($maquinaEditando['activo'] ?? 1) === 1 : true;
?>
<section class="gym-admin__toolbar">
    <p class="gym-admin__hint">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        El QR de cada máquina se genera con la URL de escaneo del sistema:
        al leerlo se abre la rutina del socio.
    </p>

    <div class="gym-admin__toolbar-actions">
        <a class="gym-btn gym-btn--ghost" href="etiqueta.php?todas=1" target="_blank" rel="noopener">
            <i class="fa-solid fa-print" aria-hidden="true"></i>
            Imprimir todas
        </a>
        <a class="gym-btn gym-btn--primary" href="admin.php?seccion=maquinas&amp;nueva_maquina=1">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            Nueva máquina
        </a>
    </div>
</section>

<?php if ($mostrarFormulario): ?>
    <section class="gym-panel gym-admin__form">
        <h2 class="gym-scan__title">
            <i class="fa-solid fa-dumbbell" aria-hidden="true"></i>
            <?= $maquinaEditando !== null ? 'Editar máquina' : 'Nueva máquina' ?>
        </h2>

        <form class="gym-form-grid" method="POST" action="admin.php?seccion=maquinas">
            <?= csrfCampo() ?>
            <input type="hidden" name="accion" value="maquina_guardar">
            <input type="hidden" name="maquina_id" value="<?= (int) ($maquinaEditando['id'] ?? 0) ?>">

            <div class="gym-field">
                <label for="maquina-codigo">Código QR *</label>
                <input class="gym-input gym-code-input" id="maquina-codigo" name="codigo_qr" type="text" required maxlength="60"
                       value="<?= e($valores['codigo_qr']) ?>" placeholder="QR-PRESS-PECHO">
                <small class="gym-field__hint">Se guarda en mayúsculas. Es el texto que leerá la cámara.</small>
            </div>

            <div class="gym-field">
                <label for="maquina-nombre">Nombre de la máquina *</label>
                <input class="gym-input" id="maquina-nombre" name="nombre" type="text" required maxlength="120"
                       value="<?= e($valores['nombre']) ?>" placeholder="Press de Pecho en Máquina">
            </div>

            <div class="gym-field">
                <label for="maquina-zona">Zona del salón</label>
                <input class="gym-input" id="maquina-zona" name="zona" type="text" maxlength="80"
                       value="<?= e($valores['zona']) ?>" placeholder="Zona de empuje">
            </div>

            <div class="gym-field">
                <label for="maquina-musculos">Músculos *</label>
                <input class="gym-input" id="maquina-musculos" name="musculos" type="text" required maxlength="180"
                       value="<?= e($valores['musculos']) ?>" placeholder="Pecho, Tríceps, Hombro frontal">
                <small class="gym-field__hint">Sepáralos con comas.</small>
            </div>

            <div class="gym-field gym-form-grid__full">
                <label for="maquina-funcion">Para qué sirve *</label>
                <textarea class="gym-textarea" id="maquina-funcion" name="funcion" rows="3" required
                          placeholder="Empuje horizontal guiado para fuerza y volumen del tren superior."><?= e($valores['funcion']) ?></textarea>
            </div>

            <div class="gym-field gym-form-grid__full">
                <label class="gym-check">
                    <input type="checkbox" name="activo" value="1" <?= $activoFormulario ? 'checked' : '' ?>>
                    <span>Máquina visible para los socios</span>
                </label>
            </div>

            <div class="gym-form-grid__full gym-form-actions">
                <button class="gym-btn gym-btn--primary" type="submit">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <?= $maquinaEditando !== null ? 'Guardar cambios' : 'Crear máquina' ?>
                </button>
                <a class="gym-btn gym-btn--ghost" href="admin.php?seccion=maquinas">Cancelar</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<section class="gym-admin__grid gym-admin__grid--maquinas">
    <?php if ($maquinas === []): ?>
        <p class="gym-empty">Todavía no hay máquinas registradas. Crea la primera para generar su QR.</p>
    <?php else: ?>
        <?php foreach ($maquinas as $maquinaFila): ?>
            <?php
            $codigoQr = (string) ($maquinaFila['codigo_qr'] ?? '');
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&margin=0&data=' . rawurlencode(urlQrMaquina($codigoQr));
            $maquinaActiva = (int) ($maquinaFila['activo'] ?? 1) === 1;
            ?>
            <article class="gym-maquina-admin<?= $maquinaActiva ? '' : ' is-off' ?>">
                <div class="gym-maquina-admin__qr">
                    <img src="<?= e($qrUrl) ?>" alt="Código QR de <?= e($maquinaFila['nombre']) ?>" width="84" height="84" loading="lazy">
                </div>

                <div class="gym-maquina-admin__body">
                    <div class="gym-maquina-admin__head">
                        <h3><?= e($maquinaFila['nombre']) ?></h3>
                        <span class="gym-pill gym-pill--<?= $maquinaActiva ? 'success' : 'neutral' ?>">
                            <?= $maquinaActiva ? 'Activa' : 'Inactiva' ?>
                        </span>
                    </div>

                    <p class="gym-maquina-admin__meta">
                        <span class="gym-chip"><?= e($codigoQr) ?></span>
                        <?php if (!empty($maquinaFila['zona'])): ?>
                            <span class="gym-tag"><?= e($maquinaFila['zona']) ?></span>
                        <?php endif; ?>
                    </p>

                    <p class="gym-maquina-admin__musculos"><?= e($maquinaFila['musculos'] ?? '') ?></p>

                    <div class="gym-maquina-admin__actions">
                        <a class="gym-btn gym-btn--small gym-btn--ghost" href="admin.php?seccion=maquinas&amp;editar_maquina=<?= (int) $maquinaFila['id'] ?>">
                            <i class="fa-solid fa-pen" aria-hidden="true"></i>
                            Editar
                        </a>

                        <a class="gym-btn gym-btn--small gym-btn--ghost" href="etiqueta.php?id=<?= (int) $maquinaFila['id'] ?>" target="_blank" rel="noopener">
                            <i class="fa-solid fa-print" aria-hidden="true"></i>
                            Etiqueta
                        </a>

                        <form method="POST" action="admin.php?seccion=maquinas">
                            <?= csrfCampo() ?>
                            <input type="hidden" name="accion" value="maquina_estado">
                            <input type="hidden" name="maquina_id" value="<?= (int) $maquinaFila['id'] ?>">
                            <input type="hidden" name="activo" value="<?= $maquinaActiva ? 0 : 1 ?>">
                            <button class="gym-btn gym-btn--small gym-btn--ghost" type="submit">
                                <i class="fa-solid <?= $maquinaActiva ? 'fa-eye-slash' : 'fa-eye' ?>" aria-hidden="true"></i>
                                <?= $maquinaActiva ? 'Ocultar' : 'Mostrar' ?>
                            </button>
                        </form>

                        <form method="POST" action="admin.php?seccion=maquinas">
                            <?= csrfCampo() ?>
                            <input type="hidden" name="accion" value="maquina_eliminar">
                            <input type="hidden" name="maquina_id" value="<?= (int) $maquinaFila['id'] ?>">
                            <button
                                class="gym-btn gym-btn--small gym-btn--ghost gym-btn--danger"
                                type="submit"
                                data-confirm="¿Eliminar la máquina «<?= e($maquinaFila['nombre']) ?>»? También se borrarán las rutinas registradas en ella."
                            >
                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
