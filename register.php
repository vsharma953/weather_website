<?php
$public = true; $page = 'register'; $title = 'Create Account - Weather Forecast'; $nav = '';
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$name  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $name  = trim((string)preg_replace('/\s+/', ' ', (string)($_POST['name'] ?? '')));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $p1    = (string)($_POST['password'] ?? '');
    $p2    = (string)($_POST['password2'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $error = 'Please enter your full name (2-100 characters).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($p1) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (strlen($p1) > 72) {
        $error = 'Password can be at most 72 characters.';
    } elseif ($p1 !== $p2) {
        $error = 'Passwords do not match.';
    } else {
        $chk = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $chk->execute([$email]);
        if ($chk->fetchColumn()) {
            $error = 'An account with this email already exists. Try logging in.';
        } else {
            $c = DEFAULT_CITY;
            $pdo = db();
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO users (name, email, password_hash, location, city_name, city_admin, city_country, city_lat, city_lon)
                               VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([$name, $email, password_hash($p1, PASSWORD_DEFAULT), $c['name'] . ', ' . $c['admin'],
                               $c['name'], $c['admin'], $c['country'], $c['lat'], $c['lon']]);
                $uid = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO notification_settings (user_id) VALUES (?)')->execute([$uid]);
                $pdo->commit();
                login_user($uid, true);
                flash('ok', 'Account created. Welcome aboard, ' . explode(' ', $name)[0] . '!');
                redirect('dashboard.php');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($ex->getCode() === '23000') {
                    $error = 'An account with this email already exists. Try logging in.';
                } else {
                    error_log('[weather] register failed: ' . $ex->getMessage());
                    $error = 'Could not create the account. Please try again.';
                }
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="view">
  <div class="auth">
    <div class="auth-left">
      <h1>Join Weather Forecast</h1>
      <p class="lead">Create your account and get<br>personalized weather updates.</p>
    </div>
    <div class="auth-card">
      <form method="post" action="register.php" novalidate>
        <?= csrf_field() ?>
        <h2>Create Account</h2>
        <label class="field"><span>Full Name</span>
          <input type="text" name="name" value="<?= e($name) ?>" placeholder="Enter your name" autocomplete="name" maxlength="100" required autofocus></label>
        <label class="field"><span>Email Address</span>
          <input type="email" name="email" value="<?= e($email) ?>" placeholder="Enter your email" autocomplete="email" maxlength="190" required></label>
        <label class="field"><span>Password</span>
          <div class="pw">
            <input type="password" id="regPass" name="password" placeholder="Create password (min 8 characters)" autocomplete="new-password" required>
            <button type="button" class="pw-toggle" data-target="regPass">Show</button>
          </div>
        </label>
        <label class="field"><span>Confirm Password</span>
          <input type="password" name="password2" placeholder="Confirm password" autocomplete="new-password" required></label>
        <p class="form-error" role="alert"><?= e($error) ?></p>
        <button class="btn-primary btn-block" type="submit">Register</button>
        <p class="form-foot">Already have an account? <a href="login.php">Login</a></p>
      </form>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
