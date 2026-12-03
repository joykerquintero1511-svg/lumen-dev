<?php
// =============================================================================
// config/db.php — Conexión a MySQL del sistema de gimnasio
// =============================================================================
// Este archivo se incluye desde todas las páginas del módulo.
//
// Diferencia importante con la versión anterior: si la base de datos no
// responde, el módulo NO muere con un `die()`. Deja $pdo = null y guarda el
// motivo en $errorConexion para que la interfaz pueda mostrarse en "vista
// previa" con datos de ejemplo (y así se puede revisar el diseño sin BD).
// =============================================================================

// El gimnasio está en Venezuela: las fechas de vencimiento se calculan en hora local.
date_default_timezone_set('America/Caracas');

// --- Credenciales ------------------------------------------------------------
// Se pueden sobrescribir con variables de entorno (útil en producción):
//   GYM_DB_HOST, GYM_DB_NAME, GYM_DB_USER, GYM_DB_PASS
$host     = getenv('GYM_DB_HOST') ?: 'localhost';
$dbname   = getenv('GYM_DB_NAME') ?: 'smsinhbchf_lumendev';
$username = getenv('GYM_DB_USER') ?: 'smsinhbchf_lumendev828';
$password = getenv('GYM_DB_PASS') ?: 'Pcgamer64$2006';

// --- Conexión ----------------------------------------------------------------
$pdo           = null;
$errorConexion = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // No mostramos la contraseña ni la ruta completa: solo un mensaje claro.
    $errorConexion = 'No se pudo conectar con la base de datos MySQL.';
    $pdo = null;
}

// --- Comprobaciones de instalación -------------------------------------------
// Tablas que necesita el módulo para funcionar completo.
const GIMNASIO_TABLAS = ['socios', 'maquinas', 'avisos', 'sesiones_series'];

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
