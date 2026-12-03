<?php
// =============================================================================
// entrenador.php — Panel del entrenador (en construcción)
// =============================================================================
// Existe para que el login por rol no termine en un error 404. Aquí irá el
// seguimiento de rutinas y socios que lleva cada entrenador.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

requerirRol(['entrenador', 'administrador']);

$usuario = usuarioSesion();
$titulo  = 'Panel del entrenador';
$activo  = 'entrenador';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/topbar.php';
?>
<main class="gym-main" id="contenido">
    <section class="gym-placeholder gym-anim">
        <div class="gym-placeholder__icon">
            <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
        </div>

        <p class="gym-eyebrow">Paso 3 · Entrenamiento</p>
        <h1>Panel del entrenador</h1>
        <p>
            Hola, <?= e(primerNombre($usuario['nombre'])) ?>. Aquí podrás asignar rutinas por máquina,
            seguir las series completadas de cada socio y revisar su asistencia del mes.
        </p>

        <ul class="gym-checklist">
            <li><i class="fa-solid fa-people-group" aria-hidden="true"></i> Socios activos y su turno</li>
            <li><i class="fa-solid fa-dumbbell" aria-hidden="true"></i> Rutinas por máquina y objetivo</li>
            <li><i class="fa-solid fa-check-double" aria-hidden="true"></i> Series completadas del día</li>
            <li><i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Avance mensual por socio</li>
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
