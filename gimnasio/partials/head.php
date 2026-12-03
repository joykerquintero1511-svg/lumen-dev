<?php
// =============================================================================
// partials/head.php — Inicio del documento (etiquetas <head>, fondo y <body>)
// =============================================================================
// Uso en una página:
//   $titulo      = 'Mi panel';          // obligatorio
//   $cuerpoClase = 'gym-body--auth';    // opcional, clases extra para <body>
//   include __DIR__ . '/partials/head.php';
// =============================================================================

$titulo      = $titulo ?? 'Gimnasio';
$cuerpoClase = $cuerpoClase ?? '';
$descripcion = $descripcion ?? 'Sistema de gimnasio de LumenDev: rutina por QR, control de cuota y avisos del salón.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B132B">
    <meta name="description" content="<?= htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8') ?>">
    <?php if (function_exists('csrfToken')): ?>
        <meta name="csrf-token" content="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <title><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?> | Gimnasio LumenDev</title>

    <link rel="icon" href="../imagenes/LogoLumenDev.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&amp;family=Space+Grotesk:wght@500;600;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <?php /* Identidad del sitio: este es el MISMO archivo que usa lumendev.one.
             El gimnasio hereda de ahí la paleta, las tipografías y el modo
             claro/oscuro. No debe sustituirse por variables duplicadas. */ ?>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="css/gimnasio.css">
</head>
<body class="gym-body <?= htmlspecialchars(trim($cuerpoClase), ENT_QUOTES, 'UTF-8') ?>">

<?php /* Evita el destello blanco si el visitante ya eligió el tema claro en el sitio principal. */ ?>
<script>
    (function () {
        try {
            if (localStorage.getItem('theme') === 'light') {
                document.body.classList.add('light-mode');
            }
        } catch (e) { /* modo privado: se ignora */ }
    })();
</script>

<a class="gym-skip" href="#contenido">Saltar al contenido</a>
<div class="gym-bg" aria-hidden="true"></div>
