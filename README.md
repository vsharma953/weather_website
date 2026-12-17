# Weather Forecast – PHP + MySQL website

Figma design ("weather_project") ke 19 screens, har screen ek alag page. Live weather Open-Meteo API se (free, **API key nahi chahiye**). Users, login, city searches, favorites aur settings MySQL me save hote hain.

## Setup (XAMPP / WAMP / MAMP)

1. Is poore folder ko `htdocs` me copy karo, jaise `C:\xampp\htdocs\weather-website`.
2. XAMPP me **Apache** aur **MySQL** start karo.
3. `http://localhost/phpmyadmin` kholo → **Import** → `database/database.sql` choose karo → **Go**.
   (Isse `weather_forecast` database aur saari tables ban jaati hain.)
4. Agar MySQL me password hai to `includes/config.php` me `DB_USER` / `DB_PASS` badlo. XAMPP ka default (`root`, khaali password) already set hai.
5. Browser me kholo: `http://localhost/weather-website/`

Bina XAMPP ke: `php -S localhost:8000` is folder me chalao (PHP 8+ aur pdo_mysql chahiye).

## Pages
| Page | File |
|---|---|
| Welcome | `index.php` |
| Login / Register / Forgot password | `login.php`, `register.php`, `forgot.php` |
| Dashboard (7 day + search bar) | `dashboard.php` |
| Search (recent + popular) | `search.php` |
| Weather detail / Hourly / 7-day | `detail.php`, `hourly.php`, `week.php` |
| Rain / Wind / Air quality / Sun | `rain.php`, `wind.php`, `aqi.php`, `sun.php` |
| Map, Favorites, Compare | `map.php`, `favorites.php`, `compare.php` |
| Alerts, Notifications | `alerts.php`, `notifications.php` |
| Profile & settings, About + Contact | `profile.php`, `about.php` |

## Database tables
`users` (password sirf hash me), `search_history` (har searched city + us waqt ka temperature/weather), `favorites`, `notification_settings`, `contact_messages`, `password_resets`, `login_attempts`.

Searched cities dekhne ke liye phpMyAdmin me: `SELECT * FROM search_history ORDER BY id DESC;`

## Notes
- Forgot-password me localhost par mail server nahi hota, isliye reset link screen par dikhta hai. Website online daalne par `includes/config.php` me `SHOW_RESET_LINK` ko `false` karo aur mail bhejne ka code jodo.
- Online daalte waqt HTTPS use karo aur `APP_DEBUG` `false` hi rakho.
- Folders: `assets/css`, `assets/js/app.js` (saara frontend code), `includes/` (config, session, CSRF, header/footer), `api.php` (JSON endpoint jo MySQL me save karta hai).
