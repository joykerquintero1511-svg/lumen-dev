<?php
// panel_admin.php - Vista restringida para administradores
require_once __DIR__ . '/config.php';

if (!esAdmin()) {
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Acceso restringido</title></head>';
    echo '<body style="font-family:Poppins,sans-serif;background:#0B132B;color:#F8FAFC;padding:40px;">';
    echo '<h2>Acceso restringido</h2><p>Esta sección está reservada para administradores.</p>';
    echo '<a href="index.php" style="color:#0EA5E9;">Volver a la página principal</a></body></html>';
    exit;
}

$pdo = obtenerConexionPDO();

// Actualizar rol o acceso PRO de un usuario desde el panel admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usuario_id'], $_POST['nuevo_rol'])) {
    $tokenPost = $_POST['csrf_token'] ?? '';
    if (!empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $tokenPost)) {
        $idTarget  = (int) $_POST['usuario_id'];
        $nuevoRol  = in_array($_POST['nuevo_rol'], ['usuario', 'pro', 'admin'], true) ? $_POST['nuevo_rol'] : 'usuario';
        $nuevoPro  = ($nuevoRol === 'pro' || $nuevoRol === 'admin' || !empty($_POST['acceso_pro'])) ? 1 : 0;

        $stmtUpd = $pdo->prepare('UPDATE usuarios SET rol = :rol, acceso_pro = :pro WHERE id = :id');
        $stmtUpd->execute([
            ':rol' => $nuevoRol,
            ':pro' => $nuevoPro,
            ':id'  => $idTarget,
        ]);
        header('Location: panel_admin.php?actualizado=1');
        exit;
    }
}

$mensajes = $pdo->query('SELECT * FROM mensajes_contacto ORDER BY fecha_creacion DESC LIMIT 50')->fetchAll();
$usuarios = $pdo->query('SELECT id, nombre, email, rol, acceso_pro, fecha_registro FROM usuarios ORDER BY id DESC')->fetchAll();
$adminActual = usuarioActual();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <meta name="robots" content="noindex, nofollow">
    <title>Panel de Administración | LumenDev</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .admin-wrapper { max-width: 1150px; margin: 110px auto 60px; padding: 0 20px; }
        .admin-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 30px; }
        .admin-card { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 14px; padding: 24px; margin-bottom: 30px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 680px; }
        th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--border-color); font-size: 0.92rem; }
        th { color: var(--accent-cyan); font-weight: 600; }
        select, button.mini-btn { padding: 6px 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--bg-color); color: var(--text-color); cursor: pointer; }
        button.mini-btn { background: var(--accent-cyan); color: #fff; border-color: var(--accent-cyan); font-weight: 600; }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo-container">
            <img src="imagenes/LogoLumenDevblanco.png" alt="Logo LumenDev" class="logo">
            <span class="brand-text">LUMEN <strong>DEV</strong></span>
        </div>
        <nav class="navbar">
            <a href="index.php">Inicio</a>
            <a href="panel_admin.php">Panel Admin</a>
            <a href="logout.php">Cerrar sesión</a>
        </nav>
        <div class="header-spacer"></div>
    </header>

    <main class="admin-wrapper">
        <div class="admin-top">
            <div>
                <h1>Panel de Administración</h1>
                <p style="color: var(--text-muted);">Sesión activa: <?= htmlspecialchars($adminActual['nombre'], ENT_QUOTES, 'UTF-8') ?> (Admin)</p>
            </div>
            <a href="index.php" class="btn btn-secondary">Volver a la Web</a>
        </div>

        <section class="admin-card">
            <h2 style="margin-bottom: 16px; color: var(--accent-cyan);">Usuarios y Acceso PRO</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>PRO</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td>#<?= (int) $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <form method="POST" style="display:flex; gap:8px; align-items:center;">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="usuario_id" value="<?= (int) $u['id'] ?>">
                                    <select name="nuevo_rol">
                                        <option value="usuario" <?= $u['rol'] === 'usuario' ? 'selected' : '' ?>>usuario</option>
                                        <option value="pro" <?= $u['rol'] === 'pro' ? 'selected' : '' ?>>pro</option>
                                        <option value="admin" <?= $u['rol'] === 'admin' ? 'selected' : '' ?>>admin</option>
                                    </select>
                                    <label style="font-size:0.85rem;">
                                        <input type="checkbox" name="acceso_pro" value="1" <?= (int) $u['acceso_pro'] === 1 ? 'checked' : '' ?>> PRO
                                    </label>
                                    <button type="submit" class="mini-btn">Guardar</button>
                                </form>
                            </td>
                            <td><?= ((int) $u['acceso_pro'] === 1 || $u['rol'] === 'pro' || $u['rol'] === 'admin') ? 'Activo' : 'No' ?></td>
                            <td><?= htmlspecialchars($u['fecha_registro'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="admin-card">
            <h2 style="margin-bottom: 16px; color: var(--accent-cyan);">Mensajes y Cotizaciones Recibidas</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>Correo</th>
                        <th>Servicios</th>
                        <th>Estimado</th>
                        <th>Mensaje</th>
                        <th>Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mensajes as $m): ?>
                        <tr>
                            <td>#<?= (int) $m['id'] ?></td>
                            <td><?= htmlspecialchars($m['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($m['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($m['servicios_seleccionados'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td>$<?= htmlspecialchars((string) $m['total_estimado'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($m['mensaje'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($m['fecha_creacion'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>