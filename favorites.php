<?php
$page = 'favorites'; $title = 'Favorite Cities - Weather Forecast'; $nav = 'favorites';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <h1 class="page-title">My Favorite Cities</h1>
      <article class="glass panel"><div class="fav-list" id="fList"></div></article>
      <div class="center-row">
        <a class="btn-primary btn-lg" href="search.php">+ Add City</a>
        <a class="btn-ghost btn-lg" href="compare.php">Compare Cities</a>
      </div>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
