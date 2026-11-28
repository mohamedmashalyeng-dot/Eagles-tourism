<?php
/** Run with PHP + mbstring + pdo_sqlite: php tests/trip-photos.php */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('INSTALLER', true);
require dirname(__DIR__) . '/includes/bootstrap.php';
require ROOT . '/includes/schema.php';

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$photos = require ROOT . '/includes/trip_photos.php';
foreach ($photos as $key => $list) {
    foreach ($list as $path) check(is_file(ROOT . '/' . $path), "Missing photo $path ($key)");
}

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec('PRAGMA foreign_keys = ON');
install_schema($pdo, 'sqlite');
upgrade_owner_content($pdo, 'sqlite');
add_owner_trips($pdo);

// The owner already uploaded a cover for Giftun: it must be kept.
$pdo->exec("UPDATE trips SET cover_image = 'uploads/trips/owner.jpg' WHERE title = 'رحلة جزيرة الجفتون'");
add_trip_photos($pdo);
add_trip_photos($pdo);

foreach ($photos as $key => $list) {
    [$category, $title] = explode('|', $key, 2);
    $st = $pdo->prepare('SELECT * FROM trips WHERE category = ? AND title = ?');
    $st->execute([$category, $title]);
    $trip = $st->fetch();
    check((bool)$trip, "Photos for an unknown trip: $key");
    $gallery = $pdo->query('SELECT path FROM trip_images WHERE trip_id = ' . (int)$trip['id'] . ' ORDER BY sort_order')->fetchAll(PDO::FETCH_COLUMN);
    if ($title === 'رحلة جزيرة الجفتون') {
        check($trip['cover_image'] === 'uploads/trips/owner.jpg' && $gallery === [], 'Keep photos the owner uploaded.');
        continue;
    }
    check($trip['cover_image'] === $list[0], "Cover for $key");
    check($gallery === array_slice($list, 1), "Gallery for $key, added once");
}
$missing = (int)$pdo->query("SELECT COUNT(*) FROM trips WHERE is_active = 1 AND cover_image = ''")->fetchColumn();
check($missing === 0, 'Every visible trip has a photo.');
echo "PASS: every owner trip and service gets photos once, owner uploads are kept.\n";
