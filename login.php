<?php
// login.php - Inicio de sesión exigiendo correo verificado
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => 'Token de seguridad inválido. Recarga la página.']);
    exit;
}

$email    = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Completa tu correo y contraseña.']);
    exit;
}

try {
    $pdo = obtenerConexionPDO();
    $stmt = $pdo->prepare('
        SELECT id, nombre, email, password_hash, rol, acceso_pro, email_verificado, activo
        FROM usuarios
        WHERE email = :email
        LIMIT 1
    ');
    $stmt->execute([':email' => $email]);
    $usuario = $stmt->fetch();

    if (!$usuario || !(int) $usuario['activo'] || !password_verify($password, $usuario['password_hash'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'mensaje' => 'Correo o contraseña incorrectos.']);
        exit;
    }

    if ((int) $usuario['email_verificado'] !== 1) {
        http_response_code(403);
        echo json_encode([
            'ok'               => false,
            'requiere_verif'   => true,
            'email'            => $usuario['email'],
            'mensaje'          => 'Debes verificar tu correo electrónico antes de iniciar sesión.',
        ]);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id']     = (int) $usuario['id'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['usuario_email']  = $usuario['email'];
    $_SESSION['usuario_rol']    = $usuario['rol'];
    $_SESSION['usuario_pro']    = (int) $usuario['acceso_pro'];

    echo json_encode([
        'ok'         => true,
        'mensaje'    => 'Sesión iniciada correctamente.',
        'nombre'     => $usuario['nombre'],
        'rol'        => $usuario['rol'],
        'acceso_pro' => (int) $usuario['acceso_pro'],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al verificar las credenciales en MySQL.']);
}