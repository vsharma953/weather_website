<?php
$page = 'rain'; $title = 'Rain Forecast - Weather Forecast'; $nav = 'forecast';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <?php subnav('rain'); ?>
      <h1 class="page-title" id="rTitle">Rain Forecast</h1>
      <div class="rain-grid">
        <article class="glass panel rain-main">
          <div class="rain-sum">
            <div class="rain-icon" id="rIcon">🌧️</div>
            <div><div class="num-xl" id="rChance">--%</div><div class="muted">Chance of Rain</div></div>
            <div><div class="muted">Total Rainfall (today)</div><div class="num-lg" id="rTotal">-- mm</div></div>
          </div>
          <div class="bars" id="rBars"></div>
        </article>
        <article class="glass panel">
          <h2>Rain Details</h2>
          <div class="side-cards" id="rSide"></div>
        </article>
      </div>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
