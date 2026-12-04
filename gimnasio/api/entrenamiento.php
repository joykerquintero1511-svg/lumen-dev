<?php
// =============================================================================
// api/entrenamiento.php — API JSON del Paso 2 (escaneo QR y series)
// =============================================================================
// Todas las llamadas son POST con `accion`:
//
//   accion=iniciar    + codigo_qr  (o maquina_id)
//       Busca la máquina, crea (o reutiliza) la sesión de hoy del socio
//       y devuelve la sesión. La primera máquina del día suma una asistencia.
//
//   accion=completar  + sesion_id          → +1 serie
//   accion=deshacer   + sesion_id          → -1 serie
//   accion=reiniciar  + sesion_id          → 0 series
//   accion=fijar      + sesion_id, valor   → n series (0 .. series_total)
//
// Seguridad: sesión iniciada + token CSRF + la sesión debe ser del socio
// y del día de hoy (no se pueden tocar rutinas ajenas ni de días anteriores).
// =============================================================================

require_once __DIR__ . '/sesion.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

/** Responde JSON y termina. */
function responder(int $estado, array $datos): void
{
    http_response_code($estado);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido. Usa POST.']);
}

if (!estaAutenticado()) {
    responder(401, ['ok' => false, 'error' => 'Tu sesión expiró. Vuelve a iniciar sesión.', 'login' => true]);
}

$tokenCsrf = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
if (!csrfValido($tokenCsrf)) {
    responder(403, ['ok' => false, 'error' => 'Token de seguridad inválido. Recarga la página.']);
}

if (!baseDatosLista($pdo)) {
    responder(409, ['ok' => false, 'error' => 'La base de datos no está instalada.', 'instalar' => true]);
}

$usuario = usuarioSesion();
$socioId = (int) $usuario['id'];

// Solo las cuentas de socio registran series (el entrenador y el admin son de lectura/gestión).
if ($usuario['rol'] !== 'usuario' || $socioId <= 0) {
    responder(403, ['ok' => false, 'error' => 'Solo las cuentas de socio pueden registrar series.']);
}

$accion = trim((string) ($_POST['accion'] ?? ''));

try {
    switch ($accion) {
        // ----------------------------------------------------------------
        // Abrir la rutina de una máquina (escaneo o clic en la tarjeta)
        // ----------------------------------------------------------------
        case 'iniciar':
            $codigo    = normalizarCodigoQr((string) ($_POST['codigo_qr'] ?? ''));
            $maquinaId = (int) ($_POST['maquina_id'] ?? 0);

            if ($maquinaId > 0) {
                $maquina = obtenerMaquina($pdo, $maquinaId);
            } elseif ($codigo !== '') {
                $maquina = buscarMaquinaPorCodigo($pdo, $codigo);
            } else {
                $maquina = null;
            }

            if ($maquina === null) {
                responder(404, [
                    'ok'    => false,
                    'error' => 'Ese código no corresponde a ninguna máquina registrada.',
                ]);
            }

            $resultado = iniciarSesionMaquina($pdo, $socioId, (int) $maquina['id']);

            if ($resultado['sesion'] === null) {
                responder(500, ['ok' => false, 'error' => 'No se pudo iniciar la rutina. Intenta de nuevo.']);
            }

            $sesion = $resultado['sesion'];

            responder(200, [
                'ok'      => true,
                'nueva'   => $resultado['nueva'],
                'sesion'  => resumenSesion($sesion),
                'maquina' => [
                    'id'        => (int) $maquina['id'],
                    'codigo_qr' => (string) $maquina['codigo_qr'],
                    'nombre'    => (string) $maquina['nombre'],
                    'musculos'  => (string) ($maquina['musculos'] ?? ''),
                ],
                'rutina'  => 'rutina.php?sesion=' . (int) $sesion['id'],
            ]);

        // ----------------------------------------------------------------
        // Marcar / desmarcar series
        // ----------------------------------------------------------------
        case 'completar':
        case 'deshacer':
        case 'reiniciar':
        case 'fijar':
            $sesionId = (int) ($_POST['sesion_id'] ?? 0);
            $valor    = isset($_POST['valor']) ? (int) $_POST['valor'] : null;

            if ($sesionId <= 0) {
                responder(400, ['ok' => false, 'error' => 'Falta el identificador de la rutina.']);
            }

            if ($accion === 'fijar' && $valor === null) {
                responder(400, ['ok' => false, 'error' => 'Falta el número de series a marcar.']);
            }

            $sesion = actualizarSeries($pdo, $sesionId, $socioId, $accion, $valor);

            if ($sesion === null) {
                responder(404, [
                    'ok'    => false,
                    'error' => 'Esa rutina no existe, no es tuya o ya no es del día de hoy.',
                ]);
            }

            responder(200, ['ok' => true, 'sesion' => resumenSesion($sesion)]);

        default:
            responder(400, ['ok' => false, 'error' => 'Acción no válida.']);
    }
} catch (PDOException $e) {
    responder(500, ['ok' => false, 'error' => 'Error de base de datos. Intenta de nuevo.']);
}
