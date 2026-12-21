<?php
$page = 'compare'; $title = 'Compare Cities - Weather Forecast'; $nav = 'forecast';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <?php subnav('compare'); ?>
      <h1 class="page-title">Compare Cities</h1>
      <form id="cForm" class="compare-form" autocomplete="off">
        <input type="text" id="cA" placeholder="First city" aria-label="First city" />
        <span class="vs">vs</span>
        <input type="text" id="cB" placeholder="Second city" aria-label="Second city" />
        <button class="btn-primary" type="submit">Compare</button>
      </form>
      <div id="cOut" class="compare-out"></div>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
