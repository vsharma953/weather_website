<?php
/**
 * Shared page header.
 * A page sets these variables BEFORE including this file:
 *   $public (bool)  - true = page can be opened without login
 *   $page   (string)- slug, also used by assets/js/app.js to pick the right code
 *   $title  (string)- <title>
 *   $nav    (string)- which navbar item is highlighted
 *   $leaflet (bool) - load the Leaflet map library
 */
require_once __DIR__ . '/bootstrap.php';

$user = current_user();
if (empty($public) && !$user) {
    redirect('login.php?next=' . urlencode(basename($_SERVER['SCRIPT_NAME'])));
}
$title = $title ?? APP_NAME;
$page  = $page ?? '';
$nav   = $nav ?? '';

/* Data handed to the browser (assets/js/app.js reads window.APP) */
$APP = [
    'page' => $page, 'api' => 'api.php', 'csrf' => csrf_token(),
    'loggedIn' => (bool)$user, 'flash' => pull_flash(),
];
if ($user && empty($public)) {
    $uid = (int)$user['id'];
    $APP['user']      = ['name' => $user['name'], 'email' => $user['email']];
    $APP['city']      = user_city($user);
    $APP['units']     = ['temp' => $user['temp_unit'], 'wind' => $user['wind_unit']];
    $APP['favorites'] = user_favorites($uid);
    $APP['recents']   = user_recents($uid, 5);
    $APP['notif']     = user_notif($uid);
    $APP['pendingSnapshot'] = !empty($_SESSION['last_search_id']);
}

$links = [
    ['home',      $user ? 'dashboard.php' : 'index.php', 'i-home',     'Home'],
    ['search',    'search.php',    'i-search',   'Search'],
    ['forecast',  'detail.php',    'i-forecast', 'Forecast'],
    ['map',       'map.php',       'i-map',      'Maps'],
    ['favorites', 'favorites.php', 'i-heart',    'Favorites'],
    ['alerts',    'alerts.php',    'i-bell',     'Alerts'],
    ['profile',   'profile.php',   'i-user',     'Profile'],
];
$ver = static function (string $f): string {
    $p = __DIR__ . '/../' . $f;
    return $f . '?v=' . (is_file($p) ? filemtime($p) : 1);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<?php if (!empty($leaflet)): ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<?php endif; ?>
  <link rel="stylesheet" href="<?= e($ver('assets/css/style.css')) ?>">
</head>
<body data-page="<?= e($page) ?>">

<?php include __DIR__ . '/sprite.php'; ?>

<!-- Fixed landscape background (sky, mountains, water) -->
<div class="scene-bg" aria-hidden="true">
  <span class="cloud c1"></span><span class="cloud c2"></span>
  <span class="mountains m-back"></span><span class="mountains m-front"></span>
  <span class="water"></span>
  <span class="ripple r1"></span><span class="ripple r2"></span><span class="ripple r3"></span>
</div>
<div class="progress" id="progress"></div>

<header class="navbar">
  <a class="brand" href="<?= $user ? 'dashboard.php' : 'index.php' ?>"><span class="brand-ico">🌤️</span><span>Weather Forecast</span></a>
  <button class="nav-toggle" id="navToggle" aria-label="Toggle menu" type="button">☰</button>
  <nav class="nav-links" id="navLinks">
<?php foreach ($links as [$key, $href, $icon, $label]): ?>
    <a href="<?= e($href) ?>"<?= $nav === $key ? ' class="active"' : '' ?>><svg class="i"><use href="#<?= $icon ?>"/></svg><?= e($label) ?></a>
<?php endforeach; ?>
<?php if ($user): ?>
    <form method="post" action="logout.php" class="nav-logout"><?= csrf_field() ?><button type="submit">Logout</button></form>
<?php else: ?>
    <a href="login.php" class="nav-login<?= $page === 'login' ? ' active' : '' ?>">Login</a>
<?php endif; ?>
  </nav>
</header>

<main id="app">
