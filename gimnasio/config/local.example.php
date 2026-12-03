<?php
// =============================================================================
// config/local.example.php — PLANTILLA de credenciales
// =============================================================================
// 1. Copia este archivo como  config/local.php
// 2. Completa tus datos reales (los mismos de cPanel → Bases de datos MySQL).
// 3. NO subas config/local.php al repositorio: gimnasio/.gitignore lo excluye.
//
// Alternativa sin archivo: define las variables de entorno
//   GYM_DB_HOST, GYM_DB_NAME, GYM_DB_USER, GYM_DB_PASS
// Las variables de entorno tienen prioridad sobre este archivo.
// =============================================================================

return [
    'host' => 'localhost',
    'name' => 'tu_base_de_datos',
    'user' => 'tu_usuario_mysql',
    'pass' => 'TU_CONTRASENA_AQUI',
];
