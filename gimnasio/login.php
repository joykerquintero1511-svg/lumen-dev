<?php
// =============================================================================
// login.php — Acceso al sistema de gimnasio
// =============================================================================
// El socio entra con el nombre con el que está registrado en el gimnasio y
// elige el rol. Después se le redirige a su panel según el rol.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

$error = '';

// Si ya hay sesión, no tiene sentido mostrar el formulario.
if (estaAutenticado()) {
    redirigirPorRol((string) ($_SESSION['rol'] ?? 'usuario'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $rol    = trim((string) ($_POST['rol'] ?? 'usuario'));
    $resultado = iniciarSesionSocio($pdo, $nombre, $rol);

    if ($resultado['ok']) {
        redirigirPorRol((string) ($_SESSION['rol'] ?? 'usuario'));
    }

    $error = $resultado['error'] ?? 'No se pudo iniciar sesión.';
}

$bdLista   = baseDatosLista($pdo);
$faltantes = tablasFaltantes($pdo);

$titulo      = 'Iniciar sesión';
$cuerpoClase = 'gym-body--auth';
include __DIR__ . '/partials/head.php';
?>
<div class="gym-auth">

    <!-- Panel de marca: siempre oscuro, como portada del sistema. -->
    <aside class="gym-auth__visual">
        <div class="gym-auth__fila">
            <a class="gym-auth__brand" href="../index.php" aria-label="LumenDev — ir al sitio principal">
                <img src="../imagenes/LogoLumenDevblanco.png" alt="">
                <span class="gym-brand__text">LUMEN <strong>DEV</strong></span>
                <span class="gym-brand__badge">Gimnasio</span>
            </a>
            <button class="gym-icon-btn" id="gym-theme" type="button" title="Cambiar tema" aria-label="Cambiar entre tema claro y oscuro">
                <i class="fa-solid fa-moon" aria-hidden="true"></i>
            </button>
        </div>

        <div>
            <h1 class="gym-auth__title">Tu progreso,<br><span>en un solo panel.</span></h1>
            <p class="gym-auth__lead">
                Cuota al día, turno asignado y la rutina de cada máquina del salón.
                Todo desde el navegador, sin papeles ni planillas.
            </p>

            <ul class="gym-auth__features">
                <li class="gym-auth__feature">
                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                    <div>
                        <strong>Rutina por código QR</strong>
                        <small>Escanea la máquina y registra tus series sin anotar nada a mano.</small>
                    </div>
                </li>
                <li class="gym-auth__feature">
                    <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                    <div>
                        <strong>Cuota siempre a la vista</strong>
                        <small>Consulta tu vencimiento y cuántas visitas llevas en el mes.</small>
                    </div>
                </li>
                <li class="gym-auth__feature">
                    <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                    <div>
                        <strong>Avisos del salón</strong>
                        <small>Recordatorios de pago, nuevos equipos y cambios de horario.</small>
                    </div>
                </li>
            </ul>
        </div>

        <p class="gym-auth__legal">
            &copy; <?= date('Y') ?> LumenDev · Sistema de gimnasio
        </p>
    </aside>

    <!-- Panel del formulario -->
    <main class="gym-auth__panel" id="contenido">
        <div class="gym-card">
            <h2 class="gym-card__title">Iniciar sesión</h2>
            <p class="gym-card__sub">
                Entra con el nombre con el que estás registrado en el gimnasio.
            </p>

            <?php if ($error !== ''): ?>
                <div class="gym-alert" role="alert">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!$bdLista): ?>
                <div class="gym-alert gym-alert--info" role="status">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    <span>
                        La base de datos todavía no está instalada<?= $faltantes !== [] ? ' (faltan: ' . e(implode(', ', $faltantes)) . ')' : '' ?>.
                        Puedes recorrer el diseño entrando como <strong>“Socio Demo”</strong>
                        (<a href="instalar.php">ver instalación</a>).
                    </span>
                </div>
            <?php endif; ?>

            <form class="gym-form" method="POST" action="login.php" novalidate>
                <div class="gym-field">
                    <label for="nombre">Nombre del socio</label>
                    <input
                        class="gym-input"
                        id="nombre"
                        name="nombre"
                        type="text"
                        placeholder="Ej. Socio Demo"
                        value="<?= e($_POST['nombre'] ?? '') ?>"
                        autocomplete="name"
                        required
                    >
                </div>

                <fieldset class="gym-roles">
                    <legend>Entrar como</legend>
                    <div class="gym-role-grid">
                        <label class="gym-role">
                            <input type="radio" name="rol" value="usuario" <?= ($_POST['rol'] ?? 'usuario') === 'usuario' ? 'checked' : '' ?>>
                            <span class="gym-role__box">
                                <i class="fa-solid fa-dumbbell" aria-hidden="true"></i>
                                <strong>Socio</strong>
                                <small>Rutina y cuota</small>
                            </span>
                        </label>

                        <label class="gym-role">
                            <input type="radio" name="rol" value="entrenador" <?= ($_POST['rol'] ?? '') === 'entrenador' ? 'checked' : '' ?>>
                            <span class="gym-role__box">
                                <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
                                <strong>Entrenador</strong>
                                <small>Rutinas y socios</small>
                            </span>
                        </label>

                        <label class="gym-role">
                            <input type="radio" name="rol" value="administrador" <?= ($_POST['rol'] ?? '') === 'administrador' ? 'checked' : '' ?>>
                            <span class="gym-role__box">
                                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                <strong>Admin</strong>
                                <small>Control total</small>
                            </span>
                        </label>
                    </div>
                </fieldset>

                <button class="gym-btn gym-btn--primary gym-btn--block" type="submit">
                    Entrar al panel
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            <div class="gym-demo-box">
                <i class="fa-solid fa-circle-nodes" aria-hidden="true"></i>
                <span>
                    <?php if ($bdLista): ?>
                        Conectado a MySQL · <strong>Base de datos lista</strong> con las 4 tablas del módulo.
                    <?php elseif ($pdo !== null): ?>
                        MySQL conectado, pero <strong>faltan tablas por importar</strong>.
                        Entra como “Socio Demo” o abre <a href="instalar.php">instalar.php</a>.
                    <?php else: ?>
                        Sin conexión a MySQL. Se puede recorrer el diseño como
                        <strong>“Socio Demo”</strong> en modo vista previa.
                    <?php endif; ?>
                </span>
            </div>

            <a class="gym-auth__back" href="../index.php">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                Volver al sitio principal
            </a>
        </div>
    </main>
</div>

<?php include __DIR__ . '/partials/foot.php'; ?>
