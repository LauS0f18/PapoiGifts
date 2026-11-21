<?php
// Pie común: scripts y cierre del documento.
// Variable opcional: $scripts (arreglo de rutas JS propias de la página).
?>
    <?php foreach (($scripts ?? []) as $script): ?>
        <script src="<?= htmlspecialchars($script) ?>"></script>
    <?php endforeach; ?>
</body>
</html>