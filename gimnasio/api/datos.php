<?php
// =============================================================================
// api/datos.php — Consultas y utilidades de datos del gimnasio
// =============================================================================
// Aquí vive todo lo que las pantallas necesitan leer: socio, máquinas, avisos,
// estado de la cuota, fechas bonitas... y también los datos de ejemplo que se
// usan cuando la base de datos todavía no está instalada (vista previa).
// =============================================================================

require_once __DIR__ . '/../config/db.php';

/** Fecha de hoy a medianoche, en hora de Venezuela. */
function hoyGimnasio(): DateTimeImmutable
{
    return new DateTimeImmutable('today');
}

// -----------------------------------------------------------------------------
// Formato de fechas en español (sin depender de setlocale, que falla en hosting)
// -----------------------------------------------------------------------------
function fechaBonita(?string $fecha): string
{
    if ($fecha === null || trim($fecha) === '' || $fecha === '0000-00-00') {
        return 'Sin fecha';
    }

    try {
        $d = new DateTimeImmutable($fecha);
    } catch (Exception $e) {
        return $fecha;
    }

    $meses = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];

    return $d->format('j') . ' de ' . $meses[(int) $d->format('n')] . ' de ' . $d->format('Y');
}

/** "02 dic" — para las tarjetas de avisos. */
function fechaCorta(?string $fecha): string
{
    if ($fecha === null || trim($fecha) === '') {
        return '';
    }

    try {
        $d = new DateTimeImmutable($fecha);
    } catch (Exception $e) {
        return (string) $fecha;
    }

    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    return $d->format('d') . ' ' . $meses[(int) $d->format('n') - 1];
}

/** "miércoles, 2 de diciembre" — saludo del panel. */
function fechaLargaHoy(): string
{
    $dias  = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];
    $hoy = hoyGimnasio();

    return $dias[(int) $hoy->format('w')] . ', ' . $hoy->format('j') . ' de ' . $meses[(int) $hoy->format('n')];
}

/**
 * Rango [inicio, fin) del día de hoy en hora de Venezuela.
 *
 * Se usa en lugar de CURDATE() porque el MySQL del hosting puede estar en UTC
 * mientras que las sesiones se guardan con la hora local del gimnasio. Así el
 * "hoy" del socio y el de la base de datos siempre coinciden.
 *
 * @return array{inicio:string, fin:string}
 */
function rangoDiaHoy(): array
{
    $hoy = hoyGimnasio();

    return [
        'inicio' => $hoy->format('Y-m-d 00:00:00'),
        'fin'    => $hoy->modify('+1 day')->format('Y-m-d 00:00:00'),
    ];
}

// -----------------------------------------------------------------------------
// Estado de la cuota: vigente, por vencer o vencida
// -----------------------------------------------------------------------------
/**
 * Calcula el estado de la cuota a partir de la fecha de vencimiento.
 *
 * @return array{estado:string, dias:int, texto:string, porcentaje:int, vencida:bool}
 */
function estadoCuota(?string $vencimiento): array
{
    if ($vencimiento === null || trim($vencimiento) === '') {
        return [
            'estado'     => 'sin_datos',
            'dias'       => 0,
            'texto'      => 'Sin fecha de vencimiento',
            'porcentaje' => 0,
            'vencida'    => false,
        ];
    }

    try {
        $fechaVencimiento = (new DateTimeImmutable($vencimiento))->setTime(0, 0);
    } catch (Exception $e) {
        return [
            'estado'     => 'sin_datos',
            'dias'       => 0,
            'texto'      => 'Fecha de vencimiento inválida',
            'porcentaje' => 0,
            'vencida'    => false,
        ];
    }

    $hoy  = hoyGimnasio();
    $dias = (int) $hoy->diff($fechaVencimiento)->format('%r%a');

    if ($dias < 0) {
        $faltan = abs($dias);
        return [
            'estado'     => 'vencida',
            'dias'       => $dias,
            'texto'      => 'Vencida hace ' . $faltan . ($faltan === 1 ? ' día' : ' días'),
            'porcentaje' => 0,
            'vencida'    => true,
        ];
    }

    if ($dias === 0) {
        return [
            'estado'     => 'por_vencer',
            'dias'       => 0,
            'texto'      => 'Vence hoy',
            'porcentaje' => 4,
            'vencida'    => false,
        ];
    }

    return [
        'estado'     => $dias <= 7 ? 'por_vencer' : 'vigente',
        'dias'       => $dias,
        'texto'      => 'Vence en ' . $dias . ($dias === 1 ? ' día' : ' días'),
        'porcentaje' => (int) max(4, min(100, round($dias / 30 * 100))),
        'vencida'    => false,
    ];
}

/** Progreso del mes: asistencias sobre la meta (20 visitas). */
function progresoAsistencias(?int $asistencias, int $meta = 20): array
{
    $asistencias = max(0, (int) $asistencias);
    $meta        = max(1, $meta);

    return [
        'actual'     => $asistencias,
        'meta'       => $meta,
        'porcentaje' => (int) min(100, round($asistencias / $meta * 100)),
        'restantes'  => max(0, $meta - $asistencias),
    ];
}

// -----------------------------------------------------------------------------
// Consultas reales a la base de datos
// -----------------------------------------------------------------------------
function obtenerSocio(PDO $pdo, int $socioId): ?array
{
    try {
        $stmt = $pdo->prepare('SELECT * FROM socios WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $socioId]);
        $socio = $stmt->fetch();

        return $socio !== false ? $socio : null;
    } catch (PDOException $e) {
        return null;
    }
}

/** @return array<int, array<string, mixed>> */
function obtenerMaquinas(PDO $pdo): array
{
    try {
        $maquinas = $pdo->query('SELECT * FROM maquinas ORDER BY nombre ASC')->fetchAll();

        return array_values(array_filter($maquinas, static function (array $m): bool {
            return (int) ($m['activo'] ?? 1) === 1;
        }));
    } catch (PDOException $e) {
        return [];
    }
}

/** @return array<int, array<string, mixed>> */
function obtenerAvisos(PDO $pdo, int $limite = 4): array
{
    try {
        $stmt = $pdo->prepare('SELECT * FROM avisos ORDER BY creado_en DESC LIMIT ' . (int) $limite);
        $stmt->execute();
        $avisos = $stmt->fetchAll();

        // Los avisos fijados van primero; luego los más recientes.
        usort($avisos, static function (array $a, array $b): int {
            $fijadoA = (int) ($a['fijado'] ?? 0);
            $fijadoB = (int) ($b['fijado'] ?? 0);
            if ($fijadoA !== $fijadoB) {
                return $fijadoB <=> $fijadoA;
            }

            return strcmp((string) ($b['creado_en'] ?? ''), (string) ($a['creado_en'] ?? ''));
        });

        return array_values(array_filter($avisos, static function (array $a): bool {
            return (int) ($a['activo'] ?? 1) === 1;
        }));
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Series completadas hoy por máquina, para pintar el avance de la rutina.
 * Devuelve [maquina_id => ['sesion_id'=>int, 'completadas'=>int, 'total'=>int, 'repeticiones'=>int]].
 *
 * @return array<int, array{sesion_id:int, completadas:int, total:int, repeticiones:int}>
 */
function progresoRutina(PDO $pdo, int $socioId): array
{
    try {
        $rango = rangoDiaHoy();
        $stmt = $pdo->prepare(
            'SELECT id, maquina_id, series_total, repeticiones, series_completadas
               FROM sesiones_series
              WHERE socio_id = :socio_id
                AND creado_en >= :inicio_dia AND creado_en < :fin_dia
              ORDER BY creado_en DESC'
        );
        $stmt->execute([
            'socio_id'   => $socioId,
            'inicio_dia' => $rango['inicio'],
            'fin_dia'    => $rango['fin'],
        ]);
        $filas = $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }

    $progreso = [];
    foreach ($filas as $fila) {
        $maquinaId = (int) $fila['maquina_id'];
        if (!isset($progreso[$maquinaId])) {
            $progreso[$maquinaId] = [
                'sesion_id'    => (int) $fila['id'],
                'completadas'  => (int) $fila['series_completadas'],
                'total'        => (int) $fila['series_total'],
                'repeticiones' => (int) $fila['repeticiones'],
            ];
        }
    }

    return $progreso;
}

// -----------------------------------------------------------------------------
// Datos de ejemplo (vista previa sin base de datos)
// -----------------------------------------------------------------------------
function datosVistaPrevia(): array
{
    $hoy = hoyGimnasio();

    return [
        'socio' => [
            'id'                => 0,
            'nombre'            => 'Socio Demo',
            'email'             => 'socio.demo@lumendev.one',
            'telefono'          => '0412-0000000',
            'horario_turno'     => 'Lun a Vie · 07:00 AM',
            'vencimiento_cuota' => $hoy->modify('+7 days')->format('Y-m-d'),
            'asistencias_mes'   => 8,
        ],
        'maquinas' => [
            [
                'id'        => 1,
                'codigo_qr' => 'QR-PRESS-PECHO',
                'nombre'    => 'Press de Pecho en Máquina',
                'funcion'   => 'Empuje horizontal guiado para fuerza y volumen del tren superior.',
                'musculos'  => 'Pecho, Tríceps, Hombro frontal',
                'zona'      => 'Zona de empuje',
            ],
            [
                'id'        => 2,
                'codigo_qr' => 'QR-POLEA-ESPALDA',
                'nombre'    => 'Jalón al Pecho en Polea',
                'funcion'   => 'Tracción vertical para trabajar la amplitud de la espalda.',
                'musculos'  => 'Espalda alta, Bíceps',
                'zona'      => 'Zona de tracción',
            ],
            [
                'id'        => 3,
                'codigo_qr' => 'QR-PRENSA-PIERNA',
                'nombre'    => 'Prensa de Piernas 45°',
                'funcion'   => 'Empuje de tren inferior con carga guiada, ideal para fuerza máxima.',
                'musculos'  => 'Cuádriceps, Glúteos, Isquiotibiales',
                'zona'      => 'Zona de piernas',
            ],
            [
                'id'        => 4,
                'codigo_qr' => 'QR-CAMINADORA',
                'nombre'    => 'Caminadora Profesional',
                'funcion'   => 'Trabajo cardiovascular de bajo impacto, con control de inclinación.',
                'musculos'  => 'Corazón, Piernas, Core',
                'zona'      => 'Zona cardio',
            ],
        ],
        'avisos' => [
            [
                'tipo'      => 'pago',
                'titulo'    => 'Recordatorio de mensualidad',
                'mensaje'   => 'Revisa tu fecha de vencimiento de cuota para mantener tu acceso al salón sin interrupciones.',
                'fijado'    => 1,
                'creado_en' => $hoy->format('Y-m-d') . ' 09:00:00',
            ],
            [
                'tipo'      => 'novedad',
                'titulo'    => 'Nuevo salón de CrossFit',
                'mensaje'   => 'Próximamente abrimos el área funcional y de CrossFit. Pregunta en recepción por los horarios.',
                'fijado'    => 0,
                'creado_en' => $hoy->modify('-1 day')->format('Y-m-d') . ' 10:30:00',
            ],
            [
                'tipo'      => 'novedad',
                'titulo'    => 'Entrenadores disponibles',
                'mensaje'   => 'Lunes a sábado de 6:00 AM a 8:00 PM puedes pedir asesoría gratuita de rutina con un entrenador.',
                'fijado'    => 0,
                'creado_en' => $hoy->modify('-3 days')->format('Y-m-d') . ' 08:15:00',
            ],
        ],
        'progreso' => [],
    ];
}

// -----------------------------------------------------------------------------
// Textos cortos derivados
// -----------------------------------------------------------------------------
function primerNombre(?string $nombre): string
{
    $partes = preg_split('/\s+/u', trim((string) $nombre));

    return $partes[0] ?? 'Socio';
}

function iniciales(?string $nombre): string
{
    $partes = preg_split('/\s+/u', trim((string) $nombre));
    $letras = '';

    foreach ((array) $partes as $parte) {
        if ($parte !== '' && mb_strlen($letras, 'UTF-8') < 2) {
            $letras .= mb_strtoupper(mb_substr($parte, 0, 1, 'UTF-8'), 'UTF-8');
        }
    }

    return $letras !== '' ? $letras : 'GY';
}

/** Atajo para escapar texto en el HTML: e($texto). */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Convierte "Pecho, Tríceps, Hombro frontal" en una lista de etiquetas. */
function listarMusculos(?string $musculos): array
{
    $musculos = trim((string) $musculos);
    if ($musculos === '') {
        return [];
    }

    $partes = array_map('trim', preg_split('/[,;\/]/u', $musculos) ?: []);

    return array_values(array_filter($partes, static function (string $p): bool {
        return $p !== '';
    }));
}

// =============================================================================
// PASO 2 · ESCANEO QR Y REGISTRO DE SERIES
// =============================================================================

/** URL base del módulo (ej. https://lumendev.one/gimnasio). */
function urlBaseSitio(): string
{
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    $host   = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/gimnasio/index.php'));
    $dir    = dirname($script);

    // Si nos llaman desde api/ o partials/, la base del módulo es la carpeta padre.
    if (in_array(basename($dir), ['api', 'partials'], true)) {
        $dir = dirname($dir);
    }

    $dir = rtrim($dir, '/');

    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

/**
 * URL que se codifica dentro del QR físico de cada máquina.
 * Al escanearlo con la cámara del teléfono se abre directo la rutina.
 */
function urlQrMaquina(string $codigoQr): string
{
    return urlBaseSitio() . '/escanear.php?qr=' . rawurlencode($codigoQr);
}

/**
 * Limpia lo que devuelve un lector QR: puede ser el código plano
 * ("QR-PRESS-PECHO") o una URL completa del sistema.
 */
function normalizarCodigoQr(string $texto): string
{
    $texto = trim($texto);
    if ($texto === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $texto) || stripos($texto, 'www.') === 0) {
        $url = preg_match('#^https?://#i', $texto) ? $texto : 'https://' . $texto;
        $query = [];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        foreach (['qr', 'codigo', 'code', 'maquina'] as $clave) {
            if (!empty($query[$clave])) {
                return strtoupper(trim((string) $query[$clave]));
            }
        }
    }

    return strtoupper($texto);
}

function buscarMaquinaPorCodigo(PDO $pdo, string $codigoQr): ?array
{
    try {
        $stmt = $pdo->prepare('SELECT * FROM maquinas WHERE codigo_qr = :codigo LIMIT 1');
        $stmt->execute(['codigo' => $codigoQr]);
        $maquina = $stmt->fetch();

        return $maquina !== false ? $maquina : null;
    } catch (PDOException $e) {
        return null;
    }
}

function obtenerMaquina(PDO $pdo, int $maquinaId): ?array
{
    try {
        $stmt = $pdo->prepare('SELECT * FROM maquinas WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $maquinaId]);
        $maquina = $stmt->fetch();

        return $maquina !== false ? $maquina : null;
    } catch (PDOException $e) {
        return null;
    }
}

/** Serie de hoy para un socio en una máquina concreta. */
function obtenerSesionHoy(PDO $pdo, int $socioId, int $maquinaId): ?array
{
    try {
        $stmt = $pdo->prepare(
            'SELECT * FROM sesiones_series
              WHERE socio_id = :socio_id AND maquina_id = :maquina_id
                AND creado_en >= :inicio_dia AND creado_en < :fin_dia
              ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([
            'socio_id'   => $socioId,
            'maquina_id' => $maquinaId,
            'inicio_dia' => rangoDiaHoy()['inicio'],
            'fin_dia'    => rangoDiaHoy()['fin'],
        ]);
        $sesion = $stmt->fetch();

        return $sesion !== false ? $sesion : null;
    } catch (PDOException $e) {
        return null;
    }
}

/** Sesión por id, solo si es del socio y es de hoy (con datos de su máquina). */
function obtenerSesionConMaquina(PDO $pdo, int $sesionId, int $socioId): ?array
{
    try {
        $stmt = $pdo->prepare(
            'SELECT s.*, m.nombre AS maquina_nombre, m.codigo_qr, m.musculos, m.zona, m.funcion
               FROM sesiones_series s
               INNER JOIN maquinas m ON m.id = s.maquina_id
              WHERE s.id = :id AND s.socio_id = :socio_id
                AND s.creado_en >= :inicio_dia AND s.creado_en < :fin_dia
              LIMIT 1'
        );
        $stmt->execute([
            'id'         => $sesionId,
            'socio_id'   => $socioId,
            'inicio_dia' => rangoDiaHoy()['inicio'],
            'fin_dia'    => rangoDiaHoy()['fin'],
        ]);
        $sesion = $stmt->fetch();

        return $sesion !== false ? $sesion : null;
    } catch (PDOException $e) {
        return null;
    }
}

/** Todas las sesiones del socio hoy, con los datos de cada máquina. */
function sesionesHoy(PDO $pdo, int $socioId): array
{
    try {
        $stmt = $pdo->prepare(
            'SELECT s.*, m.nombre AS maquina_nombre, m.codigo_qr, m.musculos, m.zona
               FROM sesiones_series s
               INNER JOIN maquinas m ON m.id = s.maquina_id
              WHERE s.socio_id = :socio_id
                AND s.creado_en >= :inicio_dia AND s.creado_en < :fin_dia
              ORDER BY s.creado_en ASC, s.id ASC'
        );
        $stmt->execute([
            'socio_id'   => $socioId,
            'inicio_dia' => rangoDiaHoy()['inicio'],
            'fin_dia'    => rangoDiaHoy()['fin'],
        ]);

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Devuelve la sesión de hoy de una máquina, creándola si no existe.
 * La primera sesión creada en el día cuenta como UNA asistencia al mes.
 *
 * @return array{sesion:?array, nueva:bool}
 */
function iniciarSesionMaquina(PDO $pdo, int $socioId, int $maquinaId): array
{
    $existente = obtenerSesionHoy($pdo, $socioId, $maquinaId);
    if ($existente !== null) {
        return ['sesion' => $existente, 'nueva' => false];
    }

    $nueva = false;

    try {
        $pdo->beginTransaction();

        $rango = rangoDiaHoy();

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM sesiones_series
              WHERE socio_id = :socio_id
                AND creado_en >= :inicio_dia AND creado_en < :fin_dia'
        );
        $stmt->execute([
            'socio_id'   => $socioId,
            'inicio_dia' => $rango['inicio'],
            'fin_dia'    => $rango['fin'],
        ]);
        $sesionesPrevias = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            'INSERT INTO sesiones_series (socio_id, maquina_id, series_total, repeticiones, series_completadas, creado_en)
             VALUES (:socio_id, :maquina_id, 4, 12, 0, :creado_en)'
        );
        $stmt->execute([
            'socio_id'   => $socioId,
            'maquina_id' => $maquinaId,
            // Hora local del gimnasio, no la del servidor MySQL.
            'creado_en'  => date('Y-m-d H:i:s'),
        ]);
        $nueva = true;

        // Primera máquina del día = una visita más en el mes.
        if ($sesionesPrevias === 0) {
            $stmt = $pdo->prepare('UPDATE socios SET asistencias_mes = asistencias_mes + 1 WHERE id = :id');
            $stmt->execute(['id' => $socioId]);
        }

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return ['sesion' => obtenerSesionHoy($pdo, $socioId, $maquinaId), 'nueva' => $nueva];
}

/**
 * Actualiza las series completadas de una sesión.
 *
 * Acciones: completar (+1), deshacer (-1), reiniciar (0), fijar (n series).
 * Devuelve la sesión actualizada o null si no existe / no pertenece al socio.
 */
function actualizarSeries(PDO $pdo, int $sesionId, int $socioId, string $accion, ?int $valor = null): ?array
{
    $rango = rangoDiaHoy();
    $stmt = $pdo->prepare(
        'SELECT * FROM sesiones_series
          WHERE id = :id AND socio_id = :socio_id
            AND creado_en >= :inicio_dia AND creado_en < :fin_dia
          LIMIT 1'
    );
    $stmt->execute([
        'id'         => $sesionId,
        'socio_id'   => $socioId,
        'inicio_dia' => $rango['inicio'],
        'fin_dia'    => $rango['fin'],
    ]);
    $sesion = $stmt->fetch();

    if ($sesion === false) {
        return null;
    }

    $total  = max(1, (int) $sesion['series_total']);
    $actual = max(0, min($total, (int) $sesion['series_completadas']));

    switch ($accion) {
        case 'completar':
            $nuevo = min($total, $actual + 1);
            break;
        case 'deshacer':
            $nuevo = max(0, $actual - 1);
            break;
        case 'reiniciar':
            $nuevo = 0;
            break;
        case 'fijar':
            $nuevo = max(0, min($total, (int) $valor));
            break;
        default:
            return $sesion;
    }

    if ($nuevo !== $actual) {
        $stmt = $pdo->prepare(
            'UPDATE sesiones_series
                SET series_completadas = :nuevo
              WHERE id = :id AND socio_id = :socio_id'
        );
        $stmt->execute(['nuevo' => $nuevo, 'id' => $sesionId, 'socio_id' => $socioId]);
        $sesion['series_completadas'] = $nuevo;
    }

    return $sesion;
}

/** Resumen de una sesión listo para devolver por JSON o pintar en HTML. */
function resumenSesion(array $sesion): array
{
    $total  = max(1, (int) ($sesion['series_total'] ?? 4));
    $comp   = max(0, min($total, (int) ($sesion['series_completadas'] ?? 0)));
    $pct    = (int) round($comp / $total * 100);

    return [
        'id'                 => (int) ($sesion['id'] ?? 0),
        'maquina_id'         => (int) ($sesion['maquina_id'] ?? 0),
        'series_total'       => $total,
        'repeticiones'       => (int) ($sesion['repeticiones'] ?? 12),
        'series_completadas' => $comp,
        'porcentaje'         => $pct,
        'completada'         => $comp >= $total,
    ];
}


// =============================================================================
// PASO 3 · ADMINISTRACIÓN (socios, cuotas, máquinas, avisos y métricas)
// =============================================================================

/** Texto limpio y recortado a un máximo. */
function limpiarTexto($valor, int $max = 200): string
{
    $texto = trim((string) $valor);
    $texto = preg_replace('/\s+/u', ' ', $texto) ?? '';

    return mb_substr($texto, 0, $max, 'UTF-8');
}

/** ¿Es una fecha válida en formato Y-m-d? */
function esFechaValida(string $fecha): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return false;
    }

    [$anio, $mes, $dia] = array_map('intval', explode('-', $fecha));

    return checkdate($mes, $dia, $anio);
}

/** Código de máquina: mayúsculas, sin espacios raros (QR-PRESS-PECHO). */
function normalizarCodigoMaquina(string $codigo): string
{
    $codigo = strtoupper(trim($codigo));
    $codigo = preg_replace('/\s+/', '-', $codigo) ?? '';
    $codigo = preg_replace('/[^A-Z0-9\-_]/', '', $codigo) ?? '';

    return mb_substr($codigo, 0, 60, 'UTF-8');
}

// -----------------------------------------------------------------------------
// SOCIOS
// -----------------------------------------------------------------------------
function listarSocios(PDO $pdo, string $busqueda = ''): array
{
    try {
        $sql = 'SELECT * FROM socios';
        $params = [];

        if ($busqueda !== '') {
            // Un solo parámetro: MySQL no permite repetir el mismo marcador
            // con sentencias preparadas nativas (EMULATE_PREPARES = false).
            $sql .= " WHERE CONCAT_WS(' ', nombre, email, telefono, horario_turno) LIKE :q";
            $params['q'] = '%' . $busqueda . '%';
        }

        $sql .= ' ORDER BY activo DESC, nombre ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Valida los datos de un socio.
 *
 * @return array{ok:bool, error:string, datos:array}
 */
function validarSocio(array $post): array
{
    $datos = [
        'nombre'            => limpiarTexto($post['nombre'] ?? '', 120),
        'email'             => limpiarTexto($post['email'] ?? '', 180),
        'telefono'          => limpiarTexto($post['telefono'] ?? '', 30),
        'horario_turno'     => limpiarTexto($post['horario_turno'] ?? '', 100),
        'vencimiento_cuota' => limpiarTexto($post['vencimiento_cuota'] ?? '', 10),
        'asistencias_mes'   => max(0, (int) ($post['asistencias_mes'] ?? 0)),
        'activo'            => isset($post['activo']) ? 1 : 0,
    ];

    if ($datos['nombre'] === '') {
        return ['ok' => false, 'error' => 'El nombre del socio es obligatorio.', 'datos' => $datos];
    }
    if ($datos['horario_turno'] === '') {
        return ['ok' => false, 'error' => 'Indica el horario/turno del socio.', 'datos' => $datos];
    }
    if (!esFechaValida($datos['vencimiento_cuota'])) {
        return ['ok' => false, 'error' => 'La fecha de vencimiento no es válida.', 'datos' => $datos];
    }
    if ($datos['email'] !== '' && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'El correo electrónico no es válido.', 'datos' => $datos];
    }

    return ['ok' => true, 'error' => '', 'datos' => $datos];
}

/**
 * Crea o actualiza un socio.
 *
 * @return array{ok:bool, error:string, id?:int}
 */
function guardarSocio(PDO $pdo, array $post, ?int $socioId = null): array
{
    $validacion = validarSocio($post);
    if (!$validacion['ok']) {
        return ['ok' => false, 'error' => $validacion['error']];
    }

    $d = $validacion['datos'];

    try {
        if ($socioId === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO socios (nombre, email, telefono, horario_turno, vencimiento_cuota, asistencias_mes, activo)
                 VALUES (:nombre, :email, :telefono, :horario, :vencimiento, :asistencias, :activo)'
            );
            $stmt->execute([
                'nombre'      => $d['nombre'],
                'email'       => $d['email'] !== '' ? $d['email'] : null,
                'telefono'    => $d['telefono'] !== '' ? $d['telefono'] : null,
                'horario'     => $d['horario_turno'],
                'vencimiento' => $d['vencimiento_cuota'],
                'asistencias' => $d['asistencias_mes'],
                'activo'      => $d['activo'],
            ]);

            return ['ok' => true, 'error' => '', 'id' => (int) $pdo->lastInsertId()];
        }

        $stmt = $pdo->prepare(
            'UPDATE socios
                SET nombre = :nombre, email = :email, telefono = :telefono,
                    horario_turno = :horario, vencimiento_cuota = :vencimiento,
                    asistencias_mes = :asistencias, activo = :activo
              WHERE id = :id'
        );
        $stmt->execute([
            'nombre'      => $d['nombre'],
            'email'       => $d['email'] !== '' ? $d['email'] : null,
            'telefono'    => $d['telefono'] !== '' ? $d['telefono'] : null,
            'horario'     => $d['horario_turno'],
            'vencimiento' => $d['vencimiento_cuota'],
            'asistencias' => $d['asistencias_mes'],
            'activo'      => $d['activo'],
            'id'          => $socioId,
        ]);

        return ['ok' => true, 'error' => '', 'id' => $socioId];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'Ya existe un socio con ese nombre.'];
        }

        throw $e;
    }
}

/**
 * Renueva la cuota: suma días desde el vencimiento actual (o desde hoy si ya venció).
 *
 * @return array{ok:bool, error:string, vencimiento?:string}
 */
function renovarCuotaSocio(PDO $pdo, int $socioId, int $dias = 30): array
{
    $dias = max(1, min(365, $dias));

    $stmt = $pdo->prepare('SELECT vencimiento_cuota FROM socios WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $socioId]);
    $fila = $stmt->fetch();

    if ($fila === false) {
        return ['ok' => false, 'error' => 'El socio no existe.'];
    }

    $base = hoyGimnasio();
    $actual = (string) ($fila['vencimiento_cuota'] ?? '');

    if ($actual !== '' && esFechaValida($actual)) {
        $fechaActual = new DateTimeImmutable($actual);
        if ($fechaActual > $base) {
            $base = $fechaActual;
        }
    }

    $nuevo = $base->modify('+' . $dias . ' days')->format('Y-m-d');

    $stmt = $pdo->prepare('UPDATE socios SET vencimiento_cuota = :fecha, activo = 1 WHERE id = :id');
    $stmt->execute(['fecha' => $nuevo, 'id' => $socioId]);

    return ['ok' => true, 'error' => '', 'vencimiento' => $nuevo];
}

function cambiarActivoSocio(PDO $pdo, int $socioId, int $activo): bool
{
    $stmt = $pdo->prepare('UPDATE socios SET activo = :activo WHERE id = :id');
    $stmt->execute(['activo' => $activo === 1 ? 1 : 0, 'id' => $socioId]);

    return $stmt->rowCount() > 0;
}

function eliminarSocio(PDO $pdo, int $socioId): bool
{
    $stmt = $pdo->prepare('DELETE FROM socios WHERE id = :id');
    $stmt->execute(['id' => $socioId]);

    return $stmt->rowCount() > 0;
}

// -----------------------------------------------------------------------------
// MÁQUINAS
// -----------------------------------------------------------------------------
function listarMaquinasAdmin(PDO $pdo): array
{
    try {
        return $pdo->query('SELECT * FROM maquinas ORDER BY activo DESC, nombre ASC')->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * @return array{ok:bool, error:string, id?:int}
 */
function guardarMaquina(PDO $pdo, array $post, ?int $maquinaId = null): array
{
    $codigo = normalizarCodigoMaquina((string) ($post['codigo_qr'] ?? ''));
    $nombre = limpiarTexto($post['nombre'] ?? '', 120);
    $funcion = trim((string) ($post['funcion'] ?? ''));
    $musculos = limpiarTexto($post['musculos'] ?? '', 180);
    $zona = limpiarTexto($post['zona'] ?? '', 80);
    $activo = isset($post['activo']) ? 1 : 0;

    if (mb_strlen($codigo, 'UTF-8') < 3) {
        return ['ok' => false, 'error' => 'El código QR debe tener al menos 3 caracteres (A-Z, 0-9, - o _).'];
    }
    if ($nombre === '') {
        return ['ok' => false, 'error' => 'El nombre de la máquina es obligatorio.'];
    }
    if ($funcion === '') {
        return ['ok' => false, 'error' => 'Describe para qué sirve la máquina.'];
    }
    if ($musculos === '') {
        return ['ok' => false, 'error' => 'Indica los músculos que trabaja.'];
    }
    if ($zona === '') {
        $zona = 'Salón principal';
    }

    try {
        if ($maquinaId === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO maquinas (codigo_qr, nombre, funcion, musculos, zona, activo)
                 VALUES (:codigo, :nombre, :funcion, :musculos, :zona, :activo)'
            );
            $stmt->execute([
                'codigo'   => $codigo,
                'nombre'   => $nombre,
                'funcion'  => $funcion,
                'musculos' => $musculos,
                'zona'     => $zona,
                'activo'   => $activo,
            ]);

            return ['ok' => true, 'error' => '', 'id' => (int) $pdo->lastInsertId()];
        }

        $stmt = $pdo->prepare(
            'UPDATE maquinas
                SET codigo_qr = :codigo, nombre = :nombre, funcion = :funcion,
                    musculos = :musculos, zona = :zona, activo = :activo
              WHERE id = :id'
        );
        $stmt->execute([
            'codigo'   => $codigo,
            'nombre'   => $nombre,
            'funcion'  => $funcion,
            'musculos' => $musculos,
            'zona'     => $zona,
            'activo'   => $activo,
            'id'       => $maquinaId,
        ]);

        return ['ok' => true, 'error' => '', 'id' => $maquinaId];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'Ya existe una máquina con ese código QR.'];
        }

        throw $e;
    }
}

function cambiarActivoMaquina(PDO $pdo, int $maquinaId, int $activo): bool
{
    $stmt = $pdo->prepare('UPDATE maquinas SET activo = :activo WHERE id = :id');
    $stmt->execute(['activo' => $activo === 1 ? 1 : 0, 'id' => $maquinaId]);

    return $stmt->rowCount() > 0;
}

function eliminarMaquina(PDO $pdo, int $maquinaId): bool
{
    $stmt = $pdo->prepare('DELETE FROM maquinas WHERE id = :id');
    $stmt->execute(['id' => $maquinaId]);

    return $stmt->rowCount() > 0;
}

// -----------------------------------------------------------------------------
// AVISOS
// -----------------------------------------------------------------------------
function listarAvisosAdmin(PDO $pdo, int $limite = 60): array
{
    try {
        $stmt = $pdo->prepare('SELECT * FROM avisos ORDER BY fijado DESC, creado_en DESC LIMIT ' . (int) $limite);
        $stmt->execute();

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * @return array{ok:bool, error:string, id?:int}
 */
function guardarAviso(PDO $pdo, array $post, ?int $avisoId = null): array
{
    $tipo = strtolower(limpiarTexto($post['tipo'] ?? 'novedad', 20));
    $titulo = limpiarTexto($post['titulo'] ?? '', 140);
    $mensaje = trim((string) ($post['mensaje'] ?? ''));
    $fijado = isset($post['fijado']) ? 1 : 0;
    $activo = isset($post['activo']) ? 1 : 0;

    if (!in_array($tipo, ['pago', 'novedad'], true)) {
        $tipo = 'novedad';
    }
    if ($titulo === '') {
        return ['ok' => false, 'error' => 'El título del aviso es obligatorio.'];
    }
    if ($mensaje === '') {
        return ['ok' => false, 'error' => 'El mensaje del aviso es obligatorio.'];
    }

    if ($avisoId === null) {
        $stmt = $pdo->prepare(
            'INSERT INTO avisos (tipo, titulo, mensaje, fijado, activo)
             VALUES (:tipo, :titulo, :mensaje, :fijado, :activo)'
        );
        $stmt->execute([
            'tipo'    => $tipo,
            'titulo'  => $titulo,
            'mensaje' => $mensaje,
            'fijado'  => $fijado,
            'activo'  => $activo,
        ]);

        return ['ok' => true, 'error' => '', 'id' => (int) $pdo->lastInsertId()];
    }

    $stmt = $pdo->prepare(
        'UPDATE avisos
            SET tipo = :tipo, titulo = :titulo, mensaje = :mensaje,
                fijado = :fijado, activo = :activo
          WHERE id = :id'
    );
    $stmt->execute([
        'tipo'    => $tipo,
        'titulo'  => $titulo,
        'mensaje' => $mensaje,
        'fijado'  => $fijado,
        'activo'  => $activo,
        'id'      => $avisoId,
    ]);

    return ['ok' => true, 'error' => '', 'id' => $avisoId];
}

/** Cambia solo `fijado` o `activo` de un aviso. */
function alternarAviso(PDO $pdo, int $avisoId, string $campo, int $valor): bool
{
    if (!in_array($campo, ['fijado', 'activo'], true)) {
        return false;
    }

    $stmt = $pdo->prepare('UPDATE avisos SET ' . $campo . ' = :valor WHERE id = :id');
    $stmt->execute(['valor' => $valor === 1 ? 1 : 0, 'id' => $avisoId]);

    return $stmt->rowCount() > 0;
}

function eliminarAviso(PDO $pdo, int $avisoId): bool
{
    $stmt = $pdo->prepare('DELETE FROM avisos WHERE id = :id');
    $stmt->execute(['id' => $avisoId]);

    return $stmt->rowCount() > 0;
}

// -----------------------------------------------------------------------------
// MÉTRICAS DEL PANEL
// -----------------------------------------------------------------------------
/** @return array<string, int|float> */
function resumenAdmin(PDO $pdo): array
{
    $rango = rangoDiaHoy();
    $hoy = hoyGimnasio()->format('Y-m-d');
    $en7 = hoyGimnasio()->modify('+7 days')->format('Y-m-d');

    $resumen = [
        'socios_total'     => 0,
        'socios_activos'   => 0,
        'socios_vencidos'  => 0,
        'socios_por_vencer' => 0,
        'asistencias_mes'  => 0,
        'sesiones_hoy'     => 0,
        'series_hoy'       => 0,
        'maquinas_activas' => 0,
        'avisos_activos'   => 0,
    ];

    try {
        $resumen['socios_total'] = (int) $pdo->query('SELECT COUNT(*) FROM socios')->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM socios WHERE activo = 1');
        $stmt->execute();
        $resumen['socios_activos'] = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM socios WHERE activo = 1 AND vencimiento_cuota < :hoy');
        $stmt->execute(['hoy' => $hoy]);
        $resumen['socios_vencidos'] = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM socios
              WHERE activo = 1 AND vencimiento_cuota >= :hoy AND vencimiento_cuota <= :en7'
        );
        $stmt->execute(['hoy' => $hoy, 'en7' => $en7]);
        $resumen['socios_por_vencer'] = (int) $stmt->fetchColumn();

        $resumen['asistencias_mes'] = (int) $pdo->query('SELECT COALESCE(SUM(asistencias_mes), 0) FROM socios')->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT COUNT(*), COALESCE(SUM(series_completadas), 0)
               FROM sesiones_series
              WHERE creado_en >= :inicio AND creado_en < :fin'
        );
        $stmt->execute(['inicio' => $rango['inicio'], 'fin' => $rango['fin']]);
        $fila = $stmt->fetch(PDO::FETCH_NUM);
        $resumen['sesiones_hoy'] = (int) ($fila[0] ?? 0);
        $resumen['series_hoy'] = (int) ($fila[1] ?? 0);

        $resumen['maquinas_activas'] = (int) $pdo->query('SELECT COUNT(*) FROM maquinas WHERE activo = 1')->fetchColumn();

        $resumen['avisos_activos'] = (int) $pdo->query('SELECT COUNT(*) FROM avisos WHERE activo = 1')->fetchColumn();
    } catch (PDOException $e) {
        // Si falta alguna tabla se devuelve lo que se pudo calcular.
    }

    return $resumen;
}

/** Socios que vencen en los próximos días (incluye vencidos). */
function proximosVencimientos(PDO $pdo, int $limite = 6): array
{
    $hoy = hoyGimnasio()->format('Y-m-d');
    $en7 = hoyGimnasio()->modify('+7 days')->format('Y-m-d');

    try {
        $stmt = $pdo->prepare(
            'SELECT id, nombre, telefono, vencimiento_cuota, asistencias_mes
               FROM socios
              WHERE activo = 1 AND vencimiento_cuota <= :en7
              ORDER BY vencimiento_cuota ASC, nombre ASC
              LIMIT ' . (int) $limite
        );
        $stmt->execute(['en7' => $en7]);

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/** Uso de cada máquina en los últimos N días. */
function usoMaquinas(PDO $pdo, int $dias = 30): array
{
    $desde = hoyGimnasio()->modify('-' . max(1, $dias) . ' days')->format('Y-m-d 00:00:00');

    try {
        $stmt = $pdo->prepare(
            'SELECT m.id, m.nombre, m.codigo_qr, m.activo,
                    COUNT(s.id) AS sesiones,
                    COALESCE(SUM(s.series_completadas), 0) AS series
               FROM maquinas m
               LEFT JOIN sesiones_series s ON s.maquina_id = m.id AND s.creado_en >= :desde
              GROUP BY m.id
              ORDER BY sesiones DESC, m.nombre ASC'
        );
        $stmt->execute(['desde' => $desde]);

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/** Socios activos con su avance de hoy (para el panel del entrenador). */
function sociosConProgresoHoy(PDO $pdo, string $busqueda = ''): array
{
    $rango = rangoDiaHoy();
    $params = ['inicio' => $rango['inicio'], 'fin' => $rango['fin']];
    $filtro = '';

    if ($busqueda !== '') {
        $filtro = ' AND s.nombre LIKE :q';
        $params['q'] = '%' . $busqueda . '%';
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT s.id, s.nombre, s.horario_turno, s.vencimiento_cuota, s.asistencias_mes,
                    COALESCE(t.maquinas, 0) AS maquinas_hoy,
                    COALESCE(t.series, 0) AS series_hoy,
                    COALESCE(t.meta, 0) AS series_meta
               FROM socios s
               LEFT JOIN (
                    SELECT socio_id,
                           COUNT(DISTINCT maquina_id) AS maquinas,
                           SUM(series_completadas) AS series,
                           SUM(series_total) AS meta
                      FROM sesiones_series
                     WHERE creado_en >= :inicio AND creado_en < :fin
                     GROUP BY socio_id
               ) t ON t.socio_id = s.id
              WHERE s.activo = 1' . $filtro . '
              ORDER BY series_hoy DESC, s.nombre ASC'
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/** Máquinas con actividad registrada hoy (para el panel del entrenador). */
function maquinasConUsoHoy(PDO $pdo): array
{
    $rango = rangoDiaHoy();

    try {
        $stmt = $pdo->prepare(
            'SELECT m.id, m.nombre, m.codigo_qr,
                    COUNT(s.id) AS sesiones,
                    COALESCE(SUM(s.series_completadas), 0) AS series
               FROM maquinas m
               INNER JOIN sesiones_series s ON s.maquina_id = m.id
              WHERE s.creado_en >= :inicio AND s.creado_en < :fin
              GROUP BY m.id
              ORDER BY sesiones DESC, m.nombre ASC'
        );
        $stmt->execute(['inicio' => $rango['inicio'], 'fin' => $rango['fin']]);

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

// =============================================================================
// PASO 4 · CUENTAS DE ACCESO (tabla usuariosGim)
// =============================================================================

/** Mapa `socio_id => email` de las cuentas vinculadas a socios. */
function cuentasDeSocios(PDO $pdo): array
{
    try {
        $filas = $pdo->query('SELECT socio_id, email FROM usuariosGim WHERE socio_id IS NOT NULL')->fetchAll();
    } catch (PDOException $e) {
        return [];
    }

    $mapa = [];
    foreach ($filas as $fila) {
        $mapa[(int) $fila['socio_id']] = (string) $fila['email'];
    }

    return $mapa;
}

/**
 * Crea o actualiza la cuenta de acceso (usuariosGim) de un socio.
 *
 * - Sin correo y sin cuenta existente: no hace nada (el socio no tendrá acceso).
 * - Con correo y sin cuenta: la crea (contraseña obligatoria, mínimo 8 caracteres).
 * - Con cuenta existente: actualiza correo/nombre y la contraseña solo si se escribe.
 *
 * @return array{ok:bool, error:string}
 */
function guardarCuentaSocio(PDO $pdo, int $socioId, string $nombre, string $email, string $password): array
{
    $email    = mb_strtolower(limpiarTexto($email, 180), 'UTF-8');
    $password = (string) $password;

    try {
        $stmt = $pdo->prepare('SELECT id FROM usuariosGim WHERE socio_id = :socio_id LIMIT 1');
        $stmt->execute(['socio_id' => $socioId]);
        $cuentaId = (int) ($stmt->fetchColumn() ?: 0);
    } catch (PDOException $e) {
        return ['ok' => false, 'error' => 'No se pudo consultar la cuenta de acceso.'];
    }

    if ($email === '' && $cuentaId === 0) {
        return ['ok' => true, 'error' => ''];
    }

    if ($email === '') {
        return ['ok' => false, 'error' => 'Indica el correo de acceso del socio.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'El correo de acceso no es válido.'];
    }

    // El correo no puede pertenecer a otra cuenta.
    try {
        $stmt = $pdo->prepare('SELECT id, socio_id FROM usuariosGim WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $otra = $stmt->fetch();
    } catch (PDOException $e) {
        return ['ok' => false, 'error' => 'No se pudo comprobar el correo de acceso.'];
    }

    if ($otra !== false && (int) ($otra['socio_id'] ?? 0) !== $socioId) {
        return ['ok' => false, 'error' => 'Ese correo ya está usado por otra cuenta de acceso.'];
    }

    try {
        if ($cuentaId === 0) {
            if (mb_strlen($password, 'UTF-8') < 8) {
                return ['ok' => false, 'error' => 'La contraseña de acceso debe tener al menos 8 caracteres.'];
            }

            $stmt = $pdo->prepare(
                'INSERT INTO usuariosGim (email, password_hash, nombre, rol, socio_id, activo)
                 VALUES (:email, :hash, :nombre, :rol, :socio_id, 1)'
            );
            $stmt->execute([
                'email'    => $email,
                'hash'     => password_hash($password, PASSWORD_DEFAULT),
                'nombre'   => $nombre,
                'rol'      => 'usuario',
                'socio_id' => $socioId,
            ]);

            return ['ok' => true, 'error' => ''];
        }

        if ($password !== '') {
            if (mb_strlen($password, 'UTF-8') < 8) {
                return ['ok' => false, 'error' => 'La contraseña de acceso debe tener al menos 8 caracteres.'];
            }

            $stmt = $pdo->prepare(
                'UPDATE usuariosGim
                    SET email = :email, nombre = :nombre, password_hash = :hash
                  WHERE id = :id'
            );
            $stmt->execute([
                'email'  => $email,
                'nombre' => $nombre,
                'hash'   => password_hash($password, PASSWORD_DEFAULT),
                'id'     => $cuentaId,
            ]);

            return ['ok' => true, 'error' => ''];
        }

        $stmt = $pdo->prepare('UPDATE usuariosGim SET email = :email, nombre = :nombre WHERE id = :id');
        $stmt->execute(['email' => $email, 'nombre' => $nombre, 'id' => $cuentaId]);

        return ['ok' => true, 'error' => ''];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'Ese correo ya está usado por otra cuenta de acceso.'];
        }

        throw $e;
    }
}
