<?php
$page = 'hourly'; $title = 'Hourly Forecast - Weather Forecast'; $nav = 'forecast';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <?php subnav('hourly'); ?>
      <h1 class="page-title" id="hTitle">Hourly Forecast</h1>
      <article class="glass panel"><div class="hour-scroll" id="hCards"></div></article>
      <article class="glass panel metrics" id="hMetrics"></article>
      <article class="glass panel"><h2>Temperature — next 24 hours</h2><div class="chart" id="hChart"></div></article>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
