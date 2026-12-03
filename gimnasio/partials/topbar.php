<?php
// =============================================================================
// partials/topbar.php — Barra superior del sistema de gimnasio
// =============================================================================
// Uso: se incluye después de partials/head.php.
//   $usuario = usuarioSesion();   // puede ser null en páginas públicas
//   $activo  = 'inicio';          // inicio | rutina | avisos | admin | entrenador | instalar
// =============================================================================

$usuario = $usuario ?? null;
$activo  = $activo ?? '';

$rolesEtiqueta = [
    'usuario'       => 'Socio',
    'entrenador'    => 'Entrenador',
    'administrador' => 'Administrador',
];

$rolActual  = strtolower((string) ($usuario['rol'] ?? 'usuario'));
$rolTexto   = $rolesEtiqueta[$rolActual] ?? 'Socio';
$nombreUser = (string) ($usuario['nombre'] ?? 'Invitado');
$esAdmin    = $rolActual === 'administrador';
$esEntrena  = $rolActual === 'entrenador';

// Enlaces de navegación compartidos entre la barra de escritorio y la de móvil.
$enlaces = [
    ['clave' => 'inicio', 'href' => 'index.php', 'texto' => 'Mi panel', 'icono' => 'fa-solid fa-house'],
];

// Escanear QR solo tiene sentido con una cuenta de socio conectada.
if ($usuario !== null && strtolower((string) ($usuario['rol'] ?? '')) === 'usuario') {
    $enlaces[] = ['clave' => 'escanear', 'href' => 'escanear.php', 'texto' => 'Escanear QR', 'icono' => 'fa-solid fa-qrcode'];
}

$enlaces[] = ['clave' => 'rutina', 'href' => 'index.php#rutina', 'texto' => 'Mi rutina', 'icono' => 'fa-solid fa-dumbbell'];
$enlaces[] = ['clave' => 'avisos', 'href' => 'index.php#avisos', 'texto' => 'Avisos', 'icono' => 'fa-solid fa-bullhorn'];

if ($esAdmin) {
    $enlaces[] = ['clave' => 'admin', 'href' => 'admin.php', 'texto' => 'Panel admin', 'icono' => 'fa-solid fa-shield-halved'];
}
if ($esEntrena) {
    $enlaces[] = ['clave' => 'entrenador', 'href' => 'entrenador.php', 'texto' => 'Panel entrenador', 'icono' => 'fa-solid fa-clipboard-list'];
}
if ($esAdmin) {
    $enlaces[] = ['clave' => 'instalar', 'href' => 'instalar.php', 'texto' => 'Instalación', 'icono' => 'fa-solid fa-database'];
}
?>
<header class="gym-topbar">
    <div class="gym-topbar__inner">
        <a class="gym-brand" href="index.php" aria-label="LumenDev Gimnasio — ir al panel">
            <img class="gym-brand__logo gym-brand__logo--light" src="../imagenes/LogoLumenDevblanco.png" alt="">
            <img class="gym-brand__logo gym-brand__logo--dark" src="../imagenes/LogoLumenDevnegro.png" alt="">
            <span class="gym-brand__text">LUMEN <strong>DEV</strong></span>
            <span class="gym-brand__badge">Gimnasio</span>
        </a>

        <nav class="gym-nav" aria-label="Navegación del gimnasio">
            <?php foreach ($enlaces as $enlace): ?>
                <a class="gym-nav__link<?= $activo === $enlace['clave'] ? ' is-active' : '' ?>" href="<?= htmlspecialchars($enlace['href'], ENT_QUOTES, 'UTF-8') ?>">
                    <i class="<?= htmlspecialchars($enlace['icono'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                    <?= htmlspecialchars($enlace['texto'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="gym-topbar__actions">
            <button class="gym-icon-btn" id="gym-theme" type="button" title="Cambiar tema" aria-label="Cambiar entre tema claro y oscuro">
                <i class="fa-solid fa-moon" aria-hidden="true"></i>
            </button>

            <?php if ($usuario !== null): ?>
                <div class="gym-user" title="<?= htmlspecialchars($nombreUser, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="gym-user__avatar" aria-hidden="true"><?= htmlspecialchars(iniciales($nombreUser), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="gym-user__meta">
                        <strong><?= htmlspecialchars($nombreUser, ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= htmlspecialchars($rolTexto, ENT_QUOTES, 'UTF-8') ?></small>
                    </span>
                </div>

                <a class="gym-icon-btn gym-icon-btn--logout" href="logout.php" title="Cerrar sesión" aria-label="Cerrar sesión">
                    <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                </a>
            <?php else: ?>
                <a class="gym-btn gym-btn--small gym-btn--ghost" href="login.php">Iniciar sesión</a>
            <?php endif; ?>

            <button class="gym-burger" id="gym-burger" type="button" aria-expanded="false" aria-controls="gym-mobile-nav" aria-label="Abrir menú de navegación">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <nav class="gym-mobile-nav" id="gym-mobile-nav" aria-label="Navegación móvil del gimnasio">
        <?php foreach ($enlaces as $enlace): ?>
            <a class="<?= $activo === $enlace['clave'] ? 'is-active' : '' ?>" href="<?= htmlspecialchars($enlace['href'], ENT_QUOTES, 'UTF-8') ?>">
                <i class="<?= htmlspecialchars($enlace['icono'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                <?= htmlspecialchars($enlace['texto'], ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
        <?php if ($usuario !== null): ?>
            <a href="logout.php"><i class="fa-solid fa-power-off" aria-hidden="true"></i> Cerrar sesión</a>
        <?php endif; ?>
    </nav>
</header>
