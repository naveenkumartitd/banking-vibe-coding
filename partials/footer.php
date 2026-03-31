    </main>
    <?php $scriptVersion = (string) @filemtime(__DIR__ . '/../assets/app.js'); ?>
    <script src="assets/app.js?v=<?= e($scriptVersion !== '' ? $scriptVersion : '1') ?>"></script>
</body>
</html>
