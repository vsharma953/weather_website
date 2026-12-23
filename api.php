<?php
/**
 * JSON endpoint used by assets/js/app.js  (POST only, logged-in users only, CSRF protected)
 *
 * actions: select_city, snapshot, toggle_favorite, set_units, set_notif, clear_history
 */
define('IS_API', true);
require __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST only.'], 405);
}
$user = current_user();
if (!$user) {
    json_out(['ok' => false, 'error' => 'Please log in again.'], 401);
}
if (!csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    json_out(['ok' => false, 'error' => 'Session expired. Refresh the page and try again.'], 419);
}

$in = json_decode((string)file_get_contents('php://input', false, null, 0, 8192), true);
if (!is_array($in)) {
    $in = [];
}
$uid = (int)$user['id'];

try {
    switch ($in['action'] ?? '') {

        /* ---- a city was searched / opened: save it + make it the current city ---- */
        case 'select_city':
            $c = clean_city($in);
            if (!$c) {
                json_out(['ok' => false, 'error' => 'Invalid city.'], 422);
            }
            $q = mb_substr(trim((string)($in['query'] ?? '')), 0, 150);
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO search_history (user_id, query_text, city_name, admin, country, lat, lon)
                           VALUES (?,?,?,?,?,?,?)')
                ->execute([$uid, $q, $c['name'], $c['admin'], $c['country'], $c['lat'], $c['lon']]);
            $id = (int)$pdo->lastInsertId();
            $pdo->prepare('UPDATE users SET city_name=?, city_admin=?, city_country=?, city_lat=?, city_lon=? WHERE id=?')
                ->execute([$c['name'], $c['admin'], $c['country'], $c['lat'], $c['lon'], $uid]);
            $pdo->commit();
            $_SESSION['last_search_id'] = $id;
            json_out(['ok' => true, 'id' => $id]);

        /* ---- store the live weather seen for the last searched city ---- */
        case 'snapshot':
            $sid = (int)($_SESSION['last_search_id'] ?? 0);
            if ($sid > 0) {
                $t = is_numeric($in['temp'] ?? null) ? max(-90, min(70, round((float)$in['temp'], 1))) : null;
                $w = mb_substr(trim((string)($in['weather'] ?? '')), 0, 40);
                db()->prepare('UPDATE search_history SET temperature_c = ?, weather = ? WHERE id = ? AND user_id = ?')
                    ->execute([$t, $w !== '' ? $w : null, $sid, $uid]);
                unset($_SESSION['last_search_id']);
            }
            json_out(['ok' => true]);

        /* ---- add / remove favorite ---- */
        case 'toggle_favorite':
            $c = clean_city($in);
            if (!$c) {
                json_out(['ok' => false, 'error' => 'Invalid city.'], 422);
            }
            $key = place_key($c['name'], $c['lat'], $c['lon']);
            $del = db()->prepare('DELETE FROM favorites WHERE user_id = ? AND place_key = ?');
            $del->execute([$uid, $key]);
            $isFav = false;
            if ($del->rowCount() === 0) {
                $cnt = db()->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ?');
                $cnt->execute([$uid]);
                if ((int)$cnt->fetchColumn() >= 50) {
                    json_out(['ok' => false, 'error' => 'You can save up to 50 favorite cities.'], 422);
                }
                try {
                    db()->prepare('INSERT INTO favorites (user_id, place_key, city_name, admin, country, lat, lon)
                                   VALUES (?,?,?,?,?,?,?)')
                        ->execute([$uid, $key, $c['name'], $c['admin'], $c['country'], $c['lat'], $c['lon']]);
                } catch (PDOException $ex) {
                    if ($ex->getCode() !== '23000') {   // 23000 = duplicate (double click) -> fine
                        throw $ex;
                    }
                }
                $isFav = true;
            }
            json_out(['ok' => true, 'fav' => $isFav, 'favorites' => user_favorites($uid)]);

        /* ---- units ---- */
        case 'set_units':
            $t = $in['temp'] ?? $user['temp_unit'];
            $w = $in['wind'] ?? $user['wind_unit'];
            if (!in_array($t, ['C', 'F'], true) || !in_array($w, ['kmh', 'mph'], true)) {
                json_out(['ok' => false, 'error' => 'Invalid unit.'], 422);
            }
            db()->prepare('UPDATE users SET temp_unit = ?, wind_unit = ? WHERE id = ?')->execute([$t, $w, $uid]);
            json_out(['ok' => true, 'units' => ['temp' => $t, 'wind' => $w]]);

        /* ---- notification switches ---- */
        case 'set_notif':
            $cols = ['rain' => 'rain_alert', 'temp' => 'temp_alert', 'severe' => 'severe_alert', 'daily' => 'daily_summary'];
            $key = (string)($in['key'] ?? '');
            if (!isset($cols[$key])) {
                json_out(['ok' => false, 'error' => 'Unknown setting.'], 422);
            }
            user_notif($uid);                         // makes sure the row exists
            $col = $cols[$key];                       // from the whitelist above
            db()->prepare("UPDATE notification_settings SET $col = ? WHERE user_id = ?")
                ->execute([!empty($in['value']) ? 1 : 0, $uid]);
            json_out(['ok' => true, 'notif' => user_notif($uid)]);

        /* ---- delete this user's search history ---- */
        case 'clear_history':
            db()->prepare('DELETE FROM search_history WHERE user_id = ?')->execute([$uid]);
            unset($_SESSION['last_search_id']);
            json_out(['ok' => true]);

        default:
            json_out(['ok' => false, 'error' => 'Unknown action.'], 400);
    }
} catch (Throwable $ex) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[weather] api error: ' . $ex->getMessage());
    json_out(['ok' => false, 'error' => 'Server error. Please try again.'], 500);
}
