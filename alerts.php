<?php
$page = 'alerts'; $title = 'Weather Alerts - Weather Forecast'; $nav = 'alerts';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <h1 class="page-title">Weather Alerts</h1>
      <article class="glass panel"><div class="alert-list" id="alList"></div>
        <div class="center-row"><button class="btn-primary" id="alMore" type="button">View All Alerts</button>
        <a class="btn-ghost" href="notifications.php">Notification settings</a></div>
      </article>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
