<?php
// =============================================================================
// instalar.php — Estado de la instalación del sistema de gimnasio
// =============================================================================
// Página de diagnóstico: comprueba PHP, la extensión de MySQL, la conexión y
// que existan las 4 tablas del módulo. Muestra el SQL listo para pegar en
// phpMyAdmin y lo copia al portapapeles con un clic.
//
// SEGURIDAD: cuando el gimnasio esté en producción, borra este archivo.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

$usuario   = estaAutenticado() ? usuarioSesion() : null;
$conectado = $pdo !== null;
$faltantes = tablasFaltantes($pdo);
$lista     = baseDatosLista($pdo);

// Conteo de filas por tabla (solo si existe).
$conteos = [];
foreach (GIMNASIO_TABLAS as $tabla) {
    if ($conectado && !in_array($tabla, $faltantes, true)) {
        try {
            $conteos[$tabla] = (int) $pdo->query('SELECT COUNT(*) FROM ' . $tabla)->fetchColumn();
        } catch (PDOException $e) {
            $conteos[$tabla] = null;
        }
    }
}

$phpOk    = version_compare(PHP_VERSION, '7.4.0', '>=');
$mysqlOk  = extension_loaded('pdo_mysql');
$rutaSql  = __DIR__ . '/sql/gimnasio.sql';
$sqlTexto = is_readable($rutaSql) ? (string) file_get_contents($rutaSql) : '';

// ¿Ya hay cuentas de acceso? Sirve para ofrecer el creador de la primera cuenta.
$hayCuentas = null;
if ($conectado && !in_array('usuariosGim', $faltantes, true)) {
    try {
        $hayCuentas = (int) $pdo->query('SELECT COUNT(*) FROM usuariosGim')->fetchColumn();
    } catch (PDOException $e) {
        $hayCuentas = null;
    }
}

$descripcionTabla = [
    'socios'          => 'Datos del socio: nombre, turno, cuota y asistencias.',
    'maquinas'        => 'Equipos del salón, su código QR y músculos que trabajan.',
    'sesiones_series' => 'Series y repeticiones que registra cada socio.',
    'avisos'          => 'Recordatorios de pago y novedades del salón.',
    'usuariosGim'     => 'Cuentas de acceso: correo, contraseña (hash) y rol.',
];

$titulo = 'Estado del sistema';
$activo = 'instalar';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/topbar.php';
?>
<main class="gym-main" id="contenido">

    <section class="gym-section" style="margin-top: 0">
        <div class="gym-section__head">
            <div>
                <p class="gym-eyebrow">Diagnóstico</p>
                <h1 class="gym-title">Estado de la instalación</h1>
                <p class="gym-subtitle">
                    Comprobación de PHP, conexión MySQL y tablas del sistema de gimnasio.
                    Cuando todo esté en verde, el panel dejará de mostrar datos de ejemplo.
                </p>
            </div>
            <?php if ($lista): ?>
                <span class="gym-pill gym-pill--success">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    Todo listo
                </span>
            <?php else: ?>
                <span class="gym-pill gym-pill--warning">
                    <i class="fa-solid fa-hourglass-half" aria-hidden="true"></i>
                    Instalación pendiente
                </span>
            <?php endif; ?>
        </div>

        <div class="gym-install-grid">

            <!-- Columna de comprobaciones -->
            <div class="gym-panel">
                <h2 class="gym-title" style="font-size: 1.15rem">Comprobaciones</h2>

                <div style="margin-top: 16px; display: grid; gap: 8px">
                    <div class="gym-check <?= $phpOk ? 'gym-check--ok' : 'gym-check--fail' ?>">
                        <span class="gym-check__icon"><i class="fa-solid <?= $phpOk ? 'fa-check' : 'fa-xmark' ?>" aria-hidden="true"></i></span>
                        <div>
                            <strong>PHP <?= e(PHP_VERSION) ?></strong>
                            <small>Se requiere PHP 7.4 o superior.</small>
                        </div>
                    </div>

                    <div class="gym-check <?= $mysqlOk ? 'gym-check--ok' : 'gym-check--fail' ?>">
                        <span class="gym-check__icon"><i class="fa-solid <?= $mysqlOk ? 'fa-check' : 'fa-xmark' ?>" aria-hidden="true"></i></span>
                        <div>
                            <strong>Extensión PDO MySQL</strong>
                            <small>Es la que usa el sistema para hablar con la base de datos.</small>
                        </div>
                    </div>

                    <div class="gym-check <?= $conectado ? 'gym-check--ok' : 'gym-check--fail' ?>">
                        <span class="gym-check__icon"><i class="fa-solid <?= $conectado ? 'fa-check' : 'fa-xmark' ?>" aria-hidden="true"></i></span>
                        <div>
                            <strong>Conexión a la base de datos</strong>
                            <small>
                                <?php if ($conectado): ?>
                                    Conectado a <span class="gym-code"><?= e((string) $dbname) ?></span> en <span class="gym-code"><?= e((string) $host) ?></span>.
                                <?php else: ?>
                                    <?= e((string) ($errorConexion ?? 'No se pudo conectar.')) ?>
                                    Revisa las credenciales en <span class="gym-code">config/db.php</span>.
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>

                    <?php foreach (GIMNASIO_TABLAS as $tabla): ?>
                        <?php
                        $existe = $conectado && !in_array($tabla, $faltantes, true);
                        $datos  = $conteos[$tabla] ?? null;
                        ?>
                        <div class="gym-check <?= $existe ? 'gym-check--ok' : 'gym-check--fail' ?>">
                            <span class="gym-check__icon"><i class="fa-solid <?= $existe ? 'fa-check' : 'fa-xmark' ?>" aria-hidden="true"></i></span>
                            <div>
                                <strong>Tabla <?= e($tabla) ?></strong>
                                <small>
                                    <?= e($descripcionTabla[$tabla] ?? '') ?>
                                    <?php if ($existe && $datos !== null): ?>
                                        · <strong><?= (int) $datos ?> registros</strong>
                                    <?php elseif (!$existe): ?>
                                        · falta por crear
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($lista): ?>
                    <div class="gym-alert gym-alert--info" style="margin-top: 18px">
                        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                        <span>
                            Instalación completa. <strong>Borra este archivo</strong>
                            (<span class="gym-code">instalar.php</span>) del servidor cuando termines
                            de comprobar, para no exponer información del sistema.
                        </span>
                    </div>

                    <div class="gym-placeholder__actions" style="justify-content: flex-start; margin-top: 20px">
                        <?php if ($hayCuentas === 0): ?>
                            <a class="gym-btn gym-btn--primary" href="crear_admin.php">
                                <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                                Crear primera cuenta
                            </a>
                            <a class="gym-btn gym-btn--ghost" href="login.php">
                                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                                Ir al login
                            </a>
                        <?php else: ?>
                            <a class="gym-btn gym-btn--primary" href="login.php">
                                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                                Entrar al sistema
                            </a>
                            <a class="gym-btn gym-btn--ghost" href="index.php">
                                <i class="fa-solid fa-house" aria-hidden="true"></i>
                                Ir al panel
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Columna de instrucciones -->
            <div class="gym-panel">
                <h2 class="gym-title" style="font-size: 1.15rem">Cómo importar las tablas</h2>
                <p class="gym-subtitle" style="margin-top: 8px">
                    La base <span class="gym-code"><?= e((string) $dbname) ?></span> ya existe en el hosting;
                    solo faltan las tablas. Tienes dos caminos:
                </p>

                <h3 class="gym-eyebrow" style="margin-top: 22px">Opción A · phpMyAdmin</h3>
                <ol class="gym-steps-list">
                    <li>Entra a cPanel y abre <strong>phpMyAdmin</strong>.</li>
                    <li>Selecciona la base <span class="gym-code"><?= e((string) $dbname) ?></span> a la izquierda.</li>
                    <li>Pestaña <strong>Importar</strong> → elige el archivo <span class="gym-code">sql/gimnasio.sql</span>.</li>
                    <li>Pulsa <strong>Importar</strong> y espera el mensaje de confirmación.</li>
                    <li>Recarga esta página: las cuatro comprobaciones deben quedar en verde.</li>
                </ol>

                <h3 class="gym-eyebrow" style="margin-top: 22px">Opción B · pegar el SQL</h3>
                <ol class="gym-steps-list">
                    <li>Copia el bloque de abajo con el botón.</li>
                    <li>En phpMyAdmin, abre la pestaña <strong>SQL</strong> de la base.</li>
                    <li>Pega, pulsa <strong>Continuar</strong> y recarga esta página.</li>
                </ol>

                <?php if ($sqlTexto !== ''): ?>
                    <div class="gym-sql">
                        <div class="gym-sql__bar">
                            <span class="gym-sql__file">sql/gimnasio.sql · <?= strlen($sqlTexto) ?> caracteres</span>
                            <button
                                class="gym-copy-btn"
                                id="gym-copiar-sql"
                                type="button"
                                data-origen="sql/gimnasio.sql"
                            >
                                <i class="fa-regular fa-copy" aria-hidden="true"></i>
                                Copiar SQL
                            </button>
                        </div>
                        <pre><code><?= e($sqlTexto) ?></code></pre>
                    </div>
                <?php else: ?>
                    <div class="gym-alert" style="margin-top: 16px">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                        <span>
                            No se pudo leer el archivo <span class="gym-code">sql/gimnasio.sql</span>.
                            Súbelo al servidor dentro de la carpeta <span class="gym-code">gimnasio/sql/</span>.
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/partials/foot.php'; ?>
