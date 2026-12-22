<?php
$page = 'notifications'; $title = 'Notifications - Weather Forecast'; $nav = 'alerts';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <h1 class="page-title">Notifications</h1>
      <div class="tabs" id="nfTabs">
        <button class="active" data-filter="all">All</button>
        <button data-filter="weather">Weather</button>
        <button data-filter="system">System</button>
      </div>
      <article class="glass panel"><div class="nf-list" id="nfList"></div></article>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
