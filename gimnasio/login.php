<?php
require_once __DIR__ . '/api/sesion.php';

$error = '';

if (estaAutenticado()) {
    redirigirPorRol((string) $_SESSION['rol']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $rol = trim($_POST['rol'] ?? 'usuario');

    $resultado = iniciarSesionSocio($pdo, $nombre, $rol);

    if ($resultado['ok']) {
        redirigirPorRol((string) $_SESSION['rol']);
    } else {
        $error = $resultado['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Gimnasio LumenDev</title>
</head>
<body>
    <main>
        <h1>Iniciar Sesión</h1>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <label for="nombre">Nombre del socio</label>
            <input id="nombre" name="nombre" type="text" value="Socio Demo" required>

            <label for="rol">Rol</label>
            <select id="rol" name="rol">
                <option value="usuario">usuario</option>
                <option value="entrenador">entrenador</option>
                <option value="administrador">administrador</option>
            </select>

            <button type="submit">Entrar</button>
        </form>
    </main>
</body>
</html>
