<?php
/** Run with PHP + mbstring + pdo_sqlite: php tests/owner-trips.php */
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

$trips = require ROOT . '/includes/owner_trips.php';
foreach ($trips as $trip) {
    check(isset(TRIP_CATEGORIES[$trip['category']]), 'Unknown category for ' . $trip['ar']['title']);
    foreach (LANGS as $code => $_) {
        check(isset($trip[$code]['title'], $trip[$code]['short_description'], $trip[$code]['description']), $trip['ar']['title'] . " needs $code text.");
        check(array_keys($trip[$code]) === array_keys($trip['ar']), $trip['ar']['title'] . " $code must translate the same fields as Arabic.");
        check(mb_strlen($trip[$code]['short_description']) <= 500, 'Short description too long.');
    }
}

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec('PRAGMA foreign_keys = ON');
install_schema($pdo, 'sqlite');
upgrade_owner_content($pdo, 'sqlite');
add_owner_trips($pdo);
check((int)$pdo->query('SELECT COUNT(*) FROM trips')->fetchColumn() === 2 + count($trips), 'Every owner trip must be added.');
$dolphin = $pdo->query("SELECT * FROM trips WHERE title = 'رحلة الدولفين هاوس'")->fetch();
check($dolphin['location'] === 'وسط البحر بالقرب من الجونة' && !has_public_price($dolphin), 'Dolphin House: location, no invented price.');
check((int)$pdo->query('SELECT COUNT(*) FROM trip_translations WHERE trip_id = ' . (int)$dolphin['id'])->fetchColumn() === 4, 'Four translations.');

$pdo->exec("UPDATE trips SET description = 'Owner edit', is_active = 0 WHERE id = " . (int)$dolphin['id']);
add_owner_trips($pdo);
check((int)$pdo->query('SELECT COUNT(*) FROM trips')->fetchColumn() === 2 + count($trips), 'Repeated upgrades must not duplicate trips.');
$after = $pdo->query('SELECT * FROM trips WHERE id = ' . (int)$dolphin['id'])->fetch();
check($after['description'] === 'Owner edit' && (int)$after['is_active'] === 0, 'Do not overwrite or republish owner changes.');
echo "PASS: owner trips added once, translated, without prices.\n";
