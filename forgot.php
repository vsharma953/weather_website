<?php
/**
 * Forgot / reset password in one page.
 *   forgot.php               -> ask for e-mail, create a one-hour token
 *   forgot.php?token=XXXX    -> choose a new password
 * Only the SHA-256 of the token is stored in the database.
 */
$public = true; $page = 'forgot'; $title = 'Reset Password - Weather Forecast'; $nav = '';
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('profile.php?panel=pp-settings');
}

$error = '';
$info  = '';
$resetLink = '';
$email = '';
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$mode  = 'request';
$reset = null;

if ($token !== '') {
    $st = db()->prepare('SELECT id, user_id FROM password_resets
                         WHERE token_hash = ? AND used = 0 AND expires_at > NOW()');
    $st->execute([hash('sha256', $token)]);
    $reset = $st->fetch();
    $mode = $reset ? 'reset' : 'invalid';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();

    if ($mode === 'request') {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } else {
            $info = 'If that email is registered, a password reset link has been created.';
            $st = db()->prepare('SELECT id FROM users WHERE email = ?');
            $st->execute([$email]);
            $uid = $st->fetchColumn();
            if ($uid) {
                $cnt = db()->prepare('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
                $cnt->execute([$uid]);
                if ((int)$cnt->fetchColumn() < 3) {
                    $raw = bin2hex(random_bytes(32));
                    db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at)
                                   VALUES (?, ?, NOW() + INTERVAL 1 HOUR)')
                        ->execute([$uid, hash('sha256', $raw)]);
                    if (SHOW_RESET_LINK) {
                        $resetLink = 'forgot.php?token=' . $raw;
                    }
                    // On a real server: mail() / PHPMailer the link to $email here instead.
                }
            }
        }
    } elseif ($mode === 'reset') {
        $p1 = (string)($_POST['password'] ?? '');
        $p2 = (string)($_POST['password2'] ?? '');
        if (strlen($p1) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif (strlen($p1) > 72) {
            $error = 'Password can be at most 72 characters.';
        } elseif ($p1 !== $p2) {
            $error = 'Passwords do not match.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($p1, PASSWORD_DEFAULT), $reset['user_id']]);
            $pdo->prepare('UPDATE password_resets SET used = 1 WHERE user_id = ?')->execute([$reset['user_id']]);
            $mail = $pdo->prepare('SELECT email FROM users WHERE id = ?');
            $mail->execute([$reset['user_id']]);
            clear_attempts((string)$mail->fetchColumn());
            $pdo->commit();
            flash('ok', 'Password updated. You can log in now.');
            redirect('login.php');
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="view">
  <div class="auth">
    <div class="auth-left">
      <h1>Reset Password</h1>
      <p class="lead">We'll help you get back into your account.</p>
    </div>
    <div class="auth-card">
<?php if ($mode === 'invalid'): ?>
      <h2>Link expired</h2>
      <p class="form-foot" style="margin-bottom:22px">This reset link is invalid or has expired. Reset links work for one hour and only once.</p>
      <a class="btn-primary btn-block" href="forgot.php">Request a new link</a>

<?php elseif ($mode === 'reset'): ?>
      <form method="post" action="forgot.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <h2>New password</h2>
        <label class="field"><span>New Password</span>
          <div class="pw"><input type="password" id="newPass" name="password" placeholder="At least 8 characters" autocomplete="new-password" required autofocus>
          <button type="button" class="pw-toggle" data-target="newPass">Show</button></div></label>
        <label class="field"><span>Confirm Password</span>
          <input type="password" name="password2" placeholder="Confirm password" autocomplete="new-password" required></label>
        <p class="form-error" role="alert"><?= e($error) ?></p>
        <button class="btn-primary btn-block" type="submit">Update password</button>
      </form>

<?php else: ?>
      <form method="post" action="forgot.php" novalidate>
        <?= csrf_field() ?>
        <h2>Forgot password?</h2>
        <label class="field"><span>Email Address</span>
          <input type="email" name="email" value="<?= e($email) ?>" placeholder="Enter your registered email" autocomplete="email" maxlength="190" required autofocus></label>
        <p class="form-error" role="alert"><?= e($error) ?></p>
<?php if ($info !== ''): ?>
        <div class="flash ok"><?= e($info) ?></div>
<?php endif; ?>
<?php if ($resetLink !== ''): ?>
        <div class="flash dev"><b>Local mode:</b> no mail server is set up, so here is your link:<br>
          <a href="<?= e($resetLink) ?>">Open the reset link</a></div>
<?php endif; ?>
        <button class="btn-primary btn-block" type="submit">Create reset link</button>
        <p class="form-foot"><a href="login.php">Back to login</a></p>
      </form>
<?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
