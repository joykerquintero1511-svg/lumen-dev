<?php
// =============================================================================
// config/db.php — Conexión a MySQL del sistema de gimnasio
// =============================================================================
// SEGURIDAD: aquí NO hay credenciales escritas. Se leen, en este orden:
//
//   1. Variables de entorno (recomendado en producción si el hosting lo permite):
//        GYM_DB_HOST, GYM_DB_NAME, GYM_DB_USER, GYM_DB_PASS
//
//   2. Archivo local config/local.php (fuera del control de versiones):
//        copia config/local.example.php → config/local.php y completa los datos.
//        gimnasio/.gitignore ya excluye ese archivo.
//
// Si no hay credenciales o la conexión falla, $pdo queda en null y el módulo
// entra en modo vista previa (el diseño se puede revisar con datos de ejemplo).
// =============================================================================

// El gimnasio está en Venezuela: las fechas de vencimiento se calculan en hora local.
date_default_timezone_set('America/Caracas');

// --- Credenciales: entorno > archivo local ----------------------------------
$configLocal = [];
$archivoLocal = __DIR__ . '/local.php';

if (is_file($archivoLocal)) {
    $cargado = require $archivoLocal;
    if (is_array($cargado)) {
        $configLocal = $cargado;
    }
}

$host     = (string) (getenv('GYM_DB_HOST') ?: ($configLocal['host'] ?? ''));
$dbname   = (string) (getenv('GYM_DB_NAME') ?: ($configLocal['name'] ?? ''));
$username = (string) (getenv('GYM_DB_USER') ?: ($configLocal['user'] ?? ''));

$passwordEnv = getenv('GYM_DB_PASS');
$password    = $passwordEnv !== false ? (string) $passwordEnv : (string) ($configLocal['pass'] ?? '');

// --- Conexión ----------------------------------------------------------------
$pdo           = null;
$errorConexion = null;

if ($host === '' || $dbname === '' || $username === '') {
    $errorConexion = 'Faltan las credenciales de MySQL. Copia config/local.example.php a config/local.php '
        . 'y completa los datos, o define las variables de entorno GYM_DB_*.';
} else {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Nunca se muestra la contraseña ni la ruta completa.
        $errorConexion = 'No se pudo conectar con la base de datos MySQL. Revisa config/local.php.';
        $pdo = null;
    }
}

// --- Comprobaciones de instalación -------------------------------------------
// Tablas que necesita el módulo para funcionar completo.
const GIMNASIO_TABLAS = ['socios', 'maquinas', 'sesiones_series', 'avisos', 'usuariosGim'];

/**
 * Devuelve las tablas del módulo que aún no existen en la base de datos.
 *
 * @return string[] Nombres de tablas faltantes (vacío = instalación completa).
 */
function tablasFaltantes(?PDO $pdo): array
{
    if ($pdo === null) {
        return GIMNASIO_TABLAS;
    }

    $faltantes = [];
    foreach (GIMNASIO_TABLAS as $tabla) {
        try {
            $stmt = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($tabla));
            if ($stmt->fetchColumn() === false) {
                $faltantes[] = $tabla;
            }
        } catch (PDOException $e) {
            $faltantes[] = $tabla;
        }
    }

    return $faltantes;
}

/** ¿La base de datos está conectada y con todas las tablas del módulo? */
function baseDatosLista(?PDO $pdo): bool
{
    return $pdo !== null && tablasFaltantes($pdo) === [];
}
