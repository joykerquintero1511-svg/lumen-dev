<?php
// =============================================================================
// crear_admin.php — Crea la PRIMERA cuenta de acceso
// =============================================================================
// Se autodesactiva en cuanto existe al menos una cuenta en usuariosGim.
// Después de crear tu cuenta de administrador, borra este archivo del servidor.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

$titulo      = 'Crear primera cuenta';
$cuerpoClase = 'gym-body--auth';

$sinBd   = ($pdo === null);
$bdLista = baseDatosLista($pdo);
$hayCuentas = null;
$error = '';
$creada = false;

if ($bdLista) {
    try {
        $hayCuentas = (int) $pdo->query('SELECT COUNT(*) FROM usuariosGim')->fetchColumn();
    } catch (PDOException $e) {
        $hayCuentas = null;
    }
}

// -----------------------------------------------------------------------------
// Procesar el formulario
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $bdLista && $hayCuentas === 0) {
    if (!csrfValido((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Token de seguridad inválido. Recarga la página e intenta de nuevo.';
    } else {
        $email     = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $nombre    = limpiarTexto($_POST['nombre'] ?? '', 120);
        $password  = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password2'] ?? '');

        if ($nombre === '') {
            $error = 'Escribe tu nombre.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'El correo electrónico no es válido.';
        } elseif (mb_strlen($password, 'UTF-8') < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($password !== $password2) {
            $error = 'Las dos contraseñas no coinciden.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO usuariosGim (email, password_hash, nombre, rol, socio_id, activo)
                     VALUES (:email, :hash, :nombre, :rol, NULL, 1)'
                );
                $stmt->execute([
                    'email'  => $email,
                    'hash'   => password_hash($password, PASSWORD_DEFAULT),
                    'nombre' => $nombre,
                    'rol'    => 'administrador',
                ]);
                $creada = true;
            } catch (PDOException $e) {
                $error = $e->getCode() === '23000'
                    ? 'Ese correo ya está usado por otra cuenta.'
                    : 'No se pudo crear la cuenta. Revisa la base de datos.';
            }
        }
    }
}

include __DIR__ . '/partials/head.php';
?>
<main class="gym-main" id="contenido">
    <div class="gym-card" style="margin: 0 auto">
        <h1 class="gym-card__title">Crear primera cuenta</h1>

        <?php if ($sinBd): ?>
            <div class="gym-alert gym-alert--info" role="status">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <span>
                    No hay conexión con MySQL. Configura <span class="gym-code">config/local.php</span>
                    y luego vuelve a esta página.
                </span>
            </div>
            <a class="gym-btn gym-btn--ghost gym-btn--block" href="instalar.php">
                <i class="fa-solid fa-database" aria-hidden="true"></i>
                Guía de instalación
            </a>

        <?php elseif (!$bdLista): ?>
            <div class="gym-alert gym-alert--info" role="status">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <span>Faltan tablas por importar. Importa <span class="gym-code">sql/gimnasio.sql</span> para continuar.</span>
            </div>
            <a class="gym-btn gym-btn--primary gym-btn--block" href="instalar.php">
                <i class="fa-solid fa-database" aria-hidden="true"></i>
                Abrir instalación
            </a>

        <?php elseif ($hayCuentas !== 0): ?>
            <div class="gym-alert gym-alert--info" role="status">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                <span>
                    Ya existe al menos una cuenta. Este creador está desactivado por seguridad.
                    <strong>Borra <span class="gym-code">crear_admin.php</span> del servidor.</strong>
                </span>
            </div>
            <a class="gym-btn gym-btn--primary gym-btn--block" href="login.php">
                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                Ir al inicio de sesión
            </a>

        <?php elseif ($creada): ?>
            <div class="gym-alert gym-alert--ok" role="status">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <span>
                    ¡Cuenta de administrador creada! Ya puedes iniciar sesión con tu correo y contraseña.
                    <strong>Borra <span class="gym-code">crear_admin.php</span> del servidor.</strong>
                </span>
            </div>
            <a class="gym-btn gym-btn--primary gym-btn--block" href="login.php">
                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                Iniciar sesión
            </a>

        <?php else: ?>
            <p class="gym-card__sub">
                Se creará una cuenta con rol <strong>administrador</strong>. Después podrás crear
                las cuentas de los socios desde el panel de administración.
            </p>

            <?php if ($error !== ''): ?>
                <div class="gym-alert" role="alert">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form class="gym-form" method="POST" action="crear_admin.php" novalidate>
                <?= csrfCampo() ?>

                <div class="gym-field">
                    <label for="nombre">Nombre</label>
                    <input class="gym-input" id="nombre" name="nombre" type="text" maxlength="120"
                           value="<?= e($_POST['nombre'] ?? '') ?>" placeholder="Tu nombre" required>
                </div>

                <div class="gym-field">
                    <label for="email">Correo electrónico</label>
                    <input class="gym-input" id="email" name="email" type="email" maxlength="180"
                           value="<?= e($_POST['email'] ?? '') ?>" placeholder="admin@tucorreo.com"
                           autocomplete="username" required>
                </div>

                <div class="gym-field">
                    <label for="password">Contraseña (mínimo 8 caracteres)</label>
                    <input class="gym-input" id="password" name="password" type="password" minlength="8"
                           autocomplete="new-password" required>
                </div>

                <div class="gym-field">
                    <label for="password2">Repetir contraseña</label>
                    <input class="gym-input" id="password2" name="password2" type="password" minlength="8"
                           autocomplete="new-password" required>
                </div>

                <button class="gym-btn gym-btn--primary gym-btn--block" type="submit">
                    <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                    Crear administrador
                </button>
            </form>

            <p class="gym-field__hint" style="text-align: center; margin-top: 14px">
                Este formulario se desactiva solo cuando existe una cuenta. Bórralo del servidor después de usarlo.
            </p>
        <?php endif; ?>

        <a class="gym-auth__back" href="login.php">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            Volver al inicio de sesión
        </a>
    </div>
</main>

<?php include __DIR__ . '/partials/foot.php'; ?>
