<?php
require_once __DIR__ . '/config.php';

$usuarioActual  = function_exists('usuarioActual') ? usuarioActual() : null;
$esAdminActual  = function_exists('esAdmin') ? esAdmin() : false;
$tieneProActual = function_exists('tieneAccesoPro') ? tieneAccesoPro() : false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso y Cuenta | LumenDev</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" href="imagenes/LogoLumenDev.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .auth-wrapper {
            max-width: 460px;
            margin: 120px auto 70px;
            padding: 0 20px;
        }
        .auth-title-box {
            text-align: center;
            margin-bottom: 26px;
        }
        .auth-title-box p {
            color: var(--text-muted);
            margin-top: 8px;
            font-size: 0.95rem;
        }
        .auth-step {
            display: none;
        }
        .auth-step.is-active {
            display: block;
            animation: fadeStep 0.22s ease;
        }
        @keyframes fadeStep {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .auth-switch-row {
            margin-top: 16px;
            text-align: center;
            font-size: 0.88rem;
            color: var(--text-muted);
        }
        .auth-link-btn {
            background: none;
            border: none;
            color: var(--accent-cyan, #0EA5E9);
            font-weight: 600;
            cursor: pointer;
            text-decoration: underline;
            font-size: inherit;
        }
        .auth-link-btn:hover {
            color: #38BDF8;
        }
        .verif-hint {
            font-size: 0.86rem;
            color: var(--text-muted);
            margin-bottom: 16px;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <canvas id="neonCanvas"></canvas>

    <header class="header">
        <div class="logo-container">
            <img src="imagenes/LogoLumenDevblanco.png" alt="Logo LumenDev" class="logo">
            <span class="brand-text">LUMEN <strong>DEV</strong></span>
        </div>

        <nav class="navbar">
            <a href="index.php#inicio">Inicio</a>
            <a href="index.php#portafolio">Portafolio</a>
            <a href="index.php#servicios">Servicios</a>
            <a href="index.php#contacto">Contacto</a>
            <?php if ($esAdminActual): ?>
                <a href="panel_admin.php">Panel Admin</a>
            <?php endif; ?>
            <?php if ($usuarioActual !== null): ?>
                <a href="logout.php">Salir</a>
            <?php endif; ?>
            <button id="theme-toggle" class="theme-btn" type="button" aria-label="Cambiar tema">☀️</button>
        </nav>

        <div class="header-spacer"></div>
    </header>

    <main class="auth-wrapper">
        <div class="auth-title-box">
            <h1 class="section-title" style="margin-bottom: 6px;">Portal de <span>Acceso</span></h1>
            <p id="auth-subtitle">Ingresa con tu cuenta para acceder a las funciones de LumenDev.</p>
        </div>

        <?php if ($usuarioActual !== null): ?>
            <div class="cotizador-container">
                <h3>Sesión iniciada: <?= htmlspecialchars($usuarioActual['nombre'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p>
                    Correo: <strong><?= htmlspecialchars($usuarioActual['email'], ENT_QUOTES, 'UTF-8') ?></strong> ·
                    Rol: <strong><?= htmlspecialchars(strtoupper($usuarioActual['rol']), ENT_QUOTES, 'UTF-8') ?></strong> ·
                    PRO: <strong><?= $tieneProActual ? 'ACTIVO' : 'NO' ?></strong>
                </p>
                <div style="display: flex; gap: 12px; flex-wrap: wrap; justify-content: center; margin-top: 20px;">
                    <a href="index.php" class="btn btn-primary" style="margin: 0;">Ir al Inicio</a>
                    <?php if ($esAdminActual): ?>
                        <a href="panel_admin.php" class="btn btn-secondary" style="margin: 0;">Panel Admin</a>
                    <?php endif; ?>
                    <a href="logout.php" class="btn btn-secondary" style="margin: 0;">Cerrar sesión</a>
                </div>
            </div>
        <?php else: ?>
            <!-- PASO 1: LOGIN -->
            <div id="step-login" class="auth-step is-active">
                <form id="form-login" class="contacto-form" action="login.php" method="POST">
                    <h2 style="color: var(--accent-cyan); margin-bottom: 18px; font-size: 1.35rem;">Iniciar Sesión</h2>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <div class="form-group">
                        <label for="login-email">Correo Electrónico</label>
                        <input type="email" id="login-email" name="email" placeholder="tu@email.com" required>
                    </div>

                    <div class="form-group">
                        <label for="login-password">Contraseña</label>
                        <input type="password" id="login-password" name="password" placeholder="Tu contraseña" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Entrar</button>

                    <div class="auth-switch-row">
                        ¿No tienes cuenta?
                        <button type="button" id="ir-a-registro" class="auth-link-btn">Crear una cuenta</button>
                    </div>
                </form>
            </div>

            <!-- PASO 2: CREAR CUENTA -->
            <div id="step-registro" class="auth-step">
                <form id="form-registro" class="contacto-form" action="registrar.php" method="POST">
                    <h2 style="color: var(--accent-cyan); margin-bottom: 18px; font-size: 1.35rem;">Crear Cuenta</h2>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <div class="form-group">
                        <label for="reg-nombre">Nombre o Empresa</label>
                        <input type="text" id="reg-nombre" name="nombre" placeholder="Tu nombre o empresa" required>
                    </div>

                    <div class="form-group">
                        <label for="reg-email">Correo Electrónico</label>
                        <input type="email" id="reg-email" name="email" placeholder="tu@email.com" required>
                    </div>

                    <div class="form-group">
                        <label for="reg-password">Contraseña (mín. 8 caracteres)</label>
                        <input type="password" id="reg-password" name="password" minlength="8" placeholder="Crea una contraseña" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Registrarme</button>

                    <div class="auth-switch-row">
                        ¿Ya tienes cuenta?
                        <button type="button" id="ir-a-login-desde-reg" class="auth-link-btn">Iniciar sesión</button>
                    </div>
                </form>
            </div>

            <!-- PASO 3: VERIFICAR CORREO -->
            <div id="step-verificar" class="auth-step">
                <form id="form-verificar" class="contacto-form" action="verificar_correo.php" method="POST">
                    <h2 style="color: var(--accent-cyan); margin-bottom: 10px; font-size: 1.35rem;">Verificar Correo</h2>
                    <p class="verif-hint">Enviamos un código de 6 dígitos a tu correo. Ingrésalo aquí para activar tu cuenta.</p>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="accion" id="verif-accion" value="verificar">

                    <div class="form-group">
                        <label for="verif-email">Correo Registrado</label>
                        <input type="email" id="verif-email" name="email" placeholder="tu@email.com" required>
                    </div>

                    <div class="form-group">
                        <label for="verif-codigo">Código de 6 Dígitos</label>
                        <input type="text" id="verif-codigo" name="codigo" maxlength="6" pattern="\d{6}" placeholder="123456">
                    </div>

                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button type="submit" id="btn-verificar-codigo" class="btn btn-primary" style="flex: 1; margin: 0;">Verificar Cuenta</button>
                        <button type="button" id="btn-reenviar-codigo" class="btn btn-secondary" style="margin: 0;">Reenviar</button>
                    </div>

                    <div class="auth-switch-row">
                        <button type="button" id="ir-a-login-desde-verif" class="auth-link-btn">Volver a iniciar sesión</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <div class="footer-content">
            <p>&copy; 2026 <strong>LUMEN<span>DEV</span></strong>. Todos los derechos reservados.</p>
            <p class="footer-sub">Diseño y Desarrollo Web por Joyker Quintero.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="app.js"></script>
</body>
</html>