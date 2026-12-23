<?php
$page = 'aqi'; $title = 'Air Quality - Weather Forecast'; $nav = 'forecast';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <?php subnav('aqi'); ?>
      <h1 class="page-title" id="aTitle">Air Quality Index (AQI)</h1>
      <div class="aqi-grid">
        <article class="glass panel gauge-card">
          <div id="aGauge"></div>
          <div class="aqi-read"><div class="num-xl" id="aValue">--</div><div class="aqi-cat" id="aCat">--</div><p class="muted" id="aDesc">&nbsp;</p></div>
        </article>
        <article class="glass panel"><h2>Pollutants</h2><ul class="pollutants" id="aList"></ul></article>
      </div>
      <article class="glass panel">
        <div class="scale-bar" id="aScale"></div>
      </article>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
