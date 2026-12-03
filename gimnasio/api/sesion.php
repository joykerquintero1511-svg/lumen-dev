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
    return !empty($_SESSION['usuario_id']) || !empty($_SESSION['preview']);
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
 * Inicia la sesión de un socio buscándolo por nombre.
 *
 * @return array{ok:bool, error?:string, rol?:string, preview?:bool}
 */
function iniciarSesionSocio(?PDO $pdo, string $nombreSocio, string $rolElegido = 'usuario'): array
{
    $nombreLimpio = trim($nombreSocio);
    if ($nombreLimpio === '') {
        return ['ok' => false, 'error' => 'Indica el nombre del socio o usuario.'];
    }

    $rol = strtolower(trim($rolElegido));
    if (!in_array($rol, ['usuario', 'entrenador', 'administrador'], true)) {
        $rol = 'usuario';
    }

    // --- Modo vista previa: no hay base de datos instalada -------------------
    if ($pdo === null) {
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
        $_SESSION['usuario_id']        = 0;
        $_SESSION['nombre']            = $nombreLimpio;
        $_SESSION['rol']               = $rol;
        $_SESSION['horario_turno']     = $demo['socio']['horario_turno'];
        $_SESSION['vencimiento_cuota'] = $demo['socio']['vencimiento_cuota'];
        $_SESSION['asistencias_mes']   = $demo['socio']['asistencias_mes'];
        $_SESSION['preview']           = true;

        return ['ok' => true, 'rol' => $rol, 'preview' => true];
    }

    // --- Modo normal: el socio existe en MySQL -------------------------------
    try {
        $stmt = $pdo->prepare(
            'SELECT id, nombre, horario_turno, vencimiento_cuota, asistencias_mes
               FROM socios
              WHERE nombre = :nombre
              LIMIT 1'
        );
        $stmt->execute(['nombre' => $nombreLimpio]);
        $socio = $stmt->fetch();
    } catch (PDOException $e) {
        return ['ok' => false, 'error' => 'No se pudo consultar la base de datos. Intenta de nuevo.'];
    }

    if (!$socio) {
        return ['ok' => false, 'error' => 'No se encontró ese socio en la base de datos.'];
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id']        = (int) $socio['id'];
    $_SESSION['nombre']            = (string) $socio['nombre'];
    $_SESSION['rol']               = $rol;
    $_SESSION['horario_turno']     = (string) ($socio['horario_turno'] ?? '');
    $_SESSION['vencimiento_cuota'] = (string) ($socio['vencimiento_cuota'] ?? '');
    $_SESSION['asistencias_mes']   = (int) ($socio['asistencias_mes'] ?? 0);
    $_SESSION['preview']           = false;

    return ['ok' => true, 'rol' => $rol, 'preview' => false];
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
