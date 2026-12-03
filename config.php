<?php
// config.php - Conexión MySQL, sesión y envío SMTP para lumendev.one

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'smsinhbchf_lumendev');
define('DB_USER', 'smsinhbchf_lumendev828');
define('DB_PASS', 'Pcgamer64$2006');
define('DB_CHARSET', 'utf8mb4');

// Configuración SMTP gratuita con Gmail (Contraseña de aplicación)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 465);
define('SMTP_USER', 'lumendevintern251@gmail.com');
define('SMTP_PASS', 'amabsghbqqkabiur');
define('SMTP_FROM_NAME', 'LumenDev');

function obtenerConexionPDO(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $opciones = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
    }

    return $pdo;
}

function usuarioActual(): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }

    return [
        'id'         => (int) $_SESSION['usuario_id'],
        'nombre'     => $_SESSION['usuario_nombre'] ?? '',
        'email'      => $_SESSION['usuario_email'] ?? '',
        'rol'        => $_SESSION['usuario_rol'] ?? 'usuario',
        'acceso_pro' => (int) ($_SESSION['usuario_pro'] ?? 0),
    ];
}

function esAdmin(): bool
{
    $u = usuarioActual();
    return $u !== null && $u['rol'] === 'admin';
}

function tieneAccesoPro(): bool
{
    $u = usuarioActual();
    if ($u === null) {
        return false;
    }
    return ($u['rol'] === 'admin' || $u['rol'] === 'pro' || (int) $u['acceso_pro'] === 1);
}

function leerRespuestaSMTP($socket): string
{
    $respuesta = '';
    while ($linea = fgets($socket, 515)) {
        $respuesta .= $linea;
        if (isset($linea[3]) && $linea[3] === ' ') {
            break;
        }
    }
    return $respuesta;
}

function comandoSMTP($socket, string $comando, array $codigosEsperados): bool
{
    fwrite($socket, $comando . "\r\n");
    $respuesta = leerRespuestaSMTP($socket);
    $codigo = substr($respuesta, 0, 3);
    return in_array($codigo, $codigosEsperados, true);
}

function enviarCorreoVerificacionSMTP(string $destinatario, string $nombreDestinatario, string $codigo): bool
{
    if (!filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $contexto = stream_context_create([
        'ssl' => [
            'verify_peer'      => true,
            'verify_peer_name' => true,
            'allow_self_signed'=> false,
        ],
    ]);

    $socket = @stream_socket_client(
        'ssl://' . SMTP_HOST . ':' . SMTP_PORT,
        $errno,
        $errstr,
        15,
        STREAM_CLIENT_CONNECT,
        $contexto
    );

    if (!$socket) {
        error_log("SMTP conexión fallida ($errno): $errstr");
        return false;
    }

    stream_set_timeout($socket, 15);

    $saludo = leerRespuestaSMTP($socket);
    if (substr($saludo, 0, 3) !== '220') {
        fclose($socket);
        return false;
    }

    $hostLocal = $_SERVER['SERVER_NAME'] ?? 'lumendev.one';
    if (!comandoSMTP($socket, 'EHLO ' . $hostLocal, ['250'])) {
        fclose($socket);
        return false;
    }

    if (!comandoSMTP($socket, 'AUTH LOGIN', ['334'])) {
        fclose($socket);
        return false;
    }

    if (!comandoSMTP($socket, base64_encode(SMTP_USER), ['334'])) {
        fclose($socket);
        return false;
    }

    if (!comandoSMTP($socket, base64_encode(SMTP_PASS), ['235'])) {
        error_log('SMTP autenticación rechazada para ' . SMTP_USER);
        fclose($socket);
        return false;
    }

    if (!comandoSMTP($socket, 'MAIL FROM:<' . SMTP_USER . '>', ['250'])) {
        fclose($socket);
        return false;
    }

    if (!comandoSMTP($socket, 'RCPT TO:<' . $destinatario . '>', ['250', '251'])) {
        fclose($socket);
        return false;
    }

    if (!comandoSMTP($socket, 'DATA', ['354'])) {
        fclose($socket);
        return false;
    }

    $nombreLimpio = preg_replace('/[\r\n]+/', ' ', $nombreDestinatario);
    $asuntoCodificado = '=?UTF-8?B?' . base64_encode('Código de verificación - LumenDev') . '?=';
    $cuerpoTexto = "Hola {$nombreLimpio},\n\n"
        . "Tu código de verificación de 6 dígitos para LumenDev es:\n\n"
        . "{$codigo}\n\n"
        . "Este código vence en 15 minutos.\n"
        . "Si no solicitaste este registro, ignora este mensaje.";

    $cuerpoNormalizado = preg_replace("/\r\n|\r|\n/", "\r\n", $cuerpoTexto);
    if (substr($cuerpoNormalizado, 0, 1) === '.') {
        $cuerpoNormalizado = '.' . $cuerpoNormalizado;
    }

    $mensajeSMTP = "From: " . SMTP_FROM_NAME . " <" . SMTP_USER . ">\r\n"
        . "To: <{$destinatario}>\r\n"
        . "Subject: {$asuntoCodificado}\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $cuerpoNormalizado . "\r\n.";

    if (!comandoSMTP($socket, $mensajeSMTP, ['250'])) {
        fclose($socket);
        return false;
    }

    comandoSMTP($socket, 'QUIT', ['221']);
    fclose($socket);
    return true;
}

$serviciosCotizador = [
    [
        'id'      => 'landing_page',
        'nombre'  => 'Diseño de Landing Page',
        'precio'  => 150,
        'evaluar' => false,
    ],
    [
        'id'      => 'rediseno_logo',
        'nombre'  => 'Rediseño de Logotipo',
        'precio'  => 80,
        'evaluar' => false,
    ],
    [
        'id'      => 'sistema_medida',
        'nombre'  => 'Desarrollo de Sistema Web a Medida',
        'precio'  => 0,
        'evaluar' => true,
    ],
    [
        'id'      => 'mantenimiento_mensual',
        'nombre'  => 'Mantenimiento Web Mensual',
        'precio'  => 50,
        'evaluar' => false,
    ],
];

$canalesContacto = [
    'correo_destino' => 'contacto@lumendev.one',
    'whatsapp_url'   => 'https://wa.me/584125438885?text=Hola%20LumenDev,%20quisiera%20cotizar%20un%20proyecto%20para%20mi%20empresa%20',
    'instagram_url'  => 'https://www.instagram.com/lumen.dev?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',
    'tiktok_url'     => '#tiktok#',
];