<?php
$page = 'search'; $title = 'Search - Weather Forecast'; $nav = 'search';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page panel-page">
      <form class="bar-search" id="sForm" autocomplete="off">
        <svg class="i"><use href="#i-search"/></svg>
        <input type="text" id="sInput" placeholder="Search by city or location..." aria-label="Search by city or location" />
        <button type="button" class="btn-ghost sm" id="sLocate" title="Use my location"><svg class="i"><use href="#i-pin"/></svg> My location</button>
        <button type="submit" class="btn-primary">Search</button>
      </form>
      <div class="results" id="sResults" hidden></div>

      <h2 class="section-title">Recent Searches</h2>
      <div class="pills" id="sRecents"></div>

      <h2 class="section-title">Popular Cities</h2>
      <div class="city-cards" id="sPopular"></div>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
