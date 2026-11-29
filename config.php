<?php
// config.php - Configuración, conexión MySQL, sesiones y roles para lumendev.one

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Credenciales MySQL en Spaceship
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

        // Tabla de mensajes y cotizaciones
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS mensajes_contacto (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(150) NOT NULL,
                email VARCHAR(180) NOT NULL,
                mensaje TEXT NOT NULL,
                servicios_seleccionados TEXT NULL,
                total_estimado DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                requiere_evaluacion TINYINT(1) NOT NULL DEFAULT 0,
                ip_origen VARCHAR(45) NULL,
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Tabla de usuarios con soporte para roles y acceso PRO
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS usuarios (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(150) NOT NULL,
                email VARCHAR(180) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                rol ENUM('usuario', 'pro', 'admin') NOT NULL DEFAULT 'usuario',
                acceso_pro TINYINT(1) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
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

// Catálogo de servicios del cotizador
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