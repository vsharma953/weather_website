<?php
/**
 * Weather Forecast - configuration
 * Edit the DB_* values to match your MySQL (XAMPP / WAMP default: user "root", empty password).
 */
define('DB_HOST', getenv('WF_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int)(getenv('WF_DB_PORT') ?: 3306));
define('DB_NAME', getenv('WF_DB_NAME') ?: 'weather_forecast');
define('DB_USER', getenv('WF_DB_USER') ?: 'root');
define('DB_PASS', getenv('WF_DB_PASS') !== false ? getenv('WF_DB_PASS') : '');

define('APP_NAME', 'Weather Forecast');

// true  = show PHP errors on screen (use while developing)
// false = hide them (use on a real server)
define('APP_DEBUG', false);

// There is no mail server on localhost, so the "Forgot password" page shows the
// reset link on screen. Set this to false once the site is online.
define('SHOW_RESET_LINK', true);

// Brute-force protection for the login form
define('LOGIN_MAX_PER_EMAIL', 5);   // failed attempts per e-mail ...
define('LOGIN_MAX_PER_IP', 20);     // ... or per IP address ...
define('LOGIN_WINDOW_MIN', 15);     // ... within this many minutes

// City used for brand-new accounts
define('DEFAULT_CITY', [
    'name' => 'Lucknow', 'admin' => 'Uttar Pradesh', 'country' => 'India',
    'lat' => 26.8467, 'lon' => 80.9462,
]);
