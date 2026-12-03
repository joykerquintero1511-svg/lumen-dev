<?php
// =============================================================================
// partials/foot.php — Pie de página y scripts de cierre
// =============================================================================
// Debe incluirse al final de cada página, después del </main>.
// $scriptsExtra = ['escanear.js', 'rutina.js']  → scripts propios de la página.
// =============================================================================

$scriptsExtra = $scriptsExtra ?? [];
?>
<footer class="gym-footer">
    <div class="gym-footer__inner">
        <div class="gym-footer__brand">
            <i class="fa-solid fa-dumbbell" aria-hidden="true"></i>
            <span><strong>LUMEN DEV</strong> · Sistema de gimnasio</span>
        </div>

        <nav class="gym-footer__links" aria-label="Enlaces del pie">
            <a href="../index.php">Sitio principal</a>
            <a href="instalar.php">Estado del sistema</a>
            <a href="login.php">Acceso</a>
        </nav>

        <p class="gym-footer__legal">
            &copy; <?= date('Y') ?> LumenDev. Demo del módulo de gimnasio — Paso 1 y 2 (diseño).
        </p>
    </div>
</footer>

<script src="js/gimnasio.js" defer></script>
<?php foreach ($scriptsExtra as $script): ?>
    <script src="js/<?= e($script) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
