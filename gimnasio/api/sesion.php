<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

function rutaPorRol(string $rol): string {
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

function redirigirPorRol(string $rol): void {
    header('Location: ' . rutaPorRol($rol));
    exit;
}

function estaAutenticado(): bool {
    return !empty($_SESSION['usuario_id']) && !empty($_SESSION['rol']);
}

function requerirLogin(string $loginUrl = 'login.php'): void {
    if (!estaAutenticado()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

function requerirRol(array $rolesPermitidos): void {
    requerirLogin();
    $rolActual = strtolower((string) $_SESSION['rol']);
    $permitidosNormalizados = array_map('strtolower', $rolesPermitidos);

    if (!in_array($rolActual, $permitidosNormalizados, true)) {
        redirigirPorRol($rolActual);
    }
}

function iniciarSesionSocio(PDO $pdo, string $nombreSocio, string $rolElegido = 'usuario'): array {
    $nombreLimpio = trim($nombreSocio);
    if ($nombreLimpio === '') {
        return ['ok' => false, 'error' => 'Indica el nombre del socio o usuario.'];
    }

    $stmt = $pdo->prepare('SELECT id, nombre, horario_turno, vencimiento_cuota, asistencias_mes FROM socios WHERE nombre = :nombre LIMIT 1');
    $stmt->execute(['nombre' => $nombreLimpio]);
    $socio = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$socio) {
        return ['ok' => false, 'error' => 'No se encontró ese socio en la base de datos.'];
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $socio['id'];
    $_SESSION['nombre'] = (string) $socio['nombre'];
    $_SESSION['rol'] = strtolower(trim($rolElegido)) ?: 'usuario';
    $_SESSION['horario_turno'] = (string) ($socio['horario_turno'] ?? '');
    $_SESSION['vencimiento_cuota'] = (string) ($socio['vencimiento_cuota'] ?? '');
    $_SESSION['asistencias_mes'] = (int) ($socio['asistencias_mes'] ?? 0);

    return ['ok' => true, 'rol' => $_SESSION['rol']];
}

function cerrarSesion(string $destino = 'login.php'): void {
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
    header('Location: ' . $destino);
    exit;
}
