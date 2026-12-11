<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function bloge_env(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? $default : trim((string) $value);
}

function bloge_normalize_base_url(?string $baseUrl): string
{
    $normalized = trim(str_replace('\\', '/', (string) $baseUrl));
    if ($normalized === '' || $normalized === '/') {
        return '';
    }

    return '/' . trim($normalized, '/');
}

function bloge_time_elapsed_string(?string $datetime, $full = false) {
    if (!$datetime) return 'Never connected';
    try {
        $now = new DateTime;
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);

        $diff->w = floor($diff->d / 7);
        $diff->d -= $diff->w * 7;

        $string = array(
            'y' => 'year',
            'm' => 'month',
            'w' => 'week',
            'd' => 'day',
            'h' => 'hour',
            'i' => 'minute',
            's' => 'second',
        );
        foreach ($string as $k => &$v) {
            if ($diff->$k) {
                $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
            } else {
                unset($string[$k]);
            }
        }

        if (!$full) $string = array_slice($string, 0, 1);
        return $string ? implode(', ', $string) . ' ago' : 'just now';
    } catch (Exception $e) {
        return 'Never connected';
    }
}

function bloge_detect_base_url(): string
{
    $configured = bloge_env('BLOGE_BASE_URL', '');
    if ($configured !== '') {
        return bloge_normalize_base_url($configured);
    }

    $projectRoot = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
    $documentRoot = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
    $resolvedDocumentRoot = $documentRoot !== '' ? (realpath($documentRoot) ?: $documentRoot) : '';
    $projectRoot = str_replace('\\', '/', $projectRoot);
    $resolvedDocumentRoot = str_replace('\\', '/', $resolvedDocumentRoot);

    if ($resolvedDocumentRoot !== '' && str_starts_with($projectRoot, rtrim($resolvedDocumentRoot, '/'))) {
        $relative = trim(substr($projectRoot, strlen(rtrim($resolvedDocumentRoot, '/'))), '/');
        return $relative === '' ? '' : '/' . $relative;
    }

    return PHP_OS_FAMILY === 'Windows' ? '/bloge' : '';
}

/**
 * Send security HTTP headers to prevent common web attacks.
 */
function bloge_send_security_headers(): void
{
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
bloge_send_security_headers();

function bloge_send_auth_cache_reset_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Clear-Site-Data: "cache"');
}

require_once __DIR__ . '/mailer.php';

date_default_timezone_set('Africa/Casablanca');

define('SITE_NAME', 'CRAFTER PLAY');
define('BASE_URL', bloge_detect_base_url());
define('DATA_DIR', dirname(__DIR__) . '/data');
define('DB_HOST', bloge_env('DB_HOST', '127.0.0.1'));
define('DB_PORT', bloge_env('DB_PORT', '3306'));
define('DB_NAME', bloge_env('DB_NAME', 'bloge'));
define('DB_USER', bloge_env('DB_USER', 'root'));
define('DB_PASS', bloge_env('DB_PASS', ''));
function bloge_default_sport_internal_api_url(): string
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $isLocalHost = $host === '' || preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host) === 1;
    $localSportPath = 'C:\\xampp\\htdocs\\sport\\internal_api.php';

    if ($isLocalHost && is_file($localSportPath)) {
        return 'http://127.0.0.1/sport/internal_api.php';
    }

    return 'https://dashboard.hayachoout.space/internal_api.php';
}

define('SPORT_INTERNAL_API_URL', getenv('SPORT_INTERNAL_API_URL') ?: bloge_default_sport_internal_api_url());
define('SPORT_INTERNAL_API_TOKEN', getenv('SPORT_INTERNAL_API_TOKEN') ?: 'sport-bloge-link-7f91d6f9e3b84fb8b5d5c8e9a1f2c447');
define('INITIAL_ADMIN_NAME', 'Admin');
define('INITIAL_ADMIN_EMAIL', 'opsirmiz@gmail.com');
define('INITIAL_ADMIN_PASSWORD', 'Anatajin2007#');
define('WHATSAPP_NUMBER', '0643641248');
define('WHATSAPP_LABEL', '0643641248');
define('SESSION_USER_KEY', 'bloge_user_id');
define('SESSION_FLASH_KEY', 'bloge_flash');
define('SESSION_CSRF_KEY', 'bloge_csrf_token');
define('BLOGE_HERO_VIDEO_MAX_BYTES', 64 * 1024 * 1024);
define('BLOGE_HERO_IMAGE_MAX_BYTES', 8 * 1024 * 1024);

require_once __DIR__ . '/i18n.php';
bloge_i18n_bootstrap();

// PayPal Configuration — default fallbacks (can be overridden from admin settings)
define('PAYPAL_CLIENT_ID_DEFAULT', 'AafB_4fwCDXbMN99L54zpoDFfJB8uJHF4DxYJYm0G1xjDuNks9yzbY-dnwsMKfYTTYby7ruBm98pnkx_');
define('PAYPAL_SECRET_DEFAULT', 'EOmLdpBTAJ4YKRZY1b2Rav1dC2Cd0axRyofqhe0TZMilvtBAiwKDOIOc7T1Hy99foJ2HomKCvZGWwBsa');
define('PAYPAL_MODE_DEFAULT', 'sandbox');

/**
 * Resolve a PayPal config value from the database, falling back to the compile-time default.
 */
function bloge_paypal_setting(string $key): string
{
    static $cache = null;
    if ($cache === null) {
        try {
            $cache = bloge_get_contact_settings();
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return match ($key) {
        'client_id' => trim((string) ($cache['paypal_client_id'] ?? '')) !== '' ? trim((string) $cache['paypal_client_id']) : PAYPAL_CLIENT_ID_DEFAULT,
        'secret'    => trim((string) ($cache['paypal_secret'] ?? '')) !== '' ? trim((string) $cache['paypal_secret']) : PAYPAL_SECRET_DEFAULT,
        'mode'      => trim((string) ($cache['paypal_mode'] ?? '')) !== '' ? trim((string) $cache['paypal_mode']) : PAYPAL_MODE_DEFAULT,
        default     => '',
    };
}

// Lazy-define constants so existing code keeps working
if (!defined('PAYPAL_CLIENT_ID')) define('PAYPAL_CLIENT_ID', PAYPAL_CLIENT_ID_DEFAULT);
if (!defined('PAYPAL_SECRET'))    define('PAYPAL_SECRET', PAYPAL_SECRET_DEFAULT);
if (!defined('PAYPAL_MODE'))      define('PAYPAL_MODE', PAYPAL_MODE_DEFAULT);

function bloge_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function bloge_icon(string $name, string $class = '', bool $keep_colors = false): string
{
    $path = dirname(__DIR__) . '/assets/svg/' . $name . '.svg';
    if (!file_exists($path)) {
        return '<!-- icon ' . $name . ' not found -->';
    }
    $svg = file_get_contents($path);
    
    // Remove XML declaration and comments
    $svg = preg_replace('/<\?xml[^>]*\?>/i', '', $svg);
    $svg = preg_replace('/<!--.*?-->/s', '', $svg);
    
    // Replace hardcoded hex colors with currentColor for CSS control
    if (!$keep_colors) {
        // Match HTML attributes like fill="#000"
        $svg = preg_replace('/(stroke|fill)="#[0-9a-fA-F]{3,6}"/i', '$1="currentColor"', $svg);
        // Match CSS properties like stroke: #000
        $svg = preg_replace('/(stroke|fill):\s*#[0-9a-fA-F]{3,6}/i', '$1: currentColor', $svg);
    }
    
    // Remove hardcoded width/height to let classes control size
    $svg = preg_replace('/\s+(width|height)="[^"]*"/i', '', $svg);

    if ($class !== '') {
        $svg = preg_replace('/<svg\s+/', '<svg class="' . bloge_escape($class) . '" ', $svg, 1);
    }
    return $svg;
}

$BLOGE_PACKAGE_SEED = [];
$PACKAGES = [];
$BLOGE_CONTACT_SETTINGS_CACHE = null;


function bloge_read_json(string $path, array $fallback = []): array
{
    if (!file_exists($path)) {
        return $fallback;
    }

    $contents = file_get_contents($path);
    if ($contents === false || trim($contents) === '') {
        return $fallback;
    }

    $decoded = json_decode($contents, true);

    return is_array($decoded) ? $decoded : $fallback;
}

function bloge_write_json(string $path, array $data): void
{
    file_put_contents(
        $path,
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );
}

function bloge_ini_size_to_bytes($value): int
{
    $normalized = trim((string) $value);
    if ($normalized === '') {
        return 0;
    }

    $unit = strtolower(substr($normalized, -1));
    $number = (float) $normalized;

    return match ($unit) {
        'g' => (int) round($number * 1024 * 1024 * 1024),
        'm' => (int) round($number * 1024 * 1024),
        'k' => (int) round($number * 1024),
        default => (int) round($number),
    };
}

function bloge_format_upload_limit(int $bytes): string
{
    if ($bytes >= 1024 * 1024 * 1024) {
        return rtrim(rtrim(number_format($bytes / (1024 * 1024 * 1024), 1, '.', ''), '0'), '.') . ' GB';
    }

    if ($bytes >= 1024 * 1024) {
        return rtrim(rtrim(number_format($bytes / (1024 * 1024), 1, '.', ''), '0'), '.') . ' MB';
    }

    if ($bytes >= 1024) {
        return rtrim(rtrim(number_format($bytes / 1024, 1, '.', ''), '0'), '.') . ' KB';
    }

    return $bytes . ' bytes';
}

function bloge_request_exceeds_post_max_size(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return false;
    }

    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $postMaxSize = bloge_ini_size_to_bytes(ini_get('post_max_size'));

    return $contentLength > 0
        && $postMaxSize > 0
        && $contentLength > $postMaxSize
        && empty($_POST)
        && empty($_FILES);
}

function bloge_upload_error_message(int $errorCode, string $label, int $maxBytes = 0): string
{
    $label = trim($label) !== '' ? trim($label) : 'file';
    $maxLabel = $maxBytes > 0 ? bloge_format_upload_limit($maxBytes) : null;

    return match ($errorCode) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => $maxLabel !== null
            ? "The {$label} is too large. Maximum allowed size is {$maxLabel}."
            : "The {$label} is too large.",
        UPLOAD_ERR_PARTIAL => "The {$label} upload was interrupted. Please try again.",
        UPLOAD_ERR_NO_FILE => "Please choose a {$label} first.",
        default => "Unable to upload the {$label}. Please try again.",
    };
}

function bloge_uploaded_file_size_bytes(array $file): int
{
    $declaredSize = (int) ($file['size'] ?? 0);
    if ($declaredSize > 0) {
        return $declaredSize;
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath !== '' && is_uploaded_file($tmpPath)) {
        $actualSize = @filesize($tmpPath);
        if (is_int($actualSize) && $actualSize >= 0) {
            return $actualSize;
        }
    }

    return max(0, $declaredSize);
}

function bloge_open_database_connection(?string $databaseName = null): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
    if ($databaseName !== null) {
        $dsn .= ';dbname=' . $databaseName;
    }

    return new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function bloge_ensure_table_column(PDO $pdo, string $tableName, string $columnName, string $definition): void
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = :schema_name
           AND TABLE_NAME = :table_name
           AND COLUMN_NAME = :column_name'
    );
    $statement->execute([
        'schema_name' => DB_NAME,
        'table_name' => $tableName,
        'column_name' => $columnName,
    ]);

    if ((int) $statement->fetchColumn() > 0) {
        return;
    }

    $pdo->exec(
        'ALTER TABLE `' . $tableName . '` ADD COLUMN `' . $columnName . '` ' . $definition
    );
}

function bloge_table_index_exists(PDO $pdo, string $tableName, string $indexName): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = :schema_name
           AND TABLE_NAME = :table_name
           AND INDEX_NAME = :index_name'
    );
    $statement->execute([
        'schema_name' => DB_NAME,
        'table_name' => $tableName,
        'index_name' => $indexName,
    ]);

    return (int) $statement->fetchColumn() > 0;
}

function bloge_drop_table_index(PDO $pdo, string $tableName, string $indexName): void
{
    if (!bloge_table_index_exists($pdo, $tableName, $indexName)) {
        return;
    }

    $pdo->exec('ALTER TABLE `' . $tableName . '` DROP INDEX `' . $indexName . '`');
}

function bloge_enforce_monthly_api_package_billing_notes(PDO $pdo): void
{
    try {
        $monthlyBilling = bloge_force_monthly_billing_note('');
        $statement = $pdo->prepare(
            'UPDATE api_packages
             SET billing_note = :billing_note
             WHERE COALESCE(TRIM(billing_note), \'\') <> :expected_billing_note'
        );
        $statement->execute([
            'billing_note' => $monthlyBilling,
            'expected_billing_note' => $monthlyBilling,
        ]);
    } catch (Throwable $exception) {
        error_log('Unable to normalize API package billing notes: ' . $exception->getMessage());
    }
}

function bloge_bootstrap_database(): void
{
    static $bootstrapped = false;

    if ($bootstrapped) {
        return;
    }

    $serverPdo = bloge_open_database_connection();
    $serverPdo->exec(
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );

    $pdo = bloge_open_database_connection(DB_NAME);
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
            package_slugs LONGTEXT NOT NULL,
            api_package_slugs LONGTEXT NOT NULL,
            bonus_api_package_slug VARCHAR(170) NULL DEFAULT NULL,
            bonus_api_expires_at DATETIME NULL DEFAULT NULL,
            api_plan_origins LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS packages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(170) NOT NULL,
            name VARCHAR(190) NOT NULL,
            category VARCHAR(120) NOT NULL,
            price VARCHAR(60) NOT NULL,
            rating VARCHAR(30) NOT NULL,
            downloads VARCHAR(30) NOT NULL,
            updated_label VARCHAR(80) NOT NULL,
            summary TEXT NOT NULL,
            image_path VARCHAR(255) NOT NULL,
            template_type VARCHAR(20) NOT NULL DEFAULT 'blogger',
            xml_path VARCHAR(255) NOT NULL DEFAULT '',
            project_path VARCHAR(255) NOT NULL DEFAULT '',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_package_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS app_settings (
            setting_key VARCHAR(120) NOT NULL PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS api_packages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(170) NOT NULL,
            name VARCHAR(120) NOT NULL,
            badge_text VARCHAR(120) NOT NULL DEFAULT '',
            theme VARCHAR(20) NOT NULL DEFAULT 'pro',
            price VARCHAR(30) NOT NULL,
            currency VARCHAR(20) NOT NULL DEFAULT 'USD',
            billing_note VARCHAR(120) NOT NULL DEFAULT '',
            description TEXT NOT NULL,
            included_features LONGTEXT NOT NULL,
            excluded_features LONGTEXT NOT NULL,
            cta_text VARCHAR(120) NOT NULL DEFAULT 'Get Started',
            cta_url VARCHAR(255) NOT NULL DEFAULT '',
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            display_order INT UNSIGNED NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_api_package_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS api_access_links (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            api_package_slug VARCHAR(170) NOT NULL,
            resource_ref VARCHAR(80) NOT NULL DEFAULT '',
            api_label VARCHAR(190) NOT NULL DEFAULT '',
            origin_url VARCHAR(255) NOT NULL,
            sport_api_key_id INT UNSIGNED NULL,
            sport_api_key VARCHAR(128) NOT NULL DEFAULT '',
            sport_allowed_origin_id INT UNSIGNED NULL,
            sport_plan_type VARCHAR(50) NOT NULL DEFAULT 'free',
            sport_key_name VARCHAR(190) NOT NULL DEFAULT '',
            allowed_country_names LONGTEXT NULL,
            allowed_league_ids LONGTEXT NULL,
            restrict_country_scope TINYINT(1) NOT NULL DEFAULT 0,
            restrict_league_scope TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(40) NOT NULL DEFAULT 'active',
            last_synced_at DATETIME NULL,
            deleted_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_api_access_user (user_id),
            KEY idx_api_access_user_plan (user_id, api_package_slug),
            KEY idx_api_access_resource_ref (resource_ref)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS support_messages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            topic VARCHAR(120) NOT NULL,
            message TEXT NOT NULL,
            reply_content TEXT NULL,
            status ENUM('pending', 'read', 'archived') NOT NULL DEFAULT 'pending',
            replied_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS package_ratings (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            package_slug VARCHAR(170) NOT NULL,
            rating TINYINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_package_rating (user_id, package_slug),
            KEY idx_rating_package (package_slug),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    bloge_ensure_table_column($pdo, 'users', 'api_package_slugs', "LONGTEXT NOT NULL AFTER package_slugs");
    bloge_ensure_table_column($pdo, 'users', 'bonus_api_package_slug', "VARCHAR(170) NULL DEFAULT NULL AFTER api_package_slugs");
    bloge_ensure_table_column($pdo, 'users', 'bonus_api_expires_at', "DATETIME NULL DEFAULT NULL AFTER bonus_api_package_slug");
    bloge_ensure_table_column($pdo, 'users', 'api_plan_origins', "LONGTEXT NOT NULL AFTER api_package_slugs");
    bloge_ensure_table_column($pdo, 'users', 'last_activity', "DATETIME NULL DEFAULT NULL AFTER api_plan_origins");
    bloge_ensure_table_column($pdo, 'packages', 'template_type', "VARCHAR(20) NOT NULL DEFAULT 'blogger' AFTER image_path");
    bloge_ensure_table_column($pdo, 'packages', 'project_path', "VARCHAR(255) NOT NULL DEFAULT '' AFTER xml_path");
    bloge_ensure_table_column($pdo, 'packages', 'gallery_images', "LONGTEXT NULL AFTER project_path");
    bloge_ensure_table_column($pdo, 'api_access_links', 'resource_ref', "VARCHAR(80) NOT NULL DEFAULT '' AFTER api_package_slug");
    bloge_ensure_table_column($pdo, 'api_access_links', 'api_label', "VARCHAR(190) NOT NULL DEFAULT '' AFTER resource_ref");
    bloge_ensure_table_column($pdo, 'api_access_links', 'allowed_country_names', "LONGTEXT NULL AFTER sport_key_name");
    bloge_ensure_table_column($pdo, 'api_access_links', 'allowed_league_ids', "LONGTEXT NULL AFTER allowed_country_names");
    bloge_ensure_table_column($pdo, 'api_access_links', 'restrict_country_scope', "TINYINT(1) NOT NULL DEFAULT 0 AFTER allowed_league_ids");
    bloge_ensure_table_column($pdo, 'api_access_links', 'restrict_league_scope', "TINYINT(1) NOT NULL DEFAULT 0 AFTER restrict_country_scope");
    bloge_ensure_table_column($pdo, 'api_access_links', 'deleted_at', "DATETIME NULL DEFAULT NULL AFTER last_synced_at");
    bloge_ensure_table_column($pdo, 'support_messages', 'reply_content', "TEXT NULL AFTER message");
    bloge_ensure_table_column($pdo, 'support_messages', 'replied_at', "DATETIME NULL AFTER status");
    bloge_drop_table_index($pdo, 'api_access_links', 'unique_api_access_link');

    $seedStatement = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, package_slugs, api_package_slugs, api_plan_origins)
         VALUES (:name, :email, :password_hash, :role, :package_slugs, :api_package_slugs, :api_plan_origins)
         ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            password_hash = VALUES(password_hash),
            role = VALUES(role)'
    );
    $seedStatement->execute([
        'name' => INITIAL_ADMIN_NAME,
        'email' => strtolower(INITIAL_ADMIN_EMAIL),
        'password_hash' => password_hash(INITIAL_ADMIN_PASSWORD, PASSWORD_DEFAULT),
        'role' => 'admin',
        'package_slugs' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'api_package_slugs' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'api_plan_origins' => json_encode(new stdClass(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);

    $packagesCount = (int) $pdo->query('SELECT COUNT(*) FROM packages')->fetchColumn();
    if ($packagesCount === 0) {
        global $BLOGE_PACKAGE_SEED;
        $seedPackageStatement = $pdo->prepare(
            'INSERT INTO packages (slug, name, category, price, rating, downloads, updated_label, summary, image_path, template_type, xml_path, project_path, is_active)
             VALUES (:slug, :name, :category, :price, :rating, :downloads, :updated_label, :summary, :image_path, :template_type, :xml_path, :project_path, 1)'
        );

        foreach ($BLOGE_PACKAGE_SEED as $seedPackage) {
            $seedPackageStatement->execute([
                'slug' => (string) ($seedPackage['slug'] ?? ''),
                'name' => (string) ($seedPackage['name'] ?? ''),
                'category' => (string) ($seedPackage['category'] ?? ''),
                'price' => (string) ($seedPackage['price'] ?? ''),
                'rating' => (string) ($seedPackage['rating'] ?? ''),
                'downloads' => (string) ($seedPackage['downloads'] ?? ''),
                'updated_label' => (string) ($seedPackage['updated'] ?? ''),
                'summary' => (string) ($seedPackage['summary'] ?? ''),
                'image_path' => (string) ($seedPackage['image'] ?? ''),
                'template_type' => bloge_normalize_package_type((string) ($seedPackage['template_type'] ?? 'blogger')),
                'xml_path' => (string) ($seedPackage['xml_path'] ?? ''),
                'project_path' => (string) ($seedPackage['project_path'] ?? ''),
            ]);
        }
    }

    $settingSeedStatement = $pdo->prepare(
        'INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)'
    );

    $seedSettings = bloge_contact_default_settings();

    foreach ($seedSettings as $settingKey => $settingValue) {
        $settingSeedStatement->execute([
            'setting_key' => $settingKey,
            'setting_value' => (string) $settingValue,
        ]);
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS payments (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED,
            package_slug VARCHAR(190) NOT NULL,
            package_type VARCHAR(50) NOT NULL DEFAULT 'template',
            paypal_order_id VARCHAR(190) NOT NULL UNIQUE,
            amount DECIMAL(10, 2) NOT NULL,
            currency VARCHAR(10) NOT NULL,
            status VARCHAR(50) NOT NULL,
            expires_at DATETIME NULL DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // Apply migrations to existing table if needed
    try {
        $pdo->exec("ALTER TABLE payments MODIFY user_id INT UNSIGNED NULL");
        // We can't easily change foreign keys without knowing their names in MariaDB usually, 
        // but often 'payments_ibfk_1' or similar. 
        // Let's just focus on making the column nullable first which is required for SET NULL.
    } catch (Throwable $e) {}

    bloge_ensure_table_column($pdo, 'payments', 'package_type', "VARCHAR(50) NOT NULL DEFAULT 'template' AFTER package_slug");
    bloge_ensure_table_column($pdo, 'payments', 'expires_at', "DATETIME NULL DEFAULT NULL AFTER status");
    bloge_enforce_monthly_api_package_billing_notes($pdo);

    // Security: Rate limiting table
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS login_attempts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            attempt_type VARCHAR(30) NOT NULL DEFAULT 'login',
            attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_attempts_ip_type (ip_address, attempt_type),
            KEY idx_attempts_time (attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $bootstrapped = true;
}

function bloge_db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        bloge_bootstrap_database();
        $pdo = bloge_open_database_connection(DB_NAME);
    }

    return $pdo;
}

function bloge_contact_default_settings(): array
{
    return [
        'whatsapp_number' => WHATSAPP_NUMBER,
        'telegram' => '',
        'x' => '',
        'gmail' => INITIAL_ADMIN_EMAIL,
        'site_logo' => '',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_encryption' => 'tls',
        'paypal_client_id' => PAYPAL_CLIENT_ID_DEFAULT,
        'paypal_secret' => PAYPAL_SECRET_DEFAULT,
        'paypal_mode' => PAYPAL_MODE_DEFAULT,
        'hero_video_url' => 'assets/video/kora.mp4',
        'hero_side_image_url' => 'assets/images/hayachout.png',
        'site_favicon' => '',
        'site_title' => '',
        'site_description' => '',
        'site_header_code' => '',
    ];
}


function bloge_get_contact_settings(bool $refresh = false): array
{
    global $BLOGE_CONTACT_SETTINGS_CACHE;

    if (!$refresh && is_array($BLOGE_CONTACT_SETTINGS_CACHE)) {
        return $BLOGE_CONTACT_SETTINGS_CACHE;
    }

    $defaults = bloge_contact_default_settings();
    $keys = array_keys($defaults);
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $statement = bloge_db()->prepare(
        'SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN (' . $placeholders . ')'
    );
    $statement->execute($keys);

    $settings = $defaults;
    foreach ($statement->fetchAll() as $row) {
        $key = (string) ($row['setting_key'] ?? '');
        if (array_key_exists($key, $settings)) {
            $settings[$key] = trim((string) ($row['setting_value'] ?? ''));
        }
    }

    $BLOGE_CONTACT_SETTINGS_CACHE = $settings;

    return $settings;
}

function bloge_load_support_messages(): array
{
    $pdo = bloge_db();
    $stmt = $pdo->query('SELECT * FROM support_messages ORDER BY created_at DESC');
    return $stmt->fetchAll();
}

function bloge_delete_support_message(int $id): void
{
    $pdo = bloge_db();
    $stmt = $pdo->prepare('DELETE FROM support_messages WHERE id = ?');
    $stmt->execute([$id]);
}

function bloge_reply_to_support_message(int $id, string $reply): void
{
    $pdo = bloge_db();
    
    // Fetch original message details
    $stmt = $pdo->prepare('SELECT * FROM support_messages WHERE id = ?');
    $stmt->execute([$id]);
    $msg = $stmt->fetch();
    
    if ($msg) {
        $settings = bloge_get_contact_settings();
        $to = $msg['email'];
        $subject = "Re: " . $msg['topic'] . " - " . SITE_NAME . " Support";
        
        $emailContent = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
            <div style='text-align: center; margin-bottom: 25px;'>
                <img src='" . bloge_get_site_logo() . "' alt='" . SITE_NAME . " Logo' style='max-height: 50px; width: auto;'>
            </div>
            <h2 style='color: #000666;'>Hello " . bloge_escape($msg['name']) . ",</h2>
            <p>Thank you for reaching out to <strong>" . SITE_NAME . "</strong>.</p>
            <hr style='border: 0; border-top: 1px solid #eee;'>
            <p style='color: #666; font-size: 14px; font-style: italic;'>Your original message regarding: <strong>" . bloge_escape($msg['topic']) . "</strong></p>
            <p style='background: #f9f9f9; padding: 15px; border-left: 4px solid #000666; color: #555;'>" . bloge_escape($msg['message']) . "</p>
            
            <p style='margin-top: 25px;'><strong>Our Response:</strong></p>
            <div style='background: #eef2ff; padding: 20px; border-radius: 8px; color: #1e293b; line-height: 1.6;'>
                " . nl2br(bloge_escape($reply)) . "
            </div>
            
            <p style='margin-top: 30px; font-size: 12px; color: #999;'>Best regards,<br>The " . SITE_NAME . " Team</p>
        </div>";
        
        // Use SMTP Mailer
        $mailer = new BlogeMailer($settings);
        if (!$mailer->send($to, $subject, $emailContent, SITE_NAME . ' Support', INITIAL_ADMIN_EMAIL)) {
            // If SMTP fails, try to log it or fallback to mail() or just proceed
            error_log("Failed to send support reply email: " . $mailer->getLastError());
        }
    }
    
    $stmt = $pdo->prepare('UPDATE support_messages SET reply_content = ?, status = "read", replied_at = CURRENT_TIMESTAMP WHERE id = ?');
    $stmt->execute([$reply, $id]);
}

function bloge_save_contact_settings(array $payload, ?array $logoFile = null, ?array $heroVideo = null, ?array $heroSideImage = null, ?array $faviconFile = null): array
{
    $existing = bloge_get_contact_settings();
    $normalized = $existing;

    foreach ($normalized as $key => $currentValue) {
        if (array_key_exists($key, $payload)) {
            $normalized[$key] = trim((string) $payload[$key]);
        } else {
            $normalized[$key] = trim((string) $currentValue);
        }
    }

    if ($normalized['gmail'] !== '' && !filter_var($normalized['gmail'], FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Please enter a valid Gmail/email address.');
    }

    if ($logoFile !== null) {
        $logoPath = bloge_process_site_logo_upload($logoFile);
        if ($logoPath !== null) {
            bloge_delete_local_file_by_url($existing['site_logo'] ?? '');
            $normalized['site_logo'] = bloge_url($logoPath);
        }
    }

    if ($faviconFile !== null) {
        $faviconPath = bloge_process_favicon_upload($faviconFile);
        if ($faviconPath !== null) {
            bloge_delete_local_file_by_url($existing['site_favicon'] ?? '');
            $normalized['site_favicon'] = bloge_url($faviconPath);
        }
    }

    if ($heroVideo !== null) {
        $videoRes = bloge_process_hero_media_upload($heroVideo, 'video');
        if ($videoRes !== null) {
            bloge_delete_local_file_by_url($existing['hero_video_url'] ?? '');
            $normalized['hero_video_url'] = bloge_url($videoRes);
        }
    }

    if ($heroSideImage !== null) {
        $sideImageRes = bloge_process_hero_media_upload($heroSideImage, 'image');
        if ($sideImageRes !== null) {
            bloge_delete_local_file_by_url($existing['hero_side_image_url'] ?? '');
            $normalized['hero_side_image_url'] = bloge_url($sideImageRes);
        }
    }

    $statement = bloge_db()->prepare(
        'INSERT INTO app_settings (setting_key, setting_value)
         VALUES (:setting_key, :setting_value)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    foreach ($normalized as $settingKey => $settingValue) {
        $statement->execute([
            'setting_key' => $settingKey,
            'setting_value' => (string) $settingValue,
        ]);
    }

    return bloge_get_contact_settings(true);
}

function bloge_process_hero_media_upload(?array $file, string $type): ?string
{
    if (!is_array($file)) return null;
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $label = $type === 'video' ? 'hero video' : 'hero image';
    $maxBytes = $type === 'video' ? BLOGE_HERO_VIDEO_MAX_BYTES : BLOGE_HERO_IMAGE_MAX_BYTES;

    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException(bloge_upload_error_message($error, $label, $maxBytes));
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new InvalidArgumentException("The uploaded {$label} is invalid.");
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        throw new InvalidArgumentException("The selected {$label} file is empty.");
    }

    if ($size > $maxBytes) {
        throw new InvalidArgumentException("The {$label} is too large. Maximum allowed size is " . bloge_format_upload_limit($maxBytes) . '.');
    }

    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowed = $type === 'video' ? ['mp4', 'webm', 'ogg'] : ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    
    if (!in_array($extension, $allowed)) {
        throw new InvalidArgumentException("Invalid file type for hero {$type}. Allowed: " . implode(', ', $allowed));
    }

    $dirRelative = 'uploads/hero';
    $dirAbsolute = bloge_workspace_root() . '/' . $dirRelative;

    if (!is_dir($dirAbsolute) && !mkdir($dirAbsolute, 0775, true) && !is_dir($dirAbsolute)) {
        throw new RuntimeException("Unable to create hero media directory: {$dirAbsolute}");
    }

    $fileName = "hero-{$type}-" . bin2hex(random_bytes(4)) . "." . $extension;
    $targetPath = $dirAbsolute . '/' . $fileName;

    if (move_uploaded_file($tmpPath, $targetPath)) {
        return $dirRelative . '/' . $fileName;
    }

    throw new RuntimeException("Unable to save the {$label} on the server.");
}

function bloge_delete_local_file_by_url(?string $url): void
{
    if (empty($url)) return;
    $baseUrl = rtrim(BASE_URL, '/');
    
    if ($baseUrl === '') {
        $relativePath = ltrim((string) parse_url($url, PHP_URL_PATH), '/');
    } elseif (strpos($url, $baseUrl) !== false) {
        $parts = explode($baseUrl, $url, 2);
        $relativePath = ltrim($parts[1] ?? '', '/');
    } else {
        return;
    }

    // Safety check: only delete from uploads folder
    if (strpos($relativePath, 'uploads/') === 0) {
        $absolutePath = bloge_workspace_root() . '/' . $relativePath;
        if (file_exists($absolutePath) && is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }
}

function bloge_process_site_logo_upload(?array $logoFile): ?string
{
    if (!is_array($logoFile)) {
        return null;
    }

    $error = (int) ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Please upload a valid logo image.');
    }

    $tmpPath = (string) ($logoFile['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new InvalidArgumentException('The logo upload is invalid.');
    }

    $size = (int) ($logoFile['size'] ?? 0);
    if ($size <= 0 || $size > 4 * 1024 * 1024) {
        throw new InvalidArgumentException('Logo must be smaller than 4 MB.');
    }

    $originalName = (string) ($logoFile['name'] ?? 'logo');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedMimes = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
    ];

    if (!isset($allowedMimes[$extension])) {
        throw new InvalidArgumentException('Logo must be PNG, JPG, GIF, WEBP, or SVG.');
    }

    $logosDirRelative = 'uploads/logos';
    $logosDirAbsolute = dirname(__DIR__) . '/' . $logosDirRelative;

    if (!is_dir($logosDirAbsolute) && !mkdir($logosDirAbsolute, 0775, true) && !is_dir($logosDirAbsolute)) {
        throw new RuntimeException('Unable to create logo directory.');
    }

    $fileName = 'site-logo-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $absolutePath = $logosDirAbsolute . '/' . $fileName;
    if (!move_uploaded_file($tmpPath, $absolutePath)) {
        throw new RuntimeException('Unable to save logo on the server.');
    }

    return $logosDirRelative . '/' . $fileName;
}

function bloge_process_favicon_upload(?array $faviconFile): ?string
{
    if (!is_array($faviconFile)) {
        return null;
    }

    $error = (int) ($faviconFile['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Please upload a valid favicon image.');
    }

    $tmpPath = (string) ($faviconFile['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new InvalidArgumentException('The favicon upload is invalid.');
    }

    $size = (int) ($faviconFile['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('Favicon must be smaller than 2 MB.');
    }

    $originalName = (string) ($faviconFile['name'] ?? 'favicon');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['png', 'jpg', 'jpeg', 'ico', 'svg', 'webp'];

    if (!in_array($extension, $allowed)) {
        throw new InvalidArgumentException('Favicon must be PNG, JPG, ICO, SVG, or WEBP.');
    }

    $dirRelative = 'uploads/favicons';
    $dirAbsolute = dirname(__DIR__) . '/' . $dirRelative;

    if (!is_dir($dirAbsolute) && !mkdir($dirAbsolute, 0775, true) && !is_dir($dirAbsolute)) {
        throw new RuntimeException('Unable to create favicon directory.');
    }

    $fileName = 'site-favicon-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $absolutePath = $dirAbsolute . '/' . $fileName;
    if (!move_uploaded_file($tmpPath, $absolutePath)) {
        throw new RuntimeException('Unable to save favicon on the server.');
    }

    return $dirRelative . '/' . $fileName;
}



function bloge_get_site_logo(): string
{
    $settings = bloge_get_contact_settings();
    $logo = trim((string) ($settings['site_logo'] ?? ''));
    if ($logo !== '') {
        return $logo;
    }

    return bloge_url('assets/images/logo.png'); // Fallback
}

function bloge_render_favicons(): void
{
    $settings = bloge_get_contact_settings();
    $favicon = trim((string) ($settings['site_favicon'] ?? ''));
    if ($favicon !== '') {
        echo '<link rel="shortcut icon" href="' . bloge_escape($favicon) . '" type="image/x-icon">' . "\n";
        echo '<link rel="icon" href="' . bloge_escape($favicon) . '" type="image/x-icon">' . "\n";
    }
}

function bloge_get_site_title(): string
{
    $settings = bloge_get_contact_settings();
    $title = trim((string) ($settings['site_title'] ?? ''));
    return $title !== '' ? $title : SITE_NAME;
}

function bloge_get_site_description(): string
{
    $settings = bloge_get_contact_settings();
    return trim((string) ($settings['site_description'] ?? ''));
}

function bloge_render_site_head_code(): void
{
    $settings = bloge_get_contact_settings();
    $code = trim((string) ($settings['site_header_code'] ?? ''));
    if ($code !== '') {
        echo "\n" . $code . "\n";
    }
}







function bloge_normalize_api_package_theme(string $value): string
{
    $normalized = strtolower(trim($value));

    return in_array($normalized, ['free', 'pro', 'premium'], true) ? $normalized : 'pro';
}

function bloge_api_package_theme_label(string $theme): string
{
    return match (bloge_normalize_api_package_theme($theme)) {
        'free' => 'Free',
        'premium' => 'Premium',
        default => 'Professional',
    };
}

function bloge_parse_multiline_text(string $value): array
{
    $lines = preg_split('/[\r\n,]+/', trim($value)) ?: [];
    $normalized = [];

    foreach ($lines as $line) {
        $line = trim((string) $line);
        if ($line !== '') {
            $normalized[] = $line;
        }
    }

    return array_values(array_unique($normalized));
}

function bloge_encode_string_list(array $values): string
{
    return json_encode(array_values(array_map('strval', $values)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
}

function bloge_decode_string_list($value): array
{
    if (is_array($value)) {
        return array_values(array_map('strval', $value));
    }

    $decoded = json_decode((string) $value, true);
    if (!is_array($decoded)) {
        return [];
    }

    return array_values(array_map('strval', $decoded));
}

function bloge_encode_int_list(array $values): string
{
    $normalized = [];
    foreach ($values as $value) {
        $intValue = (int) $value;
        if ($intValue > 0) {
            $normalized[] = $intValue;
        }
    }

    return json_encode(array_values(array_unique($normalized)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
}

function bloge_decode_int_list($value): array
{
    if (is_array($value)) {
        $decoded = $value;
    } else {
        $decoded = json_decode((string) $value, true);
    }

    if (!is_array($decoded)) {
        return [];
    }

    $normalized = [];
    foreach ($decoded as $item) {
        $intValue = (int) $item;
        if ($intValue > 0) {
            $normalized[] = $intValue;
        }
    }

    return array_values(array_unique($normalized));
}

function bloge_flag_enabled($value): bool
{
    if (is_bool($value)) {
        return $value;
    }

    if (is_int($value) || is_float($value)) {
        return (int) $value === 1;
    }

    $value = strtolower(trim((string) $value));
    return in_array($value, ['1', 'true', 'on', 'yes'], true);
}

function bloge_normalize_api_access_filters(array $filters): array
{
    $leagueIds = [];
    foreach ((array) ($filters['allowed_league_ids'] ?? []) as $leagueId) {
        $leagueId = (int) $leagueId;
        if ($leagueId > 0) {
            $leagueIds[] = $leagueId;
        }
    }

    return [
        'allowed_country_names' => [],
        'allowed_league_ids' => array_values(array_unique($leagueIds)),
        'restrict_country_scope' => false,
        'restrict_league_scope' => bloge_flag_enabled($filters['restrict_league_scope'] ?? false),
    ];
}

function bloge_map_api_package_row(array $row): array
{
    return [
        'id' => (int) ($row['id'] ?? 0),
        'slug' => (string) ($row['slug'] ?? ''),
        'name' => (string) ($row['name'] ?? ''),
        'badge_text' => (string) ($row['badge_text'] ?? ''),
        'theme' => bloge_normalize_api_package_theme((string) ($row['theme'] ?? 'pro')),
        'price' => (string) ($row['price'] ?? ''),
        'currency' => (string) ($row['currency'] ?? 'USD'),
        'billing_note' => bloge_force_monthly_billing_note((string) ($row['billing_note'] ?? '')),
        'description' => (string) ($row['description'] ?? ''),
        'included_features' => bloge_decode_string_list($row['included_features'] ?? '[]'),
        'excluded_features' => bloge_decode_string_list($row['excluded_features'] ?? '[]'),
        'cta_text' => (string) ($row['cta_text'] ?? 'Get Started'),
        'cta_url' => (string) ($row['cta_url'] ?? ''),
        'is_featured' => ((int) ($row['is_featured'] ?? 0)) === 1,
        'display_order' => (int) ($row['display_order'] ?? 0),
        'is_active' => ((int) ($row['is_active'] ?? 1)) === 1,
        'created_at' => (string) ($row['created_at'] ?? ''),
    ];
}

function bloge_load_api_packages(bool $onlyActive = true): array
{
    $query = 'SELECT * FROM api_packages';
    if ($onlyActive) {
        $query .= ' WHERE is_active = 1';
    }
    $query .= ' ORDER BY display_order ASC, id ASC';

    $statement = bloge_db()->query($query);

    return array_map('bloge_map_api_package_row', $statement->fetchAll());
}

function bloge_find_api_package_by_slug(string $slug, bool $onlyActive = false): ?array
{
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }

    $statement = bloge_db()->prepare('SELECT * FROM api_packages WHERE slug = :slug LIMIT 1');
    $statement->execute(['slug' => $slug]);
    $row = $statement->fetch();

    if (!is_array($row)) {
        return null;
    }

    $plan = bloge_map_api_package_row($row);
    if ($onlyActive && !($plan['is_active'] ?? false)) {
        return null;
    }

    return $plan;
}

function bloge_build_whatsapp_api_package_link(array $plan): string
{
    $number = bloge_whatsapp_number_for_link();
    $message = implode("\n", array_filter([
        'Hello,',
        'I want to subscribe to this API package.',
        'Plan: ' . trim((string) ($plan['name'] ?? '')),
        'Price: ' . trim((string) ($plan['currency'] ?? 'USD')) . ' ' . trim((string) ($plan['price'] ?? '')),
        'Billing: ' . trim((string) ($plan['billing_note'] ?? '')),
    ], static fn(string $line): bool => trim($line) !== ''));

    return 'https://wa.me/' . rawurlencode($number) . '?text=' . rawurlencode($message);
}

function bloge_api_package_action_url(array $plan): string
{
    $ctaUrl = trim((string) ($plan['cta_url'] ?? ''));
    if ($ctaUrl === '') {
        return bloge_url('dashboard.php');
    }

    if (preg_match('#^(?:https?:)?//#i', $ctaUrl)) {
        return $ctaUrl;
    }

    if (str_starts_with($ctaUrl, '#')) {
        return bloge_url('index.php' . $ctaUrl);
    }

    return bloge_url(ltrim($ctaUrl, '/'));
}

function bloge_create_api_package(array $payload): array
{
    $name = trim((string) ($payload['name'] ?? ''));
    $slugSeed = trim((string) ($payload['slug'] ?? ''));
    $badgeText = trim((string) ($payload['badge_text'] ?? ''));
    $theme = bloge_normalize_api_package_theme((string) ($payload['theme'] ?? 'pro'));
    $price = trim((string) ($payload['price'] ?? ''));
    $currency = trim((string) ($payload['currency'] ?? 'USD'));
    $billingNote = bloge_force_monthly_billing_note((string) ($payload['billing_note'] ?? ''));
    $description = trim((string) ($payload['description'] ?? ''));
    $includedFeatures = bloge_parse_multiline_text((string) ($payload['included_features'] ?? ''));
    $excludedFeatures = bloge_parse_multiline_text((string) ($payload['excluded_features'] ?? ''));
    $ctaText = trim((string) ($payload['cta_text'] ?? ''));
    $ctaUrl = trim((string) ($payload['cta_url'] ?? ''));
    $isFeatured = !empty($payload['is_featured']);
    $displayOrderRaw = trim((string) ($payload['display_order'] ?? ''));
    $slug = bloge_slugify($slugSeed !== '' ? $slugSeed : $name);

    if ($name === '' || $price === '') {
        throw new InvalidArgumentException('API package name and price are required.');
    }

    if ($includedFeatures === [] && $excludedFeatures === []) {
        throw new InvalidArgumentException('Please add at least one included or excluded API feature.');
    }

    if (bloge_find_api_package_by_slug($slug) !== null) {
        throw new InvalidArgumentException('An API package with this slug already exists.');
    }

    if ($badgeText === '') {
        $badgeText = $name;
    }
    if ($currency === '') {
        $currency = 'USD';
    }
    if ($ctaText === '') {
        $ctaText = 'Get Started';
    }

    $displayOrder = $displayOrderRaw === ''
        ? (int) bloge_db()->query('SELECT COUNT(*) FROM api_packages')->fetchColumn()
        : max(0, (int) $displayOrderRaw);

    $statement = bloge_db()->prepare(
        'INSERT INTO api_packages (
            slug, name, badge_text, theme, price, currency, billing_note, description,
            included_features, excluded_features, cta_text, cta_url, is_featured, display_order, is_active
        ) VALUES (
            :slug, :name, :badge_text, :theme, :price, :currency, :billing_note, :description,
            :included_features, :excluded_features, :cta_text, :cta_url, :is_featured, :display_order, 1
        )'
    );

    try {
        $statement->execute([
            'slug' => $slug,
            'name' => $name,
            'badge_text' => $badgeText,
            'theme' => $theme,
            'price' => $price,
            'currency' => $currency,
            'billing_note' => $billingNote,
            'description' => $description,
            'included_features' => bloge_encode_string_list($includedFeatures),
            'excluded_features' => bloge_encode_string_list($excludedFeatures),
            'cta_text' => $ctaText,
            'cta_url' => $ctaUrl,
            'is_featured' => $isFeatured ? 1 : 0,
            'display_order' => $displayOrder,
        ]);
    } catch (Throwable $exception) {
        if ($exception instanceof PDOException && (string) $exception->getCode() === '23000') {
            throw new InvalidArgumentException('An API package with this slug already exists.');
        }
        throw new RuntimeException('Unable to create the API package.');
    }

    return bloge_find_api_package_by_slug($slug) ?? throw new RuntimeException('API package created but could not be reloaded.');
}

function bloge_update_api_package(string $slug, array $payload): array
{
    $plan = bloge_find_api_package_by_slug($slug);
    if ($plan === null) {
        throw new InvalidArgumentException('API package not found.');
    }

    $name = trim((string) ($payload['name'] ?? ''));
    $price = trim((string) ($payload['price'] ?? ''));
    
    if ($name === '' || $price === '') {
        throw new InvalidArgumentException('API package name and price are required.');
    }

    $statement = bloge_db()->prepare(
        'UPDATE api_packages SET 
            name = :name, 
            badge_text = :badge_text, 
            theme = :theme, 
            price = :price, 
            currency = :currency, 
            billing_note = :billing_note, 
            description = :description,
            included_features = :included_features, 
            excluded_features = :excluded_features, 
            cta_text = :cta_text, 
            cta_url = :cta_url, 
            is_featured = :is_featured, 
            display_order = :display_order
        WHERE slug = :slug'
    );

    $statement->execute([
        'slug' => $slug,
        'name' => $name,
        'badge_text' => trim((string) ($payload['badge_text'] ?? '')),
        'theme' => bloge_normalize_api_package_theme((string) ($payload['theme'] ?? 'pro')),
        'price' => $price,
        'currency' => trim((string) ($payload['currency'] ?? 'USD')),
        'billing_note' => bloge_force_monthly_billing_note((string) ($payload['billing_note'] ?? '')),
        'description' => trim((string) ($payload['description'] ?? '')),
        'included_features' => bloge_encode_string_list(bloge_parse_multiline_text((string) ($payload['included_features'] ?? ''))),
        'excluded_features' => bloge_encode_string_list(bloge_parse_multiline_text((string) ($payload['excluded_features'] ?? ''))),
        'cta_text' => trim((string) ($payload['cta_text'] ?? 'Get Started')),
        'cta_url' => trim((string) ($payload['cta_url'] ?? '')),
        'is_featured' => !empty($payload['is_featured']) ? 1 : 0,
        'display_order' => (int) ($payload['display_order'] ?? 0),
    ]);

    return bloge_find_api_package_by_slug($slug) ?? $plan;
}

function bloge_delete_api_package(string $slug): array
{
    $plan = bloge_find_api_package_by_slug($slug);
    if ($plan === null) {
        throw new InvalidArgumentException('The selected API package was not found.');
    }

    $pdo = bloge_db();
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare('DELETE FROM api_packages WHERE slug = :slug LIMIT 1');
        $statement->execute(['slug' => $slug]);
        if ($statement->rowCount() < 1) {
            throw new RuntimeException('The selected API package could not be deleted.');
        }

        $usersStatement = $pdo->query('SELECT id, api_package_slugs FROM users');
        $updateUserStatement = $pdo->prepare('UPDATE users SET api_package_slugs = :api_package_slugs WHERE id = :id');

        foreach ($usersStatement->fetchAll() as $userRow) {
            $existingSlugs = bloge_decode_package_slugs($userRow['api_package_slugs'] ?? '[]');
            $filteredSlugs = array_values(array_filter(
                $existingSlugs,
                static fn(string $value): bool => $value !== $slug
            ));

            if (count($filteredSlugs) !== count($existingSlugs)) {
                $updateUserStatement->execute([
                    'api_package_slugs' => json_encode($filteredSlugs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'id' => (int) ($userRow['id'] ?? 0),
                ]);
            }
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }

    return true;
}

function bloge_whatsapp_label(): string
{
    $settings = bloge_get_contact_settings();
    $number = trim((string) ($settings['whatsapp_number'] ?? ''));

    return $number !== '' ? $number : WHATSAPP_LABEL;
}

function bloge_support_email(): string
{
    $settings = bloge_get_contact_settings();
    $email = trim((string) ($settings['gmail'] ?? ''));

    return $email !== '' ? $email : INITIAL_ADMIN_EMAIL;
}

function bloge_decode_package_slugs($value): array
{
    if (is_array($value)) {
        return array_values(array_map('strval', $value));
    }

    $decoded = json_decode((string) $value, true);
    if (!is_array($decoded)) {
        return [];
    }

    return array_values(array_map('strval', $decoded));
}

function bloge_decode_api_plan_origins($value): array
{
    if (is_array($value)) {
        $decoded = $value;
    } else {
        $decoded = json_decode((string) $value, true);
    }

    if (!is_array($decoded)) {
        return [];
    }

    $origins = [];
    foreach ($decoded as $slug => $origin) {
        $normalizedSlug = trim((string) $slug);
        $normalizedOrigin = trim((string) $origin);
        if ($normalizedSlug === '' || $normalizedOrigin === '') {
            continue;
        }
        $origins[$normalizedSlug] = $normalizedOrigin;
    }

    return $origins;
}

function bloge_parse_price_amount($value): float
{
    if (is_numeric($value)) {
        return (float) $value;
    }

    $normalized = preg_replace('/[^0-9,.\-]/', '', (string) $value);
    if (!is_string($normalized) || $normalized === '') {
        return 0.0;
    }

    if (substr_count($normalized, ',') > 0 && substr_count($normalized, '.') === 0) {
        $normalized = str_replace(',', '.', $normalized);
    } else {
        $normalized = str_replace(',', '', $normalized);
    }

    return is_numeric($normalized) ? (float) $normalized : 0.0;
}

function bloge_normalize_billing_note_text(string $value): string
{
    $normalized = trim($value);
    if ($normalized === '') {
        return '';
    }

    if (function_exists('mb_strtolower')) {
        $normalized = mb_strtolower($normalized, 'UTF-8');
    } else {
        $normalized = strtolower($normalized);
    }

    $normalized = str_replace(['/', '-', '_'], ' ', $normalized);
    $normalized = preg_replace('/\s+/u', ' ', $normalized);

    return trim((string) $normalized);
}

function bloge_force_monthly_billing_note(string $value): string
{
    // Business rule: paid API upgrades are monthly only.
    return 'Per month';
}

function bloge_string_contains_any(string $haystack, array $needles): bool
{
    $normalizedHaystack = bloge_normalize_billing_note_text($haystack);
    if ($normalizedHaystack === '') {
        return false;
    }

    $compactHaystack = str_replace(' ', '', $normalizedHaystack);
    foreach ($needles as $needle) {
        $normalizedNeedle = bloge_normalize_billing_note_text((string) $needle);
        if ($normalizedNeedle === '') {
            continue;
        }

        if (strpos($normalizedHaystack, $normalizedNeedle) !== false) {
            return true;
        }

        if (strpos($compactHaystack, str_replace(' ', '', $normalizedNeedle)) !== false) {
            return true;
        }
    }

    return false;
}

function bloge_parse_api_package_billing_interval(string $billingNote): ?array
{
    $normalized = bloge_normalize_billing_note_text($billingNote);
    if ($normalized === '') {
        return null;
    }

    if (bloge_string_contains_any($normalized, [
        'lifetime',
        'forever',
        'one time',
        'مدى الحياة',
        'مدي الحياة',
        'دائم',
    ])) {
        return null;
    }

    $patterns = [
        [
            'pattern' => '/(\d+)\s*(year|years|yr|yrs|annual|annually|yearly|yer|سنة|سنوات|سنوي|سنويا|سنوياً)/u',
            'unit' => 'year',
        ],
        [
            'pattern' => '/(\d+)\s*(quarter|quarters|ربع|اربع|أربع)/u',
            'unit' => 'month',
            'multiplier' => 3,
        ],
        [
            'pattern' => '/(\d+)\s*(month|months|monthly|mo|mos|mth|mths|شهر|أشهر|اشهر|شهري|شهريا|شهرياً)/u',
            'unit' => 'month',
        ],
        [
            'pattern' => '/(\d+)\s*(week|weeks|weekly|wk|wks|أسبوع|اسبوع|أسابيع|اسابيع|أسبوعي|اسبوعي)/u',
            'unit' => 'week',
        ],
        [
            'pattern' => '/(\d+)\s*(day|days|daily|يوم|أيام|ايام|يومي)/u',
            'unit' => 'day',
        ],
    ];

    foreach ($patterns as $patternConfig) {
        if (!preg_match($patternConfig['pattern'], $normalized, $matches)) {
            continue;
        }

        $amount = max(1, (int) ($matches[1] ?? 1));
        $multiplier = max(1, (int) ($patternConfig['multiplier'] ?? 1));

        return [
            'amount' => $amount * $multiplier,
            'unit' => (string) ($patternConfig['unit'] ?? 'month'),
        ];
    }

    $keywordUnits = [
        'year' => ['year', 'years', 'annual', 'annually', 'yearly', 'per year', 'yer', 'سنة', 'سنوات', 'سنوي', 'سنويا', 'سنوياً'],
        'month' => ['month', 'months', 'monthly', 'per month', 'شهر', 'أشهر', 'اشهر', 'شهري', 'شهريا', 'شهرياً'],
        'week' => ['week', 'weeks', 'weekly', 'per week', 'أسبوع', 'اسبوع', 'أسابيع', 'اسابيع', 'أسبوعي', 'اسبوعي'],
        'day' => ['day', 'days', 'daily', 'per day', 'يوم', 'أيام', 'ايام', 'يومي'],
    ];

    foreach ($keywordUnits as $unit => $keywords) {
        if (!bloge_string_contains_any($normalized, $keywords)) {
            continue;
        }

        return [
            'amount' => 1,
            'unit' => $unit,
        ];
    }

    return null;
}

function bloge_apply_api_package_billing_interval(DateTimeImmutable $baseDate, array $billingInterval): DateTimeImmutable
{
    $amount = max(1, (int) ($billingInterval['amount'] ?? 1));
    $unit = trim((string) ($billingInterval['unit'] ?? 'month'));
    $modifier = match ($unit) {
        'year' => '+' . $amount . ' year',
        'week' => '+' . $amount . ' week',
        'day' => '+' . $amount . ' day',
        default => '+' . $amount . ' month',
    };

    $updatedDate = $baseDate->modify($modifier);

    return $updatedDate instanceof DateTimeImmutable ? $updatedDate : $baseDate;
}

function bloge_get_api_package_billing_profile(array $plan): array
{
    $theme = bloge_normalize_api_package_theme((string) ($plan['theme'] ?? 'pro'));
    $priceAmount = bloge_parse_price_amount($plan['price'] ?? 0);

    if ($theme === 'free' || abs($priceAmount) < 0.00001) {
        return [
            'interval' => [
                'amount' => 2,
                'unit' => 'day',
            ],
            'stack_payments' => false,
            'provider_managed_expiration' => true,
        ];
    }

    return [
        'interval' => [
            'amount' => 1,
            'unit' => 'month',
        ],
        'stack_payments' => true,
        'provider_managed_expiration' => false,
    ];
}

function bloge_get_completed_api_payments_by_package(int $userId, bool $refresh = false): array
{
    static $cache = [];

    if ($userId <= 0) {
        return [];
    }

    if (!$refresh && array_key_exists($userId, $cache)) {
        return $cache[$userId];
    }

    $statement = bloge_db()->prepare(
        "SELECT package_slug, created_at, expires_at
         FROM payments
         WHERE user_id = :user_id
           AND package_type = 'api'
           AND status = 'COMPLETED'
         ORDER BY created_at ASC, id ASC"
    );
    $statement->execute(['user_id' => $userId]);

    $grouped = [];
    foreach ($statement->fetchAll() as $row) {
        $slug = trim((string) ($row['package_slug'] ?? ''));
        if ($slug === '') {
            continue;
        }

        if (!isset($grouped[$slug])) {
            $grouped[$slug] = [];
        }

        $grouped[$slug][] = [
            'created_at' => trim((string) ($row['created_at'] ?? '')),
            'expires_at' => trim((string) ($row['expires_at'] ?? '')),
        ];
    }

    $cache[$userId] = $grouped;

    return $grouped;
}

function bloge_resolve_api_package_expiration_from_payments(
    array $payments,
    array $billingInterval,
    ?DateTimeImmutable $nextPaymentAt = null,
    bool $stackSequentialPayments = true
): string {
    $expiresAt = null;

    foreach ($payments as $payment) {
        $explicitExpiresAt = trim((string) ($payment['expires_at'] ?? ''));
        if ($explicitExpiresAt !== '') {
            $candidateExpiresAt = date_create_immutable($explicitExpiresAt);
            if ($candidateExpiresAt instanceof DateTimeImmutable) {
                $expiresAt = $candidateExpiresAt;
                continue;
            }
        }

        $createdAt = trim((string) ($payment['created_at'] ?? ''));
        if ($createdAt === '') {
            continue;
        }

        $paymentDate = date_create_immutable($createdAt);
        if (!$paymentDate instanceof DateTimeImmutable) {
            continue;
        }

        $baseDate = $stackSequentialPayments && $expiresAt instanceof DateTimeImmutable && $expiresAt->getTimestamp() > $paymentDate->getTimestamp()
            ? $expiresAt
            : $paymentDate;

        $expiresAt = bloge_apply_api_package_billing_interval($baseDate, $billingInterval);
    }

    if ($nextPaymentAt instanceof DateTimeImmutable) {
        $baseDate = $stackSequentialPayments && $expiresAt instanceof DateTimeImmutable && $expiresAt->getTimestamp() > $nextPaymentAt->getTimestamp()
            ? $expiresAt
            : $nextPaymentAt;

        $expiresAt = bloge_apply_api_package_billing_interval($baseDate, $billingInterval);
    }

    return $expiresAt instanceof DateTimeImmutable
        ? $expiresAt->format('Y-m-d H:i:s')
        : '';
}

function bloge_calculate_next_api_payment_expiration(
    int $userId,
    array $plan,
    ?DateTimeImmutable $paymentDate = null
): string {
    $planSlug = trim((string) ($plan['slug'] ?? ''));
    if ($userId <= 0 || $planSlug === '') {
        return '';
    }

    $billingProfile = bloge_get_api_package_billing_profile($plan);
    $billingInterval = $billingProfile['interval'] ?? null;
    if ($billingInterval === null) {
        return '';
    }

    $paymentsByPackage = bloge_get_completed_api_payments_by_package($userId, true);
    $paymentHistory = $paymentsByPackage[$planSlug] ?? [];
    $effectivePaymentDate = $paymentDate ?? new DateTimeImmutable('now');

    return bloge_resolve_api_package_expiration_from_payments(
        $paymentHistory,
        $billingInterval,
        $effectivePaymentDate,
        !empty($billingProfile['stack_payments'])
    );
}

function bloge_extend_direct_api_package_for_user(
    int $userId,
    string $apiPackageSlug,
    int $months = 1,
    bool $syncRemoteAccess = true
): array {
    $months = max(1, $months);
    $planSlug = trim($apiPackageSlug);
    if ($userId <= 0 || $planSlug === '') {
        throw new InvalidArgumentException('A valid user and API package are required.');
    }

    $user = bloge_find_user_by_id($userId);
    if ($user === null) {
        throw new InvalidArgumentException('The selected user was not found.');
    }

    if (!in_array($planSlug, (array) ($user['api_package_slugs'] ?? []), true)) {
        throw new RuntimeException('This user does not own the selected API package directly.');
    }

    $plan = bloge_find_api_package_by_slug($planSlug, true);
    if ($plan === null) {
        throw new InvalidArgumentException('Unknown API package selected.');
    }

    $billingProfile = bloge_get_api_package_billing_profile($plan);
    if (!empty($billingProfile['provider_managed_expiration'])) {
        throw new RuntimeException('This API package cannot be extended through direct billing records.');
    }

    $currentExpiresAt = bloge_get_direct_api_package_expiration($user, $planSlug);
    $currentExpiresTimestamp = $currentExpiresAt !== '' ? strtotime($currentExpiresAt) : false;
    $wasAlreadyActive = $currentExpiresTimestamp !== false && $currentExpiresTimestamp > time();

    $paymentTimestamp = new DateTimeImmutable('now');
    $statement = bloge_db()->prepare(
        'INSERT INTO payments (
            user_id,
            package_slug,
            package_type,
            paypal_order_id,
            amount,
            currency,
            status,
            expires_at
        ) VALUES (
            :user_id,
            :package_slug,
            :package_type,
            :paypal_order_id,
            :amount,
            :currency,
            :status,
            :expires_at
        )'
    );

    for ($monthIndex = 0; $monthIndex < $months; $monthIndex++) {
        $nextExpiresAt = bloge_calculate_next_api_payment_expiration($userId, $plan, $paymentTimestamp);
        if ($nextExpiresAt === '') {
            throw new RuntimeException('Unable to calculate the API extension expiration date.');
        }

        $statement->execute([
            'user_id' => $userId,
            'package_slug' => $planSlug,
            'package_type' => 'api',
            'paypal_order_id' => 'TEMPLATE_API_BONUS_' . strtoupper(bin2hex(random_bytes(8))),
            'amount' => 0,
            'currency' => 'USD',
            'status' => 'COMPLETED',
            'expires_at' => $nextExpiresAt,
        ]);

        bloge_get_completed_api_payments_by_package($userId, true);
    }

    $freshUser = bloge_find_user_by_id($userId) ?? throw new RuntimeException('Unable to refresh the updated user.');
    if ($syncRemoteAccess) {
        bloge_sync_remote_api_access_for_package($freshUser, $planSlug);
    }

    return [
        'user' => $freshUser,
        'plan' => $plan,
        'expires_at' => bloge_get_direct_api_package_expiration($freshUser, $planSlug),
        'extended' => $wasAlreadyActive,
        'already_owned' => true,
        'reward_type' => 'direct_extension',
    ];
}

function bloge_get_direct_api_package_expiration(?array $user, string $apiPackageSlug): string
{
    if ($user === null) {
        return '';
    }

    $planSlug = trim($apiPackageSlug);
    if ($planSlug === '') {
        return '';
    }

    if (!in_array($planSlug, (array) ($user['api_package_slugs'] ?? []), true)) {
        return '';
    }

    $plan = bloge_find_api_package_by_slug($planSlug);
    if ($plan === null) {
        return '';
    }

    $billingProfile = bloge_get_api_package_billing_profile($plan);
    $billingInterval = $billingProfile['interval'] ?? null;
    if ($billingInterval === null) {
        return '';
    }

    $paymentsByPackage = bloge_get_completed_api_payments_by_package((int) ($user['id'] ?? 0));
    $paymentHistory = $paymentsByPackage[$planSlug] ?? [];
    if ($paymentHistory === []) {
        return '';
    }

    return bloge_resolve_api_package_expiration_from_payments(
        $paymentHistory,
        $billingInterval,
        null,
        !empty($billingProfile['stack_payments'])
    );
}

function bloge_get_api_package_effective_expiration_details(?array $user, string $apiPackageSlug): array
{
    $details = [
        'source' => '',
        'expires_at' => '',
        'label' => '',
    ];

    $planSlug = trim($apiPackageSlug);
    if ($user === null || $planSlug === '') {
        return $details;
    }

    $bonusPlan = bloge_get_bonus_api_package_details($user);
    if (is_array($bonusPlan) && trim((string) ($bonusPlan['slug'] ?? '')) === $planSlug) {
        $expiresAt = trim((string) ($bonusPlan['expires_at'] ?? ''));
        $expiresTimestamp = $expiresAt !== '' ? strtotime($expiresAt) : false;

        return [
            'source' => 'bonus',
            'expires_at' => $expiresAt,
            'label' => $expiresTimestamp !== false ? date('Y-m-d H:i', $expiresTimestamp) : '',
        ];
    }

    $directExpiresAt = bloge_get_direct_api_package_expiration($user, $planSlug);
    $directExpiresTimestamp = $directExpiresAt !== '' ? strtotime($directExpiresAt) : false;

    return [
        'source' => $directExpiresAt !== '' ? 'direct' : '',
        'expires_at' => $directExpiresAt,
        'label' => $directExpiresTimestamp !== false ? date('Y-m-d H:i', $directExpiresTimestamp) : '',
    ];
}

function bloge_get_expired_direct_api_package_slugs(?array $user): array
{
    if ($user === null) {
        return [];
    }

    $expiredSlugs = [];
    foreach ((array) ($user['api_package_slugs'] ?? []) as $slug) {
        $normalizedSlug = trim((string) $slug);
        if ($normalizedSlug === '') {
            continue;
        }

        $expiresAt = bloge_get_direct_api_package_expiration($user, $normalizedSlug);
        if ($expiresAt === '') {
            continue;
        }

        $expiresTimestamp = strtotime($expiresAt);
        if ($expiresTimestamp !== false && $expiresTimestamp <= time()) {
            $expiredSlugs[] = $normalizedSlug;
        }
    }

    return array_values(array_unique($expiredSlugs));
}

function bloge_get_api_package_access_badge(?array $user, string $apiPackageSlug): array
{
    $badge = [
        'source' => '',
        'expires_at' => '',
        'label' => '',
        'text' => '',
        'class' => '',
    ];

    $planSlug = trim($apiPackageSlug);
    if ($user === null || $planSlug === '') {
        return $badge;
    }

    $expirationDetails = bloge_get_api_package_effective_expiration_details($user, $planSlug);
    $expiresLabel = trim((string) ($expirationDetails['label'] ?? ''));
    if ($expiresLabel === '') {
        return $badge;
    }

    if (($expirationDetails['source'] ?? '') === 'bonus') {
        return [
            'source' => 'bonus',
            'expires_at' => (string) ($expirationDetails['expires_at'] ?? ''),
            'label' => $expiresLabel,
            'text' => 'Free until ' . $expiresLabel,
            'class' => 'bg-amber-100 text-amber-700',
        ];
    }

    return [
        'source' => 'direct',
        'expires_at' => (string) ($expirationDetails['expires_at'] ?? ''),
        'label' => $expiresLabel,
        'text' => 'Expires ' . $expiresLabel,
        'class' => 'bg-blue-100 text-blue-700',
    ];
}

function bloge_user_has_expired_bonus_api_package(?array $user): bool
{
    if ($user === null) {
        return false;
    }

    $bonusSlug = trim((string) ($user['bonus_api_package_slug'] ?? ''));
    if ($bonusSlug === '') {
        return false;
    }

    $expiresAt = trim((string) ($user['bonus_api_expires_at'] ?? ''));
    if ($expiresAt === '') {
        return true;
    }

    $expiresTimestamp = strtotime($expiresAt);

    return $expiresTimestamp === false || $expiresTimestamp <= time();
}

function bloge_bonus_api_package_is_active(?array $user, ?string $apiPackageSlug = null): bool
{
    if ($user === null) {
        return false;
    }

    $bonusSlug = trim((string) ($user['bonus_api_package_slug'] ?? ''));
    $bonusExpiresAt = trim((string) ($user['bonus_api_expires_at'] ?? ''));
    if ($bonusSlug === '' || $bonusExpiresAt === '') {
        return false;
    }

    if ($apiPackageSlug !== null && trim($apiPackageSlug) !== '' && $bonusSlug !== trim($apiPackageSlug)) {
        return false;
    }

    $expiresTimestamp = strtotime($bonusExpiresAt);
    if ($expiresTimestamp === false) {
        return false;
    }

    return $expiresTimestamp > time();
}

function bloge_get_bonus_api_package_slug(?array $user): string
{
    return bloge_bonus_api_package_is_active($user)
        ? trim((string) ($user['bonus_api_package_slug'] ?? ''))
        : '';
}

function bloge_get_effective_api_package_slugs(?array $user): array
{
    if ($user === null) {
        return [];
    }

    $expiredDirectSlugs = bloge_get_expired_direct_api_package_slugs($user);
    $expiredLookup = array_fill_keys($expiredDirectSlugs, true);

    $slugs = array_values(array_filter(
        array_unique(array_map('strval', (array) ($user['api_package_slugs'] ?? []))),
        static function (string $slug) use ($expiredLookup): bool {
            $normalizedSlug = trim($slug);

            return $normalizedSlug !== '' && !isset($expiredLookup[$normalizedSlug]);
        }
    ));
    $bonusSlug = bloge_get_bonus_api_package_slug($user);
    if ($bonusSlug !== '') {
        $slugs[] = $bonusSlug;
    }

    return array_values(array_unique(array_filter(
        $slugs,
        static fn(string $slug): bool => trim($slug) !== ''
    )));
}

function bloge_get_bonus_api_package_details(?array $user): ?array
{
    if (!bloge_bonus_api_package_is_active($user)) {
        return null;
    }

    $slug = trim((string) ($user['bonus_api_package_slug'] ?? ''));
    if ($slug === '') {
        return null;
    }

    return [
        'slug' => $slug,
        'expires_at' => trim((string) ($user['bonus_api_expires_at'] ?? '')),
        'plan' => bloge_find_api_package_by_slug($slug),
    ];
}

function bloge_find_highest_priced_api_package(bool $onlyActive = true): ?array
{
    $plans = bloge_load_api_packages($onlyActive);
    if ($plans === []) {
        return null;
    }

    usort($plans, static function (array $left, array $right): int {
        $leftPrice = bloge_parse_price_amount($left['price'] ?? 0);
        $rightPrice = bloge_parse_price_amount($right['price'] ?? 0);

        if (abs($leftPrice - $rightPrice) > 0.00001) {
            return $leftPrice < $rightPrice ? 1 : -1;
        }

        $leftOrder = (int) ($left['display_order'] ?? 0);
        $rightOrder = (int) ($right['display_order'] ?? 0);
        if ($leftOrder !== $rightOrder) {
            return $leftOrder <=> $rightOrder;
        }

        return ((int) ($left['id'] ?? 0)) <=> ((int) ($right['id'] ?? 0));
    });

    return $plans[0] ?? null;
}

function bloge_find_highest_priced_owned_paid_api_package(?array $user, bool $onlyActive = true): ?array
{
    if ($user === null) {
        return null;
    }

    $ownedSlugs = array_values(array_filter(
        array_map(static fn($slug): string => trim((string) $slug), (array) ($user['api_package_slugs'] ?? [])),
        static fn(string $slug): bool => $slug !== ''
    ));
    if ($ownedSlugs === []) {
        return null;
    }

    $ownedLookup = array_fill_keys($ownedSlugs, true);
    $plans = array_values(array_filter(
        bloge_load_api_packages($onlyActive),
        static function (array $plan) use ($ownedLookup): bool {
            $planSlug = trim((string) ($plan['slug'] ?? ''));
            if ($planSlug === '' || !isset($ownedLookup[$planSlug])) {
                return false;
            }

            $billingProfile = bloge_get_api_package_billing_profile($plan);

            return empty($billingProfile['provider_managed_expiration']);
        }
    ));
    if ($plans === []) {
        return null;
    }

    usort($plans, static function (array $left, array $right): int {
        $leftPrice = bloge_parse_price_amount($left['price'] ?? 0);
        $rightPrice = bloge_parse_price_amount($right['price'] ?? 0);

        if (abs($leftPrice - $rightPrice) > 0.00001) {
            return $leftPrice < $rightPrice ? 1 : -1;
        }

        $leftOrder = (int) ($left['display_order'] ?? 0);
        $rightOrder = (int) ($right['display_order'] ?? 0);
        if ($leftOrder !== $rightOrder) {
            return $leftOrder <=> $rightOrder;
        }

        return ((int) ($left['id'] ?? 0)) <=> ((int) ($right['id'] ?? 0));
    });

    return $plans[0] ?? null;
}

function bloge_map_user_row(array $row): array
{
    return [
        'id' => (int) ($row['id'] ?? 0),
        'name' => (string) ($row['name'] ?? ''),
        'email' => strtolower((string) ($row['email'] ?? '')),
        'password_hash' => (string) ($row['password_hash'] ?? ''),
        'role' => ((string) ($row['role'] ?? 'user')) === 'admin' ? 'admin' : 'user',
        'package_slugs' => bloge_decode_package_slugs($row['package_slugs'] ?? '[]'),
        'api_package_slugs' => bloge_decode_package_slugs($row['api_package_slugs'] ?? '[]'),
        'bonus_api_package_slug' => trim((string) ($row['bonus_api_package_slug'] ?? '')),
        'bonus_api_expires_at' => (string) ($row['bonus_api_expires_at'] ?? ''),
        'api_plan_origins' => bloge_decode_api_plan_origins($row['api_plan_origins'] ?? '{}'),
        'last_activity' => ($row['last_activity'] ?? null) ? (string) $row['last_activity'] : null,
        'created_at' => (string) ($row['created_at'] ?? ''),
    ];
}

function bloge_map_api_access_link_row(array $row): array
{
    return [
        'id' => (int) ($row['id'] ?? 0),
        'user_id' => (int) ($row['user_id'] ?? 0),
        'api_package_slug' => (string) ($row['api_package_slug'] ?? ''),
        'resource_ref' => (string) ($row['resource_ref'] ?? ''),
        'api_label' => (string) ($row['api_label'] ?? ''),
        'origin_url' => (string) ($row['origin_url'] ?? ''),
        'sport_api_key_id' => isset($row['sport_api_key_id']) ? (int) $row['sport_api_key_id'] : null,
        'sport_api_key' => (string) ($row['sport_api_key'] ?? ''),
        'sport_allowed_origin_id' => isset($row['sport_allowed_origin_id']) ? (int) $row['sport_allowed_origin_id'] : null,
        'sport_plan_type' => (string) ($row['sport_plan_type'] ?? 'free'),
        'sport_key_name' => (string) ($row['sport_key_name'] ?? ''),
        'allowed_country_names' => bloge_decode_string_list($row['allowed_country_names'] ?? '[]'),
        'allowed_league_ids' => bloge_decode_int_list($row['allowed_league_ids'] ?? '[]'),
        'restrict_country_scope' => bloge_flag_enabled($row['restrict_country_scope'] ?? 0),
        'restrict_league_scope' => bloge_flag_enabled($row['restrict_league_scope'] ?? 0),
        'status' => (string) ($row['status'] ?? 'active'),
        'last_synced_at' => (string) ($row['last_synced_at'] ?? ''),
        'deleted_at' => (string) ($row['deleted_at'] ?? ''),
        'created_at' => (string) ($row['created_at'] ?? ''),
        'updated_at' => (string) ($row['updated_at'] ?? ''),
    ];
}

function bloge_generate_api_resource_ref(): string
{
    return 'api_' . bin2hex(random_bytes(8));
}

function bloge_normalize_origin_url(string $origin): string
{
    $origin = trim($origin);
    if ($origin === '') {
        throw new InvalidArgumentException('Please enter a valid domain such as https://example.com.');
    }

    if (!preg_match('#^https?://#i', $origin)) {
        $origin = 'https://' . ltrim($origin, '/');
    }

    $parts = parse_url($origin);
    if (!is_array($parts) || empty($parts['host'])) {
        throw new InvalidArgumentException('The entered domain is invalid.');
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
    if (!in_array($scheme, ['http', 'https'], true)) {
        throw new InvalidArgumentException('Only HTTP and HTTPS domains are supported.');
    }

    $host = strtolower((string) $parts['host']);
    $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';

    return $scheme . '://' . $host . $port;
}

function bloge_sport_internal_api_url(): string
{
    $configured = trim((string) SPORT_INTERNAL_API_URL);
    if ($configured !== '') {
        return $configured;
    }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '' || str_contains($host, 'localhost') || str_contains($host, '127.0.0.1')) {
        return 'http://127.0.0.1/sport/internal_api.php';
    }

    return 'https://dashboard.hayachoout.space/internal_api.php';
}

function bloge_sport_internal_request(string $action, array $payload = []): array
{
    $requestBody = json_encode(
        array_merge(['action' => $action], $payload),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($requestBody === false) {
        throw new RuntimeException('Unable to encode the internal API payload.');
    }

    $headers = [
        'Content-Type: application/json',
        'X-Internal-Token: ' . SPORT_INTERNAL_API_TOKEN,
    ];
    $url = bloge_sport_internal_api_url();

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $requestBody,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
        ]);
        $responseBody = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false) {
            throw new RuntimeException('Unable to reach the sport API service. ' . trim($curlError));
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $requestBody,
                'timeout' => 20,
                'ignore_errors' => true,
            ],
        ]);
        $responseBody = file_get_contents($url, false, $context);
        $httpCode = 0;
        foreach ($http_response_header ?? [] as $headerLine) {
            if (preg_match('#\s(\d{3})\s#', $headerLine, $matches)) {
                $httpCode = (int) $matches[1];
                break;
            }
        }
        if ($responseBody === false) {
            throw new RuntimeException('Unable to reach the sport API service.');
        }
    }

    $decoded = json_decode((string) $responseBody, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('The sport API returned an invalid response.');
    }

    if ($httpCode >= 400 || ($decoded['status'] ?? 'error') !== 'ok') {
        $message = trim((string) ($decoded['message'] ?? 'The sport API rejected the request.'));
        throw new RuntimeException($message !== '' ? $message : 'The sport API rejected the request.');
    }

    return $decoded['data'] ?? [];
}

function bloge_get_api_access_links_for_user(int $userId, bool $includeDeleted = false): array
{
    $sql = 'SELECT * FROM api_access_links WHERE user_id = :user_id';
    if (!$includeDeleted) {
        $sql .= " AND status <> 'deleted'";
    }
    $sql .= ' ORDER BY id DESC';

    $statement = bloge_db()->prepare($sql);
    $statement->execute(['user_id' => $userId]);

    return array_map('bloge_map_api_access_link_row', $statement->fetchAll());
}

function bloge_get_primary_api_access_link(int $userId, string $apiPackageSlug): ?array
{
    $statement = bloge_db()->prepare(
        'SELECT * FROM api_access_links
         WHERE user_id = :user_id
           AND api_package_slug = :api_package_slug
           AND status <> \'deleted\'
         ORDER BY id DESC
         LIMIT 1'
    );
    $statement->execute([
        'user_id' => $userId,
        'api_package_slug' => $apiPackageSlug,
    ]);

    $row = $statement->fetch();

    return is_array($row) ? bloge_map_api_access_link_row($row) : null;
}

function bloge_get_api_access_link_by_id(int $userId, int $linkId): ?array
{
    $statement = bloge_db()->prepare(
        'SELECT * FROM api_access_links
         WHERE user_id = :user_id
           AND id = :id
         LIMIT 1'
    );
    $statement->execute([
        'user_id' => $userId,
        'id' => $linkId,
    ]);

    $row = $statement->fetch();

    return is_array($row) ? bloge_map_api_access_link_row($row) : null;
}

function bloge_get_api_access_links_grouped_by_package(int $userId): array
{
    $grouped = [];
    foreach (bloge_get_api_access_links_for_user($userId) as $link) {
        $slug = (string) ($link['api_package_slug'] ?? '');
        if ($slug === '') {
            continue;
        }
        if (!isset($grouped[$slug])) {
            $grouped[$slug] = [];
        }
        $grouped[$slug][] = $link;
    }

    return $grouped;
}

function bloge_parse_remote_api_utc_timestamp(string $value): ?int
{
    $normalized = trim($value);
    if ($normalized === '') {
        return null;
    }

    try {
        $date = new DateTimeImmutable($normalized, new DateTimeZone('UTC'));
    } catch (Throwable $exception) {
        return null;
    }

    return $date->getTimestamp();
}

function bloge_get_remote_api_package_expiration(array $user, string $apiPackageSlug): string
{
    $userId = (int) ($user['id'] ?? 0);
    $planSlug = trim($apiPackageSlug);
    if ($userId <= 0 || $planSlug === '') {
        return '';
    }

    static $remoteStatsCache = [];
    if (!array_key_exists($userId, $remoteStatsCache)) {
        try {
            $stats = bloge_get_sport_api_stats_for_user($user);
        } catch (Throwable $exception) {
            $stats = [];
        }

        $originsById = [];
        $originsByValue = [];
        foreach ((array) ($stats['origins'] ?? []) as $originRow) {
            if (!is_array($originRow)) {
                continue;
            }

            $originId = (int) ($originRow['id'] ?? 0);
            $originExpiresAt = trim((string) ($originRow['expires_at'] ?? ''));
            $originExpiresTimestamp = bloge_parse_remote_api_utc_timestamp($originExpiresAt);

            if ($originId > 0) {
                if (!isset($originsById[$originId])) {
                    $originsById[$originId] = $originRow;
                } else {
                    $existingExpiresAt = trim((string) ($originsById[$originId]['expires_at'] ?? ''));
                    $existingExpiresTimestamp = bloge_parse_remote_api_utc_timestamp($existingExpiresAt);
                    if ($originExpiresTimestamp !== null && ($existingExpiresTimestamp === null || $originExpiresTimestamp > $existingExpiresTimestamp)) {
                        $originsById[$originId] = $originRow;
                    }
                }
            }

            $normalizedOrigin = '';
            $originRaw = trim((string) ($originRow['origin'] ?? ''));
            if ($originRaw !== '') {
                try {
                    $normalizedOrigin = bloge_normalize_origin_url($originRaw);
                } catch (Throwable $exception) {
                    $normalizedOrigin = '';
                }
            }

            if ($normalizedOrigin !== '') {
                if (!isset($originsByValue[$normalizedOrigin])) {
                    $originsByValue[$normalizedOrigin] = $originRow;
                } else {
                    $existingByValueExpiresAt = trim((string) ($originsByValue[$normalizedOrigin]['expires_at'] ?? ''));
                    $existingByValueExpiresTimestamp = bloge_parse_remote_api_utc_timestamp($existingByValueExpiresAt);
                    if ($originExpiresTimestamp !== null && ($existingByValueExpiresTimestamp === null || $originExpiresTimestamp > $existingByValueExpiresTimestamp)) {
                        $originsByValue[$normalizedOrigin] = $originRow;
                    }
                }
            }
        }

        $remoteStatsCache[$userId] = [
            'origins_by_id' => $originsById,
            'origins_by_value' => $originsByValue,
        ];
    }

    $remoteStatsIndex = $remoteStatsCache[$userId] ?? null;
    if (!is_array($remoteStatsIndex)) {
        return '';
    }

    $originsById = (array) ($remoteStatsIndex['origins_by_id'] ?? []);
    $originsByValue = (array) ($remoteStatsIndex['origins_by_value'] ?? []);
    if ($originsById === [] && $originsByValue === []) {
        return '';
    }

    $planLinks = bloge_get_api_access_links_grouped_by_package($userId)[$planSlug] ?? [];
    $configuredPlanOrigin = bloge_get_api_plan_origin($user, $planSlug);
    if ($configuredPlanOrigin === '' && !empty($planLinks)) {
        $configuredPlanOrigin = trim((string) ($planLinks[0]['origin_url'] ?? ''));
    }

    $candidateOrigins = [];
    $registerCandidate = static function (array &$bucket, string $bucketKey, array $originRow): void {
        $candidateExpiresAt = trim((string) ($originRow['expires_at'] ?? ''));
        $candidateExpiresTimestamp = bloge_parse_remote_api_utc_timestamp($candidateExpiresAt);

        if (!isset($bucket[$bucketKey])) {
            $bucket[$bucketKey] = [
                'expires_at' => $candidateExpiresAt,
                'expires_timestamp' => $candidateExpiresTimestamp,
            ];
            return;
        }

        $existingTimestamp = $bucket[$bucketKey]['expires_timestamp'] ?? null;
        if ($candidateExpiresTimestamp !== null && ($existingTimestamp === null || $candidateExpiresTimestamp > $existingTimestamp)) {
            $bucket[$bucketKey] = [
                'expires_at' => $candidateExpiresAt,
                'expires_timestamp' => $candidateExpiresTimestamp,
            ];
        }
    };

    foreach ($planLinks as $planLink) {
        if (!is_array($planLink)) {
            continue;
        }

        $originId = (int) ($planLink['sport_allowed_origin_id'] ?? 0);
        if ($originId > 0 && isset($originsById[$originId]) && is_array($originsById[$originId])) {
            $registerCandidate($candidateOrigins, 'id:' . $originId, $originsById[$originId]);
        }

        $linkOrigin = trim((string) ($planLink['origin_url'] ?? ''));
        if ($linkOrigin === '') {
            continue;
        }

        try {
            $normalizedLinkOrigin = bloge_normalize_origin_url($linkOrigin);
        } catch (Throwable $exception) {
            $normalizedLinkOrigin = '';
        }

        if ($normalizedLinkOrigin !== '' && isset($originsByValue[$normalizedLinkOrigin]) && is_array($originsByValue[$normalizedLinkOrigin])) {
            $registerCandidate($candidateOrigins, 'origin:' . $normalizedLinkOrigin, $originsByValue[$normalizedLinkOrigin]);
        }
    }

    if ($configuredPlanOrigin !== '') {
        try {
            $normalizedConfiguredPlanOrigin = bloge_normalize_origin_url($configuredPlanOrigin);
        } catch (Throwable $exception) {
            $normalizedConfiguredPlanOrigin = '';
        }

        if ($normalizedConfiguredPlanOrigin !== '' && isset($originsByValue[$normalizedConfiguredPlanOrigin]) && is_array($originsByValue[$normalizedConfiguredPlanOrigin])) {
            $registerCandidate($candidateOrigins, 'configured-origin:' . $normalizedConfiguredPlanOrigin, $originsByValue[$normalizedConfiguredPlanOrigin]);
        }
    }

    $activeDirectPlanSlugs = array_values(array_filter(
        array_map(static fn($slug): string => trim((string) $slug), (array) ($user['api_package_slugs'] ?? [])),
        static fn(string $slug): bool => $slug !== ''
    ));
    $totalActiveApiLinks = count(bloge_get_api_access_links_for_user($userId));
    if (count(array_unique($activeDirectPlanSlugs)) <= 1 || $totalActiveApiLinks <= 1) {
        foreach ($originsById as $originId => $originRow) {
            if (!is_array($originRow)) {
                continue;
            }

            $registerCandidate($candidateOrigins, 'single-plan-origin:' . (int) $originId, $originRow);
        }
    }

    $selectedExpiresAt = '';
    $selectedExpiresTimestamp = null;
    foreach ($candidateOrigins as $candidateMeta) {
        if (!is_array($candidateMeta)) {
            continue;
        }

        $candidateExpiresAt = trim((string) ($candidateMeta['expires_at'] ?? ''));
        $candidateExpiresTimestamp = isset($candidateMeta['expires_timestamp']) && is_int($candidateMeta['expires_timestamp'])
            ? $candidateMeta['expires_timestamp']
            : null;
        if ($candidateExpiresAt === '') {
            continue;
        }

        if ($selectedExpiresAt === '') {
            $selectedExpiresAt = $candidateExpiresAt;
            $selectedExpiresTimestamp = $candidateExpiresTimestamp;
            continue;
        }

        if ($candidateExpiresTimestamp !== null && ($selectedExpiresTimestamp === null || $candidateExpiresTimestamp > $selectedExpiresTimestamp)) {
            $selectedExpiresAt = $candidateExpiresAt;
            $selectedExpiresTimestamp = $candidateExpiresTimestamp;
        }
    }

    return $selectedExpiresAt;
}

function bloge_plan_type_from_api_package(array $plan): string
{
    return bloge_normalize_api_package_theme((string) ($plan['theme'] ?? 'pro')) === 'free' ? 'free' : 'premium';
}

function bloge_save_api_access_link(
    int $userId,
    string $apiPackageSlug,
    string $origin,
    array $payload,
    ?int $linkId = null,
    string $apiLabel = '',
    string $resourceRef = '',
    array $filters = []
): array
{
    $pdo = bloge_db();
    $existing = $linkId !== null && $linkId > 0
        ? bloge_get_api_access_link_by_id($userId, $linkId)
        : null;
    $normalizedLabel = trim($apiLabel);
    if ($normalizedLabel === '') {
        $normalizedLabel = trim((string) ($payload['key_name'] ?? 'API Key'));
    }
    $normalizedResourceRef = trim($resourceRef);
    if ($normalizedResourceRef === '') {
        $normalizedResourceRef = trim((string) ($existing['resource_ref'] ?? ''));
    }
    if ($normalizedResourceRef === '') {
        $normalizedResourceRef = bloge_generate_api_resource_ref();
    }

    $normalizedFilters = bloge_normalize_api_access_filters($filters);

    if ($existing !== null) {
        $statement = $pdo->prepare(
            'UPDATE api_access_links
             SET resource_ref = :resource_ref,
                 api_label = :api_label,
                 origin_url = :origin_url,
                 sport_api_key_id = :sport_api_key_id,
                 sport_api_key = :sport_api_key,
                 sport_allowed_origin_id = :sport_allowed_origin_id,
                 sport_plan_type = :sport_plan_type,
                 sport_key_name = :sport_key_name,
                 allowed_country_names = :allowed_country_names,
                 allowed_league_ids = :allowed_league_ids,
                 restrict_country_scope = :restrict_country_scope,
                 restrict_league_scope = :restrict_league_scope,
                 status = :status,
                 deleted_at = NULL,
                 last_synced_at = NOW()
             WHERE id = :id'
        );
        $statement->execute([
            'id' => (int) ($existing['id'] ?? 0),
            'resource_ref' => $normalizedResourceRef,
            'api_label' => $normalizedLabel,
            'origin_url' => $origin,
            'sport_api_key_id' => (int) ($payload['key_id'] ?? 0),
            'sport_api_key' => (string) ($payload['api_key'] ?? ''),
            'sport_allowed_origin_id' => (int) ($payload['allowed_origin_id'] ?? 0),
            'sport_plan_type' => (string) ($payload['plan_type'] ?? 'free'),
            'sport_key_name' => (string) ($payload['key_name'] ?? ''),
            'allowed_country_names' => bloge_encode_string_list($normalizedFilters['allowed_country_names']),
            'allowed_league_ids' => bloge_encode_int_list($normalizedFilters['allowed_league_ids']),
            'restrict_country_scope' => $normalizedFilters['restrict_country_scope'] ? 1 : 0,
            'restrict_league_scope' => $normalizedFilters['restrict_league_scope'] ? 1 : 0,
            'status' => 'active',
        ]);

        return bloge_get_api_access_link_by_id($userId, (int) ($existing['id'] ?? 0)) ?? [];
    }

    $statement = $pdo->prepare(
        'INSERT INTO api_access_links (
            user_id,
            api_package_slug,
            resource_ref,
            api_label,
            origin_url,
            sport_api_key_id,
            sport_api_key,
            sport_allowed_origin_id,
            sport_plan_type,
            sport_key_name,
            allowed_country_names,
            allowed_league_ids,
            restrict_country_scope,
            restrict_league_scope,
            status,
            last_synced_at
        ) VALUES (
            :user_id,
            :api_package_slug,
            :resource_ref,
            :api_label,
            :origin_url,
            :sport_api_key_id,
            :sport_api_key,
            :sport_allowed_origin_id,
            :sport_plan_type,
            :sport_key_name,
            :allowed_country_names,
            :allowed_league_ids,
            :restrict_country_scope,
            :restrict_league_scope,
            :status,
            NOW()
        )'
    );

    $statement->execute([
        'user_id' => $userId,
        'api_package_slug' => $apiPackageSlug,
        'resource_ref' => $normalizedResourceRef,
        'api_label' => $normalizedLabel,
        'origin_url' => $origin,
        'sport_api_key_id' => (int) ($payload['key_id'] ?? 0),
        'sport_api_key' => (string) ($payload['api_key'] ?? ''),
        'sport_allowed_origin_id' => (int) ($payload['allowed_origin_id'] ?? 0),
        'sport_plan_type' => (string) ($payload['plan_type'] ?? 'free'),
        'sport_key_name' => (string) ($payload['key_name'] ?? ''),
        'allowed_country_names' => bloge_encode_string_list($normalizedFilters['allowed_country_names']),
        'allowed_league_ids' => bloge_encode_int_list($normalizedFilters['allowed_league_ids']),
        'restrict_country_scope' => $normalizedFilters['restrict_country_scope'] ? 1 : 0,
        'restrict_league_scope' => $normalizedFilters['restrict_league_scope'] ? 1 : 0,
        'status' => 'active',
    ]);

    return bloge_get_api_access_link_by_id($userId, (int) $pdo->lastInsertId()) ?? [];
}

function bloge_provision_sport_api_access(
    array $user,
    string $apiPackageSlug,
    string $origin,
    string $apiLabel = '',
    ?int $linkId = null,
    array $filters = []
): array
{
    $plan = bloge_find_api_package_by_slug($apiPackageSlug, true);
    if ($plan === null) {
        throw new InvalidArgumentException('The selected API package was not found.');
    }

    if (!bloge_user_has_api_package($user, $apiPackageSlug)) {
        throw new RuntimeException('This user does not own the selected API package.');
    }

    $normalizedOrigin = bloge_normalize_origin_url($origin);
    $existingLink = $linkId !== null && $linkId > 0
        ? bloge_get_api_access_link_by_id((int) ($user['id'] ?? 0), $linkId)
        : null;
    $normalizedLabel = trim($apiLabel);
    if ($normalizedLabel === '') {
        $normalizedLabel = trim((string) ($existingLink['api_label'] ?? ''));
    }
    if ($normalizedLabel === '') {
        $normalizedLabel = trim((string) ($plan['name'] ?? 'API Key'));
    }
    $resourceRef = trim((string) ($existingLink['resource_ref'] ?? ''));
    if ($resourceRef === '') {
        $resourceRef = bloge_generate_api_resource_ref();
    }

    $normalizedFilters = bloge_normalize_api_access_filters($filters);
    $billingProfile = bloge_get_api_package_billing_profile($plan);
    $subscriptionWindow = bloge_get_api_package_effective_expiration_details($user, (string) ($plan['slug'] ?? ''));
    $subscriptionExpiresAt = !empty($billingProfile['provider_managed_expiration'])
        ? ''
        : (string) ($subscriptionWindow['expires_at'] ?? '');
    if (empty($billingProfile['provider_managed_expiration'])) {
        $remoteSubscriptionExpiresAt = bloge_get_remote_api_package_expiration($user, (string) ($plan['slug'] ?? ''));
        $localSubscriptionTimestamp = $subscriptionExpiresAt !== '' ? strtotime($subscriptionExpiresAt) : false;
        $remoteSubscriptionTimestamp = bloge_parse_remote_api_utc_timestamp($remoteSubscriptionExpiresAt);
        if ($remoteSubscriptionTimestamp !== null && ($localSubscriptionTimestamp === false || $remoteSubscriptionTimestamp > $localSubscriptionTimestamp)) {
            $subscriptionExpiresAt = $remoteSubscriptionExpiresAt;
        }
    }

    $response = bloge_sport_internal_request('provision_api_key', [
        'owner_platform' => 'bloge',
        'owner_user_id' => (int) ($user['id'] ?? 0),
        'owner_email' => (string) ($user['email'] ?? ''),
        'owner_name' => (string) ($user['name'] ?? ''),
        'owner_plan_slug' => (string) ($plan['slug'] ?? ''),
        'owner_plan_name' => (string) ($plan['name'] ?? ''),
        'owner_resource_id' => $resourceRef,
        'existing_key_id' => (int) ($existingLink['sport_api_key_id'] ?? 0),
        'plan_type' => bloge_plan_type_from_api_package($plan),
        'subscription_expires_at' => $subscriptionExpiresAt,
        'origin' => $normalizedOrigin,
        'key_name' => $normalizedLabel,
        'allowed_country_names' => $normalizedFilters['allowed_country_names'],
        'allowed_league_ids' => $normalizedFilters['allowed_league_ids'],
        'restrict_country_scope' => $normalizedFilters['restrict_country_scope'] ? 1 : 0,
        'restrict_league_scope' => $normalizedFilters['restrict_league_scope'] ? 1 : 0,
    ]);

    $link = bloge_save_api_access_link(
        (int) ($user['id'] ?? 0),
        (string) ($plan['slug'] ?? ''),
        $normalizedOrigin,
        $response,
        $linkId,
        $normalizedLabel,
        $resourceRef,
        $normalizedFilters
    );

    return [
        'link' => $link,
        'remote' => $response,
    ];
}

function bloge_sync_remote_api_access_for_package(array $user, string $apiPackageSlug): void
{
    $userId = (int) ($user['id'] ?? 0);
    $planSlug = trim($apiPackageSlug);
    if ($userId <= 0 || $planSlug === '') {
        return;
    }

    if (!bloge_user_has_api_package($user, $planSlug)) {
        return;
    }

    $fallbackOrigin = bloge_get_api_plan_origin($user, $planSlug);
    foreach (bloge_get_api_access_links_for_user($userId) as $link) {
        if (trim((string) ($link['api_package_slug'] ?? '')) !== $planSlug) {
            continue;
        }

        $origin = trim((string) ($link['origin_url'] ?? ''));
        if ($origin === '') {
            $origin = $fallbackOrigin;
        }

        if ($origin === '') {
            continue;
        }

        try {
            bloge_provision_sport_api_access(
                $user,
                $planSlug,
                $origin,
                (string) ($link['api_label'] ?? ''),
                (int) ($link['id'] ?? 0),
                [
                    'allowed_country_names' => (array) ($link['allowed_country_names'] ?? []),
                    'allowed_league_ids' => (array) ($link['allowed_league_ids'] ?? []),
                    'restrict_country_scope' => !empty($link['restrict_country_scope']) ? 1 : 0,
                    'restrict_league_scope' => !empty($link['restrict_league_scope']) ? 1 : 0,
                ]
            );
        } catch (Throwable $exception) {
            error_log(
                'Unable to sync remote API expiration for user #' . $userId
                . ' and package "' . $planSlug . '": ' . $exception->getMessage()
            );
        }
    }
}

function bloge_delete_sport_api_access(array $user, int $linkId): array
{
    $userId = (int) ($user['id'] ?? 0);
    if ($userId <= 0) {
        throw new InvalidArgumentException('A valid user is required.');
    }

    $existingLink = bloge_get_api_access_link_by_id($userId, $linkId);
    if ($existingLink === null || ($existingLink['status'] ?? '') === 'deleted') {
        throw new InvalidArgumentException('The selected API entry was not found.');
    }

    bloge_sport_internal_request('delete_api_key', [
        'owner_platform' => 'bloge',
        'owner_user_id' => $userId,
        'owner_resource_id' => (string) ($existingLink['resource_ref'] ?? ''),
        'existing_key_id' => (int) ($existingLink['sport_api_key_id'] ?? 0),
    ]);

    $statement = bloge_db()->prepare(
        'DELETE FROM api_access_links
         WHERE id = :id
           AND user_id = :user_id
         LIMIT 1'
    );
    $statement->execute([
        'id' => $linkId,
        'user_id' => $userId,
    ]);

    return $existingLink;
}

function bloge_activate_and_provision_api_package(
    array $user,
    string $apiPackageSlug,
    string $origin,
    string $apiLabel = '',
    ?int $linkId = null,
    array $filters = []
): array
{
    $userId = (int) ($user['id'] ?? 0);
    if ($userId <= 0) {
        throw new InvalidArgumentException('A valid user is required.');
    }

    $freshUser = bloge_find_user_by_id($userId);
    if ($freshUser === null) {
        throw new InvalidArgumentException('The selected user was not found.');
    }

    if (!bloge_user_has_api_package($freshUser, $apiPackageSlug)) {
        throw new RuntimeException('This user does not own the selected API package.');
    }

    return bloge_provision_sport_api_access($freshUser, $apiPackageSlug, $origin, $apiLabel, $linkId, $filters);
}

function bloge_get_sport_api_stats_for_user(array $user, string $ownerPlanSlug = ''): array
{
    $userId = (int) ($user['id'] ?? 0);
    if ($userId <= 0) {
        return [
            'summary' => [
                'total_keys' => 0,
                'active_keys' => 0,
                'total_requests' => 0,
                'requests_24h' => 0,
                'last_used_at' => '',
            ],
            'keys' => [],
            'countries' => [],
            'endpoints' => [],
            'recent_requests' => [],
        ];
    }

    return bloge_sport_internal_request('get_user_api_stats', [
        'owner_platform' => 'bloge',
        'owner_user_id' => $userId,
        'owner_plan_slug' => trim($ownerPlanSlug),
    ]);
}

function bloge_get_sport_api_filter_catalog(): array
{
    $data = bloge_sport_internal_request('get_api_filters_catalog', []);

    return [
        'countries' => array_values(array_filter((array) ($data['countries'] ?? []), 'is_array')),
        'leagues' => array_values(array_filter((array) ($data['leagues'] ?? []), 'is_array')),
    ];
}

function bloge_get_user_rating(int $userId, string $packageSlug): int
{
    $stmt = bloge_db()->prepare('SELECT rating FROM package_ratings WHERE user_id = ? AND package_slug = ?');
    $stmt->execute([$userId, $packageSlug]);
    $rating = $stmt->fetchColumn();
    return $rating !== false ? (int) $rating : 0;
}

function bloge_save_package_rating(int $userId, string $packageSlug, int $rating): void
{
    if ($rating < 1 || $rating > 5) {
        throw new InvalidArgumentException('Rating must be between 1 and 5.');
    }

    $pdo = bloge_db();
    $stmt = $pdo->prepare('INSERT INTO package_ratings (user_id, package_slug, rating) 
                           VALUES (:user_id, :package_slug, :rating) 
                           ON DUPLICATE KEY UPDATE rating = VALUES(rating)');
    $stmt->execute([
        'user_id' => $userId,
        'package_slug' => $packageSlug,
        'rating' => $rating
    ]);
}

function bloge_get_package_average_rating(string $slug, string $fallback = '5.0'): string
{
    $stmt = bloge_db()->prepare('SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM package_ratings WHERE package_slug = ?');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    
    if ($row && (int)$row['total'] > 0) {
        return number_format((float)$row['avg_rating'], 1);
    }
    
    return $fallback;
}

/**
 * Normalize a package row from database shape to app shape.
 */
function bloge_map_package_row(array $row): array
{
    $slug = (string) ($row['slug'] ?? '');
    $seedRating = (string) ($row['rating'] ?? '5.0');
    
    return [
        'id' => (int) ($row['id'] ?? 0),
        'slug' => $slug,
        'name' => (string) ($row['name'] ?? ''),
        'category' => (string) ($row['category'] ?? ''),
        'price' => (string) ($row['price'] ?? ''),
        'rating' => bloge_get_package_average_rating($slug, $seedRating),
        'downloads' => (string) ($row['downloads'] ?? '0'),
        'updated' => (string) ($row['updated_label'] ?? 'Updated now'),
        'summary' => (string) ($row['summary'] ?? ''),
        'image' => (string) ($row['image_path'] ?? ''),
        'image_path' => (string) ($row['image_path'] ?? ''),
        'template_type' => bloge_normalize_package_type((string) ($row['template_type'] ?? 'blogger')),
        'xml_path' => (string) ($row['xml_path'] ?? ''),
        'project_path' => (string) ($row['project_path'] ?? ''),
        'gallery_images' => bloge_decode_string_list($row['gallery_images'] ?? '[]'),
        'is_active' => ((int) ($row['is_active'] ?? 1)) === 1,
        'created_at' => (string) ($row['created_at'] ?? ''),
    ];
}

function bloge_load_packages(bool $onlyActive = true): array
{
    $query = 'SELECT * FROM packages';
    if ($onlyActive) {
        $query .= ' WHERE is_active = 1';
    }
    $query .= ' ORDER BY id ASC';

    $statement = bloge_db()->query($query);

    return array_map('bloge_map_package_row', $statement->fetchAll());
}

function bloge_find_package_by_slug(string $slug): ?array
{
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }

    $statement = bloge_db()->prepare('SELECT * FROM packages WHERE slug = :slug LIMIT 1');
    $statement->execute(['slug' => $slug]);
    $row = $statement->fetch();

    if (!is_array($row)) {
        return null;
    }

    $package = bloge_map_package_row($row);

    return ($package['is_active'] ?? false) ? $package : null;
}

function bloge_slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/i', '-', $value);
    $value = trim((string) $value, '-');

    return $value !== '' ? $value : 'package-' . date('Ymd-His');
}

function bloge_normalize_package_type(string $value): string
{
    return strtolower(trim($value)) === 'wordpress' ? 'wordpress' : 'blogger';
}

function bloge_package_type_label(string $type): string
{
    return bloge_normalize_package_type($type) === 'wordpress' ? 'WordPress' : 'Blogger';
}

function bloge_package_is_wordpress(array $package): bool
{
    return bloge_normalize_package_type((string) ($package['template_type'] ?? 'blogger')) === 'wordpress';
}

function bloge_package_is_blogger(array $package): bool
{
    return !bloge_package_is_wordpress($package);
}

/**
 * Recursively find the first index.html or index.php file in a directory.
 */
function bloge_find_index_file(string $directory): ?string
{
    if (!is_dir($directory)) {
        return null;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $filename = strtolower($file->getFilename());
            if ($filename === 'index.html' || $filename === 'index.php' || $filename === 'index.htm') {
                return $file->getPathname();
            }
        }
    }

    return null;
}

/**
 * Get the preview URL for a package.
 */
function bloge_get_preview_url(array $package): string
{
    $slug = (string) ($package['slug'] ?? '');
    
    if (bloge_package_is_wordpress($package)) {
        $projectPath = (string) ($package['project_path'] ?? '');
        $resolvedPath = bloge_resolve_package_storage_path($projectPath);
        
        if ($resolvedPath && is_dir($resolvedPath)) {
            $indexPath = bloge_find_index_file($resolvedPath);
            if ($indexPath) {
                // Get relative path from project root
                $relativeIndex = ltrim(substr($indexPath, strlen($resolvedPath)), DIRECTORY_SEPARATOR);
                $relativeIndex = str_replace(DIRECTORY_SEPARATOR, '/', $relativeIndex);
                
                return bloge_url('serve-project.php/' . urlencode($slug) . '/' . ltrim($relativeIndex, '/'));
            }
        }
        
        // Fallback if no index found
        return bloge_url('details.php?slug=' . urlencode($slug) . '&error=no_preview');
    }

    return bloge_url('preview.php?slug=' . urlencode($slug));
}

function bloge_workspace_root(): string
{
    return realpath(dirname(__DIR__)) ?: dirname(__DIR__);
}

function bloge_private_storage_root(): string
{
    static $resolvedRoot = null;

    if (is_string($resolvedRoot) && $resolvedRoot !== '') {
        return $resolvedRoot;
    }

    $storageRoot = dirname(dirname(dirname(__DIR__))) . DIRECTORY_SEPARATOR . 'bloge-storage';
    if (!is_dir($storageRoot) && !mkdir($storageRoot, 0775, true) && !is_dir($storageRoot)) {
        throw new RuntimeException('Unable to create the private storage directory.');
    }

    $resolvedRoot = realpath($storageRoot) ?: $storageRoot;

    return $resolvedRoot;
}

function bloge_ensure_directory_exists(string $absolutePath, string $errorMessage): void
{
    if (!is_dir($absolutePath) && !mkdir($absolutePath, 0775, true) && !is_dir($absolutePath)) {
        throw new RuntimeException($errorMessage);
    }
}

function bloge_normalize_uploaded_file_list(?array $uploadedFiles): array
{
    if (!is_array($uploadedFiles) || !isset($uploadedFiles['name'])) {
        return [];
    }

    if (!is_array($uploadedFiles['name'])) {
        return [$uploadedFiles];
    }

    $normalized = [];
    $total = count($uploadedFiles['name']);

    for ($index = 0; $index < $total; $index++) {
        $normalized[] = [
            'name' => (string) ($uploadedFiles['name'][$index] ?? ''),
            'type' => (string) ($uploadedFiles['type'][$index] ?? ''),
            'tmp_name' => (string) ($uploadedFiles['tmp_name'][$index] ?? ''),
            'error' => (int) ($uploadedFiles['error'][$index] ?? UPLOAD_ERR_NO_FILE),
            'size' => (int) ($uploadedFiles['size'][$index] ?? 0),
            'full_path' => (string) ($uploadedFiles['full_path'][$index] ?? ($uploadedFiles['name'][$index] ?? '')),
        ];
    }

    return $normalized;
}

function bloge_sanitize_uploaded_relative_path(string $path): string
{
    $normalized = str_replace('\\', '/', trim($path));
    $normalized = preg_replace('#^[A-Za-z]:/#', '', $normalized);
    $segments = array_filter(
        explode('/', $normalized),
        static fn(string $segment): bool => $segment !== '' && $segment !== '.' && $segment !== '..'
    );
    $safePath = implode('/', $segments);

    return ltrim($safePath, '/');
}

function bloge_store_package_image_upload(array $imageFile, string $slug, string $suffix): array
{
    $imageError = (int) ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($imageError !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException(bloge_upload_error_message($imageError, 'package image', 6 * 1024 * 1024));
    }

    $imageTmpPath = (string) ($imageFile['tmp_name'] ?? '');
    if ($imageTmpPath === '' || !is_uploaded_file($imageTmpPath)) {
        throw new InvalidArgumentException('The uploaded package image is invalid.');
    }

    $imageSize = bloge_uploaded_file_size_bytes($imageFile);
    if ($imageSize <= 0) {
        throw new InvalidArgumentException('The selected package image file is empty.');
    }

    if ($imageSize > 6 * 1024 * 1024) {
        throw new InvalidArgumentException('Package image must be smaller than 6 MB.');
    }

    $imageOriginalName = (string) ($imageFile['name'] ?? 'package-image');
    $imageExtension = strtolower(pathinfo($imageOriginalName, PATHINFO_EXTENSION));
    $allowedImageMimeByExtension = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ];

    if (!isset($allowedImageMimeByExtension[$imageExtension])) {
        throw new InvalidArgumentException('Package image must be PNG, JPG, GIF, or WEBP.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedImageMime = (string) $finfo->file($imageTmpPath);
    if ($detectedImageMime !== $allowedImageMimeByExtension[$imageExtension]) {
        throw new InvalidArgumentException('The uploaded image format does not match the file extension.');
    }

    $imagesDirRelative = 'uploads/packages/images';
    $imagesDirAbsolute = bloge_workspace_root() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'packages' . DIRECTORY_SEPARATOR . 'images';
    bloge_ensure_directory_exists($imagesDirAbsolute, 'Unable to create package image directory.');

    $imageFileName = $slug . '-' . $suffix . '.' . $imageExtension;
    $imageAbsolutePath = $imagesDirAbsolute . DIRECTORY_SEPARATOR . $imageFileName;
    if (!move_uploaded_file($imageTmpPath, $imageAbsolutePath)) {
        throw new RuntimeException('Unable to save package image on the server.');
    }

    return [
        'absolute_path' => $imageAbsolutePath,
        'relative_path' => $imagesDirRelative . '/' . $imageFileName,
    ];
}

function bloge_store_blogger_xml_upload(array $xmlFile, string $slug, string $suffix): array
{
    $xmlError = (int) ($xmlFile['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($xmlError !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException(bloge_upload_error_message($xmlError, 'package XML', 12 * 1024 * 1024));
    }

    $xmlTmpPath = (string) ($xmlFile['tmp_name'] ?? '');
    if ($xmlTmpPath === '' || !is_uploaded_file($xmlTmpPath)) {
        throw new InvalidArgumentException('The uploaded XML file is invalid.');
    }

    $xmlSize = bloge_uploaded_file_size_bytes($xmlFile);
    if ($xmlSize <= 0) {
        throw new InvalidArgumentException('The selected package XML file is empty.');
    }

    if ($xmlSize > 12 * 1024 * 1024) {
        throw new InvalidArgumentException('Package XML must be smaller than 12 MB.');
    }

    $xmlOriginalName = (string) ($xmlFile['name'] ?? 'package.xml');
    $xmlExtension = strtolower(pathinfo($xmlOriginalName, PATHINFO_EXTENSION));
    if ($xmlExtension !== 'xml') {
        throw new InvalidArgumentException('Package file must be an XML file.');
    }

    $xmlSample = (string) file_get_contents($xmlTmpPath, false, null, 0, 2048);
    if ($xmlSample === '' || strpos(ltrim($xmlSample), '<') !== 0) {
        throw new InvalidArgumentException('The uploaded XML file does not look like a valid XML document.');
    }

    $xmlDirRelative = 'uploads/packages/xml';
    $xmlDirAbsolute = bloge_workspace_root() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'packages' . DIRECTORY_SEPARATOR . 'xml';
    bloge_ensure_directory_exists($xmlDirAbsolute, 'Unable to create package XML directory.');

    $xmlFileName = $slug . '-' . $suffix . '.xml';
    $xmlAbsolutePath = $xmlDirAbsolute . DIRECTORY_SEPARATOR . $xmlFileName;
    if (!move_uploaded_file($xmlTmpPath, $xmlAbsolutePath)) {
        throw new RuntimeException('Unable to save package XML on the server.');
    }

    return [
        'absolute_path' => $xmlAbsolutePath,
        'relative_path' => $xmlDirRelative . '/' . $xmlFileName,
    ];
}

function bloge_store_wordpress_project_upload(?array $projectFiles, string $slug, string $suffix): array
{
    $normalizedFiles = bloge_normalize_uploaded_file_list($projectFiles);
    if ($normalizedFiles === []) {
        throw new InvalidArgumentException('Please select a WordPress project folder.');
    }

    $allowedExtensions = [
        'php', 'html', 'htm', 'css', 'scss', 'sass', 'js', 'mjs', 'json', 'txt', 'md',
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'bmp',
        'woff', 'woff2', 'ttf', 'otf', 'eot', 'map',
        'xml', 'po', 'mo',
    ];

    $projectRelativePath = 'uploads/packages/wordpress/' . $slug . '-' . $suffix;
    $projectAbsolutePath = bloge_workspace_root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $projectRelativePath);
    bloge_ensure_directory_exists($projectAbsolutePath, 'Unable to create the WordPress project directory.');

    $movedFiles = [];
    $storedFileCount = 0;

    try {
        foreach ($normalizedFiles as $file) {
            $fileError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($fileError === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($fileError !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('One of the selected WordPress files could not be uploaded.');
            }

            $tmpPath = (string) ($file['tmp_name'] ?? '');
            if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
                throw new InvalidArgumentException('One of the selected WordPress files is invalid.');
            }

            $fileSize = (int) ($file['size'] ?? 0);
            if ($fileSize <= 0 || $fileSize > 20 * 1024 * 1024) {
                throw new InvalidArgumentException('Each WordPress project file must be smaller than 20 MB.');
            }

            $relativePath = bloge_sanitize_uploaded_relative_path((string) ($file['full_path'] ?? $file['name'] ?? ''));
            if ($relativePath === '') {
                $relativePath = bloge_sanitize_uploaded_relative_path((string) ($file['name'] ?? ''));
            }
            if ($relativePath === '') {
                throw new InvalidArgumentException('A WordPress project file is missing a valid name.');
            }

            $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
            if ($extension === '' || !in_array($extension, $allowedExtensions, true)) {
                throw new InvalidArgumentException('WordPress project files must be web assets such as PHP, HTML, CSS, JS, JSON, fonts, or images.');
            }

            $relativeDirectory = pathinfo($relativePath, PATHINFO_DIRNAME);
            $relativeDirectory = $relativeDirectory === '.' ? '' : $relativeDirectory;
            $targetDirectory = $projectAbsolutePath;
            if ($relativeDirectory !== '') {
                $targetDirectory .= DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);
                bloge_ensure_directory_exists($targetDirectory, 'Unable to create one of the WordPress project folders.');
            }

            $targetAbsolutePath = $projectAbsolutePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            if (!move_uploaded_file($tmpPath, $targetAbsolutePath)) {
                throw new RuntimeException('Unable to store one of the WordPress project files.');
            }

            $movedFiles[] = $targetAbsolutePath;
            $storedFileCount++;
        }

        if ($storedFileCount === 0) {
            throw new InvalidArgumentException('Please select at least one WordPress project file.');
        }
    } catch (Throwable $exception) {
        if (is_dir($projectAbsolutePath)) {
            bloge_delete_directory_tree($projectAbsolutePath);
        } else {
            foreach ($movedFiles as $movedFile) {
                @unlink($movedFile);
            }
        }
        throw $exception;
    }

    return [
        'relative_path' => $projectRelativePath,
        'absolute_path' => $projectAbsolutePath,
        'file_count' => $storedFileCount,
    ];
}

function bloge_store_gallery_images_upload(?array $files, string $slug, string $suffix): array
{
    if (!is_array($files) || empty($files['name'][0])) {
        return [];
    }

    $storedPaths = [];
    $count = count($files['name']);

    for ($i = 0; $i < $count; $i++) {
        $error = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) continue;

        $tmpPath = (string) ($files['tmp_name'][$i] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) continue;

        $size = (int) ($files['size'][$i] ?? 0);
        if ($size <= 0 || $size > 6 * 1024 * 1024) continue;

        $originalName = (string) ($files['name'][$i] ?? 'gallery-image');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

        if (!in_array($extension, $allowedExtensions, true)) continue;

        $imagesDirRelative = 'uploads/packages/gallery';
        $imagesDirAbsolute = bloge_workspace_root() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'packages' . DIRECTORY_SEPARATOR . 'gallery';
        bloge_ensure_directory_exists($imagesDirAbsolute, 'Unable to create gallery directory.');

        $fileName = $slug . '-gallery-' . $i . '-' . $suffix . '.' . $extension;
        $absolutePath = $imagesDirAbsolute . DIRECTORY_SEPARATOR . $fileName;

        if (move_uploaded_file($tmpPath, $absolutePath)) {
            $storedPaths[] = $imagesDirRelative . '/' . $fileName;
        }
    }

    return $storedPaths;
}

function bloge_create_package(array $payload, ?array $imageFile, ?array $xmlFile, ?array $projectFiles = null, ?array $galleryFiles = null): array
{
    $name = trim((string) ($payload['name'] ?? ''));
    $category = trim((string) ($payload['category'] ?? ''));
    $price = trim((string) ($payload['price'] ?? ''));
    $summary = trim((string) ($payload['summary'] ?? ''));
    $rating = trim((string) ($payload['rating'] ?? '5.0'));
    $downloads = trim((string) ($payload['downloads'] ?? '0'));
    $updatedLabel = trim((string) ($payload['updated_label'] ?? 'Updated now'));
    $slugSeed = trim((string) ($payload['slug'] ?? ''));
    $templateType = bloge_normalize_package_type((string) ($payload['template_type'] ?? 'blogger'));
    $slug = bloge_slugify($slugSeed !== '' ? $slugSeed : $name);

    if ($name === '' || $category === '' || $price === '' || $summary === '') {
        throw new InvalidArgumentException('Name, category, price, and summary are required.');
    }

    if (bloge_find_package_by_slug($slug) !== null) {
        throw new InvalidArgumentException('A package with this slug already exists.');
    }

    if (!is_array($imageFile)) {
        throw new InvalidArgumentException('Please upload a package image.');
    }

    $suffix = date('YmdHis') . '-' . bin2hex(random_bytes(4));
    $storedImage = bloge_store_package_image_upload($imageFile, $slug, $suffix);
    $imageRelativePath = (string) ($storedImage['relative_path'] ?? '');
    $xmlRelativePath = '';
    $projectRelativePath = '';
    $galleryPaths = [];

    try {
        $galleryPaths = bloge_store_gallery_images_upload($galleryFiles, $slug, $suffix);
        
        if ($templateType === 'wordpress') {
            $storedProject = bloge_store_wordpress_project_upload($projectFiles, $slug, $suffix);
            $projectRelativePath = (string) ($storedProject['relative_path'] ?? '');
        } else {
            if (!is_array($xmlFile)) {
                throw new InvalidArgumentException('Please upload a Blogger XML file.');
            }

            $storedXml = bloge_store_blogger_xml_upload($xmlFile, $slug, $suffix);
            $xmlRelativePath = (string) ($storedXml['relative_path'] ?? '');
        }
    } catch (Throwable $exception) {
        bloge_delete_package_local_file($imageRelativePath);
        foreach ($galleryPaths as $gp) bloge_delete_package_local_file($gp);
        throw $exception;
    }

    try {
        $statement = bloge_db()->prepare(
            'INSERT INTO packages (
                slug, name, category, price, rating, downloads, updated_label, summary, image_path, template_type, xml_path, project_path, gallery_images, is_active
            ) VALUES (
                :slug, :name, :category, :price, :rating, :downloads, :updated_label, :summary, :image_path, :template_type, :xml_path, :project_path, :gallery_images, 1
            )'
        );
        $statement->execute([
            'slug' => $slug,
            'name' => $name,
            'category' => $category,
            'price' => $price,
            'rating' => $rating,
            'downloads' => $downloads,
            'updated_label' => $updatedLabel,
            'summary' => $summary,
            'image_path' => $imageRelativePath,
            'template_type' => $templateType,
            'xml_path' => $xmlRelativePath,
            'project_path' => $projectRelativePath,
            'gallery_images' => json_encode($galleryPaths, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    } catch (Throwable $exception) {
        bloge_delete_package_local_file($imageRelativePath);
        bloge_delete_package_local_file($xmlRelativePath);
        bloge_delete_package_local_file($projectRelativePath);
        foreach ($galleryPaths as $gp) bloge_delete_package_local_file($gp);
        
        if ($exception instanceof PDOException && (string) $exception->getCode() === '23000') {
            throw new InvalidArgumentException('A package with this slug already exists.');
        }
        throw new RuntimeException('Unable to create package record in the database.');
    }

    $package = bloge_find_package_by_slug($slug);
    if ($package === null) {
        throw new RuntimeException('Package created but could not be reloaded.');
    }

    return $package;
}

function bloge_update_package(string $slug, array $payload, ?array $imageFile = null, ?array $xmlFile = null, ?array $projectFiles = null, ?array $galleryFiles = null): array
{
    $package = bloge_find_package_by_slug($slug);
    if ($package === null) {
        throw new InvalidArgumentException('Package not found.');
    }

    $fields = [];
    $params = ['slug' => $slug];
    $editable = ['name', 'category', 'price', 'summary', 'rating', 'downloads', 'updated_label'];

    foreach ($editable as $key) {
        if (array_key_exists($key, $payload)) {
            $val = trim((string) $payload[$key]);
            if ($val !== '') {
                $fields[] = "$key = :$key";
                $params[$key] = $val;
            }
        }
    }

    $suffix = date('YmdHis') . '-' . bin2hex(random_bytes(4));

    // Handle Image Update
    if (
        is_array($imageFile)
        && (
            (int) ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            || !empty($imageFile['tmp_name'])
            || !empty($imageFile['name'])
        )
    ) {
        $storedImage = bloge_store_package_image_upload($imageFile, $slug, $suffix);
        $imageRelativePath = (string) ($storedImage['relative_path'] ?? '');
        if ($imageRelativePath !== '') {
            // Delete old image
            if (!empty($package['image_path'])) {
                bloge_delete_package_local_file($package['image_path']);
            }
            $fields[] = "image_path = :image_path";
            $params['image_path'] = $imageRelativePath;
        }
    }

    // Handle Gallery Update
    if (is_array($galleryFiles) && !empty($galleryFiles['name'][0])) {
        $galleryPaths = bloge_store_gallery_images_upload($galleryFiles, $slug, $suffix);
        if (!empty($galleryPaths)) {
            // Delete old gallery
            if (!empty($package['gallery_images'])) {
                $oldGallery = json_decode((string)$package['gallery_images'], true);
                if (is_array($oldGallery)) {
                    foreach ($oldGallery as $oldGp) bloge_delete_package_local_file($oldGp);
                }
            }
            $fields[] = "gallery_images = :gallery_images";
            $params['gallery_images'] = json_encode($galleryPaths, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
    }

    // Handle Package File Update
    $templateType = (string)($package['template_type'] ?? 'blogger');
    if ($templateType === 'wordpress') {
        if (is_array($projectFiles) && !empty($projectFiles['name'][0])) {
            $storedProject = bloge_store_wordpress_project_upload($projectFiles, $slug, $suffix);
            $projectRelativePath = (string) ($storedProject['relative_path'] ?? '');
            if ($projectRelativePath !== '') {
                if (!empty($package['project_path'])) {
                    bloge_delete_package_local_file($package['project_path']);
                }
                $fields[] = "project_path = :project_path";
                $params['project_path'] = $projectRelativePath;
            }
        }
    } else {
        if (
            is_array($xmlFile)
            && (
                (int) ($xmlFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
                || !empty($xmlFile['tmp_name'])
                || !empty($xmlFile['name'])
            )
        ) {
            $storedXml = bloge_store_blogger_xml_upload($xmlFile, $slug, $suffix);
            $xmlRelativePath = (string) ($storedXml['relative_path'] ?? '');
            if ($xmlRelativePath !== '') {
                if (!empty($package['xml_path'])) {
                    bloge_delete_package_local_file($package['xml_path']);
                }
                $fields[] = "xml_path = :xml_path";
                $params['xml_path'] = $xmlRelativePath;
            }
        }
    }

    if ($fields === []) {
        return $package;
    }

    $sql = 'UPDATE packages SET ' . implode(', ', $fields) . ' WHERE slug = :slug';
    $stmt = bloge_db()->prepare($sql);
    $stmt->execute($params);

    $updated = bloge_find_package_by_slug($slug);
    return $updated ?? $package;
}

function bloge_delete_directory_tree(string $absolutePath): void
{
    if (!is_dir($absolutePath)) {
        return;
    }

    $items = scandir($absolutePath);
    if (!is_array($items)) {
        return;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $itemPath = $absolutePath . DIRECTORY_SEPARATOR . $item;
        if (is_dir($itemPath)) {
            bloge_delete_directory_tree($itemPath);
            continue;
        }

        @unlink($itemPath);
    }

    @rmdir($absolutePath);
}

function bloge_resolve_package_storage_path(string $path): ?string
{
    $path = trim($path);
    if ($path === '' || preg_match('#^(?:https?:)?//#i', $path)) {
        return null;
    }

    $normalizedPath = ltrim(str_replace(['\\', '..'], ['/', ''], $path), '/');
    if ($normalizedPath === '') {
        return null;
    }

    if (str_starts_with($normalizedPath, 'uploads/packages/') || str_starts_with($normalizedPath, 'package-projects/')) {
        $isPrivate = str_starts_with($normalizedPath, 'package-projects/');
        $root = $isPrivate ? bloge_private_storage_root() : bloge_workspace_root();
        
        $absoluteCandidate = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalizedPath);
        $resolvedCandidate = realpath($absoluteCandidate);
        if ($resolvedCandidate === false) {
            return is_file($absoluteCandidate) || is_dir($absoluteCandidate) ? $absoluteCandidate : null;
        }

        return str_starts_with($resolvedCandidate, $root . DIRECTORY_SEPARATOR) ? $resolvedCandidate : null;
    }

    return null;
}

function bloge_delete_package_local_file(string $path): void
{
    $resolvedCandidate = bloge_resolve_package_storage_path($path);
    if ($resolvedCandidate === null) {
        return;
    }

    if (is_dir($resolvedCandidate)) {
        bloge_delete_directory_tree($resolvedCandidate);
        return;
    }

    if (!is_file($resolvedCandidate)) {
        return;
    }

    @unlink($resolvedCandidate);
}

function bloge_create_wordpress_package_zip(array $package): string
{
    $projectPath = trim((string) ($package['project_path'] ?? ''));
    $resolvedProjectPath = bloge_resolve_package_storage_path($projectPath);
    if ($resolvedProjectPath === null || !is_dir($resolvedProjectPath)) {
        throw new RuntimeException('This WordPress package does not have a stored project folder yet.');
    }

    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('ZIP downloads are not available on this server right now.');
    }

    $tempFile = tempnam(sys_get_temp_dir(), 'bloge-wp-');
    if ($tempFile === false) {
        throw new RuntimeException('Unable to prepare a download archive right now.');
    }

    @unlink($tempFile);
    $zipPath = $tempFile . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Unable to create the WordPress project archive.');
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($resolvedProjectPath, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $item) {
        $relativeName = str_replace('\\', '/', $iterator->getSubPathName());
        if ($relativeName === '') {
            continue;
        }

        if ($item->isDir()) {
            $zip->addEmptyDir($relativeName);
            continue;
        }

        $zip->addFile($item->getPathname(), $relativeName);
    }

    $zip->close();

    return $zipPath;
}

function bloge_stream_package_download(array $package): void
{
    if (bloge_package_is_wordpress($package)) {
        $zipPath = bloge_create_wordpress_package_zip($package);
        $downloadName = bloge_slugify((string) ($package['slug'] ?? 'package')) . '.zip';
        $stream = fopen($zipPath, 'rb');
        if (!is_resource($stream)) {
            @unlink($zipPath);
            throw new RuntimeException('Unable to open the package archive for download.');
        }

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . (string) filesize($zipPath));
        fpassthru($stream);
        fclose($stream);
        @unlink($zipPath);
        exit;
    }

    $xmlPath = trim((string) ($package['xml_path'] ?? ''));
    $resolvedXmlPath = bloge_resolve_package_storage_path($xmlPath);
    if ($resolvedXmlPath === null || !is_file($resolvedXmlPath)) {
        throw new RuntimeException('This Blogger package does not have a downloadable XML file yet.');
    }

    $downloadName = bloge_slugify((string) ($package['slug'] ?? 'package')) . '.xml';
    header('Content-Type: application/xml; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . (string) filesize($resolvedXmlPath));
    readfile($resolvedXmlPath);
    exit;
}

function bloge_delete_package(string $slug): array
{
    $slug = trim($slug);
    if ($slug === '') {
        throw new InvalidArgumentException('Package slug is required.');
    }

    $statement = bloge_db()->prepare('SELECT * FROM packages WHERE slug = :slug LIMIT 1');
    $statement->execute(['slug' => $slug]);
    $row = $statement->fetch();

    if (!is_array($row)) {
        throw new InvalidArgumentException('The selected package was not found.');
    }

    $package = bloge_map_package_row($row);
    $pdo = bloge_db();

    $pdo->beginTransaction();
    try {
        $deleteStatement = $pdo->prepare('DELETE FROM packages WHERE slug = :slug LIMIT 1');
        $deleteStatement->execute(['slug' => $slug]);
        if ($deleteStatement->rowCount() < 1) {
            throw new RuntimeException('The selected package could not be deleted.');
        }

        $usersStatement = $pdo->query('SELECT id, package_slugs, api_package_slugs FROM users');
        $updateUserStatement = $pdo->prepare('UPDATE users SET package_slugs = :package_slugs, api_package_slugs = :api_package_slugs WHERE id = :id');

        foreach ($usersStatement->fetchAll() as $userRow) {
            $existingSlugs = bloge_decode_package_slugs($userRow['package_slugs'] ?? '[]');
            $filteredSlugs = array_values(array_filter(
                $existingSlugs,
                static fn(string $value): bool => $value !== $slug
            ));

            if (count($filteredSlugs) !== count($existingSlugs)) {
                $updateUserStatement->execute([
                    'package_slugs' => json_encode($filteredSlugs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'api_package_slugs' => json_encode(bloge_decode_package_slugs($userRow['api_package_slugs'] ?? '[]'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'id' => (int) ($userRow['id'] ?? 0),
                ]);
            }
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw new RuntimeException('Unable to delete package right now. Please try again.');
    }

    bloge_delete_package_local_file((string) ($package['image_path'] ?? ''));
    bloge_delete_package_local_file((string) ($package['xml_path'] ?? ''));
    bloge_delete_package_local_file((string) ($package['project_path'] ?? ''));
    bloge_refresh_packages_cache();

    return $package;
}

function bloge_refresh_packages_cache(): void
{
    global $PACKAGES;

    $PACKAGES = bloge_load_packages();
}

/**
 * Find a package by its slug.
 */
function getPackageBySlug(string $slug): ?array
{
    global $PACKAGES;

    foreach ($PACKAGES as $pkg) {
        if ($pkg['slug'] === $slug) {
            return $pkg;
        }
    }


    return bloge_find_package_by_slug($slug);
}

function bloge_url(string $path = ''): string
{
    $normalized = ltrim($path, '/');

    // Remove .php extension for cleaner URLs
    if ($normalized !== '' && strpos((string)explode('?', $normalized)[0], '.php') !== false) {
        $parts = explode('?', $normalized, 2);
        $parts[0] = preg_replace('/\.php$/', '', $parts[0]);
        $normalized = implode('?', $parts);
    }

    if ($normalized === '') {
        return BASE_URL === '' ? '/' : BASE_URL;
    }

    return (BASE_URL === '' ? '' : BASE_URL) . '/' . $normalized;
}

function bloge_redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function bloge_redirect_to_path(string $path): void
{
    bloge_redirect(bloge_url($path));
}


function bloge_normalize_redirect_path(?string $path, string $fallback = 'dashboard.php'): string
{
    $path = trim((string) $path);

    if ($path === '' || preg_match('#^(?:https?:)?//#i', $path)) {
        return $fallback;
    }

    if (BASE_URL !== '' && strpos($path, BASE_URL) === 0) {
        $path = ltrim(substr($path, strlen(BASE_URL)), '/');
    }

    $path = ltrim($path, '/');

    if ($path === '' || strpos($path, "\0") !== false) {
        return $fallback;
    }

    return $path;
}

function bloge_login_destination_for(array $user): string
{
    return ($user['role'] ?? 'user') === 'admin' ? 'admin.php' : 'dashboard.php';
}

function bloge_resolve_post_auth_redirect(?string $requestedRedirect, array $user): string
{
    $fallback = bloge_login_destination_for($user);
    $normalized = bloge_normalize_redirect_path($requestedRedirect, $fallback);
    $targetPath = strtolower((string) parse_url($normalized, PHP_URL_PATH));

    if ($targetPath === 'admin' || $targetPath === 'admin.php') {
        return bloge_is_admin($user) ? 'admin.php?auth=1' : 'dashboard.php';
    }

    return $normalized;
}

function bloge_load_users(): array
{
    $statement = bloge_db()->query('SELECT * FROM users ORDER BY role = "admin" DESC, id ASC');

    return array_map('bloge_map_user_row', $statement->fetchAll());
}

function bloge_find_user_by_id(int $userId): ?array
{
    $statement = bloge_db()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $userId]);
    $row = $statement->fetch();

    return is_array($row) ? bloge_map_user_row($row) : null;
}

function bloge_find_user_by_email(string $email): ?array
{
    $statement = bloge_db()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $statement->execute(['email' => strtolower(trim($email))]);
    $row = $statement->fetch();

    return is_array($row) ? bloge_map_user_row($row) : null;
}

function bloge_current_user(): ?array
{
    $userId = (int) ($_SESSION[SESSION_USER_KEY] ?? 0);

    if ($userId <= 0) {
        return null;
    }

    $user = bloge_find_user_by_id($userId);
    if ($user !== null) {
        $user = bloge_clear_expired_direct_api_packages_for_user($user, true);
    }
    if ($user !== null && bloge_user_has_expired_bonus_api_package($user)) {
        $user = bloge_clear_bonus_api_package_for_user($user, true);
    }

    if ($user !== null) {
        $now = time();
        $lastUpdate = (int)($_SESSION['last_activity_update'] ?? 0);
        if ($now - $lastUpdate > 60) {
            $stmt = bloge_db()->prepare('UPDATE users SET last_activity = CURRENT_TIMESTAMP WHERE id = :id');
            $stmt->execute(['id' => $user['id']]);
            $_SESSION['last_activity_update'] = $now;
            $user['last_activity'] = date('Y-m-d H:i:s');
        }
    }

    return $user;
}

function bloge_is_logged_in(): bool
{
    return bloge_current_user() !== null;
}

function bloge_is_admin(?array $user = null): bool
{
    $user = $user ?? bloge_current_user();

    return ($user['role'] ?? '') === 'admin';
}

function bloge_login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION[SESSION_USER_KEY] = (int) ($user['id'] ?? 0);
}

function bloge_logout_user(): void
{
    // Mark user offline immediately by clearing last_activity
    $userId = (int) ($_SESSION[SESSION_USER_KEY] ?? 0);
    if ($userId > 0) {
        try {
            $stmt = bloge_db()->prepare('UPDATE users SET last_activity = NULL WHERE id = :id');
            $stmt->execute(['id' => $userId]);
        } catch (Throwable $e) {
            // Silently fail - don't prevent logout
        }
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function bloge_require_login(string $redirectPath = 'dashboard.php'): void
{
    if (!bloge_is_logged_in()) {
        bloge_set_flash('info', 'Please log in to continue.');
        bloge_redirect(bloge_url('login.php?redirect=' . rawurlencode($redirectPath)));
    }
}

function bloge_require_admin(): void
{
    $user = bloge_current_user();

    if ($user === null) {
        bloge_set_flash('info', 'Please log in as admin to access the control panel.');
        bloge_redirect(bloge_url('login.php?redirect=' . rawurlencode('admin.php')));
    }

    if (!bloge_is_admin($user)) {
        bloge_set_flash('error', 'You do not have permission to access the admin panel.');
        bloge_redirect_to_path('dashboard.php');
    }
}

function bloge_user_has_package(?array $user, string $packageSlug): bool
{
    if ($user === null) {
        return false;
    }

    return in_array($packageSlug, $user['package_slugs'] ?? [], true);
}

function bloge_can_access_package(?array $user, string $packageSlug): bool
{
    if ($user === null) {
        return false;
    }

    return bloge_is_admin($user) || bloge_user_has_package($user, $packageSlug);
}

function bloge_can_access_api_package(?array $user, string $apiPackageSlug): bool
{
    if ($user === null) {
        return false;
    }

    return bloge_is_admin($user) || bloge_user_has_api_package($user, $apiPackageSlug);
}

function bloge_user_has_api_package(?array $user, string $apiPackageSlug): bool
{
    if ($user === null) {
        return false;
    }

    return in_array($apiPackageSlug, bloge_get_effective_api_package_slugs($user), true);
}

function bloge_get_api_plan_origin(?array $user, string $apiPackageSlug): string
{
    if ($user === null) {
        return '';
    }

    $origins = bloge_decode_api_plan_origins($user['api_plan_origins'] ?? []);
    return trim((string) ($origins[$apiPackageSlug] ?? ''));
}

function bloge_set_api_plan_origin_for_user(int $userId, string $apiPackageSlug, string $origin): array
{
    $apiPackageSlug = trim($apiPackageSlug);
    if ($apiPackageSlug === '') {
        throw new InvalidArgumentException('API package slug is required.');
    }

    $user = bloge_find_user_by_id($userId);
    if ($user === null) {
        throw new InvalidArgumentException('The selected user was not found.');
    }

    $normalizedOrigin = bloge_normalize_origin_url($origin);
    $origins = bloge_decode_api_plan_origins($user['api_plan_origins'] ?? []);
    $origins[$apiPackageSlug] = $normalizedOrigin;

    $statement = bloge_db()->prepare('UPDATE users SET api_plan_origins = :api_plan_origins WHERE id = :id');
    $statement->execute([
        'api_plan_origins' => json_encode((object) $origins, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'id' => $userId,
    ]);

    return bloge_find_user_by_id($userId) ?? throw new RuntimeException('Unable to refresh the updated user.');
}

function bloge_clear_bonus_api_package_for_user(array $user, bool $revokeRemoteAccess = true): array
{
    $userId = (int) ($user['id'] ?? 0);
    if ($userId <= 0) {
        throw new InvalidArgumentException('A valid user is required.');
    }

    $bonusSlug = trim((string) ($user['bonus_api_package_slug'] ?? ''));
    if ($bonusSlug === '') {
        return $user;
    }

    $ownsPlanDirectly = in_array($bonusSlug, (array) ($user['api_package_slugs'] ?? []), true);
    if ($revokeRemoteAccess && !$ownsPlanDirectly) {
        foreach (bloge_get_api_access_links_for_user($userId) as $link) {
            if ((string) ($link['api_package_slug'] ?? '') !== $bonusSlug) {
                continue;
            }

            try {
                bloge_delete_sport_api_access($user, (int) ($link['id'] ?? 0));
            } catch (Throwable $exception) {
                error_log(
                    'Unable to revoke expired bonus API key for user #' . $userId . ': ' . $exception->getMessage()
                );
            }
        }
    }

    $origins = bloge_decode_api_plan_origins($user['api_plan_origins'] ?? []);
    if (!$ownsPlanDirectly) {
        unset($origins[$bonusSlug]);
    }

    $statement = bloge_db()->prepare(
        'UPDATE users
         SET bonus_api_package_slug = NULL,
             bonus_api_expires_at = NULL,
             api_plan_origins = :api_plan_origins
         WHERE id = :id'
    );
    $statement->execute([
        'api_plan_origins' => json_encode((object) $origins, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'id' => $userId,
    ]);

    return bloge_find_user_by_id($userId) ?? throw new RuntimeException('Unable to refresh the updated user.');
}

function bloge_clear_expired_direct_api_packages_for_user(array $user, bool $revokeRemoteAccess = true): array
{
    $userId = (int) ($user['id'] ?? 0);
    if ($userId <= 0) {
        throw new InvalidArgumentException('A valid user is required.');
    }

    $expiredSlugs = bloge_get_expired_direct_api_package_slugs($user);
    if ($expiredSlugs === []) {
        return $user;
    }

    $remainingSlugs = array_values(array_filter(
        array_map('strval', (array) ($user['api_package_slugs'] ?? [])),
        static fn(string $slug): bool => !in_array(trim($slug), $expiredSlugs, true)
    ));

    if ($revokeRemoteAccess) {
        foreach (bloge_get_api_access_links_for_user($userId) as $link) {
            $linkSlug = trim((string) ($link['api_package_slug'] ?? ''));
            if ($linkSlug === '' || !in_array($linkSlug, $expiredSlugs, true)) {
                continue;
            }

            if (bloge_bonus_api_package_is_active($user, $linkSlug)) {
                continue;
            }

            try {
                bloge_delete_sport_api_access($user, (int) ($link['id'] ?? 0));
            } catch (Throwable $exception) {
                error_log(
                    'Unable to revoke expired direct API key for user #' . $userId . ': ' . $exception->getMessage()
                );
            }
        }
    }

    $origins = bloge_decode_api_plan_origins($user['api_plan_origins'] ?? []);
    foreach ($expiredSlugs as $expiredSlug) {
        if (bloge_bonus_api_package_is_active($user, $expiredSlug)) {
            continue;
        }

        unset($origins[$expiredSlug]);
    }

    $statement = bloge_db()->prepare(
        'UPDATE users
         SET api_package_slugs = :api_package_slugs,
             api_plan_origins = :api_plan_origins
         WHERE id = :id'
    );
    $statement->execute([
        'api_package_slugs' => json_encode($remainingSlugs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'api_plan_origins' => json_encode((object) $origins, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'id' => $userId,
    ]);

    return bloge_find_user_by_id($userId) ?? throw new RuntimeException('Unable to refresh the updated user.');
}

function bloge_award_bonus_api_package_for_user(int $userId, int $months = 1, bool $syncRemoteAccess = true): array
{
    $months = max(1, $months);
    $user = bloge_find_user_by_id($userId);
    if ($user === null) {
        throw new InvalidArgumentException('The selected user was not found.');
    }

    $ownedPaidPlan = bloge_find_highest_priced_owned_paid_api_package($user, true);
    if ($ownedPaidPlan !== null) {
        return bloge_extend_direct_api_package_for_user(
            $userId,
            (string) ($ownedPaidPlan['slug'] ?? ''),
            $months,
            $syncRemoteAccess
        );
    }

    $plan = bloge_find_highest_priced_api_package(true);
    if ($plan === null) {
        throw new RuntimeException('No active API package is available for the bonus activation.');
    }

    $planSlug = trim((string) ($plan['slug'] ?? ''));
    if ($planSlug === '') {
        throw new RuntimeException('The selected bonus API package is invalid.');
    }

    if (bloge_bonus_api_package_is_active($user) && trim((string) ($user['bonus_api_package_slug'] ?? '')) !== $planSlug) {
        $user = bloge_clear_bonus_api_package_for_user($user, true);
    }

    if (in_array($planSlug, (array) ($user['api_package_slugs'] ?? []), true)) {
        return [
            'user' => $user,
            'plan' => $plan,
            'expires_at' => '',
            'extended' => false,
            'already_owned' => true,
        ];
    }

    $baseDate = new DateTimeImmutable('now');
    $extended = false;
    if (bloge_bonus_api_package_is_active($user, $planSlug)) {
        $currentExpiresTimestamp = strtotime((string) ($user['bonus_api_expires_at'] ?? ''));
        if ($currentExpiresTimestamp !== false && $currentExpiresTimestamp > time()) {
            $baseDate = (new DateTimeImmutable())->setTimestamp($currentExpiresTimestamp);
            $extended = true;
        }
    }

    $expiresAt = $baseDate->modify('+' . $months . ' month');
    if (!$expiresAt instanceof DateTimeImmutable) {
        throw new RuntimeException('Unable to calculate the bonus API expiration date.');
    }

    $statement = bloge_db()->prepare(
        'UPDATE users
         SET bonus_api_package_slug = :bonus_api_package_slug,
             bonus_api_expires_at = :bonus_api_expires_at
         WHERE id = :id'
    );
    $statement->execute([
        'bonus_api_package_slug' => $planSlug,
        'bonus_api_expires_at' => $expiresAt->format('Y-m-d H:i:s'),
        'id' => $userId,
    ]);

    $freshUser = bloge_find_user_by_id($userId) ?? throw new RuntimeException('Unable to refresh the updated user.');
    if ($syncRemoteAccess) {
        bloge_sync_remote_api_access_for_package($freshUser, $planSlug);
    }

    return [
        'user' => $freshUser,
        'plan' => $plan,
        'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
        'extended' => $extended,
        'already_owned' => false,
        'reward_type' => $extended ? 'bonus_extension' : 'bonus_activation',
    ];
}

function bloge_create_user(string $name, string $email, string $password, string $role = 'user'): array
{
    $name = trim($name);
    $email = strtolower(trim($email));
    $password = trim($password);
    $role = $role === 'admin' ? 'admin' : 'user';

    if ($name === '' || $email === '' || $password === '') {
        throw new InvalidArgumentException('Name, email, and password are required.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Please enter a valid email address.');
    }

    if (bloge_find_user_by_email($email) !== null) {
        throw new InvalidArgumentException('A user with this email already exists.');
    }

    $statement = bloge_db()->prepare(
        'INSERT INTO users (name, email, password_hash, role, package_slugs, api_package_slugs, api_plan_origins)
         VALUES (:name, :email, :password_hash, :role, :package_slugs, :api_package_slugs, :api_plan_origins)'
    );
    $statement->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
        'package_slugs' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'api_package_slugs' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'api_plan_origins' => json_encode(new stdClass(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);

    $userId = (int) bloge_db()->lastInsertId();

    return bloge_find_user_by_id($userId) ?? throw new RuntimeException('Unable to create the user.');
}

function bloge_update_user(int $userId, array $data): array
{
    $user = bloge_find_user_by_id($userId);
    if ($user === null) {
        throw new InvalidArgumentException('User not found.');
    }

    $name = trim((string) ($data['name'] ?? $user['name']));
    $email = strtolower(trim((string) ($data['email'] ?? $user['email'])));
    $role = (string) ($data['role'] ?? $user['role']);
    
    if ($name === '' || $email === '') {
        throw new InvalidArgumentException('Name and email are required.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Invalid email address.');
    }
    
    $existing = bloge_find_user_by_email($email);
    if ($existing !== null && (int)$existing['id'] !== $userId) {
        throw new InvalidArgumentException('Email is already in use by another user.');
    }

    $params = [
        'name' => $name,
        'email' => $email,
        'role' => $role === 'admin' ? 'admin' : 'user',
        'id' => $userId
    ];

    $sql = 'UPDATE users SET name = :name, email = :email, role = :role';
    
    if (isset($data['package_slugs'])) {
        $sql .= ', package_slugs = :package_slugs';
        $params['package_slugs'] = json_encode(array_values(array_unique((array)$data['package_slugs'])), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    
    if (isset($data['api_package_slugs'])) {
        $sql .= ', api_package_slugs = :api_package_slugs';
        $params['api_package_slugs'] = json_encode(array_values(array_unique((array)$data['api_package_slugs'])), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    if (!empty($data['password'])) {
        $sql .= ', password_hash = :password_hash';
        $params['password_hash'] = password_hash((string)$data['password'], PASSWORD_DEFAULT);
    }
    
    $sql .= ' WHERE id = :id';
    
    $statement = bloge_db()->prepare($sql);
    $statement->execute($params);

    return bloge_find_user_by_id($userId) ?? throw new RuntimeException('Unable to refresh updated user.');
}

function bloge_delete_user(int $userId): bool
{
    $currentUser = bloge_current_user();
    if ($currentUser && (int)$currentUser['id'] === $userId) {
        throw new InvalidArgumentException('You cannot delete your own account.');
    }

    $statement = bloge_db()->prepare('DELETE FROM users WHERE id = :id');
    return $statement->execute(['id' => $userId]);
}

function bloge_activate_package_for_user(int $userId, string $packageSlug): array
{
    if (getPackageBySlug($packageSlug) === null) {
        throw new InvalidArgumentException('Unknown package selected.');
    }

    $user = bloge_find_user_by_id($userId);
    if ($user === null) {
        throw new InvalidArgumentException('The selected user was not found.');
    }

    $packageSlugs = $user['package_slugs'] ?? [];
    if (!in_array($packageSlug, $packageSlugs, true)) {
        $packageSlugs[] = $packageSlug;
    }

    $statement = bloge_db()->prepare('UPDATE users SET package_slugs = :package_slugs WHERE id = :id');
    $statement->execute([
        'package_slugs' => json_encode(array_values(array_unique($packageSlugs)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'id' => $userId,
    ]);

    return bloge_find_user_by_id($userId) ?? throw new RuntimeException('Unable to refresh the updated user.');
}

function bloge_activate_api_package_for_user(int $userId, string $apiPackageSlug): array
{
    if (bloge_find_api_package_by_slug($apiPackageSlug) === null) {
        throw new InvalidArgumentException('Unknown API package selected.');
    }

    $user = bloge_find_user_by_id($userId);
    if ($user === null) {
        throw new InvalidArgumentException('The selected user was not found.');
    }

    $apiPackageSlugs = $user['api_package_slugs'] ?? [];
    if (!in_array($apiPackageSlug, $apiPackageSlugs, true)) {
        $apiPackageSlugs[] = $apiPackageSlug;
    }

    $params = [
        'api_package_slugs' => json_encode(array_values(array_unique($apiPackageSlugs)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'id' => $userId,
    ];
    $sql = 'UPDATE users SET api_package_slugs = :api_package_slugs';
    if (trim((string) ($user['bonus_api_package_slug'] ?? '')) === $apiPackageSlug) {
        $sql .= ', bonus_api_package_slug = NULL, bonus_api_expires_at = NULL';
    }
    $sql .= ' WHERE id = :id';

    $statement = bloge_db()->prepare($sql);
    $statement->execute($params);

    $freshUser = bloge_find_user_by_id($userId) ?? throw new RuntimeException('Unable to refresh the updated user.');
    bloge_sync_remote_api_access_for_package($freshUser, $apiPackageSlug);

    return $freshUser;
}

function bloge_activation_type_label(string $type): string
{
    return match (strtolower(trim($type))) {
        'wordpress' => 'WordPress package',
        'api' => 'API subscription',
        default => 'Blogger package',
    };
}

function bloge_activate_item_for_user(int $userId, string $activationType, string $itemSlug): array
{
    $normalizedType = strtolower(trim($activationType));

    if ($normalizedType === 'api') {
        return bloge_activate_api_package_for_user($userId, $itemSlug);
    }

    $package = getPackageBySlug($itemSlug);
    if ($package === null) {
        throw new InvalidArgumentException('Unknown package selected.');
    }

    $expectedType = $normalizedType === 'wordpress' ? 'wordpress' : 'blogger';
    $actualType = bloge_normalize_package_type((string) ($package['template_type'] ?? 'blogger'));
    if ($actualType !== $expectedType) {
        throw new InvalidArgumentException('The selected package does not match the chosen activation type.');
    }

    return bloge_activate_package_for_user($userId, $itemSlug);
}

function bloge_get_total_revenue(): float
{
    $db = bloge_db();
    $stmt = $db->query("SELECT SUM(amount) FROM payments WHERE status = 'COMPLETED'");
    return (float) $stmt->fetchColumn();
}

function bloge_get_total_sales(): int
{
    $db = bloge_db();
    $stmt = $db->query("SELECT COUNT(*) FROM payments WHERE status = 'COMPLETED'");
    return (int) $stmt->fetchColumn();
}

function bloge_count_active_package_assignments(): int
{
    $count = 0;

    foreach (bloge_load_users() as $user) {
        $count += count($user['package_slugs'] ?? []);
        $count += count(bloge_get_effective_api_package_slugs($user));
    }

    return $count;
}

function bloge_set_flash(string $type, string $message): void
{
    $_SESSION[SESSION_FLASH_KEY] = [
        'type' => $type,
        'message' => $message,
    ];
}

function bloge_pull_flash(): ?array
{
    $flash = $_SESSION[SESSION_FLASH_KEY] ?? null;
    unset($_SESSION[SESSION_FLASH_KEY]);

    return is_array($flash) ? $flash : null;
}

function bloge_csrf_token(): string
{
    if (empty($_SESSION[SESSION_CSRF_KEY])) {
        $_SESSION[SESSION_CSRF_KEY] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION[SESSION_CSRF_KEY];
}

function bloge_validate_csrf(?string $token): bool
{
    $sessionToken = (string) ($_SESSION[SESSION_CSRF_KEY] ?? '');

    return $sessionToken !== '' && $token !== null && hash_equals($sessionToken, $token);
}

function bloge_require_valid_csrf(?string $token): void
{
    if (!bloge_validate_csrf($token)) {
        throw new RuntimeException('The request could not be verified. Please refresh and try again.');
    }
}

/**
 * Get the real client IP address.
 */
function bloge_get_client_ip(): string
{
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($headers as $header) {
        $value = trim((string) ($_SERVER[$header] ?? ''));
        if ($value !== '') {
            // For X-Forwarded-For, take first IP
            if (str_contains($value, ',')) {
                $value = trim(explode(',', $value)[0]);
            }
            if (filter_var($value, FILTER_VALIDATE_IP)) {
                return $value;
            }
        }
    }
    return '0.0.0.0';
}

/**
 * Record a rate-limited attempt (login, register, support).
 */
function bloge_record_rate_limit_attempt(string $type = 'login'): void
{
    $pdo = bloge_db();
    $stmt = $pdo->prepare(
        'INSERT INTO login_attempts (ip_address, attempt_type, attempted_at) VALUES (:ip, :type, NOW())'
    );
    $stmt->execute(['ip' => bloge_get_client_ip(), 'type' => $type]);
}

/**
 * Check if the current IP has exceeded the rate limit.
 * @throws RuntimeException if rate limit exceeded.
 */
function bloge_check_rate_limit(string $type = 'login', int $maxAttempts = 5, int $windowMinutes = 15): void
{
    $pdo = bloge_db();
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE ip_address = :ip AND attempt_type = :type AND attempted_at > DATE_SUB(NOW(), INTERVAL :minutes MINUTE)'
    );
    $stmt->execute([
        'ip' => bloge_get_client_ip(),
        'type' => $type,
        'minutes' => $windowMinutes,
    ]);
    $count = (int) $stmt->fetchColumn();

    if ($count >= $maxAttempts) {
        throw new RuntimeException(
            'Too many attempts. Please wait ' . $windowMinutes . ' minutes before trying again.'
        );
    }
}

/**
 * Purge expired rate limit records (older than 1 hour).
 */
function bloge_purge_old_rate_limit_records(): void
{
    try {
        bloge_db()->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)');
    } catch (Throwable $e) {
        // Silent — non-critical
    }
}


function bloge_whatsapp_number_for_link(): string
{
    $settings = bloge_get_contact_settings();
    $rawNumber = trim((string) ($settings['whatsapp_number'] ?? ''));
    if ($rawNumber === '') {
        $rawNumber = WHATSAPP_NUMBER;
    }

    $digitsOnly = preg_replace('/\D+/', '', $rawNumber);

    return $digitsOnly !== '' ? $digitsOnly : $rawNumber;
}

function bloge_build_whatsapp_purchase_link(array $package, ?array $user = null): string
{
    $lines = [
        'Hello, I want to buy this template package.',
        'Package: ' . (string) ($package['name'] ?? ''),
        'Platform: ' . bloge_package_type_label((string) ($package['template_type'] ?? 'blogger')),
        'Price: ' . (string) ($package['price'] ?? ''),
    ];

    if ($user !== null) {
        $lines[] = 'Name: ' . (string) ($user['name'] ?? '');
        $lines[] = 'Email: ' . (string) ($user['email'] ?? '');
    }

    return 'https://wa.me/' . bloge_whatsapp_number_for_link() . '?text=' . rawurlencode(implode("\n", $lines));
}

function currentPage(): string
{
    return basename($_SERVER['PHP_SELF'], '.php');
}

bloge_bootstrap_database();
bloge_refresh_packages_cache();
