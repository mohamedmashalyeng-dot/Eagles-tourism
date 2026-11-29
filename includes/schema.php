<?php
/** Database schema + sample content used by install.php */

function install_schema(PDO $pdo, string $driver): void
{
    $id     = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    $fk     = $driver === 'sqlite' ? 'INTEGER' : 'INT UNSIGNED';
    $engine = $driver === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    $sql = [
        "CREATE TABLE IF NOT EXISTS users (
            id $id,
            username VARCHAR(60) NOT NULL UNIQUE,
            full_name VARCHAR(120) NOT NULL DEFAULT '',
            password_hash VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS settings (
            skey VARCHAR(60) NOT NULL PRIMARY KEY,
            svalue TEXT
        )$engine",
        "CREATE TABLE IF NOT EXISTS trips (
            id $id,
            title VARCHAR(200) NOT NULL,
            category VARCHAR(30) NOT NULL DEFAULT 'sea',
            short_description VARCHAR(500) NOT NULL DEFAULT '',
            description TEXT,
            duration VARCHAR(100) NOT NULL DEFAULT '',
            location VARCHAR(150) NOT NULL DEFAULT '',
            pickup_time VARCHAR(100) NOT NULL DEFAULT '',
            group_size VARCHAR(100) NOT NULL DEFAULT '',
            price_adult DECIMAL(10,2) NOT NULL DEFAULT 0,
            price_child DECIMAL(10,2) NOT NULL DEFAULT 0,
            old_price DECIMAL(10,2) NOT NULL DEFAULT 0,
            price_confirmed TINYINT NOT NULL DEFAULT 0,
            price_currency VARCHAR(12) NOT NULL DEFAULT '',
            includes TEXT,
            excludes TEXT,
            itinerary TEXT,
            cover_image VARCHAR(500) NOT NULL DEFAULT '',
            is_featured TINYINT NOT NULL DEFAULT 0,
            is_active TINYINT NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS trip_images (
            id $id,
            trip_id $fk NOT NULL,
            path VARCHAR(500) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE
        )$engine",
        "CREATE TABLE IF NOT EXISTS places (
            id $id,
            name VARCHAR(150) NOT NULL,
            description VARCHAR(600) NOT NULL DEFAULT '',
            image VARCHAR(500) NOT NULL DEFAULT '',
            is_active TINYINT NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS bookings (
            id $id,
            trip_id $fk NULL,
            trip_title VARCHAR(200) NOT NULL DEFAULT '',
            name VARCHAR(120) NOT NULL,
            phone VARCHAR(40) NOT NULL,
            email VARCHAR(150) NOT NULL DEFAULT '',
            travel_date DATE NULL,
            adults INT NOT NULL DEFAULT 1,
            children INT NOT NULL DEFAULT 0,
            hotel VARCHAR(150) NOT NULL DEFAULT '',
            notes TEXT,
            total DECIMAL(10,2) NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'new',
            created_at DATETIME NOT NULL
        )$engine",
        // Failed admin logins, used for server-side rate limiting (see login_is_throttled()).
        "CREATE TABLE IF NOT EXISTS login_attempts (
            id $id,
            ip VARCHAR(45) NOT NULL,
            username VARCHAR(60) NOT NULL DEFAULT '',
            attempted_at DATETIME NOT NULL"
            . ($driver === 'sqlite' ? '' : ",
            INDEX idx_login_ip (ip, attempted_at),
            INDEX idx_login_user (username, attempted_at)") . "
        )$engine",
        // Translations of trips and places (en / ru / es). Arabic stays in the main tables.
        "CREATE TABLE IF NOT EXISTS trip_translations (
            trip_id $fk NOT NULL,
            lang VARCHAR(5) NOT NULL,
            title VARCHAR(200) NOT NULL DEFAULT '',
            short_description VARCHAR(1000) NOT NULL DEFAULT '',
            description TEXT,
            duration VARCHAR(100) NOT NULL DEFAULT '',
            location VARCHAR(150) NOT NULL DEFAULT '',
            pickup_time VARCHAR(100) NOT NULL DEFAULT '',
            group_size VARCHAR(100) NOT NULL DEFAULT '',
            includes TEXT,
            excludes TEXT,
            itinerary TEXT,
            PRIMARY KEY (trip_id, lang),
            FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE
        )$engine",
        "CREATE TABLE IF NOT EXISTS place_translations (
            place_id $fk NOT NULL,
            lang VARCHAR(5) NOT NULL,
            name VARCHAR(150) NOT NULL DEFAULT '',
            description VARCHAR(1000) NOT NULL DEFAULT '',
            PRIMARY KEY (place_id, lang),
            FOREIGN KEY (place_id) REFERENCES places(id) ON DELETE CASCADE
        )$engine",
    ];
    if ($driver === 'sqlite') {
        $sql[] = 'CREATE INDEX IF NOT EXISTS idx_login_ip ON login_attempts (ip, attempted_at)';
        $sql[] = 'CREATE INDEX IF NOT EXISTS idx_login_user ON login_attempts (username, attempted_at)';
    }
    foreach ($sql as $q) {
        $pdo->exec($q);
    }
}

/** Idempotent upgrade: keep edited business content, hide untouched examples, add owner-supplied services. */
function upgrade_owner_content(PDO $pdo, string $driver): void
{
    $columns = $driver === 'sqlite'
        ? array_column($pdo->query('PRAGMA table_info(trips)')->fetchAll(PDO::FETCH_ASSOC), 'name')
        : array_column($pdo->query('SHOW COLUMNS FROM trips')->fetchAll(PDO::FETCH_ASSOC), 'Field');
    foreach (['price_confirmed' => 'TINYINT NOT NULL DEFAULT 0', 'price_currency' => "VARCHAR(12) NOT NULL DEFAULT ''"] as $name => $type) {
        if (!in_array($name, $columns, true)) $pdo->exec("ALTER TABLE trips ADD COLUMN $name $type");
    }

    $pdo->beginTransaction();
    try {
        // Compare every original field, gallery and translation before hiding a demo.
        $translations = (require __DIR__ . '/seed_translations.php')['trips'];
        $german = (require __DIR__ . '/seed_de.php')['trips'];
        foreach (sample_trips() as $i => $sample) {
            $expected = ['title' => $sample['title'], 'category' => $sample['category'], 'short_description' => $sample['short'],
                'description' => $sample['desc'], 'duration' => $sample['duration'], 'location' => $sample['location'],
                'pickup_time' => $sample['pickup'], 'group_size' => $sample['group'], 'price_adult' => $sample['adult'],
                'price_child' => $sample['child'], 'old_price' => $sample['old'], 'includes' => $sample['inc'],
                'excludes' => $sample['exc'], 'itinerary' => $sample['itin'], 'cover_image' => $sample['cover'],
                'is_featured' => $sample['featured'], 'sort_order' => $i + 1];
            $tr = $translations[$sample['title']] ?? [];
            if (isset($german[$sample['title']])) $tr['de'] = $german[$sample['title']];
            hide_untouched_demo_trip($pdo, $expected, $sample['gallery'], $tr);
        }
        $spa = require __DIR__ . '/seed_spa.php';
        $oils = $spa['@oils'];
        unset($spa['@oils']);
        foreach ($spa as $sample) {
            $ar = $sample['ar'];
            $expected = ['title' => $ar['title'], 'category' => $sample['category'], 'short_description' => $ar['short_description'],
                'description' => $ar['description'], 'duration' => $ar['duration'], 'location' => '', 'pickup_time' => '',
                'group_size' => '', 'price_adult' => 0, 'price_child' => 0, 'old_price' => 0, 'includes' => $ar['includes'] ?? $oils['ar'],
                'excludes' => '', 'itinerary' => $ar['itinerary'] ?? '', 'cover_image' => $sample['cover'],
                'is_featured' => $sample['featured'], 'sort_order' => $sample['sort']];
            $tr = [];
            foreach (LANGS as $code => $_) {
                if ($code !== DEFAULT_LANG && isset($sample[$code])) $tr[$code] = $sample[$code] + ['includes' => $oils[$code] ?? ''];
            }
            if (isset($german[$ar['title']])) $tr['de'] = $german[$ar['title']];
            hide_untouched_demo_trip($pdo, $expected, $sample['gallery'], $tr);
        }
        $hidePlace = $pdo->prepare('UPDATE places SET is_active = 0 WHERE name = ? AND description = ? AND image = ?');
        foreach (sample_places() as $sample) $hidePlace->execute($sample);

        $legacy = [
            'stat_clients' => '5000+', 'stat_rating' => '4.9', 'stat_years' => '10',
            'testimonials' => "أحمد م. | القاهرة | رحلة أورانج باي كانت رائعة، التنظيم ممتاز والمواعيد مضبوطة والأكل جميل جداً.\nسارة ك. | الإسكندرية | السفاري كانت تجربة مختلفة تماماً، الأطفال استمتعوا جداً بالجمال والعرض.\nDaniel R. | Germany | Great diving experience for beginners. The instructor was patient and professional.",
            'address' => 'شارع الشيراتون، السقالة، الغردقة، البحر الأحمر، مصر',
            'email' => 'info@eagles-tourism.com',
            'working_hours' => 'يومياً من 8 صباحاً حتى 11 مساءً',
            'booking_policy' => "الدفع عند تأكيد الحجز\nإلغاء مجاني قبل الرحلة بـ 24 ساعة",
            'about_text' => 'إيجلز للسياحة شركة متخصصة في تنظيم الرحلات السياحية بمدينة الغردقة والبحر الأحمر. نؤمن أن كل رحلة يجب أن تكون تجربة آمنة ومريحة وممتعة، لذلك نختار أفضل اليخوت والمرشدين ونهتم بأدق التفاصيل من لحظة الحجز وحتى عودتك إلى فندقك.',
        ];
        $reset = $pdo->prepare('UPDATE settings SET svalue = ? WHERE skey = ? AND svalue = ?');
        foreach ($legacy as $key => $old) $reset->execute([DEFAULT_SETTINGS[$key], $key, $old]);

        $find = $pdo->prepare('SELECT id FROM trips WHERE title = ? AND category = ?');
        $insert = $pdo->prepare('INSERT INTO trips (title, category, short_description, description, duration, includes, price_adult, price_confirmed, price_currency, is_featured, is_active, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,1,1,0,?,?)');
        $fields = implode(', ', TRIP_I18N_FIELDS);
        $translation = $pdo->prepare("INSERT INTO trip_translations (trip_id, lang, $fields) VALUES (" . implode(',', array_fill(0, count(TRIP_I18N_FIELDS) + 2, '?')) . ')');
        foreach (owner_services() as $service) {
            $ar = $service['ar'];
            $find->execute([$ar['title'], $service['category']]);
            if ($find->fetchColumn()) continue;
            $insert->execute([$ar['title'], $service['category'], $ar['short_description'], $ar['short_description'], $ar['duration'] ?? '', $ar['includes'] ?? '', $service['price'], $service['price'] > 0 ? 1 : 0, $service['currency'], now(), now()]);
            $id = (int)$pdo->lastInsertId();
            foreach (LANGS as $code => $_) {
                if ($code === DEFAULT_LANG) continue;
                $tr = $service[$code];
                $tr['description'] = $tr['short_description'];
                $translation->execute([$id, $code, ...array_map(fn($field) => $tr[$field] ?? '', TRIP_I18N_FIELDS)]);
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function seed_orange_bay_photos(PDO $pdo): void
{
    seed_photo_set($pdo, __DIR__ . '/seed_orange_bay.php', sample_trips()[0]);
}

function seed_safari_photos(PDO $pdo): void
{
    seed_photo_set($pdo, __DIR__ . '/seed_safari.php', sample_trips()[1]);
}

/**
 * Idempotent: publishes a set of owner photos (assets/img/...) as a trip and as gallery places.
 * The matching demo trip, if the owner already published it, gets the photos instead of a second trip,
 * but only while it still shows the stock pictures. Rows with the same Arabic title / name are left alone.
 * A place's optional 'sort' sets its gallery position (the home page shows the first nine).
 */
function seed_photo_set(PDO $pdo, string $file, array $demo): void
{
    $data = require $file;
    $trip = $data['trip'];
    $now = date('Y-m-d H:i:s');
    $addImage = $pdo->prepare('INSERT INTO trip_images (trip_id, path, sort_order) VALUES (?,?,?)');

    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare('SELECT * FROM trips WHERE title = ?');
        $find->execute([$trip['ar']['title']]);
        $hasTrip = (bool)$find->fetch();
        $find->execute([$demo['title']]);
        foreach ($find->fetchAll() as $row) {
            if (!(int)$row['is_active']) continue;
            $hasTrip = true;
            $paths = $pdo->prepare('SELECT path FROM trip_images WHERE trip_id = ? ORDER BY sort_order, id');
            $paths->execute([$row['id']]);
            if ($row['cover_image'] !== $demo['cover'] || $paths->fetchAll(PDO::FETCH_COLUMN) !== $demo['gallery']) continue;
            $pdo->prepare('UPDATE trips SET cover_image = ?, updated_at = ? WHERE id = ?')->execute([$trip['cover'], $now, $row['id']]);
            $pdo->prepare('DELETE FROM trip_images WHERE trip_id = ?')->execute([$row['id']]);
            foreach ($trip['gallery'] as $j => $path) $addImage->execute([$row['id'], $path, $j]);
        }

        if (!$hasTrip) {
            $ar = $trip['ar'];
            $pdo->prepare('INSERT INTO trips (title, category, short_description, description, location, cover_image, is_featured, is_active, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,1,1,0,?,?)')
                ->execute([$ar['title'], $trip['category'], $ar['short_description'], $ar['description'], $ar['location'], $trip['cover'], $now, $now]);
            $id = (int)$pdo->lastInsertId();
            foreach ($trip['gallery'] as $j => $path) $addImage->execute([$id, $path, $j]);
            $fields = implode(', ', TRIP_I18N_FIELDS);
            $tr = $pdo->prepare("INSERT INTO trip_translations (trip_id, lang, $fields) VALUES (" . implode(',', array_fill(0, count(TRIP_I18N_FIELDS) + 2, '?')) . ')');
            foreach (LANGS as $code => $_) {
                if ($code === DEFAULT_LANG || !isset($trip[$code])) continue;
                $tr->execute([$id, $code, ...array_map(fn($field) => $trip[$code][$field] ?? '', TRIP_I18N_FIELDS)]);
            }
        }

        $hasPlace = $pdo->prepare('SELECT COUNT(*) FROM places WHERE name = ?');
        $addPlace = $pdo->prepare('INSERT INTO places (name, description, image, is_active, sort_order, created_at) VALUES (?,?,?,1,?,?)');
        $placeTr = $pdo->prepare('INSERT INTO place_translations (place_id, lang, name, description) VALUES (?,?,?,?)');
        foreach ($data['places'] as $i => $place) {
            $hasPlace->execute([$place['ar']['name']]);
            if ((int)$hasPlace->fetchColumn() > 0) continue;
            $addPlace->execute([$place['ar']['name'], $place['ar']['description'], $place['image'], $place['sort'] ?? $i + 1, $now]);
            $id = (int)$pdo->lastInsertId();
            foreach (LANGS as $code => $_) {
                if ($code !== DEFAULT_LANG && isset($place[$code])) $placeTr->execute([$id, $code, $place[$code]['name'], $place[$code]['description']]);
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}


/** Idempotent: insert the owner's trips (includes/owner_trips.php) that are not in the database yet. */
function add_owner_trips(PDO $pdo): void
{
    $find = $pdo->prepare('SELECT id FROM trips WHERE title = ? AND category = ?');
    $insert = $pdo->prepare('INSERT INTO trips (title, category, short_description, description, duration, location, pickup_time, includes, itinerary, is_featured, is_active, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,1,?,?,?)');
    $fields = implode(', ', TRIP_I18N_FIELDS);
    $translation = $pdo->prepare("INSERT INTO trip_translations (trip_id, lang, $fields) VALUES (" . implode(',', array_fill(0, count(TRIP_I18N_FIELDS) + 2, '?')) . ')');
    $pdo->beginTransaction();
    try {
        foreach (require __DIR__ . '/owner_trips.php' as $i => $trip) {
            $ar = $trip['ar'];
            $find->execute([$ar['title'], $trip['category']]);
            if ($find->fetchColumn()) continue;
            $insert->execute([$ar['title'], $trip['category'], $ar['short_description'], $ar['description'], $ar['duration'] ?? '',
                $ar['location'] ?? '', $ar['pickup_time'] ?? '', $ar['includes'] ?? '', $ar['itinerary'] ?? '',
                $trip['featured'], $i + 1, now(), now()]);
            $id = (int)$pdo->lastInsertId();
            foreach (LANGS as $code => $_) {
                if ($code === DEFAULT_LANG || !isset($trip[$code])) continue;
                $translation->execute([$id, $code, ...array_map(fn($field) => $trip[$code][$field] ?? '', TRIP_I18N_FIELDS)]);
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

/**
 * Idempotent: give the owner's trips their photos (includes/trip_photos.php): the first one as the cover,
 * the rest as the gallery. A trip that already has a cover or gallery images is left as it is.
 */
function add_trip_photos(PDO $pdo): void
{
    $find = $pdo->prepare("SELECT id FROM trips WHERE category = ? AND title = ? AND cover_image = ''");
    $count = $pdo->prepare('SELECT COUNT(*) FROM trip_images WHERE trip_id = ?');
    $cover = $pdo->prepare('UPDATE trips SET cover_image = ? WHERE id = ?');
    $image = $pdo->prepare('INSERT INTO trip_images (trip_id, path, sort_order) VALUES (?,?,?)');
    $pdo->beginTransaction();
    try {
        foreach (require __DIR__ . '/trip_photos.php' as $key => $photos) {
            [$category, $title] = explode('|', $key, 2);
            $find->execute([$category, $title]);
            foreach ($find->fetchAll(PDO::FETCH_COLUMN) as $id) {
                $count->execute([$id]);
                if ((int)$count->fetchColumn() > 0) continue;
                $cover->execute([$photos[0], $id]);
                foreach (array_slice($photos, 1) as $i => $path) $image->execute([$id, $path, $i + 1]);
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

/** Hide only a byte-for-byte example; preserve edits, including translated copy and images. */
function hide_untouched_demo_trip(PDO $pdo, array $expected, array $gallery, array $translations): void
{
    $find = $pdo->prepare('SELECT * FROM trips WHERE title = ? AND price_confirmed = 0');
    $find->execute([$expected['title']]);
    foreach ($find->fetchAll(PDO::FETCH_ASSOC) as $row) {
        foreach ($expected as $key => $value) {
            $equal = in_array($key, ['price_adult', 'price_child', 'old_price'], true)
                ? (float)$row[$key] === (float)$value : (string)$row[$key] === (string)$value;
            if (!$equal) continue 2;
        }
        $images = $pdo->prepare('SELECT path FROM trip_images WHERE trip_id = ? ORDER BY sort_order, id');
        $images->execute([$row['id']]);
        if ($images->fetchAll(PDO::FETCH_COLUMN) !== $gallery) continue;
        $texts = $pdo->prepare('SELECT * FROM trip_translations WHERE trip_id = ?');
        $texts->execute([$row['id']]);
        foreach ($texts->fetchAll(PDO::FETCH_ASSOC) as $text) {
            if (!isset($translations[$text['lang']])) continue 2;
            foreach (TRIP_I18N_FIELDS as $key) {
                if ((string)$text[$key] !== (string)($translations[$text['lang']][$key] ?? '')) continue 3;
            }
        }
        $pdo->prepare('UPDATE trips SET is_active = 0 WHERE id = ?')->execute([$row['id']]);
    }
}

function u(string $id, int $w = 1600): string
{
    return "https://images.unsplash.com/photo-$id?auto=format&fit=crop&w=$w&q=80";
}

function sample_trips(): array
{
    return [
        [
            'title' => 'رحلة جزيرة أورانج باي',
            'category' => 'sea',
            'short' => 'يوم كامل على أجمل شواطئ جزيرة الجفتون: رمال بيضاء، مياه فيروزية، وسنوركل بين الشعاب المرجانية.',
            'desc' => "انطلق معنا على متن يخت فاخر من مارينا الغردقة إلى جزيرة أورانج باي، واحدة من أشهر جزر البحر الأحمر بشاطئها الأبيض ومياهها الصافية.\n\nخلال الرحلة نتوقف عند موقعين للسنوركل لمشاهدة الشعاب المرجانية والأسماك الملونة بصحبة مرشدين محترفين، ثم نقضي وقتاً حراً على الشاطئ للاسترخاء والسباحة والتصوير، مع وجبة غداء طازجة على متن اليخت.",
            'duration' => '8 ساعات (يوم كامل)', 'location' => 'جزيرة الجفتون', 'pickup' => '8:00 صباحاً من الفندق', 'group' => 'حتى 40 فرد',
            'adult' => 1500, 'child' => 750, 'old' => 1800,
            'inc' => "انتقالات من وإلى الفندق\nرحلة اليخت ذهاباً وعودة\nمعدات السنوركل\nوجبة غداء ومشروبات\nمرشد سياحي\nرسوم دخول الجزيرة",
            'exc' => "التصوير تحت الماء\nالأنشطة المائية الإضافية (باراسيلينج - بنانا)",
            'itin' => "08:00 - الاستلام من الفندق\n09:00 - الإبحار من مارينا الغردقة\n10:30 - أول توقف للسنوركل\n12:00 - الوصول إلى جزيرة أورانج باي\n14:00 - الغداء على متن اليخت\n15:00 - توقف ثانٍ للسنوركل\n17:00 - العودة إلى المارينا",
            'cover' => u('1507525428034-b723cf961d3e'), 'featured' => 1,
            'gallery' => [u('1544551763-46a013bb70d5'), u('1546026423-cc4642628d2b'), u('1519046904884-53103b34b206')],
        ],
        [
            'title' => 'سفاري سوبر بالموتوسيكلات الرباعية',
            'category' => 'safari',
            'short' => 'مغامرة في قلب الصحراء الشرقية: كواد بايك، ركوب الجمال، زيارة قرية بدوية، وعشاء مع عرض فلكلوري.',
            'desc' => "تجربة الصحراء الحقيقية! نبدأ بقيادة الموتوسيكلات الرباعية (كواد) وسط الكثبان والجبال، ثم نصل إلى قرية بدوية أصيلة لنتعرف على حياة البدو وعاداتهم ونشرب الشاي البدوي.\n\nبعدها ركوب الجمال ومشاهدة غروب الشمس فوق الجبال، ونختتم بعشاء مشويات وعرض تنورة ورقص شرقي تحت النجوم.",
            'duration' => '5 ساعات', 'location' => 'الصحراء الشرقية', 'pickup' => '2:00 ظهراً من الفندق', 'group' => 'مجموعات صغيرة',
            'adult' => 1200, 'child' => 600, 'old' => 0,
            'inc' => "انتقالات بسيارة مكيفة\nكواد بايك لمدة ساعة\nركوب الجمال\nزيارة القرية البدوية\nعشاء بوفيه مشويات\nعرض التنورة والفلكلور",
            'exc' => "مشروبات غازية إضافية\nالبقشيش",
            'itin' => "14:00 - الاستلام من الفندق\n15:00 - تعليمات الأمان وبداية رحلة الكواد\n16:30 - الوصول إلى القرية البدوية\n17:15 - ركوب الجمال ومشاهدة الغروب\n18:30 - العشاء والعرض الفلكلوري\n20:00 - العودة إلى الفندق",
            'cover' => u('1509316785289-025f5b846b35'), 'featured' => 1,
            'gallery' => [u('1473580044384-7ba9967e16a0'), u('1547234935-80c7145ec969')],
        ],
        [
            'title' => 'رحلة بيت الدلافين',
            'category' => 'sea',
            'short' => 'أبحر إلى شعاب "بيت الدلافين" واستمتع بفرصة السباحة بالقرب من الدلافين في بيئتها الطبيعية.',
            'desc' => "رحلة بحرية ممتعة لكل أفراد العائلة إلى منطقة شعاب أبو رماده الشهيرة بتواجد الدلافين. نبحر بهدوء ونراقب الدلافين، ومع الظروف المناسبة يمكنك السباحة بالقرب منها.\n\nتشمل الرحلة توقفين للسنوركل على شعاب مرجانية مذهلة ووجبة غداء على اليخت.",
            'duration' => '7 ساعات', 'location' => 'شعاب أبو رماده', 'pickup' => '8:30 صباحاً', 'group' => 'حتى 35 فرد',
            'adult' => 1700, 'child' => 850, 'old' => 0,
            'inc' => "انتقالات من وإلى الفندق\nرحلة اليخت\nمعدات السنوركل\nغداء ومشروبات\nمرشد بحري",
            'exc' => "رسوم الميناء البيئية (إن وجدت)",
            'itin' => "08:30 - الاستلام من الفندق\n09:30 - الإبحار\n11:00 - البحث عن الدلافين\n12:30 - سنوركل على الشعاب\n13:30 - الغداء\n15:30 - العودة",
            'cover' => u('1570481662006-a3a1374699e8'), 'featured' => 1,
            'gallery' => [u('1583212292454-1fe6229603b7'), u('1559827260-dc66d52bef19')],
        ],
        [
            'title' => 'غوص للمبتدئين (تجربة الغوص الأولى)',
            'category' => 'diving',
            'short' => 'لم تغص من قبل؟ جرّب الغوص لأول مرة مع مدربين معتمدين في واحدة من أجمل مناطق الغوص في العالم.',
            'desc' => "برنامج مثالي لمن يريد تجربة الغوص لأول مرة دون أي خبرة سابقة. يبدأ بشرح نظري مبسط وتدريب في المياه الضحلة، ثم غطستان مع مدرب خاص على عمق آمن لمشاهدة الشعاب والكائنات البحرية.",
            'duration' => '7 ساعات', 'location' => 'جزيرة الجفتون', 'pickup' => '8:00 صباحاً', 'group' => 'مدرب لكل 2 غواصين',
            'adult' => 2500, 'child' => 2000, 'old' => 2900,
            'inc' => "انتقالات من وإلى الفندق\nمعدات الغوص كاملة\nمدرب غوص معتمد\nغطستان\nغداء ومشروبات",
            'exc' => "الصور والفيديو تحت الماء\nشهادة الغوص الدولية",
            'itin' => "08:00 - الاستلام من الفندق\n09:00 - الشرح النظري وتجهيز المعدات\n10:30 - الغطسة الأولى\n12:30 - الغداء والراحة\n14:00 - الغطسة الثانية\n16:00 - العودة",
            'cover' => u('1544551763-77ef2d0cfc6c'), 'featured' => 1,
            'gallery' => [u('1546026423-cc4642628d2b'), u('1544551763-46a013bb70d5')],
        ],
        [
            'title' => 'رحلة الأقصر ليوم واحد',
            'category' => 'day',
            'short' => 'زيارة متحف العالم المفتوح: معبد الكرنك، وادي الملوك، معبد حتشبسوت، وتمثالي ممنون.',
            'desc' => "رحلة تاريخية ليوم كامل إلى مدينة الأقصر مع مرشد متخصص في المصريات. نزور معابد الكرنك على البر الشرقي ثم نعبر إلى البر الغربي لزيارة وادي الملوك ومعبد الملكة حتشبسوت وتمثالي ممنون، مع غداء في مطعم على النيل.",
            'duration' => '16 ساعة', 'location' => 'الأقصر', 'pickup' => '4:30 صباحاً', 'group' => 'حتى 20 فرد',
            'adult' => 4500, 'child' => 2500, 'old' => 0,
            'inc' => "انتقالات بأتوبيس سياحي مكيف\nمرشد متخصص في المصريات\nرسوم دخول المزارات\nغداء في مطعم\nمياه معدنية",
            'exc' => "تذاكر المقابر الخاصة (توت عنخ آمون)\nرحلة البالون\nالبقشيش",
            'itin' => "04:30 - التحرك من الغردقة\n09:00 - معبد الكرنك\n11:30 - العبور للبر الغربي\n12:00 - وادي الملوك\n14:00 - معبد حتشبسوت وتمثالي ممنون\n15:30 - الغداء\n16:30 - العودة إلى الغردقة",
            'cover' => u('1568322445389-f64ac2515020'), 'featured' => 0,
            'gallery' => [u('1503177119275-0aa32b3a9368')],
        ],
        [
            'title' => 'الغواصة السياحية (سيمي سب)',
            'category' => 'family',
            'short' => 'شاهد عالم البحر الأحمر عبر نوافذ زجاجية دون أن تبتل — مثالية للأطفال وكبار السن.',
            'desc' => "رحلة عائلية رائعة على متن قارب زجاجي نصف غاطس، تتيح لك مشاهدة الشعاب المرجانية والأسماك الاستوائية عبر نوافذ بانورامية، مع توقف اختياري للسنوركل لمن يرغب.",
            'duration' => '3 ساعات', 'location' => 'الغردقة', 'pickup' => 'مواعيد متعددة يومياً', 'group' => 'مناسبة لكل الأعمار',
            'adult' => 1100, 'child' => 550, 'old' => 0,
            'inc' => "انتقالات من وإلى الفندق\nالرحلة على الغواصة\nمعدات السنوركل\nمشروب",
            'exc' => "الوجبات",
            'itin' => "الاستلام من الفندق\nالإبحار إلى منطقة الشعاب\nمشاهدة الحياة البحرية (45 دقيقة)\nتوقف للسنوركل\nالعودة",
            'cover' => u('1559128010-7c1ad6e1b6a5'), 'featured' => 0,
            'gallery' => [],
        ],
        [
            'title' => 'جولة الغردقة ليلاً',
            'category' => 'city',
            'short' => 'اكتشف روح الغردقة: المارينا، مسجد الميناء، الكاتدرائية القبطية، وسوق الدهار التقليدي.',
            'desc' => "جولة مسائية ممتعة في أهم معالم الغردقة: نبدأ بمسجد الميناء الكبير، ثم الكاتدرائية القبطية الشهيرة، مروراً بسوق الدهار التقليدي للتسوق والتوابل، ونختتم بالتمشية في مارينا الغردقة بين المطاعم والكافيهات.",
            'duration' => '4 ساعات', 'location' => 'وسط الغردقة', 'pickup' => '5:00 مساءً', 'group' => 'مجموعات صغيرة',
            'adult' => 700, 'child' => 350, 'old' => 0,
            'inc' => "انتقالات بسيارة مكيفة\nمرشد سياحي\nمشروب في المارينا",
            'exc' => "المشتريات الشخصية\nالعشاء",
            'itin' => "17:00 - الاستلام من الفندق\n17:30 - مسجد الميناء الكبير\n18:15 - الكاتدرائية القبطية\n19:00 - سوق الدهار\n20:00 - مارينا الغردقة\n21:00 - العودة",
            'cover' => u('1539650116574-8efeb43e2750'), 'featured' => 0,
            'gallery' => [],
        ],
        [
            'title' => 'جزيرة الجنة (باراديس)',
            'category' => 'sea',
            'short' => 'رحلة استرخاء إلى جزيرة باراديس: شاطئ هادئ، مياه كريستالية، وسنوركل ممتع.',
            'desc' => "استمتع بيوم هادئ على جزيرة الجنة، حيث الشواطئ الرملية والمياه الشفافة. تشمل الرحلة توقف للسنوركل ووقت حر على الجزيرة ووجبة غداء على اليخت.",
            'duration' => '7 ساعات', 'location' => 'جزر الغردقة', 'pickup' => '8:30 صباحاً', 'group' => 'حتى 40 فرد',
            'adult' => 1600, 'child' => 800, 'old' => 0,
            'inc' => "انتقالات من وإلى الفندق\nرحلة اليخت\nمعدات السنوركل\nغداء ومشروبات\nرسوم الجزيرة",
            'exc' => "الأنشطة المائية الإضافية",
            'itin' => "08:30 - الاستلام من الفندق\n09:30 - الإبحار\n11:00 - سنوركل\n12:00 - الجزيرة والوقت الحر\n14:00 - الغداء\n16:00 - العودة",
            'cover' => u('1540202404-a2f29016b523'), 'featured' => 0,
            'gallery' => [],
        ],
    ];

}

function seed_sample_content(PDO $pdo): void
{
    $now = date('Y-m-d H:i:s');
    $trips = sample_trips();
    $ins = $pdo->prepare('INSERT INTO trips (title, category, short_description, description, duration, location, pickup_time, group_size, price_adult, price_child, old_price, includes, excludes, itinerary, cover_image, is_featured, is_active, sort_order, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,?,?,?)');
    $img = $pdo->prepare('INSERT INTO trip_images (trip_id, path, sort_order) VALUES (?,?,?)');
    foreach ($trips as $i => $t) {
        $ins->execute([$t['title'], $t['category'], $t['short'], $t['desc'], $t['duration'], $t['location'], $t['pickup'], $t['group'],
            $t['adult'], $t['child'], $t['old'], $t['inc'], $t['exc'], $t['itin'], $t['cover'], $t['featured'], $i + 1, $now, $now]);
        $tripId = (int)$pdo->lastInsertId();
        foreach ($t['gallery'] as $j => $g) {
            $img->execute([$tripId, $g, $j]);
        }
    }

    $places = sample_places();
    $p = $pdo->prepare('INSERT INTO places (name, description, image, is_active, sort_order, created_at) VALUES (?,?,?,0,?,?)');
    foreach ($places as $i => [$name, $desc, $image]) {
        $p->execute([$name, $desc, $image, $i + 1, $now]);
    }
    seed_content_translations($pdo);
}

function sample_places(): array
{
    return [
        ['جزيرة الجفتون', 'محمية طبيعية تضم بعضاً من أجمل الشعاب المرجانية والشواطئ البيضاء في البحر الأحمر.', u('1519046904884-53103b34b206', 1200)],
        ['أورانج باي', 'شاطئ ساحر بمياه فيروزية ورمال ناعمة، من أشهر وجهات التصوير في الغردقة.', u('1507525428034-b723cf961d3e', 1200)],
        ['مارينا الغردقة', 'واجهة بحرية حديثة تضم اليخوت والمطاعم والكافيهات، وأجمل مكان للتمشية مساءً.', u('1567899378494-47b22a2ae96a', 1200)],
        ['الشعاب المرجانية', 'عالم ملون تحت الماء يجعل الغردقة من أفضل مدن الغوص والسنوركل في العالم.', u('1546026423-cc4642628d2b', 1200)],
        ['الصحراء الشرقية', 'جبال وكثبان ذهبية خلف المدينة، مثالية لرحلات السفاري ومشاهدة الغروب.', u('1509316785289-025f5b846b35', 1200)],
        ['مسجد الميناء الكبير', 'تحفة معمارية على شاطئ البحر في منطقة الدهار، من أبرز معالم المدينة.', u('1539650116574-8efeb43e2750', 1200)],
        ['الجونة', 'مدينة المنتجعات والقنوات المائية شمال الغردقة، بطابعها المعماري المميز.', u('1548574505-5e239809ee19', 1200)],
        ['شاطئ البحر الأحمر', 'شمس مشرقة طوال العام وشواطئ ممتدة تجعل الغردقة وجهة مثالية لكل الفصول.', u('1559128010-7c1ad6e1b6a5', 1200)],
    ];
}

/** Adds the spa services (massages, Turkish bath) with their translations; skips any whose Arabic title already exists. */
function seed_spa_services(PDO $pdo): void
{
    $services = require __DIR__ . '/seed_spa.php';
    $oils = $services['@oils'];
    unset($services['@oils']);
    $now = date('Y-m-d H:i:s');
    $exists = $pdo->prepare('SELECT COUNT(*) FROM trips WHERE title = ?');
    $ins = $pdo->prepare('INSERT INTO trips (title, category, short_description, description, duration, location, pickup_time, group_size, price_adult, price_child, old_price, includes, excludes, itinerary, cover_image, is_featured, is_active, sort_order, created_at, updated_at)
        VALUES (?,?,?,?,?,\'\',\'\',\'\',0,0,0,?,\'\',?,?,?,1,?,?,?)');
    $img = $pdo->prepare('INSERT INTO trip_images (trip_id, path, sort_order) VALUES (?,?,?)');
    foreach ($services as $s) {
        $ar = $s['ar'];
        $exists->execute([$ar['title']]);
        if ((int)$exists->fetchColumn() > 0) {
            continue;
        }
        $ins->execute([$ar['title'], $s['category'], $ar['short_description'], $ar['description'], $ar['duration'],
            $ar['includes'] ?? $oils['ar'], $ar['itinerary'] ?? '', $s['cover'], $s['featured'], $s['sort'], $now, $now]);
        $id = (int)$pdo->lastInsertId();
        foreach ($s['gallery'] as $j => $g) {
            $img->execute([$id, $g, $j]);
        }
    }
    seed_content_translations($pdo);
}

/**
 * Adds the built-in English / Russian / Spanish translations of the demo trips and places
 * (matched by their Arabic title / name). Rows that already have a translation are left alone.
 */
function seed_content_translations(PDO $pdo): void
{
    $data = require __DIR__ . '/seed_translations.php';
    // spa services carry their own en / ru / es texts
    $spa = require __DIR__ . '/seed_spa.php';
    $oils = $spa['@oils'];
    unset($spa['@oils']);
    foreach ($spa as $s) {
        foreach ($s as $lang => $tr) {
            if (is_array($tr) && isset(LANGS[$lang]) && $lang !== DEFAULT_LANG && isset($tr['title'])) {
                $data['trips'][$s['ar']['title']][$lang] = $tr + ['includes' => $oils[$lang] ?? ''];
            }
        }
    }
    // German for everything
    $de = require __DIR__ . '/seed_de.php';
    foreach (['trips', 'places'] as $kind) {
        foreach ($de[$kind] as $arabic => $tr) {
            $data[$kind][$arabic]['de'] = $tr;
        }
    }
    $jobs = [
        ['trips', 'title', 'trip_translations', 'trip_id', TRIP_I18N_FIELDS, $data['trips']],
        ['places', 'name', 'place_translations', 'place_id', PLACE_I18N_FIELDS, $data['places']],
    ];
    foreach ($jobs as [$table, $keyCol, $trTable, $fk, $fields, $byArabic]) {
        $has = $pdo->prepare("SELECT COUNT(*) FROM $trTable WHERE $fk = ? AND lang = ?");
        $cols = implode(', ', $fields);
        $ins = $pdo->prepare("INSERT INTO $trTable ($fk, lang, $cols) VALUES (" . implode(', ', array_fill(0, count($fields) + 2, '?')) . ')');
        foreach ($pdo->query("SELECT id, $keyCol FROM $table")->fetchAll() as $row) {
            foreach ($byArabic[trim((string)$row[$keyCol])] ?? [] as $lang => $tr) {
                $has->execute([$row['id'], $lang]);
                if ((int)$has->fetchColumn() > 0) {
                    continue;
                }
                try {
                    $ins->execute([$row['id'], $lang, ...array_map(fn($f) => (string)($tr[$f] ?? ''), $fields)]);
                } catch (PDOException) {
                    // inserted by a parallel request
                }
            }
        }
    }
}
