<?php
// config.php - Configuración y conexión MySQL para lumendev.one

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Token CSRF para proteger el formulario de contacto
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Credenciales MySQL en Spaceship
define('DB_HOST', 'localhost');
define('DB_NAME', 'smsinhbchf_lumendev');
define('DB_USER', 'smsinhbchf_lumendev828');
define('DB_PASS', 'Pcgamer64$2006');
define('DB_CHARSET', 'utf8mb4');

/**
 * Obtiene la conexión PDO y asegura que la tabla exista
 */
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

        // Crear tabla de contactos y cotizaciones si aún no existe
        $sqlTabla = "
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
        ";
        $pdo->exec($sqlTabla);
    }

    return $pdo;
}

// Catálogo de servicios del cotizador (fuente única en el servidor)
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

// Canales de contacto de LumenDev
$canalesContacto = [
    'correo_destino' => 'contacto@lumendev.one',
    'whatsapp_url'   => 'https://wa.me/584125438885?text=Hola%20LumenDev,%20quisiera%20cotizar%20un%20proyecto%20para%20mi%20empresa%20',
    'instagram_url'  => 'https://www.instagram.com/lumen.dev?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',
    'tiktok_url'     => '#tiktok#',
];