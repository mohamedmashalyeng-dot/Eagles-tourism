<?php
/**
 * Eagles Tourism - core bootstrap
 * Loads config, opens the database, starts the session and defines helpers.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP_VERSION', '1.1.0');
/** Bumped when tables are added; ensure_schema() upgrades older installs on the next request. */
const SCHEMA_VERSION = 9;
/** Private folder next to (outside) the web root: config, install key and logs live here when the host allows it. */
define('PRIVATE_DIR', dirname(ROOT) . '/eagles-private');

mb_internal_encoding('UTF-8');
date_default_timezone_set('Africa/Cairo');

require __DIR__ . '/i18n.php';
require __DIR__ . '/services.php';

const TRIP_CATEGORIES = [
    'sea'    => 'رحلات بحرية',
    'safari' => 'سفاري الصحراء',
    'diving' => 'غوص وسنوركل',
    'day'    => 'رحلات اليوم الواحد',
    'city'   => 'جولات المدينة',
    'family' => 'عائلية ومغامرات',
    'massage' => 'مساج',
    'hammam' => 'حمام تركي',
    'beauty' => 'بيوتي',
];

const BOOKING_STATUSES = [
    'new'       => 'جديد',
    'contacted' => 'تم التواصل',
    'confirmed' => 'مؤكد',
    'cancelled' => 'ملغي',
];

/* ---------------------------------------------------------------- URLs */

function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $cfg = config('site_url');
        if (is_string($cfg) && $cfg !== '') {
            $base = rtrim($cfg, '/');
        } else {
            $dir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
            $dir  = preg_replace('#/admin$#', '', $dir);
            $base = rtrim((string)$dir, '/');
        }
    }
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT . '/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : APP_VERSION;
    return base_url('assets/' . $path) . '?v=' . $v;
}

/** Returns a usable src for a stored image (uploaded path or external URL). */
function img_src(?string $path): string
{
    $path = trim((string)$path);
    if ($path === '') {
        return base_url('assets/img/placeholder.svg');
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return base_url($path);
}

function redirect(string $to): never
{
    if (!preg_match('#^(https?:)?//#', $to) && !str_starts_with($to, '/')) {
        $to = base_url($to);
    }
    header('Location: ' . $to);
    exit;
}

/* -------------------------------------------------------------- config */

/**
 * Location of the config file: outside the web root (PRIVATE_DIR) first,
 * then the legacy location inside the site folder.
 */
function config_path(): ?string
{
    foreach ([PRIVATE_DIR . '/config.php', ROOT . '/config.php'] as $file) {
        if (@is_file($file)) {
            return $file;
        }
    }
    return null;
}

function config(?string $key = null, mixed $default = null): mixed
{
    static $cfg = null;
    if ($cfg === null) {
        $file = config_path();
        $cfg = $file !== null ? (array)require $file : [];
    }
    if ($key === null) {
        return $cfg;
    }
    return $cfg[$key] ?? $default;
}

function is_installed(): bool
{
    return config_path() !== null && is_file(ROOT . '/data/installed.lock');
}

/** Folder for private runtime files (logs): PRIVATE_DIR when the config lives there, otherwise data/ (web access denied). */
function private_storage_dir(): string
{
    $cfg = config_path();
    return ($cfg !== null && str_starts_with($cfg, PRIVATE_DIR)) ? PRIVATE_DIR : ROOT . '/data';
}

/* ------------------------------------------------------------ database */

function make_pdo(#[\SensitiveParameter] array $c): PDO
{
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if (($c['driver'] ?? 'mysql') === 'sqlite') {
        $path = $c['path'] ?? (ROOT . '/data/eagles.sqlite');
        if (!preg_match('#^([A-Za-z]:)?[\\\\/]#', $path)) {
            $path = ROOT . '/' . $path; // relative paths are relative to the site folder
        }
        $pdo = new PDO('sqlite:' . $path, null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = ON');
        return $pdo;
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $c['host'] ?? 'localhost',
        (int)($c['port'] ?? 3306),
        $c['name'] ?? ''
    );
    return new PDO($dsn, $c['user'] ?? '', $c['pass'] ?? '', $opts);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = make_pdo((array)config('db', []));
    }
    return $pdo;
}

function db_driver(): string
{
    return (string)(config('db', [])['driver'] ?? 'mysql');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/* ------------------------------------------------------------ settings */

const DEFAULT_SETTINGS = [
    'site_name'      => 'Eagles Tourism',
    'site_tagline'   => 'رحلات وسياحة الغردقة',
    'phone'          => '+20 10 99018664',
    'whatsapp'       => '201099018664',
    'email'          => '',
    'address'        => 'سنتر إيجلز — الأهرامات الثلاثة، الأحياء، الغردقة',
    'facebook'       => '',
    'instagram'      => '',
    'currency'       => 'ج.م',
    'hero_title'     => 'اكتشف سحر الغردقة مع إيجلز',
    'hero_subtitle'  => 'رحلات بحرية، سفاري، غوص، وجولات لا تُنسى على ساحل البحر الأحمر — بتنظيم احترافي وأسعار واضحة.',
    'hero_image'     => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?auto=format&fit=crop&w=1920&q=80',
    'about_text'     => 'إيجلز في الغردقة: رحلات ومساج وبيوتي. تواصل معنا لمعرفة الخدمات المتاحة والأسعار وتأكيد تفاصيل حجزك.',
    'working_hours'  => '',
    'map_query'      => 'Hurghada, Red Sea, Egypt',
    'booking_policy' => '',
    'stat_clients'   => '',
    'stat_rating'    => '',
    'stat_years'     => '',
    'testimonials'   => '',
    'meta_description' => 'إيجلز للسياحة - أفضل الرحلات البحرية والسفاري والغوص والمساج والحمام التركي في الغردقة بأسعار مميزة وخدمة احترافية.',
];

function settings(bool $reload = false): array
{
    static $s = null;
    if ($s === null || $reload) {
        $s = DEFAULT_SETTINGS;
        try {
            foreach (db()->query('SELECT skey, svalue FROM settings') as $row) {
                $s[$row['skey']] = (string)$row['svalue'];
            }
        } catch (Throwable) {
            // table might not exist yet (during install)
        }
    }
    return $s;
}

/**
 * A setting value. Visitor-facing texts are returned in the current language:
 * the admin's translation → the built-in translation (while the Arabic text is still the default)
 * → the admin's English translation → the Arabic text.
 */
function setting(string $key, string $default = ''): string
{
    $s = settings();
    if (array_key_exists($key, $s) && trim((string)$s[$key]) === '') {
        return $default;
    }
    $l = lang();
    if ($l !== DEFAULT_LANG && in_array($key, TRANSLATABLE_SETTINGS, true)) {
        $isDefault = ($s[$key] ?? '') === (DEFAULT_SETTINGS[$key] ?? null);
        $candidates = [
            $s[$key . '__' . $l] ?? '',
            $isDefault ? (default_setting_translation($key, $l) ?? '') : '',
            $s[$key . '__en'] ?? '',
        ];
        foreach ($candidates as $v) {
            if (trim($v) !== '') {
                return $v;
            }
        }
    }
    return isset($s[$key]) && $s[$key] !== '' ? $s[$key] : $default;
}

function save_setting(string $key, string $value): void
{
    $pdo = db();
    $st = $pdo->prepare('UPDATE settings SET svalue = ? WHERE skey = ?');
    $st->execute([$value, $key]);
    if ($st->rowCount() === 0) {
        $exists = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE skey = ?');
        $exists->execute([$key]);
        if ((int)$exists->fetchColumn() === 0) {
            $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?)')->execute([$key, $value]);
        }
    }
}

/* ------------------------------------------------------------- output */

function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function price(float|int|string|null $amount, ?string $currency = null): string
{
    $amount = (float)$amount;
    $formatted = number_format($amount, fmod($amount, 1.0) == 0.0 ? 0 : 2);
    $currency = $currency ?: setting('currency', 'ج.م');
    return $formatted . ' ' . ($currency === 'EUR' ? '€' : $currency);
}

function lines(?string $text): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)$text) as $l) {
        $l = trim($l);
        if ($l !== '') {
            $out[] = $l;
        }
    }
    return $out;
}

function excerpt(?string $text, int $len = 120): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$text)));
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '…' : $text;
}

function whatsapp_link(string $message = ''): string
{
    $num = preg_replace('/\D+/', '', setting('whatsapp'));
    return 'https://wa.me/' . $num . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

/** Spa services are counted as sessions, not trips. */
function is_spa_category(?string $key): bool
{
    return in_array($key, ['massage', 'hammam', 'beauty'], true);
}

/** "8 trips" / "3 sessions" in the current language. */
function category_count(int $n, ?string $key): string
{
    return count_label($n, is_spa_category($key) ? 'session' : 'trip');
}

function category_label(?string $key): string
{
    return t(TRIP_CATEGORIES[$key] ?? 'رحلات متنوعة');
}

/* -------------------------------------------------------------- session */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = is_https();
    session_name('eagles_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = (string)($_POST['_token'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit(e(t('انتهت صلاحية الجلسة، برجاء الرجوع وإعادة المحاولة.')));
    }
}

function flash(string $type, string $message): void
{
    start_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function render_flashes(): string
{
    start_session();
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . '" role="status">' . e($f['message']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/** Remember submitted form values across a redirect. */
function old(string $key, string $default = ''): string
{
    start_session();
    return (string)($_SESSION['old'][$key] ?? $default);
}

/* --------------------------------------------------------------- auth */

function current_admin(): ?array
{
    start_session();
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    static $user = false;
    if ($user === false) {
        $st = db()->prepare('SELECT id, username, full_name FROM users WHERE id = ?');
        $st->execute([$_SESSION['admin_id']]);
        $user = $st->fetch() ?: null;
    }
    return $user;
}

function require_admin(): array
{
    $u = current_admin();
    if (!$u) {
        redirect('admin/login.php');
    }
    return $u;
}

/* ------------------------------------------------- login rate limiting */

const LOGIN_WINDOW_SECONDS = 900; // failures older than 15 minutes no longer count
const LOGIN_MAX_PER_IP     = 5;   // failed attempts from one IP inside the window
const LOGIN_MAX_PER_USER   = 10;  // failed attempts on one username (from any IP) inside the window

/** Only REMOTE_ADDR is trusted; forwarded headers can be forged by the client. */
function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

function normalize_login_name(string $username): string
{
    return mb_strtolower(mb_substr(trim($username), 0, 60));
}

/** Creates the login_attempts table on installs made before it existed. */
function login_attempts_ready(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    try {
        db()->query('SELECT 1 FROM login_attempts LIMIT 1');
    } catch (PDOException) {
        require_once __DIR__ . '/schema.php';
        install_schema(db(), db_driver());
    }
    $ready = true;
}

function login_is_throttled(string $username): bool
{
    login_attempts_ready();
    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_SECONDS);
    $byIp = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at >= ?');
    $byIp->execute([client_ip(), $since]);
    if ((int)$byIp->fetchColumn() >= LOGIN_MAX_PER_IP) {
        return true;
    }
    $byUser = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND attempted_at >= ?');
    $byUser->execute([normalize_login_name($username), $since]);
    return (int)$byUser->fetchColumn() >= LOGIN_MAX_PER_USER;
}

function record_failed_login(string $username): void
{
    login_attempts_ready();
    db()->prepare('INSERT INTO login_attempts (ip, username, attempted_at) VALUES (?, ?, ?)')
        ->execute([client_ip(), normalize_login_name($username), now()]);
    // housekeeping: keep the table small
    db()->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')
        ->execute([date('Y-m-d H:i:s', time() - 86400)]);
}

function clear_login_attempts(string $username): void
{
    login_attempts_ready();
    db()->prepare('DELETE FROM login_attempts WHERE ip = ? OR username = ?')
        ->execute([client_ip(), normalize_login_name($username)]);
}

/* ------------------------------------------------------------ uploads */

/** Normalises a multi-file $_FILES entry into a list of single-file arrays. */
function normalize_files(?array $f): array
{
    if (!$f || !isset($f['name'])) {
        return [];
    }
    if (!is_array($f['name'])) {
        return [$f];
    }
    $out = [];
    foreach ($f['name'] as $i => $name) {
        $out[] = [
            'name'     => $name,
            'type'     => $f['type'][$i] ?? '',
            'tmp_name' => $f['tmp_name'][$i] ?? '',
            'error'    => $f['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $f['size'][$i] ?? 0,
        ];
    }
    return $out;
}

/**
 * Validates and stores an uploaded image. Returns the relative path
 * (e.g. "uploads/trips/2026...jpg") or null when no file was sent.
 */
function upload_image(?array $file, string $subdir): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('تعذر رفع الصورة "' . ($file['name'] ?? '') . '" (قد يكون حجمها أكبر من المسموح على الاستضافة).');
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        throw new RuntimeException('حجم الصورة يجب ألا يزيد عن 10 ميجابايت.');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('ملف غير صالح.');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('الملف "' . ($file['name'] ?? '') . '" ليس صورة مدعومة (JPG, PNG, WEBP, GIF).');
    }
    $subdir = preg_replace('/[^a-z0-9_-]/i', '', $subdir);
    $dir = ROOT . '/uploads/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('تعذر إنشاء مجلد الرفع، تأكد من صلاحيات مجلد uploads.');
    }
    $ext = $types[$info[2]];
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = $dir . '/' . $name;

    if (!resize_image($file['tmp_name'], $dest, $info, 1920)) {
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new RuntimeException('تعذر حفظ الصورة على الخادم.');
        }
    }
    @chmod($dest, 0644);
    return 'uploads/' . $subdir . '/' . $name;
}

/** Downscales large JPG/PNG/WEBP images with GD. Returns false if not handled. */
function resize_image(string $src, string $dest, array $info, int $max): bool
{
    [$w, $h, $type] = $info;
    if (!function_exists('imagecreatetruecolor') || max($w, $h) <= $max) {
        return false;
    }
    $loaders = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!isset($loaders[$type]) || !function_exists($loaders[$type])) {
        return false;
    }
    $img = @$loaders[$type]($src);
    if (!$img) {
        return false;
    }
    $ratio = $max / max($w, $h);
    $nw = (int)round($w * $ratio);
    $nh = (int)round($h * $ratio);
    $out = imagecreatetruecolor($nw, $nh);
    if ($type !== IMAGETYPE_JPEG) {
        imagealphablending($out, false);
        imagesavealpha($out, true);
    }
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $ok = match ($type) {
        IMAGETYPE_JPEG => imagejpeg($out, $dest, 85),
        IMAGETYPE_PNG  => imagepng($out, $dest, 6),
        IMAGETYPE_WEBP => imagewebp($out, $dest, 85),
    };
    imagedestroy($img);
    imagedestroy($out);
    return $ok;
}

/** Removes a previously uploaded file (only inside /uploads). */
function delete_upload(?string $path): void
{
    $path = (string)$path;
    if (!str_starts_with($path, 'uploads/')) {
        return;
    }
    $full = realpath(ROOT . '/' . $path);
    $base = realpath(ROOT . '/uploads');
    if ($full && $base && str_starts_with($full, $base . DIRECTORY_SEPARATOR) && is_file($full)) {
        @unlink($full);
    }
}

/* ------------------------------------------------------ error handling */

// Errors are always logged, never shown to visitors (unless 'debug' => true on a dev machine).
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1'); // stack traces in the log never contain argument values (passwords, tokens)
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('display_startup_errors', config('debug') ? '1' : '0');
(function (): void {
    $dir = private_storage_dir() . '/logs';
    if ((@is_dir($dir) || @mkdir($dir, 0700, true)) && @is_writable($dir)) {
        ini_set('error_log', $dir . '/php-error.log');
    } // otherwise the host's default PHP error log is used
})();

/* ------------------------------------------------------------- guards */

if (PHP_SAPI !== 'cli' && !defined('INSTALLER') && !is_installed()) {
    redirect('install.php');
}

/**
 * One-time upgrades of existing installs, run on the first request after a deploy:
 *  v2 - translation tables + translations of the demo content
 *  v3 - spa services (massages, Turkish bath) and the WhatsApp / phone number 010 990 18664
 *  v4 - German translations of the demo content and the spa services
 *  v5 - confirmed prices, owner-supplied massage / beauty, and hidden demo content
 *  v6 - owner's trips: Pharaonic massage, Giftun, Dolphin House, Camp Rocky, Sea Scope, Hurghada Museum
 *  v7 - photos for the owner's trips and services (only where none were uploaded)
 *  v8 - the owner's Orange Bay photos: an Orange Bay trip and gallery places
 *  v9 - the owner's safari photos: a safari trip and gallery places
 */
function ensure_schema(): void
{
    if ((int)(settings()['schema_version'] ?? 0) >= SCHEMA_VERSION) {
        return;
    }
    $pdo = db();
    $mysql = db_driver() !== 'sqlite';
    try {
        // only one request runs the upgrade; the others wait and then see the new version
        if ($mysql && !(int)$pdo->query("SELECT GET_LOCK('eagles_schema', 15)")->fetchColumn()) {
            return;
        }
        $st = $pdo->prepare('SELECT svalue FROM settings WHERE skey = ?');
        $st->execute(['schema_version']);
        $v = (int)($st->fetchColumn() ?: 0);
        if ($v < SCHEMA_VERSION) {
            require_once __DIR__ . '/schema.php';
            if ($v < 2) {
                install_schema($pdo, db_driver());
                seed_content_translations($pdo);
            }
            if ($v < 3) {
                seed_spa_services($pdo);
                save_setting('whatsapp', '201099018664');
                save_setting('phone', '+20 10 99018664');
            }
            if ($v < 4) {
                seed_content_translations($pdo); // adds every missing language (German) and the spa translations
            }
            if ($v < 5) {
                upgrade_owner_content($pdo, db_driver());
            }
            if ($v < 6) {
                add_owner_trips($pdo);
            }
            if ($v < 7) {
                add_trip_photos($pdo);
            }
            if ($v < 8) {
                seed_orange_bay_photos($pdo);
            }
            if ($v < 9) {
                seed_safari_photos($pdo);
            }
            save_setting('schema_version', (string)SCHEMA_VERSION);
            settings(true);
        }
    } catch (Throwable $ex) {
        error_log('Schema upgrade failed: ' . $ex->getMessage());
    } finally {
        if ($mysql) {
            try { $pdo->query("SELECT RELEASE_LOCK('eagles_schema')"); } catch (Throwable) {}
        }
    }
}
if (!defined('INSTALLER') && is_installed()) {
    ensure_schema();
}

require __DIR__ . '/icons.php';
require __DIR__ . '/partials.php';
