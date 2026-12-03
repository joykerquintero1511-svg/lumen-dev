<?php
// verificar_correo.php - Verifica el correo electrónico mediante código de 6 dígitos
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

$accion = $_POST['accion'] ?? 'verificar';
$email  = strtolower(trim($_POST['email'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Ingresa un correo electrónico válido.']);
    exit;
}

try {
    $pdo = obtenerConexionPDO();
    $stmt = $pdo->prepare('
        SELECT id, nombre, email_verificado, codigo_verificacion, verificacion_expira, activo
        FROM usuarios
        WHERE email = :email
        LIMIT 1
    ');
    $stmt->execute([':email' => $email]);
    $usuario = $stmt->fetch();

    if (!$usuario || !(int) $usuario['activo']) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'mensaje' => 'No se encontró una cuenta activa con ese correo.']);
        exit;
    }

    if ((int) $usuario['email_verificado'] === 1) {
        echo json_encode(['ok' => true, 'mensaje' => 'Tu correo ya está verificado. Ya puedes iniciar sesión.']);
        exit;
    }

    // Reenviar código por SMTP
    if ($accion === 'reenviar') {
        $nuevoCodigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $nuevoHash   = password_hash($nuevoCodigo, PASSWORD_DEFAULT);
        $nuevaExpira = date('Y-m-d H:i:s', time() + 86400);

        $stmtUpd = $pdo->prepare('
            UPDATE usuarios
            SET codigo_verificacion = :codigo_hash, verificacion_expira = :expira
            WHERE id = :id
        ');
        $stmtUpd->execute([
            ':codigo_hash' => $nuevoHash,
            ':expira'      => $nuevaExpira,
            ':id'          => (int) $usuario['id'],
        ]);

        if (!function_exists('enviarCorreoVerificacionSMTP') || !enviarCorreoVerificacionSMTP($email, (string) $usuario['nombre'], $nuevoCodigo)) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'mensaje' => 'No se pudo reenviar el código por SMTP. Revisa config.php.']);
            exit;
        }

        echo json_encode(['ok' => true, 'mensaje' => 'Se envió un nuevo código de verificación a tu correo.']);
        exit;
    }

    // Verificar código ingresado
    $codigoIngresado = preg_replace('/\s+/', '', (string) ($_POST['codigo'] ?? ''));
    if (!preg_match('/^\d{6}$/', $codigoIngresado)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'Ingresa un código numérico de 6 dígitos.']);
        exit;
    }

    if (empty($usuario['verificacion_expira']) || strtotime((string) $usuario['verificacion_expira']) < time()) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'El código ha expirado. Solicita uno nuevo.']);
        exit;
    }

    $hashGuardado = (string) ($usuario['codigo_verificacion'] ?? '');
    $esValido = false;

    if ($hashGuardado !== '') {
        if (password_verify($codigoIngresado, $hashGuardado)) {
            $esValido = true;
        } elseif (hash_equals($hashGuardado, hash('sha256', $codigoIngresado))) {
            $esValido = true;
        }
    }

    if (!$esValido) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'El código de verificación no es correcto.']);
        exit;
    }

    $stmtVerif = $pdo->prepare('
        UPDATE usuarios
        SET email_verificado = 1, codigo_verificacion = NULL, verificacion_expira = NULL
        WHERE id = :id
    ');
    $stmtVerif->execute([':id' => (int) $usuario['id']]);

    echo json_encode([
        'ok'      => true,
        'mensaje' => '¡Correo verificado! Ya puedes iniciar sesión con tu cuenta.',
    ]);
} catch (PDOException $e) {
    error_log('Error verificar_correo.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al verificar el correo en MySQL.']);
}