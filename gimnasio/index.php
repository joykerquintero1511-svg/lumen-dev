<?php
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/config/db.php';

$socio = $pdo->query("SELECT * FROM socios LIMIT 1")->fetch();
$maquinas = $pdo->query("SELECT * FROM maquinas")->fetchAll();
$avisos = $pdo->query("SELECT * FROM avisos ORDER BY creado_en DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gimnasio | LumenDev</title>
</head>
<body>
    <h1>Sistema Gimnasio — Paso 1</h1>
    <p>Socio: <strong><?= htmlspecialchars($socio['nombre'] ?? '') ?></strong> | Turno: <?= htmlspecialchars($socio['horario_turno'] ?? '') ?></p>
    <p>Vencimiento: <strong><?= htmlspecialchars($socio['vencimiento_cuota'] ?? '') ?></strong> | Asistencias: <?= (int)($socio['asistencias_mes'] ?? 0) ?></p>

    <h2>Máquinas (QR)</h2>
    <ul>
        <?php foreach ($maquinas as $m): ?>
            <li><strong><?= htmlspecialchars($m['codigo_qr']) ?></strong> — <?= htmlspecialchars($m['nombre']) ?> (<?= htmlspecialchars($m['musculos']) ?>)</li>
        <?php endforeach; ?>
    </ul>

    <h2>Avisos y Recordatorios</h2>
    <ul>
        <?php foreach ($avisos as $a): ?>
            <li>[<?= htmlspecialchars($a['tipo']) ?>] <strong><?= htmlspecialchars($a['titulo']) ?>:</strong> <?= htmlspecialchars($a['mensaje']) ?></li>
        <?php endforeach; ?>
    </ul>
</body>
</html>