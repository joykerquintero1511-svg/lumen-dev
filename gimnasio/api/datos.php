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
 * Devuelve [maquina_id => ['completadas'=>int, 'total'=>int, 'repeticiones'=>int]].
 *
 * @return array<int, array{completadas:int, total:int, repeticiones:int}>
 */
function progresoRutina(PDO $pdo, int $socioId): array
{
    try {
        $stmt = $pdo->prepare(
            'SELECT maquina_id, series_total, repeticiones, series_completadas
               FROM sesiones_series
              WHERE socio_id = :socio_id
                AND DATE(creado_en) = CURDATE()
              ORDER BY creado_en DESC'
        );
        $stmt->execute(['socio_id' => $socioId]);
        $filas = $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }

    $progreso = [];
    foreach ($filas as $fila) {
        $maquinaId = (int) $fila['maquina_id'];
        if (!isset($progreso[$maquinaId])) {
            $progreso[$maquinaId] = [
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
