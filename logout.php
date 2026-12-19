<?php
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid($_POST['csrf'] ?? null)) {
    logout_user();
    flash('ok', 'You have been logged out.');
    redirect('login.php');
}
redirect(current_user() ? 'dashboard.php' : 'index.php');
