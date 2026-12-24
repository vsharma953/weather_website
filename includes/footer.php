</main>

<footer class="footer">
  <span>© <?= date('Y') ?> Weather Forecast. All rights reserved.</span>
  <span class="foot-links"><a href="about.php">About</a><a href="compare.php">Compare</a><a href="notifications.php">Notifications</a></span>
  <span class="muted">Data: Open-Meteo</span>
</footer>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>window.APP = <?= json_encode($APP, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
<?php if (!empty($leaflet)): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<script src="<?= e($ver('assets/js/app.js')) ?>"></script>
</body>
</html>
