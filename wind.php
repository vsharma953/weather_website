<?php
$page = 'wind'; $title = 'Wind Details - Weather Forecast'; $nav = 'forecast';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <?php subnav('wind'); ?>
      <h1 class="page-title" id="nTitle">Wind Details</h1>
      <div class="wind-grid">
        <article class="glass panel wind-overview">
          <div class="compass" id="nCompass"></div>
          <div><div class="num-xl" id="nSpeed">--</div><div class="lead" id="nFrom">&nbsp;</div></div>
        </article>
        <div class="stack">
          <article class="glass panel stat-card"><small>Gusts</small><b id="nGust">--</b></article>
          <article class="glass panel stat-card"><small>Wind Chill</small><b id="nChill">--</b></article>
        </div>
      </div>
      <article class="glass panel"><h2 id="nChartTitle">Wind Speed</h2><div class="chart" id="nChart"></div></article>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
