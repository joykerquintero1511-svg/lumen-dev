<?php
// registrar_metrica.php - Registra vistas, clics y búsquedas de visitantes
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

if (esAdmin()) {
    echo json_encode(['ok' => true, 'ignorado' => 'admin']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$accion = $input['accion'] ?? '';
$ruta   = substr(trim((string) ($input['ruta'] ?? ($_SERVER['HTTP_REFERER'] ?? '/'))), 0, 200);

try {
    $pdo = obtenerConexionPDO();

    if ($accion === 'busqueda') {
        $termino = mb_strtolower(trim((string) ($input['termino'] ?? '')));
        $resultados = max(0, (int) ($input['resultados'] ?? 0));

        if (mb_strlen($termino) >= 2 && mb_strlen($termino) <= 120) {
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

    $tipoEvento = ($input['tipo'] ?? 'clic') === 'vista_pagina' ? 'vista_pagina' : 'clic';
    $etiqueta   = substr(trim((string) ($input['etiqueta'] ?? '')), 0, 120);

    if ($etiqueta === '') {
        http_response_code(400);
        echo json_encode(['ok' => false]);
        exit;
    }

    $stmt = $pdo->prepare('
        INSERT INTO metricas_eventos (tipo_evento, etiqueta, ruta)
        VALUES (:tipo, :etiqueta, :ruta)
    ');
    $stmt->execute([
        ':tipo'     => $tipoEvento,
        ':etiqueta' => $etiqueta,
        ':ruta'     => $ruta,
    ]);

    echo json_encode(['ok' => true]);
} catch (PDOException $e) {
    error_log('Error registrar_metrica.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false]);
}