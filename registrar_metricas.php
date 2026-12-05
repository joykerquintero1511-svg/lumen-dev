<?php
// registrar_metrica.php - Registra vistas, clics y búsquedas de visitantes
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

if (function_exists('esAdmin') && esAdmin()) {
    echo json_encode(['ok' => true, 'ignorado' => 'admin']);
    exit;
}

$rawBody = file_get_contents('php://input');
$input = json_decode($rawBody ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

$limpiarTexto = static function ($valor, int $maxLen): string {
    $texto = preg_replace('/[\r\n\t]+/', ' ', trim((string) $valor));
    return mb_substr((string) $texto, 0, $maxLen);
};

$ruta = $limpiarTexto($input['ruta'] ?? ($_SERVER['HTTP_REFERER'] ?? '/'), 200);
if ($ruta === '') {
    $ruta = '/';
}

$accion = $limpiarTexto($input['accion'] ?? '', 40);

try {
    $pdo = obtenerConexionPDO();

    if ($accion === 'busqueda') {
        $termino = mb_strtolower($limpiarTexto($input['termino'] ?? '', 120));
        $resultados = max(0, (int) ($input['resultados'] ?? 0));

        if (mb_strlen($termino) >= 2) {
            $stmt = $pdo->prepare('
                INSERT INTO busquedas_sitio (termino, resultados, ruta)
                VALUES (:termino, :resultados, :ruta)
            ');
            $stmt->execute([
                ':termino'    => $termino,
                ':resultados' => $resultados,
                ':ruta'       => $ruta,
            ]);
        }

        echo json_encode(['ok' => true]);
        exit;
    }

    $tipoRaw = $input['tipo'] ?? 'clic';
    $tipoEvento = ($tipoRaw === 'vista_pagina') ? 'vista_pagina' : 'clic';
    $etiqueta = $limpiarTexto($input['etiqueta'] ?? '', 120);

    if ($etiqueta === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'missing_etiqueta']);
        exit;
    }

    // Evita doble inserción idéntica en el mismo segundo (ej. doble toque rápido)
    $stmtDup = $pdo->prepare('
        SELECT id
        FROM metricas_eventos
        WHERE tipo_evento = :tipo
          AND etiqueta = :etiqueta
          AND ruta = :ruta
          AND creado_en >= DATE_SUB(NOW(), INTERVAL 1 SECOND)
        LIMIT 1
    ');
    $stmtDup->execute([
        ':tipo'     => $tipoEvento,
        ':etiqueta' => $etiqueta,
        ':ruta'     => $ruta,
    ]);

    if (!$stmtDup->fetch()) {
        $stmt = $pdo->prepare('
            INSERT INTO metricas_eventos (tipo_evento, etiqueta, ruta)
            VALUES (:tipo, :etiqueta, :ruta)
        ');
        $stmt->execute([
            ':tipo'     => $tipoEvento,
            ':etiqueta' => $etiqueta,
            ':ruta'     => $ruta,
        ]);
    }

    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    error_log('Error registrar_metrica.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server_error']);
}