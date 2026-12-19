<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$uid  = (int)$user['id'];

$page = 'profile'; $title = 'Profile & Settings - Weather Forecast'; $nav = 'profile';

$panels = ['pp-profile', 'pp-settings', 'pp-location', 'pp-units', 'pp-privacy', 'pp-history'];
$panel  = in_array($_GET['panel'] ?? '', $panels, true) ? $_GET['panel'] : 'pp-profile';
$err    = ['profile' => '', 'password' => '', 'delete' => ''];
$val    = ['name' => $user['name'], 'email' => $user['email'], 'location' => $user['location']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $form = (string)($_POST['form'] ?? '');

    /* ---------- update name / e-mail / location ---------- */
    if ($form === 'profile') {
        $panel = 'pp-profile';
        $val['name']     = trim((string)preg_replace('/\s+/', ' ', (string)($_POST['name'] ?? '')));
        $val['email']    = strtolower(trim((string)($_POST['email'] ?? '')));
        $val['location'] = mb_substr(trim((string)($_POST['location'] ?? '')), 0, 150);
        if (mb_strlen($val['name']) < 2 || mb_strlen($val['name']) > 100) {
            $err['profile'] = 'Please enter your full name (2-100 characters).';
        } elseif (!filter_var($val['email'], FILTER_VALIDATE_EMAIL) || strlen($val['email']) > 190) {
            $err['profile'] = 'Enter a valid email address.';
        } else {
            $dup = db()->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
            $dup->execute([$val['email'], $uid]);
            if ($dup->fetchColumn()) {
                $err['profile'] = 'That email is already used by another account.';
            } else {
                db()->prepare('UPDATE users SET name = ?, email = ?, location = ? WHERE id = ?')
                    ->execute([$val['name'], $val['email'], $val['location'], $uid]);
                flash('ok', 'Profile saved.');
                redirect('profile.php?panel=pp-profile');
            }
        }

    /* ---------- change password ---------- */
    } elseif ($form === 'password') {
        $panel = 'pp-settings';
        $cur = (string)($_POST['current'] ?? '');
        $p1  = (string)($_POST['password'] ?? '');
        $p2  = (string)($_POST['password2'] ?? '');
        if (!password_verify($cur, $user['password_hash'])) {
            $err['password'] = 'Current password is incorrect.';
        } elseif (strlen($p1) < 8) {
            $err['password'] = 'New password must be at least 8 characters.';
        } elseif (strlen($p1) > 72) {
            $err['password'] = 'New password can be at most 72 characters.';
        } elseif ($p1 !== $p2) {
            $err['password'] = 'New passwords do not match.';
        } else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($p1, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            flash('ok', 'Password changed.');
            redirect('profile.php?panel=pp-settings');
        }

    /* ---------- delete account (needs the password) ---------- */
    } elseif ($form === 'delete') {
        $panel = 'pp-privacy';
        if (!password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
            $err['delete'] = 'Password is incorrect.';
        } else {
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);   // children rows cascade
            logout_user();
            flash('ok', 'Your account and all its data were deleted.');
            redirect('index.php');
        }
    }
}

/* ---------- search history (from MySQL) ---------- */
$st = db()->prepare('SELECT city_name, admin, country, temperature_c, weather, searched_at
                     FROM search_history WHERE user_id = ? ORDER BY id DESC LIMIT 30');
$st->execute([$uid]);
$history = $st->fetchAll();
$cnt = db()->prepare('SELECT COUNT(*) FROM search_history WHERE user_id = ?');
$cnt->execute([$uid]);
$totalSearches = (int)$cnt->fetchColumn();
$fmtTemp = static function ($c) use ($user) {
    if ($c === null) {
        return '—';
    }
    return $user['temp_unit'] === 'F' ? round($c * 9 / 5 + 32) . '°F' : round($c) . '°C';
};

require __DIR__ . '/includes/header.php';
?>
<section class="view">
  <div class="page profile-layout">
    <aside class="side-nav" id="pNav">
<?php
$items = [
    ['pp-profile', 'i-user', 'Profile'], ['pp-settings', 'i-forecast', 'Settings'], ['pp-location', 'i-pin', 'Location'],
    ['pp-units', 'i-thermo', 'Units'],
];
foreach ($items as [$id, $ic, $label]): ?>
      <button type="button" data-panel="<?= $id ?>"<?= $panel === $id ? ' class="active"' : '' ?>><svg class="i"><use href="#<?= $ic ?>"/></svg><?= $label ?></button>
<?php endforeach; ?>
      <a class="side-link" href="notifications.php"><svg class="i"><use href="#i-bell"/></svg>Notifications</a>
      <button type="button" data-panel="pp-privacy"<?= $panel === 'pp-privacy' ? ' class="active"' : '' ?>><svg class="i"><use href="#i-eye"/></svg>Privacy</button>
      <button type="button" data-panel="pp-history"<?= $panel === 'pp-history' ? ' class="active"' : '' ?>><svg class="i"><use href="#i-clock"/></svg>Search History</button>
    </aside>

    <div class="profile-content">

      <!-- Profile -->
      <div class="panel-block<?= $panel === 'pp-profile' ? ' active' : '' ?>" id="pp-profile">
        <div class="user-head">
          <div class="avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></div>
          <div><h2><?= e($user['name']) ?></h2><p class="muted"><?= e($user['email']) ?></p>
            <p class="muted small">Member since <?= e(date('d M Y', strtotime($user['created_at']))) ?></p></div>
        </div>
        <form method="post" action="profile.php" novalidate>
          <?= csrf_field() ?><input type="hidden" name="form" value="profile">
          <label class="field"><span>Full Name</span><input name="name" type="text" value="<?= e($val['name']) ?>" maxlength="100" required></label>
          <label class="field"><span>Email</span><input name="email" type="email" value="<?= e($val['email']) ?>" maxlength="190" required></label>
          <label class="field"><span>Location</span><input name="location" type="text" value="<?= e($val['location']) ?>" maxlength="150" placeholder="e.g. Lucknow, Uttar Pradesh"></label>
          <p class="form-error" role="alert"><?= e($err['profile']) ?></p>
          <button class="btn-primary btn-block" type="submit">Save Changes</button>
        </form>
      </div>

      <!-- Settings -->
      <div class="panel-block<?= $panel === 'pp-settings' ? ' active' : '' ?>" id="pp-settings">
        <h2>Settings</h2>
        <p class="muted">Weather data refreshes automatically every 10 minutes while a page is open.</p>
        <h3 class="sub-h">Change password</h3>
        <form method="post" action="profile.php" novalidate>
          <?= csrf_field() ?><input type="hidden" name="form" value="password">
          <label class="field"><span>Current password</span><input name="current" type="password" autocomplete="current-password" required></label>
          <label class="field"><span>New password</span><input name="password" type="password" autocomplete="new-password" placeholder="At least 8 characters" required></label>
          <label class="field"><span>Confirm new password</span><input name="password2" type="password" autocomplete="new-password" required></label>
          <p class="form-error" role="alert"><?= e($err['password']) ?></p>
          <button class="btn-primary" type="submit">Update password</button>
        </form>
      </div>

      <!-- Location -->
      <div class="panel-block<?= $panel === 'pp-location' ? ' active' : '' ?>" id="pp-location">
        <h2>Default Location</h2>
        <p class="muted" id="pCurrentCity">Current default city: <?= e($user['city_name'] . ($user['city_admin'] !== '' ? ', ' . $user['city_admin'] : '')) ?></p>
        <div class="inline-form"><input id="pCityInput" type="text" placeholder="Search a city" aria-label="Search a city"><button class="btn-primary" id="pCitySet" type="button">Set city</button></div>
        <button class="btn-ghost" id="pLocate" type="button"><svg class="i"><use href="#i-pin"/></svg> Use my current location</button>
      </div>

      <!-- Units -->
      <div class="panel-block<?= $panel === 'pp-units' ? ' active' : '' ?>" id="pp-units">
        <h2>Units</h2>
        <div class="seg-row"><span>Temperature</span><div class="seg" id="uTemp"><button type="button" data-v="C">°C</button><button type="button" data-v="F">°F</button></div></div>
        <div class="seg-row"><span>Wind speed</span><div class="seg" id="uWind"><button type="button" data-v="kmh">km/h</button><button type="button" data-v="mph">mph</button></div></div>
      </div>

      <!-- Privacy -->
      <div class="panel-block<?= $panel === 'pp-privacy' ? ' active' : '' ?>" id="pp-privacy">
        <h2>Privacy</h2>
        <p class="muted">Your account, favorites and search history are stored in the site's MySQL database. Your password is stored only as a secure hash.</p>
        <div class="btn-col">
          <button class="btn-ghost" id="pClearHist" type="button">Clear my search history</button>
          <form method="post" action="logout.php"><?= csrf_field() ?><button class="btn-ghost" type="submit">Log out</button></form>
        </div>
        <h3 class="sub-h">Delete account</h3>
        <p class="muted">This permanently deletes your account, favorites, settings and search history.</p>
        <form method="post" action="profile.php" onsubmit="return confirm('Delete your account and all saved data? This cannot be undone.');" novalidate>
          <?= csrf_field() ?><input type="hidden" name="form" value="delete">
          <label class="field"><span>Confirm with your password</span><input name="password" type="password" autocomplete="current-password" required></label>
          <p class="form-error" role="alert"><?= e($err['delete']) ?></p>
          <button class="btn-danger" type="submit">Delete my account</button>
        </form>
      </div>

      <!-- Search history -->
      <div class="panel-block wide<?= $panel === 'pp-history' ? ' active' : '' ?>" id="pp-history">
        <h2>Search History</h2>
        <p class="muted"><?= $totalSearches ?> saved search<?= $totalSearches === 1 ? '' : 'es' ?><?= $totalSearches > 30 ? ' (latest 30 shown)' : '' ?></p>
<?php if (!$history): ?>
        <div class="empty-state">No searches yet. Search a city and it will appear here.</div>
<?php else: ?>
        <div class="table-wrap"><table class="history-table">
          <thead><tr><th>City</th><th>Region</th><th>Weather then</th><th>Searched</th></tr></thead>
          <tbody>
<?php foreach ($history as $h): ?>
            <tr><td><b><?= e($h['city_name']) ?></b></td>
                <td><?= e(trim($h['admin'] . ($h['admin'] !== '' && $h['country'] !== '' ? ', ' : '') . $h['country'])) ?></td>
                <td><?= e($fmtTemp($h['temperature_c'] === null ? null : (float)$h['temperature_c'])) ?><?= $h['weather'] ? ' · ' . e($h['weather']) : '' ?></td>
                <td><?= e(date('d M Y, h:i A', strtotime($h['searched_at']))) ?></td></tr>
<?php endforeach; ?>
          </tbody>
        </table></div>
<?php endif; ?>
      </div>

    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
