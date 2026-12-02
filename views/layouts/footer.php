<?php if (esta_autenticado()): ?>
        </main>
    </div>
</div>
<?php else: ?>
    </div>
</main>
<?php endif; ?>

<?php
$archivoJsApp = __DIR__ . '/../../assets/js/app.js';
$versionJsApp = file_exists($archivoJsApp) ? (string)filemtime($archivoJsApp) : '1';
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= e(asset_url('assets/js/app.js')) ?>?v=<?= e($versionJsApp) ?>"></script>
</body>
</html>
