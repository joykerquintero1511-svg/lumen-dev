<?php
// procesar_contacto.php - Procesamiento y registro en MySQL (Spaceship)

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Método no permitido.',
    ]);
    exit;
}

// 1. Validar token CSRF
$tokenRecibido = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $tokenRecibido)) {
    http_response_code(403);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Sesión expirada o token inválido. Recarga la página e intenta de nuevo.',
    ]);
    exit;
}

// 2. Validar entradas
$nombre  = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$mensaje = trim($_POST['message'] ?? '');

if ($nombre === '' || mb_strlen($nombre) < 2) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Por favor ingresa un nombre válido.',
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Por favor ingresa un correo electrónico válido.',
    ]);
    exit;
}

if ($mensaje === '' || mb_strlen($mensaje) < 5) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Cuéntanos un poco más sobre tu proyecto antes de enviar.',
    ]);
    exit;
}

// 3. Calcular servicios y total desde el catálogo oficial en PHP
$idsSeleccionados = isset($_POST['servicios']) && is_array($_POST['servicios'])
    ? $_POST['servicios']
    : [];

$totalEstimado = 0.0;
$itemsElegidos = [];
$requiereEvaluacion = 0;

$mapaServicios = [];
foreach ($serviciosCotizador as $srv) {
    $mapaServicios[$srv['id']] = $srv;
}

foreach ($idsSeleccionados as $idSrv) {
    if (isset($mapaServicios[$idSrv])) {
        $srv = $mapaServicios[$idSrv];
        $itemsElegidos[] = $srv['nombre'];
        $totalEstimado += (float) $srv['precio'];
        if (!empty($srv['evaluar'])) {
            $requiereEvaluacion = 1;
        }
    }
}

$serviciosTexto = !empty($itemsElegidos) ? implode(', ', $itemsElegidos) : null;
$ipOrigen = $_SERVER['REMOTE_ADDR'] ?? null;

// 4. Insertar en MySQL (smsinhbchf_lumendev)
try {
    $pdo = obtenerConexionPDO();

    $stmt = $pdo->prepare("
        INSERT INTO mensajes_contacto
            (nombre, email, mensaje, servicios_seleccionados, total_estimado, requiere_evaluacion, ip_origen)
        VALUES
            (:nombre, :email, :mensaje, :servicios, :total, :evaluar, :ip)
    ");

    $stmt->execute([
        ':nombre'    => $nombre,
        ':email'     => $email,
        ':mensaje'   => $mensaje,
        ':servicios' => $serviciosTexto,
        ':total'     => $totalEstimado,
        ':evaluar'   => $requiereEvaluacion,
        ':ip'        => $ipOrigen,
    ]);

    $idInsertado = $pdo->lastInsertId();

    // Notificación opcional por correo desde el servidor
    $resumenServicios = $serviciosTexto
        ? "{$serviciosTexto} | Estimado: \${$totalEstimado}" . ($requiereEvaluacion ? " (+ previa evaluación)" : "")
        : "No seleccionados";

    $asunto = "Nuevo contacto #{$idInsertado} en LumenDev - {$nombre}";
    $cuerpo = "ID Registro: #{$idInsertado}\n"
            . "Nombre: {$nombre}\n"
            . "Correo: {$email}\n"
            . "Cotización: {$resumenServicios}\n\n"
            . "Mensaje:\n{$mensaje}\n";

    $cabeceras = "From: noreply@lumendev.one\r\n"
               . "Reply-To: {$email}\r\n"
               . "Content-Type: text/plain; charset=UTF-8\r\n";

    $correoEnviado = @mail($canalesContacto['correo_destino'], $asunto, $cuerpo, $cabeceras);

    echo json_encode([
        'ok'             => true,
        'registro_id'    => $idInsertado,
        'correo_enviado' => $correoEnviado,
        'mensaje'        => 'Gracias por enviar tu idea. Tu solicitud quedó registrada y me pondré en contacto contigo muy pronto.',
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Error al guardar en la base de datos. Verifica los permisos del usuario MySQL.',
    ]);
}