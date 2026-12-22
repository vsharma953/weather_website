<?php
$page = 'week'; $title = '7 Day Forecast - Weather Forecast'; $nav = 'forecast';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <?php subnav('week'); ?>
      <h1 class="page-title" id="wTitle">7 Day Forecast</h1>
      <article class="glass panel"><div class="day-cards" id="wCards"></div></article>
      <article class="glass panel"><h2>Chance of precipitation (%)</h2><div class="chart" id="wChart"></div></article>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
