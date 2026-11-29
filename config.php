<?php
// config.php - Conexión MySQL y gestión de sesión para lumendev.one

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