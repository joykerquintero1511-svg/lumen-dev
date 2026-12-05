<?php
// admin_estadisticas.php - Panel privado de estadísticas para administradores de LumenDev
require_once __DIR__ . '/config.php';

$usuario = function_exists('usuarioActual') ? usuarioActual() : null;
if ($usuario === null || !function_exists('esAdmin') || !esAdmin()) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="robots" content="noindex, nofollow">
        <title>Acceso restringido - LumenDev</title>
        <style>
            body { background:#070b14; color:#e6eef8; font-family:system-ui,sans-serif; display:grid; place-items:center; min-height:100vh; margin:0; }
            .box { background:#0f172a; border:1px solid #1e293b; padding:2rem; border-radius:12px; max-width:420px; text-align:center; }
            a { color:#00ffcc; text-decoration:none; font-weight:600; }
        </style>
    </head>
    <body>
        <div class="box">
            <h2>Acceso restringido</h2>
            <p>Esta sección es exclusiva para los administradores de LumenDev.</p>
            <a href="acceso.php">Ir a iniciar sesión</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$dias = isset($_GET['dias']) ? (int) $_GET['dias'] : 30;
if (!in_array($dias, [7, 30, 90], true)) {
    $dias = 30;
}

$pdo = obtenerConexionPDO();
$fechaCorte = date('Y-m-d H:i:s', strtotime("-{$dias} days"));

$stmtVistas = $pdo->prepare("
    SELECT etiqueta, COUNT(*) AS total
    FROM metricas_eventos
    WHERE tipo_evento = 'vista_pagina'
      AND creado_en >= :desde
    GROUP BY etiqueta
    ORDER BY total DESC
    LIMIT 15
");
$stmtVistas->execute([':desde' => $fechaCorte]);
$topVistas = $stmtVistas->fetchAll();

$stmtClics = $pdo->prepare("
    SELECT etiqueta, COUNT(*) AS total
    FROM metricas_eventos
    WHERE tipo_evento = 'clic'
      AND creado_en >= :desde
    GROUP BY etiqueta
    ORDER BY total DESC
    LIMIT 15
");
$stmtClics->execute([':desde' => $fechaCorte]);
$topClics = $stmtClics->fetchAll();

$stmtBusquedas = $pdo->prepare("
    SELECT termino, COUNT(*) AS veces, ROUND(AVG(resultados), 1) AS prom_resultados
    FROM busquedas_sitio
    WHERE creado_en >= :desde
    GROUP BY termino
    ORDER BY veces DESC
    LIMIT 20
");
$stmtBusquedas->execute([':desde' => $fechaCorte]);
$topBusquedas = $stmtBusquedas->fetchAll();

$stmtSinResultados = $pdo->prepare("
    SELECT termino, COUNT(*) AS veces
    FROM busquedas_sitio
    WHERE resultados = 0
      AND creado_en >= :desde
    GROUP BY termino
    ORDER BY veces DESC
    LIMIT 15
");
$stmtSinResultados->execute([':desde' => $fechaCorte]);
$busquedasVacias = $stmtSinResultados->fetchAll();

$stmtTotales = $pdo->prepare("
    SELECT
        SUM(CASE WHEN tipo_evento = 'vista_pagina' THEN 1 ELSE 0 END) AS total_vistas,
        SUM(CASE WHEN tipo_evento = 'clic' THEN 1 ELSE 0 END) AS total_clics
    FROM metricas_eventos
    WHERE creado_en >= :desde
");
$stmtTotales->execute([':desde' => $fechaCorte]);
$totales = $stmtTotales->fetch() ?: ['total_vistas' => 0, 'total_clics' => 0];

$stmtTotalBusq = $pdo->prepare("
    SELECT COUNT(*) AS total_busquedas
    FROM busquedas_sitio
    WHERE creado_en >= :desde
");
$stmtTotalBusq->execute([':desde' => $fechaCorte]);
$totalBusquedas = (int) ($stmtTotalBusq->fetchColumn() ?: 0);

$nombreAdmin = (string) ($usuario['nombre'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Estadísticas Admin - LumenDev</title>
    <style>
        :root {
            --bg: #070b14;
            --card: #0e1626;
            --border: #1e2d47;
            --text: #e6eef8;
            --muted: #8fa3bd;
            --accent: #00ffcc;
            --warn: #f59e0b;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, sans-serif;
            padding: 1.5rem;
        }
        .wrap { max-width: 1150px; margin: 0 auto; }
        .top {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
            gap: 1rem; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border);
        }
        h1 { margin: 0; font-size: 1.45rem; }
        h1 span { color: var(--accent); }
        .meta { color: var(--muted); font-size: 0.9rem; margin-top: 0.25rem; }
        .filtros { display: flex; flex-wrap: wrap; gap: 0.45rem; }
        .filtros a {
            display: inline-block; padding: 0.45rem 0.85rem; border-radius: 8px;
            border: 1px solid var(--border); color: var(--text); text-decoration: none; font-size: 0.9rem;
        }
        .filtros a.activo { background: var(--accent); color: #051018; border-color: var(--accent); font-weight: 700; }
        .kpis {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem; margin-bottom: 1.5rem;
        }
        .kpi {
            background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 1.1rem;
        }
        .kpi .label { color: var(--muted); font-size: 0.85rem; }
        .kpi .val { font-size: 1.8rem; font-weight: 700; color: var(--accent); margin-top: 0.3rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 1.25rem; }
        .panel {
            background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 1.15rem;
        }
        .panel h2 { margin: 0 0 0.9rem; font-size: 1.05rem; }
        table { width: 100%; border-collapse: collapse; font-size: 0.92rem; }
        th, td { padding: 0.55rem 0.4rem; border-bottom: 1px solid rgba(30, 45, 71, 0.6); text-align: left; }
        th { color: var(--muted); font-weight: 600; }
        td:last-child, th:last-child { text-align: right; }
        .vacio { color: var(--muted); font-size: 0.9rem; padding: 0.6rem 0; }
        .badge-cero { color: var(--warn); font-weight: 600; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="top">
        <div>
            <h1>Panel de Estadísticas <span>LumenDev</span></h1>
            <div class="meta">Admin conectado: <?= htmlspecialchars($nombreAdmin, ENT_QUOTES, 'UTF-8') ?> · Últimos <?= $dias ?> días</div>
        </div>
        <div class="filtros">
            <a href="?dias=7" class="<?= $dias === 7 ? 'activo' : '' ?>">7 días</a>
            <a href="?dias=30" class="<?= $dias === 30 ? 'activo' : '' ?>">30 días</a>
            <a href="?dias=90" class="<?= $dias === 90 ? 'activo' : '' ?>">90 días</a>
            <a href="index.php">Volver al sitio</a>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi">
            <div class="label">Vistas de página</div>
            <div class="val"><?= (int) ($totales['total_vistas'] ?? 0) ?></div>
        </div>
        <div class="kpi">
            <div class="label">Clics registrados</div>
            <div class="val"><?= (int) ($totales['total_clics'] ?? 0) ?></div>
        </div>
        <div class="kpi">
            <div class="label">Búsquedas internas</div>
            <div class="val"><?= $totalBusquedas ?></div>
        </div>
    </div>

    <div class="grid">
        <div class="panel">
            <h2>Páginas más vistas</h2>
            <?php if (!$topVistas): ?>
                <div class="vacio">Aún no hay vistas registradas en este período.</div>
            <?php else: ?>
                <table>
                    <thead><tr><th>Página / Sección</th><th>Vistas</th></tr></thead>
                    <tbody>
                    <?php foreach ($topVistas as $fila): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $fila['etiqueta'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $fila['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h2>Botones y secciones con más clics</h2>
            <?php if (!$topClics): ?>
                <div class="vacio">Aún no hay clics registrados en este período.</div>
            <?php else: ?>
                <table>
                    <thead><tr><th>Elemento</th><th>Clics</th></tr></thead>
                    <tbody>
                    <?php foreach ($topClics as $fila): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $fila['etiqueta'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $fila['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h2>Lo que más buscan los usuarios</h2>
            <?php if (!$topBusquedas): ?>
                <div class="vacio">Aún no hay búsquedas internas registradas.</div>
            <?php else: ?>
                <table>
                    <thead><tr><th>Término</th><th>Prom. res.</th><th>Veces</th></tr></thead>
                    <tbody>
                    <?php foreach ($topBusquedas as $fila): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $fila['termino'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $fila['prom_resultados'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $fila['veces'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h2>Búsquedas sin resultados (ideas nuevas)</h2>
            <?php if (!$busquedasVacias): ?>
                <div class="vacio">No hay búsquedas sin resultados en este período.</div>
            <?php else: ?>
                <table>
                    <thead><tr><th>Qué buscaron sin hallar</th><th>Veces</th></tr></thead>
                    <tbody>
                    <?php foreach ($busquedasVacias as $fila): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $fila['termino'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="badge-cero"><?= (int) $fila['veces'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>