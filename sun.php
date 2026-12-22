<?php
$page = 'sun'; $title = 'Sunrise & Sunset - Weather Forecast'; $nav = 'forecast';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <?php subnav('sun'); ?>
      <h1 class="page-title" id="sunTitle">Sunrise &amp; Sunset</h1>
      <div class="sun-cards">
        <article class="glass panel sun-card"><span class="sun-emoji">🌅</span><div><small>Sunrise</small><b id="sunRise">--</b></div></article>
        <article class="glass panel sun-card"><span class="sun-emoji">🌇</span><div><small>Sunset</small><b id="sunSet">--</b></div></article>
      </div>
      <article class="glass panel sun-arc-card">
        <div id="sunArc"></div>
        <div class="daylight"><h2>Daylight Duration</h2><div class="num-xl" id="sunDur">--</div></div>
      </article>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
