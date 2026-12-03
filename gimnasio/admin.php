<?php
// =============================================================================
// admin.php — Panel del administrador (en construcción)
// =============================================================================
// Existe para que el login por rol no termine en un error 404. Aquí irá la
// gestión real: socios, cuotas, máquinas/QR y avisos.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

requerirRol(['administrador']);

$usuario = usuarioSesion();
$titulo  = 'Panel del administrador';
$activo  = 'admin';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/topbar.php';
?>
<main class="gym-main" id="contenido">
    <section class="gym-placeholder gym-anim">
        <div class="gym-placeholder__icon">
            <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
        </div>

        <p class="gym-eyebrow">Paso 3 · Administración</p>
        <h1>Panel del administrador</h1>
        <p>
            Hola, <?= e(primerNombre($usuario['nombre'])) ?>. Esta pantalla está reservada para la
            gestión del gimnasio: socios, cuotas, máquinas con QR y avisos del salón.
            El diseño del panel de socios ya está listo; la administración es el siguiente paso.
        </p>

        <ul class="gym-checklist">
            <li><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Alta, edición y baja de socios</li>
            <li><i class="fa-solid fa-wallet" aria-hidden="true"></i> Registrar pagos y renovar cuotas</li>
            <li><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Administrar máquinas y sus códigos QR</li>
            <li><i class="fa-solid fa-bullhorn" aria-hidden="true"></i> Publicar avisos y recordatorios</li>
            <li><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Reportes de asistencia y vencimientos</li>
            <li><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> Asignar rutinas a cada socio</li>
        </ul>

        <div class="gym-placeholder__actions">
            <a class="gym-btn gym-btn--primary" href="index.php">
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                Ir a mi panel
            </a>
            <a class="gym-btn gym-btn--ghost" href="instalar.php">
                <i class="fa-solid fa-database" aria-hidden="true"></i>
                Estado de la instalación
            </a>
        </div>
    </section>
</main>

<?php include __DIR__ . '/partials/foot.php'; ?>
