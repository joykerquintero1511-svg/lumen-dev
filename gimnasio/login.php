<?php
// =============================================================================
// login.php — Acceso al sistema de gimnasio
// =============================================================================
// Dos modos:
//   · Con base de datos instalada: correo + contraseña contra usuariosGim.
//     El rol lo define la cuenta, nunca el formulario.
//   · Sin base de datos (vista previa del diseño): acceso demo por nombre + rol.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

$error = '';

if (estaAutenticado()) {
    redirigirPorRol((string) ($_SESSION['rol'] ?? 'usuario'));
}

$sinBd     = ($pdo === null);
$bdLista   = baseDatosLista($pdo);
$modoDemo  = $sinBd;
$faltantes = tablasFaltantes($pdo);

$hayCuentas = null;
if ($bdLista) {
    try {
        $hayCuentas = (int) $pdo->query('SELECT COUNT(*) FROM usuariosGim')->fetchColumn();
    } catch (PDOException $e) {
        $hayCuentas = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($modoDemo) {
        $resultado = iniciarSesionSocio(
            $pdo,
            trim((string) ($_POST['nombre'] ?? '')),
            trim((string) ($_POST['rol'] ?? 'usuario'))
        );
    } else {
        $resultado = iniciarSesionCuenta(
            $pdo,
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['password'] ?? '')
        );
    }

    if (!empty($resultado['ok'])) {
        redirigirPorRol((string) ($_SESSION['rol'] ?? 'usuario'));
    }

    $error = (string) ($resultado['error'] ?? 'No se pudo iniciar sesión.');
}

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

            <?php if ($modoDemo): ?>
                <p class="gym-card__sub">
                    Sin base de datos conectada: estás en <strong>modo vista previa</strong>.
                    Entra como «Socio Demo» para recorrer el diseño.
                </p>
            <?php else: ?>
                <p class="gym-card__sub">
                    Accede con el correo y la contraseña de tu cuenta del gimnasio.
                </p>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="gym-alert" role="alert">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($modoDemo): ?>
                <div class="gym-alert gym-alert--info" role="status">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    <span>
                        No hay conexión con MySQL. El acceso real (correo y contraseña) se activa
                        al configurar <span class="gym-code">config/local.php</span> e importar las tablas.
                        <a href="instalar.php">Ver instalación</a>.
                    </span>
                </div>

                <form class="gym-form" method="POST" action="login.php" novalidate>
                    <div class="gym-field">
                        <label for="nombre">Nombre del socio (demo)</label>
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

            <?php elseif (!$bdLista): ?>
                <div class="gym-alert gym-alert--info" role="status">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>
                        MySQL está conectado, pero faltan tablas por importar<?= $faltantes !== [] ? ': ' . e(implode(', ', $faltantes)) : '' ?>.
                        <a href="instalar.php">Abrir la guía de instalación</a>.
                    </span>
                </div>

            <?php elseif ($hayCuentas === 0): ?>
                <div class="gym-alert gym-alert--info" role="status">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    <span>
                        La base de datos está lista, pero todavía no hay cuentas de acceso.
                        Crea la primera cuenta de administrador y luego borra ese archivo del servidor.
                    </span>
                </div>
                <a class="gym-btn gym-btn--primary gym-btn--block" href="crear_admin.php">
                    <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                    Crear la primera cuenta
                </a>

            <?php else: ?>
                <form class="gym-form" method="POST" action="login.php" novalidate>
                    <div class="gym-field">
                        <label for="email">Correo electrónico</label>
                        <input
                            class="gym-input"
                            id="email"
                            name="email"
                            type="email"
                            placeholder="tu@correo.com"
                            value="<?= e($_POST['email'] ?? '') ?>"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="gym-field">
                        <label for="password">Contraseña</label>
                        <input
                            class="gym-input"
                            id="password"
                            name="password"
                            type="password"
                            placeholder="Tu contraseña"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button class="gym-btn gym-btn--primary gym-btn--block" type="submit">
                        Entrar
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>

                    <p class="gym-field__hint" style="text-align: center">
                        Tu rol (socio, entrenador o administrador) está definido en tu cuenta.
                        ¿Olvidaste tu contraseña? Pide ayuda en recepción.
                    </p>
                </form>
            <?php endif; ?>

            <div class="gym-demo-box">
                <i class="fa-solid fa-circle-nodes" aria-hidden="true"></i>
                <span>
                    <?php if ($modoDemo): ?>
                        <strong>Sin conexión a MySQL.</strong> Acceso demo para revisar el diseño.
                    <?php elseif ($bdLista): ?>
                        Conectado a MySQL · <strong>Base de datos lista</strong><?= $hayCuentas !== null ? ' con ' . (int) $hayCuentas . ' cuenta' . ($hayCuentas === 1 ? '' : 's') . ' de acceso' : '' ?>.
                    <?php else: ?>
                        MySQL conectado, pero <strong>faltan tablas por importar</strong>.
                        <a href="instalar.php">Importar el SQL</a>.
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
