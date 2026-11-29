<?php
// registrar.php - Registro de nuevas cuentas en MySQL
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
    echo json_encode(['ok' => false, 'mensaje' => 'Token CSRF inválido. Recarga la página.']);
    exit;
}

$nombre   = trim($_POST['nombre'] ?? '');
$email    = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if ($nombre === '' || mb_strlen($nombre) < 2) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Ingresa tu nombre o el de tu empresa.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Ingresa un correo electrónico válido.']);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'La contraseña debe tener al menos 6 caracteres.']);
    exit;
}

try {
    $pdo = obtenerConexionPDO();

    $stmtCheck = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
    $stmtCheck->execute([':email' => $email]);
    if ($stmtCheck->fetch()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'mensaje' => 'Ya existe una cuenta registrada con ese correo.']);
        exit;
    }

    // Si es el primer usuario de toda la tabla, le damos rol admin automáticamente para que puedas entrar de inmediato;
    // los siguientes se registran como 'usuario' estándar.
    $totalUsuarios = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $rolInicial = ($totalUsuarios === 0) ? 'admin' : 'usuario';
    $proInicial = ($rolInicial === 'admin') ? 1 : 0;

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmtInsert = $pdo->prepare('
        INSERT INTO usuarios (nombre, email, password_hash, rol, acceso_pro, activo)
        VALUES (:nombre, :email, :hash, :rol, :pro, 1)
    ');
    $stmtInsert->execute([
        ':nombre' => $nombre,
        ':email'  => $email,
        ':hash'   => $hash,
        ':rol'    => $rolInicial,
        ':pro'    => $proInicial,
    ]);

    $nuevoId = (int) $pdo->lastInsertId();

    session_regenerate_id(true);
    $_SESSION['usuario_id']     = $nuevoId;
    $_SESSION['usuario_nombre'] = $nombre;
    $_SESSION['usuario_email']  = $email;
    $_SESSION['usuario_rol']    = $rolInicial;
    $_SESSION['usuario_pro']    = $proInicial;

    echo json_encode([
        'ok'         => true,
        'mensaje'    => 'Cuenta creada correctamente. Bienvenido a LumenDev.',
        'rol'        => $rolInicial,
        'acceso_pro' => $proInicial,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al registrar la cuenta en la base de datos.']);
}