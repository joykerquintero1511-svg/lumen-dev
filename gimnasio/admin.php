<?php
// =============================================================================
// admin.php — Panel del administrador (Paso 3)
// =============================================================================
// Router de secciones con patrón POST → Redirect → GET:
//   ?seccion=dashboard | socios | maquinas | avisos
//
// Permite: alta/edición/baja de socios, renovar cuotas, activar/desactivar
// socios, CRUD de máquinas con su QR imprimible y CRUD de avisos.
// =============================================================================

require_once __DIR__ . '/api/sesion.php';

requerirRol(['administrador']);

$admin   = usuarioSesion();
$dbLista = baseDatosLista($pdo);
$flash   = tomarFlash();

$secciones = [
    'dashboard' => ['texto' => 'Resumen',  'icono' => 'fa-solid fa-chart-pie'],
    'socios'    => ['texto' => 'Socios',   'icono' => 'fa-solid fa-users'],
    'maquinas'  => ['texto' => 'Máquinas', 'icono' => 'fa-solid fa-dumbbell'],
    'avisos'    => ['texto' => 'Avisos',   'icono' => 'fa-solid fa-bullhorn'],
];

$seccion = strtolower(preg_replace('/[^a-z]/', '', (string) ($_GET['seccion'] ?? 'dashboard')));
if (!isset($secciones[$seccion])) {
    $seccion = 'dashboard';
}

// -----------------------------------------------------------------------------
// Acciones (solo POST, con CSRF y redirección al final)
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$dbLista) {
        flash('error', 'La base de datos no está instalada todavía.');
        redirigir('admin.php?seccion=' . $seccion);
    }

    if (!csrfValido((string) ($_POST['csrf_token'] ?? ''))) {
        flash('error', 'Token de seguridad inválido. Recarga la página e intenta de nuevo.');
        redirigir('admin.php?seccion=' . $seccion);
    }

    $accion = (string) ($_POST['accion'] ?? '');

    try {
        switch ($accion) {
            // ------------------------------ SOCIOS ------------------------------
            case 'socio_guardar':
                $socioId = (int) ($_POST['socio_id'] ?? 0);
                $resultado = guardarSocio($pdo, $_POST, $socioId > 0 ? $socioId : null);

                if (!$resultado['ok']) {
                    flash('error', $resultado['error']);
                    break;
                }

                // Cuenta de acceso (tabla usuariosGim) opcional para el socio.
                $idFinal = (int) ($resultado['id'] ?? $socioId);
                $cuenta = guardarCuentaSocio(
                    $pdo,
                    $idFinal,
                    limpiarTexto($_POST['nombre'] ?? '', 120),
                    (string) ($_POST['acceso_email'] ?? ''),
                    (string) ($_POST['acceso_password'] ?? '')
                );

                if ($cuenta['ok']) {
                    flash('ok', $socioId > 0 ? 'Socio actualizado correctamente.' : 'Socio creado correctamente.');
                } else {
                    flash('error', 'El socio se guardó, pero su cuenta de acceso no: ' . $cuenta['error']);
                }
                break;

            case 'socio_renovar':
                $socioId = (int) ($_POST['socio_id'] ?? 0);
                $dias = (int) ($_POST['dias'] ?? 30);
                $resultado = renovarCuotaSocio($pdo, $socioId, $dias);
                flash(
                    $resultado['ok'] ? 'ok' : 'error',
                    $resultado['ok']
                        ? 'Cuota renovada hasta el ' . fechaBonita($resultado['vencimiento']) . '.'
                        : $resultado['error']
                );
                break;

            case 'socio_estado':
                $socioId = (int) ($_POST['socio_id'] ?? 0);
                $activo = (int) ($_POST['activo'] ?? 0);
                cambiarActivoSocio($pdo, $socioId, $activo);
                flash('ok', $activo === 1 ? 'Socio reactivado.' : 'Socio desactivado (no podrá entrar).');
                break;

            case 'socio_eliminar':
                $socioId = (int) ($_POST['socio_id'] ?? 0);
                eliminarSocio($pdo, $socioId);
                flash('ok', 'Socio eliminado junto con su historial de rutinas.');
                break;

            // ----------------------------- MÁQUINAS -----------------------------
            case 'maquina_guardar':
                $maquinaId = (int) ($_POST['maquina_id'] ?? 0);
                $resultado = guardarMaquina($pdo, $_POST, $maquinaId > 0 ? $maquinaId : null);
                flash(
                    $resultado['ok'] ? 'ok' : 'error',
                    $resultado['ok']
                        ? ($maquinaId > 0 ? 'Máquina actualizada correctamente.' : 'Máquina creada correctamente.')
                        : $resultado['error']
                );
                break;

            case 'maquina_estado':
                $maquinaId = (int) ($_POST['maquina_id'] ?? 0);
                $activo = (int) ($_POST['activo'] ?? 0);
                cambiarActivoMaquina($pdo, $maquinaId, $activo);
                flash('ok', $activo === 1 ? 'Máquina activada.' : 'Máquina desactivada (no aparece para los socios).');
                break;

            case 'maquina_eliminar':
                $maquinaId = (int) ($_POST['maquina_id'] ?? 0);
                eliminarMaquina($pdo, $maquinaId);
                flash('ok', 'Máquina eliminada junto con su historial de rutinas.');
                break;

            // ------------------------------ AVISOS ------------------------------
            case 'aviso_guardar':
                $avisoId = (int) ($_POST['aviso_id'] ?? 0);
                $resultado = guardarAviso($pdo, $_POST, $avisoId > 0 ? $avisoId : null);
                flash(
                    $resultado['ok'] ? 'ok' : 'error',
                    $resultado['ok']
                        ? ($avisoId > 0 ? 'Aviso actualizado.' : 'Aviso publicado.')
                        : $resultado['error']
                );
                break;

            case 'aviso_alternar':
                $avisoId = (int) ($_POST['aviso_id'] ?? 0);
                $campo = (string) ($_POST['campo'] ?? '');
                $valor = (int) ($_POST['valor'] ?? 0);
                alternarAviso($pdo, $avisoId, $campo, $valor);
                flash('ok', $campo === 'fijado'
                    ? ($valor === 1 ? 'Aviso fijado arriba del panel.' : 'Aviso ya no está fijado.')
                    : ($valor === 1 ? 'Aviso publicado.' : 'Aviso oculto para los socios.'));
                break;

            case 'aviso_eliminar':
                $avisoId = (int) ($_POST['aviso_id'] ?? 0);
                eliminarAviso($pdo, $avisoId);
                flash('ok', 'Aviso eliminado.');
                break;

            default:
                flash('error', 'Acción no reconocida.');
        }
    } catch (PDOException $e) {
        flash('error', 'No se pudo completar la operación por un error de base de datos.');
    }

    redirigir('admin.php?seccion=' . $seccion);
}

// -----------------------------------------------------------------------------
// Datos para las secciones
// -----------------------------------------------------------------------------
$resumen        = $dbLista ? resumenAdmin($pdo) : [];
$vencimientos   = $dbLista ? proximosVencimientos($pdo, 6) : [];
$uso            = $dbLista ? usoMaquinas($pdo, 30) : [];
$busqueda       = limpiarTexto($_GET['q'] ?? '', 60);
$socios         = $dbLista ? listarSocios($pdo, $busqueda) : [];
$maquinas       = $dbLista ? listarMaquinasAdmin($pdo) : [];
$avisos         = $dbLista ? listarAvisosAdmin($pdo) : [];

$editarSocioId   = (int) ($_GET['editar_socio'] ?? 0);
$nuevoSocio      = isset($_GET['nuevo_socio']);
$socioEditando   = null;
if ($editarSocioId > 0) {
    foreach ($socios as $socioFila) {
        if ((int) $socioFila['id'] === $editarSocioId) {
            $socioEditando = $socioFila;
            break;
        }
    }
}

$editarMaquinaId = (int) ($_GET['editar_maquina'] ?? 0);
$nuevaMaquina    = isset($_GET['nueva_maquina']);
$maquinaEditando = null;
if ($editarMaquinaId > 0) {
    foreach ($maquinas as $maquinaFila) {
        if ((int) $maquinaFila['id'] === $editarMaquinaId) {
            $maquinaEditando = $maquinaFila;
            break;
        }
    }
}

$editarAvisoId  = (int) ($_GET['editar_aviso'] ?? 0);
$nuevoAviso     = isset($_GET['nuevo_aviso']);
$avisoEditando  = null;
if ($editarAvisoId > 0) {
    foreach ($avisos as $avisoFila) {
        if ((int) $avisoFila['id'] === $editarAvisoId) {
            $avisoEditando = $avisoFila;
            break;
        }
    }
}

$titulo = 'Panel del administrador';
$activo = 'admin';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/topbar.php';
?>
<main class="gym-main" id="contenido">

    <?php if (!$dbLista): ?>
        <div class="gym-banner" role="status">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <div>
                <strong>El panel necesita la base de datos.</strong>
                Importa <span class="gym-code">sql/gimnasio.sql</span> para poder administrar socios,
                máquinas y avisos. <a href="instalar.php">Abrir la guía de instalación</a>.
            </div>
        </div>
    <?php endif; ?>

    <?php if ($flash !== null): ?>
        <div class="gym-alert <?= $flash['tipo'] === 'ok' ? 'gym-alert--ok' : ($flash['tipo'] === 'info' ? 'gym-alert--info' : '') ?>" role="status">
            <i class="fa-solid <?= $flash['tipo'] === 'ok' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>" aria-hidden="true"></i>
            <span><?= e($flash['mensaje']) ?></span>
        </div>
    <?php endif; ?>

    <div class="gym-admin__head">
        <div>
            <p class="gym-eyebrow">Paso 3 · Administración</p>
            <h1 class="gym-title">Panel del administrador</h1>
            <p class="gym-subtitle">
                Socios y cuotas, máquinas con su QR imprimible y avisos del salón.
                Todo lo que cambies aquí se refleja al instante en el panel de los socios.
            </p>
        </div>
        <div class="gym-admin__head-actions">
            <a class="gym-btn gym-btn--ghost" href="etiqueta.php?todas=1" target="_blank" rel="noopener">
                <i class="fa-solid fa-print" aria-hidden="true"></i>
                Imprimir etiquetas QR
            </a>
        </div>
    </div>

    <nav class="gym-admin__tabs" aria-label="Secciones del panel de administración">
        <?php foreach ($secciones as $clave => $info): ?>
            <a
                class="gym-tab<?= $seccion === $clave ? ' is-active' : '' ?>"
                href="admin.php?seccion=<?= e($clave) ?>"
                <?= $seccion === $clave ? 'aria-current="page"' : '' ?>
            >
                <i class="<?= e($info['icono']) ?>" aria-hidden="true"></i>
                <?= e($info['texto']) ?>
                <?php if ($clave === 'socios' && $dbLista): ?>
                    <span class="gym-tab__count"><?= (int) $resumen['socios_activos'] ?></span>
                <?php elseif ($clave === 'maquinas' && $dbLista): ?>
                    <span class="gym-tab__count"><?= (int) $resumen['maquinas_activas'] ?></span>
                <?php elseif ($clave === 'avisos' && $dbLista): ?>
                    <span class="gym-tab__count"><?= (int) $resumen['avisos_activos'] ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$dbLista): ?>
        <p class="gym-empty" style="margin-top: 24px">
            Instala las tablas para empezar a administrar el gimnasio.
        </p>
    <?php elseif ($seccion === 'dashboard'): ?>
        <?php include __DIR__ . '/partials/admin/dashboard.php'; ?>
    <?php elseif ($seccion === 'socios'): ?>
        <?php include __DIR__ . '/partials/admin/socios.php'; ?>
    <?php elseif ($seccion === 'maquinas'): ?>
        <?php include __DIR__ . '/partials/admin/maquinas.php'; ?>
    <?php elseif ($seccion === 'avisos'): ?>
        <?php include __DIR__ . '/partials/admin/avisos.php'; ?>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/partials/foot.php'; ?>
