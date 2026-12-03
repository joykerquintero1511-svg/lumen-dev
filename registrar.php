<?php
// registrar.php - Registro seguro con verificación de correo y rol fijo 'usuario'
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

if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'La contraseña debe tener al menos 8 caracteres.']);
    exit;
}

try {
    $pdo = obtenerConexionPDO();

    $stmtCheck = $pdo->prepare('SELECT id, email_verificado FROM usuarios WHERE email = :email LIMIT 1');
    $stmtCheck->execute([':email' => $email]);
    $existente = $stmtCheck->fetch();

    if ($existente) {
        http_response_code(409);
        $msg = ((int) $existente['email_verificado'] === 1)
            ? 'Ese correo ya está registrado. Inicia sesión.'
            : 'Ese correo ya está registrado pero aún no ha sido verificado.';
        echo json_encode(['ok' => false, 'mensaje' => $msg]);
        exit;
    }

    // Código de 6 dígitos y expiración en 24 horas
    $codigo = (string) random_int(100000, 999999);
    $hashCodigo = hash('sha256', $codigo);
    $expira = date('Y-m-d H:i:s', time() + 86400);
    $hashPassword = password_hash($password, PASSWORD_DEFAULT);

    // Rol y acceso PRO siempre fijos al registrarse
    $stmt = $pdo->prepare('
        INSERT INTO usuarios
            (nombre, email, password_hash, rol, acceso_pro, email_verificado, codigo_verificacion, verificacion_expira, activo)
        VALUES
            (:nombre, :email, :password_hash, \'usuario\', 0, 0, :codigo_hash, :expira, 1)
    ');
    $stmt->execute([
        ':nombre'        => $nombre,
        ':email'         => $email,
        ':password_hash' => $hashPassword,
        ':codigo_hash'   => $hashCodigo,
        ':expira'        => $expira,
    ]);

    $asunto = 'Verifica tu cuenta en LumenDev';
    $cuerpo = "Hola {$nombre},\n\n"
            . "Tu código de verificación para activar tu cuenta en LumenDev es:\n\n"
            . "Código: {$codigo}\n\n"
            . "Este código vence en 24 horas. Si no solicitaste esta cuenta, ignora este mensaje.\n";

    $cabeceras = "From: no-reply@lumendev.one\r\n"
               . "Reply-To: contacto@lumendev.one\r\n"
               . "Content-Type: text/plain; charset=UTF-8\r\n";

    $enviado = @mail($email, $asunto, $cuerpo, $cabeceras);

    echo json_encode([
        'ok'              => true,
        'requiere_verif'  => true,
        'email'           => $email,
        'correo_enviado'  => $enviado,
        'mensaje'         => 'Cuenta creada. Revisa tu correo e ingresa el código de 6 dígitos para verificarla.',
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al registrar la cuenta en MySQL.']);
}