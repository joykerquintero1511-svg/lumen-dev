<?php
// =============================================================================
// api/sesion.php — Sesión y control de acceso del gimnasio
// =============================================================================
// Se incluye al principio de todas las páginas del módulo.
// Expone: rutaPorRol(), redirigirPorRol(), estaAutenticado(), requerirLogin(),
// requerirRol(), iniciarSesionSocio() y cerrarSesion().
//
// Nota: si la base de datos no está instalada, iniciarSesionSocio() permite
// entrar con uno de los socios de demostración (modo vista previa) para que el
// diseño se pueda revisar. Esa sesión queda marcada con $_SESSION['preview'].
// =============================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/datos.php';

// -----------------------------------------------------------------------------
// Protección CSRF (formularios y llamadas al API del Paso 2)
// -----------------------------------------------------------------------------
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function csrfValido(?string $token): bool
{
    $esperado = (string) ($_SESSION['csrf_token'] ?? '');

    return is_string($token) && $esperado !== '' && hash_equals($esperado, $token);
}

/** Campo oculto listo para pegar dentro de un <form>. */
function csrfCampo(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

// -----------------------------------------------------------------------------
// Mensajes flash (sobreviven a una redirección del patrón POST → Redirect → GET)
// -----------------------------------------------------------------------------
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['gym_flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

/** @return array{tipo:string, mensaje:string}|null */
function tomarFlash(): ?array
{
    $flash = $_SESSION['gym_flash'] ?? null;
    unset($_SESSION['gym_flash']);

    return is_array($flash) ? $flash : null;
}

// -----------------------------------------------------------------------------
// Rutas por rol
// -----------------------------------------------------------------------------
function rutaPorRol(string $rol): string
{
    switch (strtolower(trim($rol))) {
        case 'administrador':
        case 'admin':
            return 'admin.php';
        case 'entrenador':
        case 'coach':
            return 'entrenador.php';
        case 'usuario':
        case 'socio':
        default:
            return 'index.php';
    }
}

function redirigirPorRol(string $rol): void
{
    header('Location: ' . rutaPorRol($rol));
    exit;
}

function redirigir(string $destino): void
{
    header('Location: ' . $destino);
    exit;
}

// -----------------------------------------------------------------------------
// Estado de la sesión
// -----------------------------------------------------------------------------
function estaAutenticado(): bool
{
    return !empty($_SESSION['autenticado']) || !empty($_SESSION['preview']);
}

function requerirLogin(string $loginUrl = 'login.php'): void
{
    if (!estaAutenticado()) {
        redirigir($loginUrl);
    }
}

/** Roles aceptados: 'admin' equivale a 'administrador'; 'socio' a 'usuario'. */
function requerirRol(array $rolesPermitidos): void
{
    requerirLogin();

    $mapa = [
        'admin'         => 'administrador',
        'administrador' => 'administrador',
        'coach'         => 'entrenador',
        'entrenador'    => 'entrenador',
        'socio'         => 'usuario',
        'usuario'       => 'usuario',
    ];

    $rolActual = strtolower((string) ($_SESSION['rol'] ?? 'usuario'));
    $rolActual = $mapa[$rolActual] ?? 'usuario';

    $permitidos = array_map(static function (string $rol) use ($mapa): string {
        $rol = strtolower($rol);

        return $mapa[$rol] ?? $rol;
    }, $rolesPermitidos);

    if (!in_array($rolActual, $permitidos, true)) {
        redirigirPorRol($rolActual);
    }
}

/** Datos del usuario conectado, armados desde la sesión (sin consultar BD). */
function usuarioSesion(): array
{
    return [
        'id'                => (int) ($_SESSION['usuario_id'] ?? 0),
        'cuenta_id'         => (int) ($_SESSION['cuenta_id'] ?? 0),
        'email'             => (string) ($_SESSION['email'] ?? ''),
        'nombre'            => (string) ($_SESSION['nombre'] ?? ''),
        'rol'               => strtolower((string) ($_SESSION['rol'] ?? 'usuario')),
        'horario_turno'     => (string) ($_SESSION['horario_turno'] ?? ''),
        'vencimiento_cuota' => (string) ($_SESSION['vencimiento_cuota'] ?? ''),
        'asistencias_mes'   => (int) ($_SESSION['asistencias_mes'] ?? 0),
        'preview'           => !empty($_SESSION['preview']),
    ];
}

// -----------------------------------------------------------------------------
// Inicio / cierre de sesión
// -----------------------------------------------------------------------------
/**
 * Acceso de DEMOSTRACIÓN por nombre + rol.
 *
 * Solo se permite en modo vista previa (sin base de datos). Con MySQL instalado
 * el acceso es por correo y contraseña con iniciarSesionCuenta(); este método
 * se niega para evitar que alguien elija un rol sin autenticarse.
 *
 * @return array{ok:bool, error?:string, rol?:string, preview?:bool}
 */
function iniciarSesionSocio(?PDO $pdo, string $nombreSocio, string $rolElegido = 'usuario'): array
{
    if ($pdo !== null) {
        return [
            'ok'    => false,
            'error' => 'El acceso de demostración está desactivado. Inicia sesión con tu correo y contraseña.',
        ];
    }

    $nombreLimpio = trim($nombreSocio);
    if ($nombreLimpio === '') {
        return ['ok' => false, 'error' => 'Indica el nombre del socio o usuario.'];
    }

    $rol = strtolower(trim($rolElegido));
    if (!in_array($rol, ['usuario', 'entrenador', 'administrador'], true)) {
        $rol = 'usuario';
    }

    $demo = datosVistaPrevia();

    $nombresDemo = [$demo['socio']['nombre'], 'María Fernández'];
    $coincide = false;
    foreach ($nombresDemo as $nombreDemo) {
        if (mb_strtolower($nombreDemo, 'UTF-8') === mb_strtolower($nombreLimpio, 'UTF-8')) {
            $coincide = true;
            break;
        }
    }

    if (!$coincide) {
        return [
            'ok'    => false,
            'error' => 'La base de datos no está instalada. En vista previa puedes entrar con “Socio Demo”.',
        ];
    }

    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['autenticado']        = true;
    $_SESSION['usuario_id']         = 0;
    $_SESSION['cuenta_id']          = 0;
    $_SESSION['nombre']             = $nombreLimpio;
    $_SESSION['rol']                = $rol;
    $_SESSION['horario_turno']      = (string) $demo['socio']['horario_turno'];
    $_SESSION['vencimiento_cuota']  = (string) $demo['socio']['vencimiento_cuota'];
    $_SESSION['asistencias_mes']    = (int) $demo['socio']['asistencias_mes'];
    $_SESSION['preview']            = true;

    return ['ok' => true, 'rol' => $rol, 'preview' => true];
}

/**
 * Autenticación REAL contra la tabla `usuariosGim`.
 *
 * - Verifica la contraseña con password_verify() (hash guardado con password_hash()).
 * - El rol se toma de la base de datos, nunca del formulario.
 * - Un rol `usuario` debe tener su ficha de socio vinculada y activa.
 *
 * @return array{ok:bool, error?:string, rol?:string}
 */
function iniciarSesionCuenta(?PDO $pdo, string $email, string $password): array
{
    if ($pdo === null) {
        return ['ok' => false, 'error' => 'La base de datos no está instalada. Revisa instalar.php.'];
    }

    $email = mb_strtolower(trim($email), 'UTF-8');

    if ($email === '' || $password === '') {
        return ['ok' => false, 'error' => 'Completa tu correo y contraseña.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'El correo electrónico no es válido.'];
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT id, email, password_hash, nombre, rol, socio_id, activo
               FROM usuariosGim
              WHERE email = :email
              LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $cuenta = $stmt->fetch();
    } catch (PDOException $e) {
        return ['ok' => false, 'error' => 'No se pudo consultar la base de datos. Intenta de nuevo.'];
    }

    // Mensaje genérico: no se revela si el correo existe o no.
    if ($cuenta === false || !password_verify($password, (string) $cuenta['password_hash'])) {
        return ['ok' => false, 'error' => 'Correo o contraseña incorrectos.'];
    }

    if ((int) ($cuenta['activo'] ?? 1) !== 1) {
        return ['ok' => false, 'error' => 'Tu cuenta está desactivada. Consulta en recepción.'];
    }

    $rol = mb_strtolower((string) ($cuenta['rol'] ?? 'usuario'), 'UTF-8');
    if (!in_array($rol, ['administrador', 'entrenador', 'usuario'], true)) {
        $rol = 'usuario';
    }

    $socioId = (int) ($cuenta['socio_id'] ?? 0);
    $socio   = null;

    if ($rol === 'usuario') {
        if ($socioId <= 0) {
            return ['ok' => false, 'error' => 'Tu cuenta no tiene una ficha de socio vinculada. Consulta en recepción.'];
        }

        try {
            $stmt = $pdo->prepare('SELECT * FROM socios WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $socioId]);
            $socio = $stmt->fetch();
        } catch (PDOException $e) {
            return ['ok' => false, 'error' => 'No se pudo consultar tu ficha de socio.'];
        }

        if ($socio === false || $socio === null) {
            return ['ok' => false, 'error' => 'Tu ficha de socio no existe. Consulta en recepción.'];
        }

        if (array_key_exists('activo', $socio) && (int) $socio['activo'] !== 1) {
            return ['ok' => false, 'error' => 'Tu cuenta está inactiva. Consulta en recepción para reactivarla.'];
        }
    }

    // Rehash transparente si cambia el algoritmo por defecto de PHP.
    if (password_needs_rehash((string) $cuenta['password_hash'], PASSWORD_DEFAULT)) {
        try {
            $stmt = $pdo->prepare('UPDATE usuariosGim SET password_hash = :hash WHERE id = :id');
            $stmt->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => (int) $cuenta['id']]);
        } catch (PDOException $e) {
            // No es crítico: se mantiene el hash anterior.
        }
    }

    session_regenerate_id(true);
    $_SESSION = [];

    $_SESSION['autenticado']       = true;
    $_SESSION['cuenta_id']         = (int) $cuenta['id'];
    $_SESSION['email']             = (string) $cuenta['email'];
    $_SESSION['rol']               = $rol;
    $_SESSION['nombre']            = (string) ($socio['nombre'] ?? $cuenta['nombre']);
    $_SESSION['usuario_id']        = $rol === 'usuario' ? $socioId : 0;
    $_SESSION['horario_turno']     = (string) ($socio['horario_turno'] ?? '');
    $_SESSION['vencimiento_cuota'] = (string) ($socio['vencimiento_cuota'] ?? '');
    $_SESSION['asistencias_mes']   = (int) ($socio['asistencias_mes'] ?? 0);
    $_SESSION['preview']           = false;

    try {
        $stmt = $pdo->prepare('UPDATE usuariosGim SET ultimo_acceso = :ahora WHERE id = :id');
        $stmt->execute(['ahora' => date('Y-m-d H:i:s'), 'id' => (int) $cuenta['id']]);
    } catch (PDOException $e) {
        // Dato informativo: si falla no se bloquea el acceso.
    }

    return ['ok' => true, 'rol' => $rol];
}

function cerrarSesion(string $destino = 'login.php'): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    redirigir($destino);
}
