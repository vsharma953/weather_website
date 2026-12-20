<?php
$page = 'detail'; $title = 'Weather Details - Weather Forecast'; $nav = 'forecast';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <?php subnav('detail'); ?>
      <div class="detail-grid">
        <article class="glass hero-card">
          <h1 id="xCity">—</h1>
          <p class="muted" id="xRegion">&nbsp;</p>
          <div class="now-temp"><span class="big-icon" id="xIcon">⛅</span><span class="temp-xl" id="xTemp">--</span></div>
          <h2 id="xCond">&nbsp;</h2>
          <p class="muted" id="xFeels">&nbsp;</p>
        </article>
        <article class="glass panel">
          <h2>Weather Details</h2>
          <ul class="detail-list" id="xList"></ul>
        </article>
      </div>
      <div class="mini-grid" id="xGrid"></div>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
