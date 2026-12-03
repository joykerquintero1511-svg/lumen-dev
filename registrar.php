<?php
// registrar.php - Registro de usuario con código de verificación por SMTP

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

if ($nombre === '' || mb_strlen($nombre) > 150) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Ingresa un nombre o empresa válido.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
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
        if ((int) $existente['email_verificado'] === 1) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'Ese correo ya está registrado y verificado.']);
            exit;
        }

        $codigoPlano = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $codigoHash  = password_hash($codigoPlano, PASSWORD_DEFAULT);
        $expira      = (new DateTime('+15 minutes'))->format('Y-m-d H:i:s');
        $passHash    = password_hash($password, PASSWORD_DEFAULT);

        $stmtUpd = $pdo->prepare('
            UPDATE usuarios
            SET nombre = :nombre,
                password_hash = :password_hash,
                codigo_verificacion = :codigo,
                verificacion_expira = :expira
            WHERE id = :id
        ');
        $stmtUpd->execute([
            ':nombre'        => $nombre,
            ':password_hash' => $passHash,
            ':codigo'        => $codigoHash,
            ':expira'        => $expira,
            ':id'            => (int) $existente['id'],
        ]);
    } else {
        $codigoPlano = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $codigoHash  = password_hash($codigoPlano, PASSWORD_DEFAULT);
        $expira      = (new DateTime('+15 minutes'))->format('Y-m-d H:i:s');
        $passHash    = password_hash($password, PASSWORD_DEFAULT);

        $stmtIns = $pdo->prepare('
            INSERT INTO usuarios (
                nombre, email, password_hash, rol, acceso_pro,
                email_verificado, codigo_verificacion, verificacion_expira, activo
            ) VALUES (
                :nombre, :email, :password_hash, :rol, :acceso_pro,
                0, :codigo, :expira, 1
            )
        ');
        $stmtIns->execute([
            ':nombre'        => $nombre,
            ':email'         => $email,
            ':password_hash' => $passHash,
            ':rol'           => 'usuario',
            ':acceso_pro'    => 0,
            ':codigo'        => $codigoHash,
            ':expira'        => $expira,
        ]);
    }

    $enviado = enviarCorreoVerificacionSMTP($email, $nombre, $codigoPlano);

    if (!$enviado) {
        echo json_encode([
            'ok'               => true,
            'requiere_verif'   => true,
            'email'            => $email,
            'mensaje'          => 'Cuenta registrada, pero no se pudo enviar el correo ahora. Pulsa "Reenviar" en la siguiente pantalla.',
        ]);
        exit;
    }

    echo json_encode([
        'ok'             => true,
        'requiere_verif' => true,
        'email'          => $email,
        'mensaje'        => 'Cuenta creada. Te enviamos un código de 6 dígitos a tu correo.',
    ]);
} catch (PDOException $e) {
    error_log('Error registrar.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al registrar la cuenta en MySQL.']);
}