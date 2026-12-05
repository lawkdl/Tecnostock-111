<?php
/**
 * pie.php
 * Cierra lo que abrió cabecera.php: </main>, pie de página y scripts.
 */
$layout = $layout ?? 'app';
?>
</main>

<?php if ($layout === 'app'): ?>
    <footer class="ts-pie">
        <div class="container d-flex flex-wrap justify-content-between gap-2">
            <span>TecnoStock · Sistema de inventario</span>
            <span>Proyecto académico · PHP + MySQL + Bootstrap</span>
        </div>
    </footer>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/validaciones.js?v=<?= (int) @filemtime(__DIR__ . "/../assets/js/validaciones.js") ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/interfaz.js?v=<?= (int) @filemtime(__DIR__ . "/../assets/js/interfaz.js") ?>"></script>
</body>
</html>
