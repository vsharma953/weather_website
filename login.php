<?php
$public = true; $page = 'login'; $title = 'Login - Weather Forecast'; $nav = '';
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$email = '';
$next  = safe_next((string)($_GET['next'] ?? $_POST['next'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass  = (string)($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif ($pass === '') {
        $error = 'Enter your password.';
    } elseif (too_many_attempts($email)) {
        $error = 'Too many failed attempts. Please wait ' . LOGIN_WINDOW_MIN . ' minutes and try again.';
    } else {
        $st = db()->prepare('SELECT id, name, password_hash FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();

        // Always run password_verify so response time does not reveal whether the e-mail exists.
        $hash = $u['password_hash'] ?? ('$2y$10$' . str_repeat('.', 53));
        $ok = password_verify($pass, $hash) && $u;

        if ($ok) {
            clear_attempts($email);
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            }
            login_user((int)$u['id'], !empty($_POST['remember']));
            flash('ok', 'Welcome back, ' . explode(' ', $u['name'])[0] . '!');
            redirect($next !== '' ? $next : 'dashboard.php');
        }
        record_failed_attempt($email);
        $error = 'Incorrect email or password.';
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="view">
  <div class="auth">
    <div class="auth-left">
      <h1>Welcome Back</h1>
      <p class="lead">Login to your account</p>
      <ul class="auth-points">
        <li><span class="dot">✓</span>Get real-time weather updates</li>
        <li><span class="dot">♥</span>Save your favorite cities</li>
        <li><span class="dot">🔔</span>Get personalized alerts</li>
      </ul>
    </div>
    <div class="auth-card">
      <form method="post" action="login.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <h2>Login</h2>
        <label class="field"><span>Email Address</span>
          <input type="email" name="email" value="<?= e($email) ?>" placeholder="Enter your email" autocomplete="email" maxlength="190" required autofocus>
        </label>
        <label class="field"><span>Password</span>
          <div class="pw">
            <input type="password" id="loginPass" name="password" placeholder="Enter your password" autocomplete="current-password" required>
            <button type="button" class="pw-toggle" data-target="loginPass">Show</button>
          </div>
        </label>
        <div class="form-row">
          <label class="check"><input type="checkbox" name="remember" value="1" checked> Remember me</label>
          <a href="forgot.php">Forgot Password?</a>
        </div>
        <p class="form-error" role="alert"><?= e($error) ?></p>
        <button class="btn-primary btn-block" type="submit">Login</button>
        <p class="form-foot">Don't have an account? <a href="register.php">Register</a></p>
      </form>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
