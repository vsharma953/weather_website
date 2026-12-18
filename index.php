<?php
$public = true; $page = 'welcome'; $title = 'Weather Forecast - Your Personal Weather Companion'; $nav = 'home';
require __DIR__ . '/includes/header.php';
$cta = $user ? 'dashboard.php' : 'login.php';
?>
  <section class="view">
    <div class="hero">
      <div class="hero-sun"><span>⛅</span></div>
      <h1 class="hero-title">Weather Forecast</h1>
      <h2 class="hero-sub">Your Personal Weather Companion</h2>
      <p class="hero-text">Get real-time weather updates, forecasts, maps and more.</p>
      <a class="btn-primary btn-lg" href="<?= e($cta) ?>">Get Started <svg class="i"><use href="#i-arrow"/></svg></a>
    </div>
    <div class="feature-bar">
      <div class="feature"><svg class="i xl"><use href="#i-clock"/></svg><div><strong>Real-Time Data</strong><span>24/7</span></div></div>
      <div class="feature"><svg class="i xl"><use href="#i-calendar"/></svg><div><strong>Accurate Forecasts</strong><span>Up to 7 Days</span></div></div>
      <div class="feature"><svg class="i xl"><use href="#i-globe"/></svg><div><strong>Global Coverage</strong><span>1000+ Cities</span></div></div>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
