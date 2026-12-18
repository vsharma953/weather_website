<?php
$public = true; $page = 'about'; $title = 'About Us - Weather Forecast'; $nav = '';
require __DIR__ . '/includes/bootstrap.php';

$me = current_user();
$subjects = ['General question', 'Bug report', 'Feature request', 'Feedback'];
$err = '';
$val = ['name' => $me['name'] ?? '', 'email' => $me['email'] ?? '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $val['name']    = trim((string)preg_replace('/\s+/', ' ', (string)($_POST['name'] ?? '')));
    $val['email']   = strtolower(trim((string)($_POST['email'] ?? '')));
    $val['subject'] = (string)($_POST['subject'] ?? '');
    $val['message'] = trim((string)($_POST['message'] ?? ''));

    if (!empty($_POST['website'])) {                       // honeypot field: only bots fill it
        flash('ok', 'Message sent. Thank you!');
        redirect('about.php#contact');
    }
    if ($val['name'] === '' || mb_strlen($val['name']) > 100) {
        $err = 'Please enter your name.';
    } elseif (!filter_var($val['email'], FILTER_VALIDATE_EMAIL) || strlen($val['email']) > 190) {
        $err = 'Enter a valid email address.';
    } elseif (!in_array($val['subject'], $subjects, true)) {
        $err = 'Please select a subject.';
    } elseif (mb_strlen($val['message']) < 10 || mb_strlen($val['message']) > 2000) {
        $err = 'Message should be 10-2000 characters.';
    } else {
        db()->prepare('INSERT INTO contact_messages (user_id, name, email, subject, message) VALUES (?,?,?,?,?)')
            ->execute([$me['id'] ?? null, $val['name'], $val['email'], $val['subject'], $val['message']]);
        flash('ok', 'Message sent. Thank you!');
        redirect('about.php#contact');
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="view">
  <div class="page about-grid">
    <div>
      <h1>About Us</h1>
      <p class="lead">Weather Forecast provides accurate and real-time weather information to help you plan your day better.</p>
      <ul class="about-points">
        <li><span class="ico"><svg class="i"><use href="#i-clock"/></svg></span><div><b>Real-Time Data</b><small>Up-to-date weather APIs</small></div></li>
        <li><span class="ico"><svg class="i"><use href="#i-globe"/></svg></span><div><b>Global Coverage</b><small>Weather for 1000+ cities</small></div></li>
        <li><span class="ico"><svg class="i"><use href="#i-bell"/></svg></span><div><b>24/7 Support</b><small>We're always here to help</small></div></li>
      </ul>
      <div class="socials">
        <a href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook">f</a>
        <a href="https://x.com" target="_blank" rel="noopener" aria-label="X">X</a>
        <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram">◎</a>
        <a href="https://linkedin.com" target="_blank" rel="noopener" aria-label="LinkedIn">in</a>
        <a href="https://youtube.com" target="_blank" rel="noopener" aria-label="YouTube">▶</a>
      </div>
    </div>
    <div id="contact">
      <h1>Contact Us</h1>
      <form method="post" action="about.php#contact" class="contact-form" novalidate>
        <?= csrf_field() ?>
        <input name="name" type="text" value="<?= e($val['name']) ?>" placeholder="Name" aria-label="Name" maxlength="100">
        <input name="email" type="email" value="<?= e($val['email']) ?>" placeholder="Email" aria-label="Email" maxlength="190">
        <select name="subject" aria-label="Subject">
          <option value="">Select Subject</option>
<?php foreach ($subjects as $s): ?>
          <option<?= $val['subject'] === $s ? ' selected' : '' ?>><?= e($s) ?></option>
<?php endforeach; ?>
        </select>
        <textarea name="message" rows="5" placeholder="Type your message..." aria-label="Message" maxlength="2000"><?= e($val['message']) ?></textarea>
        <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <p class="form-error" role="alert"><?= e($err) ?></p>
        <button class="btn-primary btn-block" type="submit">Send Message</button>
      </form>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
