<?php
/**
 * Shared bootstrap: config, session, database, auth, CSRF and small helpers.
 * Every page includes this (header.php does it for you).
 * Needs PHP 8.0+ with the pdo_mysql extension.
 */
require_once __DIR__ . '/config.php';

ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

/* ------------------------------ session ------------------------------ */
function is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', (string)(30 * 86400));
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'secure' => is_https(),
    'httponly' => true, 'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* ------------------------------- helpers ------------------------------ */
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $to)
{
    header('Location: ' . $to);
    exit;
}

function json_out(array $data, int $code = 200)
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['t' => $type, 'm' => $msg];
}

function pull_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ------------------------------ database ------------------------------ */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        error_log('[weather] DB connection failed: ' . $ex->getMessage());
        http_response_code(500);
        if (defined('IS_API')) {
            header('Content-Type: application/json; charset=utf-8');
            exit(json_encode(['ok' => false, 'error' => 'Database connection failed.']));
        }
        exit('<h2>Database connection failed</h2><p>Check <code>includes/config.php</code>, make sure MySQL is running '
            . 'and <code>database/database.sql</code> has been imported.</p>'
            . (APP_DEBUG ? '<pre>' . e($ex->getMessage()) . '</pre>' : ''));
    }
    return $pdo;
}

/* -------------------------------- CSRF -------------------------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid($token): bool
{
    return is_string($token) && $token !== '' && hash_equals($_SESSION['csrf'] ?? '', $token);
}

function csrf_require(): void
{
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(419);
        exit('Your session expired. Please go back, refresh the page and try again.');
    }
}

/* --------------------------------- auth -------------------------------- */
function current_user(bool $refresh = false): ?array
{
    static $user = null, $loaded = false;
    if ($refresh) {
        $loaded = false;
    }
    if (!$loaded) {
        $loaded = true;
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT * FROM users WHERE id = ?');
            $st->execute([(int)$_SESSION['uid']]);
            $user = $st->fetch() ?: null;
            if (!$user) {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        redirect('login.php?next=' . urlencode(basename($_SERVER['SCRIPT_NAME'])));
    }
    return $u;
}

/** Only allow redirects to our own *.php pages. */
function safe_next(string $n): string
{
    return (preg_match('/^[a-z_]+\.php$/', $n) && is_file(__DIR__ . '/../' . $n)) ? $n : '';
}

function login_user(int $id, bool $remember): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    unset($_SESSION['csrf']);
    db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$id]);
    if ($remember) {
        setcookie(session_name(), session_id(), [
            'expires' => time() + 30 * 86400, 'path' => '/', 'secure' => is_https(),
            'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    current_user(true);
}

function logout_user(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'],
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_destroy();
    session_start();            // fresh session so we can show a flash message
    session_regenerate_id(true);
    current_user(true);
}

/* ------------------------ login brute-force guard ---------------------- */
function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function too_many_attempts(string $email): bool
{
    $win = (int)LOGIN_WINDOW_MIN;
    $st = db()->prepare("SELECT SUM(email = ?) AS by_email, SUM(ip = ?) AS by_ip
                         FROM login_attempts WHERE attempted_at > (NOW() - INTERVAL $win MINUTE)");
    $st->execute([$email, client_ip()]);
    $r = $st->fetch();
    return (int)$r['by_email'] >= LOGIN_MAX_PER_EMAIL || (int)$r['by_ip'] >= LOGIN_MAX_PER_IP;
}

function record_failed_attempt(string $email): void
{
    db()->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([$email, client_ip()]);
    db()->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
}

function clear_attempts(string $email): void
{
    db()->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
}

/* ---------------------------- city / user data -------------------------- */
function place_key(string $name, float $lat, float $lon): string
{
    return sha1(mb_strtolower($name) . '|' . number_format($lat, 2, '.', '') . '|' . number_format($lon, 2, '.', ''));
}

/** Validate a city sent by the browser. Returns a clean array or null. */
function clean_city(array $in): ?array
{
    $name    = trim((string)($in['name'] ?? ''));
    $admin   = trim((string)($in['admin'] ?? ''));
    $country = trim((string)($in['country'] ?? ''));
    $lat = $in['lat'] ?? null;
    $lon = $in['lon'] ?? null;
    if ($name === '' || mb_strlen($name) > 100 || !is_numeric($lat) || !is_numeric($lon)) {
        return null;
    }
    $lat = (float)$lat;
    $lon = (float)$lon;
    if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
        return null;
    }
    return [
        'name' => $name, 'admin' => mb_substr($admin, 0, 100), 'country' => mb_substr($country, 0, 100),
        'lat' => round($lat, 6), 'lon' => round($lon, 6),
    ];
}

function city_row(array $r): array
{
    return [
        'name' => $r['name'], 'admin' => $r['admin'], 'country' => $r['country'],
        'lat' => (float)$r['lat'], 'lon' => (float)$r['lon'],
    ];
}

function user_city(array $u): array
{
    return [
        'name' => $u['city_name'], 'admin' => $u['city_admin'], 'country' => $u['city_country'],
        'lat' => (float)$u['city_lat'], 'lon' => (float)$u['city_lon'],
    ];
}

function user_favorites(int $uid): array
{
    $st = db()->prepare('SELECT city_name AS name, admin, country, lat, lon FROM favorites WHERE user_id = ? ORDER BY id');
    $st->execute([$uid]);
    return array_map('city_row', $st->fetchAll());
}

/** Last distinct cities the user searched (newest first). */
function user_recents(int $uid, int $limit = 5): array
{
    $limit = max(1, $limit);
    $st = db()->prepare("SELECT city_name AS name, admin, country, lat, lon
                         FROM search_history WHERE user_id = ?
                         GROUP BY city_name, admin, country, lat, lon
                         ORDER BY MAX(id) DESC LIMIT $limit");
    $st->execute([$uid]);
    return array_map('city_row', $st->fetchAll());
}

function user_notif(int $uid): array
{
    $st = db()->prepare('SELECT rain_alert, temp_alert, severe_alert, daily_summary FROM notification_settings WHERE user_id = ?');
    $st->execute([$uid]);
    $r = $st->fetch();
    if (!$r) {
        db()->prepare('INSERT IGNORE INTO notification_settings (user_id) VALUES (?)')->execute([$uid]);
        $r = ['rain_alert' => 1, 'temp_alert' => 1, 'severe_alert' => 1, 'daily_summary' => 0];
    }
    return [
        'rain' => (bool)$r['rain_alert'], 'temp' => (bool)$r['temp_alert'],
        'severe' => (bool)$r['severe_alert'], 'daily' => (bool)$r['daily_summary'],
    ];
}

/** Forecast sub-navigation shown on the weather detail pages. */
function subnav(string $active): void
{
    $items = [
        'detail' => 'Overview', 'hourly' => 'Hourly', 'week' => '7 Day', 'rain' => 'Rain',
        'wind' => 'Wind', 'aqi' => 'Air Quality', 'sun' => 'Sun', 'compare' => 'Compare',
    ];
    echo '<nav class="subnav" aria-label="Forecast sections">';
    foreach ($items as $slug => $label) {
        echo '<a href="' . $slug . '.php"' . ($slug === $active ? ' class="active"' : '') . '>' . e($label) . '</a>';
    }
    echo '</nav>';
}
