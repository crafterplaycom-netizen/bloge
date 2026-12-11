<?php
require_once __DIR__ . '/includes/config.php';

bloge_require_admin();

$currentUser = bloge_current_user();
$pageError = null;
$createPackageForm = [
    'template_type' => 'blogger',
    'name' => '',
    'slug' => '',
    'category' => '',
    'price' => '',
    'rating' => '5.0',
    'downloads' => '0',
    'updated_label' => 'Updated now',
    'summary' => '',
];
$createApiPackageForm = [
    'name' => '',
    'slug' => '',
    'badge_text' => '',
    'theme' => 'pro',
    'price' => '',
    'currency' => 'USD',
    'billing_note' => 'Per month',
    'description' => '',
    'included_features' => '',
    'excluded_features' => '',
    'cta_text' => 'Get Started',
    'cta_url' => '',
    'display_order' => '',
    'is_featured' => false,
];
$contactForm = bloge_get_contact_settings();
$apiPackages = bloge_load_api_packages(false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (bloge_request_exceeds_post_max_size()) {
        $maxPostSize = bloge_ini_size_to_bytes(ini_get('post_max_size'));
        $limitLabel = $maxPostSize > 0 ? bloge_format_upload_limit($maxPostSize) : trim((string) ini_get('post_max_size'));
        bloge_set_flash('error', 'The upload is too large for the current server limit' . ($limitLabel !== '' ? ' (' . $limitLabel . ')' : '') . '.');
        bloge_redirect(bloge_url('admin.php#contact-settings'));
    }

    try {
        bloge_require_valid_csrf($_POST['csrf_token'] ?? null);

        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'create_package') {
            $createPackageForm = [
                'template_type' => bloge_normalize_package_type((string) ($_POST['template_type'] ?? 'blogger')),
                'name' => trim((string) ($_POST['name'] ?? '')),
                'slug' => trim((string) ($_POST['slug'] ?? '')),
                'category' => trim((string) ($_POST['category'] ?? '')),
                'price' => trim((string) ($_POST['price'] ?? '')),
                'rating' => trim((string) ($_POST['rating'] ?? '5.0')),
                'downloads' => trim((string) ($_POST['downloads'] ?? '0')),
                'updated_label' => trim((string) ($_POST['updated_label'] ?? 'Updated now')),
                'summary' => trim((string) ($_POST['summary'] ?? '')),
            ];

            $createdPackage = bloge_create_package(
                $createPackageForm,
                is_array($_FILES['package_image'] ?? null) ? $_FILES['package_image'] : null,
                is_array($_FILES['package_xml'] ?? null) ? $_FILES['package_xml'] : null,
                is_array($_FILES['package_project'] ?? null) ? $_FILES['package_project'] : null,
                is_array($_FILES['gallery_images'] ?? null) ? $_FILES['gallery_images'] : null
            );
            bloge_set_flash('success', 'Package created successfully: ' . (string) ($createdPackage['name'] ?? ''));
            bloge_redirect(bloge_url('admin.php#package-upload'));
        }

        if ($action === 'create_api_package') {
            $createApiPackageForm = [
                'name' => trim((string) ($_POST['name'] ?? '')),
                'slug' => trim((string) ($_POST['slug'] ?? '')),
                'badge_text' => trim((string) ($_POST['badge_text'] ?? '')),
                'theme' => bloge_normalize_api_package_theme((string) ($_POST['theme'] ?? 'pro')),
                'price' => trim((string) ($_POST['price'] ?? '')),
                'currency' => trim((string) ($_POST['currency'] ?? 'USD')),
                'billing_note' => trim((string) ($_POST['billing_note'] ?? 'Per month')),
                'description' => trim((string) ($_POST['description'] ?? '')),
                'included_features' => trim((string) ($_POST['included_features'] ?? '')),
                'excluded_features' => trim((string) ($_POST['excluded_features'] ?? '')),
                'cta_text' => trim((string) ($_POST['cta_text'] ?? 'Get Started')),
                'cta_url' => trim((string) ($_POST['cta_url'] ?? '')),
                'display_order' => trim((string) ($_POST['display_order'] ?? '')),
                'is_featured' => isset($_POST['is_featured']),
            ];

            $createdApiPackage = bloge_create_api_package($createApiPackageForm);
            bloge_set_flash('success', 'API package created successfully: ' . (string) ($createdApiPackage['name'] ?? ''));
            bloge_redirect(bloge_url('admin.php#api-packages'));
        }

        if ($action === 'edit_api_package') {
            $apiSlug = (string) ($_POST['api_package_slug'] ?? '');
            $apiEditData = [
                'name' => trim((string) ($_POST['name'] ?? '')),
                'badge_text' => trim((string) ($_POST['badge_text'] ?? '')),
                'theme' => (string) ($_POST['theme'] ?? 'pro'),
                'price' => trim((string) ($_POST['price'] ?? '')),
                'currency' => trim((string) ($_POST['currency'] ?? 'USD')),
                'billing_note' => trim((string) ($_POST['billing_note'] ?? '')),
                'description' => trim((string) ($_POST['description'] ?? '')),
                'included_features' => (string) ($_POST['included_features'] ?? ''),
                'excluded_features' => (string) ($_POST['excluded_features'] ?? ''),
                'cta_text' => trim((string) ($_POST['cta_text'] ?? '')),
                'cta_url' => trim((string) ($_POST['cta_url'] ?? '')),
                'is_featured' => !empty($_POST['is_featured']),
                'display_order' => (int) ($_POST['display_order'] ?? 0),
            ];
            $updatedApi = bloge_update_api_package($apiSlug, $apiEditData);
            bloge_set_flash('success', 'API package updated: ' . (string) ($updatedApi['name'] ?? ''));
            bloge_redirect(bloge_url('admin.php#api-packages'));
        }

        if ($action === 'edit_package') {
            $editSlug = (string) ($_POST['package_slug'] ?? '');
            $editData = [
                'name' => trim((string) ($_POST['name'] ?? '')),
                'category' => trim((string) ($_POST['category'] ?? '')),
                'price' => trim((string) ($_POST['price'] ?? '')),
                'summary' => trim((string) ($_POST['summary'] ?? '')),
                'rating' => trim((string) ($_POST['rating'] ?? '')),
                'downloads' => trim((string) ($_POST['downloads'] ?? '')),
                'updated_label' => trim((string) ($_POST['updated_label'] ?? '')),
            ];

            $updatedPackage = bloge_update_package(
                $editSlug,
                $editData,
                is_array($_FILES['image_file'] ?? null) && (int) ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $_FILES['image_file'] : null,
                is_array($_FILES['xml_file'] ?? null) && (int) ($_FILES['xml_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $_FILES['xml_file'] : null,
                isset($_FILES['project_files']) && !empty($_FILES['project_files']['name'][0]) ? $_FILES['project_files'] : null,
                isset($_FILES['gallery_files']) && !empty($_FILES['gallery_files']['name'][0]) ? $_FILES['gallery_files'] : null
            );

            bloge_set_flash('success', 'Package updated: ' . (string) ($updatedPackage['name'] ?? ''));
            bloge_redirect(bloge_url('admin.php#templates'));
        }

        if ($action === 'delete_package') {
            $deletedPackage = bloge_delete_package((string) ($_POST['package_slug'] ?? ''));
            bloge_set_flash('success', 'Package deleted: ' . (string) ($deletedPackage['name'] ?? ''));
            bloge_redirect(bloge_url('admin.php#templates'));
        }

        if ($action === 'delete_api_package') {
            $deletedApiPackage = bloge_delete_api_package((string) ($_POST['api_package_slug'] ?? ''));
            bloge_set_flash('success', 'API package deleted: ' . (string) ($deletedApiPackage['name'] ?? ''));
            bloge_redirect(bloge_url('admin.php#api-packages'));
        }

        if ($action === 'activate_package') {
            $activationType = strtolower(trim((string) ($_POST['activation_type'] ?? 'blogger')));
            $user = bloge_activate_item_for_user(
                (int) ($_POST['user_id'] ?? 0),
                $activationType,
                (string) ($_POST['access_slug'] ?? '')
            );
            bloge_set_flash('success', bloge_activation_type_label($activationType) . ' activated successfully for ' . $user['email'] . '.');
            bloge_redirect_to_path('admin.php');
        }

        if ($action === 'save_contact_settings') {
            // Only include keys that were actually submitted by the form
            $settingsKeys = [
                'whatsapp_number', 'telegram', 'x', 'gmail',
                'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_encryption',
                'paypal_client_id', 'paypal_secret', 'paypal_mode',
                'hero_video_url', 'hero_side_image_url',
                'site_title', 'site_description', 'site_header_code',
            ];
            $contactForm = [];
            foreach ($settingsKeys as $key) {
                if (array_key_exists($key, $_POST)) {
                    $contactForm[$key] = trim((string) $_POST[$key]);
                }
            }
            $contactForm = bloge_save_contact_settings(
                $contactForm,
                is_array($_FILES['site_logo'] ?? null) ? $_FILES['site_logo'] : null,
                is_array($_FILES['hero_video_file'] ?? null) ? $_FILES['hero_video_file'] : null,
                is_array($_FILES['hero_side_image_file'] ?? null) ? $_FILES['hero_side_image_file'] : null,
                is_array($_FILES['site_favicon'] ?? null) ? $_FILES['site_favicon'] : null
            );
            bloge_set_flash('success', 'Contact settings updated successfully.');
            bloge_redirect(bloge_url('admin.php#contact-settings'));
        }

        if ($action === 'backup_db') {
            $pdo = bloge_db();
            $tables = [];
            $result = $pdo->query("SHOW TABLES");
            while ($row = $result->fetch(PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }

            $sql = "-- Bloge Database Backup\n";
            $sql .= "-- Date: " . date('Y-m-d H:i:s') . "\n\n";
            $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

            foreach ($tables as $table) {
                $sql .= "DROP TABLE IF EXISTS `$table`;\n";
                $res = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
                $sql .= $res['Create Table'] . ";\n\n";

                $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $keys = array_map(fn($k) => "`$k`", array_keys($row));
                    $vals = array_map(function($v) use ($pdo) {
                        if ($v === null) return 'NULL';
                        return $pdo->quote((string)$v);
                    }, array_values($row));
                    $sql .= "INSERT INTO `$table` (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $vals) . ");\n";
                }
                $sql .= "\n\n";
            }
            $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="bloge_backup_' . date('Y-m-d_His') . '.sql"');
            echo $sql;
            exit;
        }

        if ($action === 'restore_db') {
            if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
                $sql = file_get_contents($_FILES['backup_file']['tmp_name']);
                if ($sql) {
                    $pdo = bloge_db();
                    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
                    $pdo->exec($sql);
                    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
                    bloge_set_flash('success', 'Database restored successfully.');
                }
            }
            bloge_redirect(bloge_url('admin.php#contact-settings'));
        }

        if ($action === 'reset_db') {
            $pdo = bloge_db();
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            // Delete all users except admin
            $pdo->exec("DELETE FROM users WHERE role != 'admin' AND email != " . $pdo->quote(INITIAL_ADMIN_EMAIL));
            
            $tablesToEmpty = ['packages', 'api_packages', 'api_access_links', 'support_messages', 'package_ratings', 'payments', 'login_attempts'];
            foreach ($tablesToEmpty as $table) {
                try {
                    $pdo->exec("DELETE FROM `$table` ");
                    $pdo->exec("ALTER TABLE `$table` AUTO_INCREMENT = 1");
                } catch(Throwable $e) {}
            }
            
            if (!empty($_POST['wipe_uploads'])) {
                $uploadsDir = bloge_workspace_root() . '/uploads';
                if (is_dir($uploadsDir)) {
                    $files = (new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($uploadsDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                        \RecursiveIteratorIterator::CHILD_FIRST
                    ));
                    foreach ($files as $fileinfo) {
                        try {
                            if ($fileinfo->isDir()) {
                                @rmdir($fileinfo->getRealPath());
                            } else {
                                @unlink($fileinfo->getRealPath());
                            }
                        } catch (\Throwable $e) {}
                    }
                }
            }
            
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            bloge_set_flash('success', 'Database reset complete. All non-admin data has been wiped.');
            bloge_redirect(bloge_url('admin.php#contact-settings'));
        }

        if ($action === 'edit_user') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            $data = [
                'name' => trim((string) ($_POST['name'] ?? '')),
                'email' => trim((string) ($_POST['email'] ?? '')),
                'role' => trim((string) ($_POST['role'] ?? 'user')),
                'password' => trim((string) ($_POST['password'] ?? '')),
                'package_slugs' => $_POST['package_slugs'] ?? [],
                'api_package_slugs' => $_POST['api_package_slugs'] ?? [],
            ];
            bloge_update_user($userId, $data);
            bloge_set_flash('success', 'User updated successfully.');
            bloge_redirect(bloge_url('admin.php#users'));
        }
        if ($action === 'delete_user') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            bloge_delete_user($userId);
            bloge_set_flash('success', 'User deleted successfully.');
            bloge_redirect(bloge_url('admin.php#users'));
        }

        if ($action === 'reply_support') {
            $msgId = (int) ($_POST['message_id'] ?? 0);
            $reply = trim((string) ($_POST['reply_content'] ?? ''));
            if ($msgId > 0 && $reply !== '') {
                bloge_reply_to_support_message($msgId, $reply);
                bloge_set_flash('success', 'Reply sent successfully.');
            }
            bloge_redirect(bloge_url('admin.php#support-messages'));
        }

        if ($action === 'delete_support') {
            $msgId = (int) ($_POST['message_id'] ?? 0);
            if ($msgId > 0) {
                bloge_delete_support_message($msgId);
                bloge_set_flash('success', 'Message deleted successfully.');
            }
            bloge_redirect(bloge_url('admin.php#support-messages'));
        }
    } catch (Throwable $exception) {
        $pageError = $exception->getMessage();
    }
}

$flash = bloge_pull_flash();
$users = bloge_load_users();
$customers = array_values(array_filter($users, static fn(array $user): bool => ($user['role'] ?? 'user') !== 'admin'));
$totalUsers = count($users);
$totalCustomers = count($customers);
$activeAssignments = bloge_count_active_package_assignments();
$packagesCount = count($PACKAGES);
$apiPackagesCount = count($apiPackages);
$totalPending = 0;
$totalCancelled = 0;
$totalConfirmed = $activeAssignments;
$totalOrders = $activeAssignments;

$supportMessages = bloge_load_support_messages();
$totalSupportMessages = count($supportMessages);

$userInitials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    return $initials !== '' ? $initials : 'U';
};

$userAvatarClass = static function (string $role, int $index): string {
    return 'bg-blue-900';
};

$userStatus = static function (array $user): array {
    $hasPackages = count($user['package_slugs'] ?? []) > 0;
    $hasApiPackages = count(bloge_get_effective_api_package_slugs($user)) > 0;
    if (($user['role'] ?? '') === 'admin') {
        return ['label' => 'Admin', 'class' => 'user-status--admin'];
    }
    if ($hasPackages || $hasApiPackages) {
        return ['label' => 'Active', 'class' => 'user-status--active'];
    }
    return ['label' => 'Idle', 'class' => 'user-status--idle'];
};

$userActivityPercent = static function (array $user) use ($packagesCount, $apiPackagesCount): int {
    if (($user['role'] ?? '') === 'admin') {
        return 100;
    }
    $catalogSize = $packagesCount + $apiPackagesCount;
    if ($catalogSize === 0) {
        return 0;
    }
    $totalAssignments = count($user['package_slugs'] ?? []) + count(bloge_get_effective_api_package_slugs($user));
    return max(5, min(100, (int) round(($totalAssignments / $catalogSize) * 100)));
};

$parsePrice = static function (string $price): float {
    return (float) preg_replace('/[^0-9.]/', '', $price);
};

$priceByPackage = [];
$packageSales = [];

foreach ($PACKAGES as $package) {
    $priceByPackage[$package['slug']] = $parsePrice((string) $package['price']);
    $packageSales[$package['slug']] = 0;
}

$totalRevenue = bloge_get_total_revenue();
$totalConfirmed = bloge_get_total_sales();
$totalOrders = $totalConfirmed; // In this system, we mainly track successful payments

$monthlyRevenueDisplay = '$' . number_format($totalRevenue, 0);
$activationRate = 100; // Since we are now basing the total on confirmed sales
$catalogCoverage = ($packagesCount > 0 && $totalCustomers > 0)
    ? (int) round(($activeAssignments / max(1, $packagesCount * $totalCustomers)) * 100)
    : 0;
$adminCount = max(1, $totalUsers - $totalCustomers);
$pdo = bloge_db();
$tablesResult = $pdo->query("
    SELECT table_name, data_length, index_length 
    FROM information_schema.tables 
    WHERE table_schema = DATABASE()
")->fetchAll(PDO::FETCH_ASSOC);

$allChartData = [];
foreach ($tablesResult as $row) {
    $row = array_change_key_case((array) $row, CASE_LOWER);
    $tableName = (string) ($row['table_name'] ?? '');
    if ($tableName === '' || strtolower($tableName) === 'sqlite_sequence') continue;
    $dataLength = (float) ($row['data_length'] ?? 0);
    $indexLength = (float) ($row['index_length'] ?? 0);
    $sizeKB = round(($dataLength + $indexLength) / 1024, 2);
    $allChartData[] = [
        'label' => strtoupper($tableName),
        'value' => max(0.1, $sizeKB)
    ];
}

$chartPeak = count($allChartData) > 0 ? max(array_column($allChartData, 'value')) : 1;
?>
<!DOCTYPE html>
<html class="light" lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta name="robots" content="noindex, nofollow" />
    <title>SaaS Dashboard - <?= bloge_escape($currentUser['name'] ?? 'Admin') ?></title>
    <?php bloge_render_favicons(); ?>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="assets/css/animations.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&amp;family=Outfit:wght@300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet" />
    <link href="assets/css/pages/account.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/pages/account.css') ?>" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/echarts@5.4.3/dist/echarts.min.js"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "surface-container-high": "#eae7ef", "on-error": "#ffffff", "surface-dim": "#dbd9e1", "background": "#fbf8ff", "on-tertiary": "#ffffff", "surface-container-lowest": "#ffffff", "error": "#ba1a1a", "inverse-surface": "#303036", "primary-fixed": "#e0e0ff", "on-surface-variant": "#454652", "surface-container-highest": "#e4e1ea", "on-primary-fixed-variant": "#343d96", "on-error-container": "#93000a", "on-secondary-container": "#fcf6ff", "outline": "#767683", "on-primary-container": "#8690ee", "on-secondary-fixed": "#20005f", "primary": "#000666", "surface-bright": "#fbf8ff", "secondary": "#632ce5", "surface-variant": "#e4e1ea", "primary-container": "#1a237e", "on-primary-fixed": "#000767", "on-tertiary-fixed-variant": "#004b70", "error-container": "#ffdad6", "surface-tint": "#4c56af", "tertiary-container": "#00334e", "primary-fixed-dim": "#bdc2ff", "outline-variant": "#c6c5d4", "inverse-on-surface": "#f2eff8", "surface-container": "#efecf5", "surface": "#fbf8ff", "on-tertiary-container": "#00a0e9", "on-surface": "#1b1b21", "tertiary": "#001d2f", "inverse-primary": "#bdc2ff", "on-primary": "#ffffff", "tertiary-fixed": "#cae6ff", "tertiary-fixed-dim": "#8dcdff", "secondary-container": "#7c4dff", "on-background": "#1b1b21", "on-secondary": "#ffffff", "on-secondary-fixed-variant": "#4f00d0", "surface-container-low": "#f5f2fb", "on-tertiary-fixed": "#001e30", "secondary-fixed": "#e8deff", "secondary-fixed-dim": "#cdbdff"
                    },
                    borderRadius: { "DEFAULT": "0.5rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" },
                    fontFamily: { "sans": ["Outfit", "Cairo", "sans-serif"], "headline": ["Outfit", "Cairo", "sans-serif"], "body": ["Outfit", "Cairo", "sans-serif"], "label": ["Outfit", "Cairo", "sans-serif"] }
                },
            },
        };
    </script>
    <style>
        body { font-family: 'Outfit', sans-serif; }
</style>
</head>

<body class="bg-surface text-on-surface font-body selection:bg-primary-fixed selection:text-on-primary-fixed">

    <aside id="app-sidebar" class="fixed left-0 top-0 h-full flex flex-col bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 w-64 z-[100] transform -translate-x-full lg:translate-x-0 transition-transform duration-300">
        <div class="h-16 flex items-center justify-between px-8 border-b border-slate-200 dark:border-slate-800 mb-6">
            <a href="<?= bloge_url('index.php') ?>" class="block">
                <?php $adminLogo = bloge_get_site_logo(); ?>
                <?php if (strpos($adminLogo, 'logo.png') !== false): ?>
                    <h1 class="text-lg font-black text-blue-900 dark:text-blue-100 uppercase tracking-tight">SaaS</h1>
                <?php else: ?>
                    <img src="<?= bloge_escape($adminLogo) ?>" alt="Logo" style="height: 28px; width: auto;" />
                <?php endif; ?>
            </a>
            <button id="sidebar-close-btn" class="lg:hidden p-1 text-slate-400 hover:text-red-500 transition-colors focus:outline-none rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav class="flex-1 space-y-1 px-4">
            <a class="flex items-center gap-3 px-4 py-3 bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-300 rounded-lg font-medium duration-200 ease-in-out admin-tab-link" href="#overview" data-admin-tab="overview">
                <?= bloge_icon('chart-line', 'w-5 h-5 inline-block') ?>
                <span class="font-label">Overview</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-lg font-medium duration-200 ease-in-out admin-tab-link" href="#templates" data-admin-tab="templates">
                <?= bloge_icon('packages', 'w-5 h-5 inline-block') ?>
                <span class="font-label">Endpoints</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-lg font-medium duration-200 ease-in-out admin-tab-link" href="#api-packages" data-admin-tab="api-packages">
                <?= bloge_icon('key', 'w-5 h-5 inline-block') ?>
                <span class="font-label">API Packages</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-lg font-medium duration-200 ease-in-out admin-tab-link" href="#users" data-admin-tab="users">
                <?= bloge_icon('users', 'w-5 h-5 inline-block') ?>
                <span class="font-label">Users</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-lg font-medium duration-200 ease-in-out admin-tab-link" href="#support-messages" data-admin-tab="support-messages">
                <?= bloge_icon('notification', 'w-5 h-5 inline-block') ?>
                <span class="font-label">Support</span>
                <?php if ($totalSupportMessages > 0): ?>
                <span class="ml-auto bg-blue-100 text-blue-600 text-[10px] px-1.5 py-0.5 rounded-full font-bold"><?= $totalSupportMessages ?></span>
                <?php endif; ?>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-lg font-medium duration-200 ease-in-out admin-tab-link" href="#contact-settings" data-admin-tab="contact-settings">
                <?= bloge_icon('settings', 'w-5 h-5 inline-block') ?>
                <span class="font-label">Settings</span>
            </a>
        </nav>
        <div class="mt-auto border-t border-slate-100 pt-4 px-4 pb-4 space-y-3">
            <?= bloge_render_language_switcher('mobile') ?>
            <a class="flex items-center gap-3 px-4 py-3 text-error hover:bg-error-container/20 rounded-lg duration-200 ease-in-out" href="logout.php">
                <?= bloge_icon('exit', 'w-5 h-5 inline-block') ?>
                <span class="font-label">Logout</span>
            </a>
        </div>
    </aside>

    <!-- Mobile Sidebar Overlay -->
    <div id="mobile-sidebar-overlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[90] opacity-0 pointer-events-none transition-opacity duration-300 lg:hidden"></div>

    <main class="lg:ml-64 min-h-screen pb-12 w-full lg:w-auto max-w-full">
        <header class="flex justify-between items-center px-4 lg:px-8 h-16 w-full bg-[#fbf8ff]/80 backdrop-blur-sm border-b border-slate-200 sticky top-0 z-40">
            
            <!-- Mobile Logo & Menu -->
            <div class="flex items-center lg:hidden gap-3">
                <button id="mobile-menu-btn" class="p-2 text-slate-600 hover:text-blue-600 transition-colors rounded-lg focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <a href="<?= bloge_url('index.php') ?>" class="block">
                    <?php $adminLogo = bloge_get_site_logo(); ?>
                    <?php if (strpos($adminLogo, 'logo.png') !== false): ?>
                        <h1 class="text-lg font-black text-blue-900 uppercase tracking-tight">SaaS</h1>
                    <?php else: ?>
                        <img src="<?= bloge_escape($adminLogo) ?>" alt="Logo" style="height: 24px; width: auto;" />
                    <?php endif; ?>
                </a>
            </div>

            <!-- Search Bar -->
            <div class="hidden lg:block flex-1 max-w-[650px]">
                <div class="relative flex items-center">
                    <span class="absolute left-4 text-blue-900 flex items-center">
                        <?= bloge_icon('search', 'text-[20px] w-5 h-5 inline-block') ?>
                    </span>
                    <input type="text" placeholder="Search operations...." class="w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-full text-sm font-body text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 " />
                </div>
            </div>

            <!-- Right Actions -->
            <div class="hidden lg:flex items-center gap-4 ml-6">
                <?= bloge_render_language_switcher() ?>
                <!-- Home Button -->
                <a href="index.php" class="flex items-center justify-center w-11 h-11 bg-white border border-slate-200 rounded-full text-slate-600 hover:bg-slate-50 transition-colors shrink-0 relative group overflow-hidden">
                    <?= bloge_icon('home', 'w-[22px] h-[22px] group-hover:scale-110 transition-transform') ?>
                </a>

                <!-- Notification Button -->
                <button class="flex items-center justify-center w-11 h-11 bg-white border border-slate-200 rounded-full text-slate-600 hover:bg-slate-50 transition-colors shrink-0 relative group overflow-hidden">
                    <?= bloge_icon('notification', 'w-[22px] h-[22px] group-hover:scale-110 transition-transform') ?>
                    <span class="absolute top-3 right-3 w-1.5 h-1.5 bg-red-500 rounded-full border border-white"></span>
                </button>
                
                <!-- Divider -->
                <div class="w-px h-8 bg-slate-200 mx-2"></div>

                <!-- User Profile -->
                <a href="dashboard.php" class="flex items-center gap-3 cursor-pointer group shrink-0">
                    <div class="w-11 h-11 rounded-full border-2 border-white flex items-center justify-center bg-blue-900 text-white font-bold overflow-hidden text-sm relative">
                        <?= bloge_escape($userInitials($currentUser['name'] ?? 'Admin')) ?>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[14px] font-bold text-slate-800 group-hover:text-blue-700 transition-colors whitespace-nowrap leading-none"><?= bloge_escape($currentUser['name'] ?? 'Admin') ?></span>
                        <span class="text-[11px] text-slate-500 mt-1 truncate whitespace-nowrap leading-none"><?= bloge_escape($currentUser['email'] ?? 'admin@system.local') ?></span>
                    </div>
                </a>
            </div>
        </header>

        <div class="p-4 lg:p-8">
            <?php include __DIR__ . '/includes/notification.php'; ?>

            <!-- OVERVIEW PANEL -->
            <section id="overview" data-admin-panel="overview" class="space-y-8 admin-panel">
                <section class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div class="bg-white py-4 px-6 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between reveal-scale">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Monthly Revenue</p>
                            <?php $revRaw = $totalRevenue; ?>
                            <h3 class="text-3xl font-bold text-blue-900 mt-1 count-up" data-count-to="<?= $revRaw ?>" data-prefix="$">$<?= number_format($revRaw, 0) ?></h3>
                            <p class="text-xs text-emerald-600 mt-2 font-medium">
                                <?= bloge_escape((string) $totalConfirmed) ?> confirmed sales
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-600">
                            <?= bloge_icon('chart', 'w-6 h-6') ?>
                        </div>
                    </div>
                    <div class="bg-white py-4 px-6 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between reveal-scale reveal-delay-100">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Active Users</p>
                            <h3 class="text-3xl font-bold text-blue-900 mt-1 count-up" data-count-to="<?= $totalCustomers ?>"><?= bloge_escape((string) $totalCustomers) ?></h3>
                            <p class="text-xs text-slate-400 mt-2 font-medium">
                                <?= bloge_escape((string) $activeAssignments) ?> package unlocks
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-lg bg-blue-50 flex items-center justify-center text-blue-600">
                            <?= bloge_icon('users', 'w-6 h-6') ?>
                        </div>
                    </div>
                    <div class="bg-white py-4 px-6 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between reveal-scale reveal-delay-200">
                        <div>
                            <p class="text-sm font-medium text-slate-500">API Access Sold</p>
                            <h3 class="text-3xl font-bold text-blue-900 mt-1 count-up" data-count-to="<?= $totalConfirmed ?>"><?= bloge_escape((string) $totalConfirmed) ?></h3>
                            <p class="text-xs text-slate-400 mt-2 font-medium">Confirmed via WhatsApp</p>
                        </div>
                        <div class="w-12 h-12 rounded-lg bg-amber-50 flex items-center justify-center text-amber-600">
                            <?= bloge_icon('packages', 'w-6 h-6') ?>
                        </div>
                    </div>
                    <div class="bg-white py-4 px-6 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between reveal-scale reveal-delay-300">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Support Cases</p>
                            <h3 class="text-3xl font-bold text-blue-900 mt-1 count-up" data-count-to="<?= $totalSupportMessages ?>"><?= $totalSupportMessages ?></h3>
                            <p class="text-xs text-blue-600 mt-2 font-medium">Messages in inbox</p>
                        </div>
                        <div class="w-12 h-12 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600">
                            <?= bloge_icon('notification', 'w-6 h-6') ?>
                        </div>
                    </div>
                </section>

                <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
                    <!-- Access Activation Card from overview -->
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 lg:col-span-3">
                        <div class="mb-6">
                            <h3 class="font-bold text-blue-900 text-lg">Access Activation</h3>
                            <p class="text-sm text-slate-500 mt-1">Activate REST endpoints, WebSockets connections, or API subscriptions for a customer.</p>
                        </div>
                        
                        <form method="post" class="space-y-4">
                            <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                            <input type="hidden" name="action" value="activate_package" />

                            <div>
                                <select class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" name="activation_type" required data-activation-type-select>
                                    <option value="blogger">REST Endpoint</option>
                                    <option value="wordpress">WebSocket Connection</option>
                                    <option value="api">API Subscriptions</option>
                                </select>
                            </div>

                            <div class="relative">
                                <input type="hidden" name="user_id" id="selected_user_id" required>
                                <button type="button" id="openUserSearchModal" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-left focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body text-slate-500 flex justify-between items-center group">
                                    <span id="selected_user_display">Select customer</span>
                                    <span class="text-slate-400 group-hover:text-slate-600 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                    </span>
                                </button>
                            </div>

                            <div>
                                <select class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" name="access_slug" required data-activation-item-select>
                                    <option value="">Select item</option>
                                    <?php foreach ($PACKAGES as $package): ?>
                                    <option
                                        value="<?= bloge_escape((string) $package['slug']) ?>"
                                        data-activation-type="<?= bloge_escape((string) ($package['template_type'] ?? 'blogger')) ?>">
                                        <?= bloge_escape((string) $package['name']) ?> • <?= bloge_escape(bloge_package_type_label((string) ($package['template_type'] ?? 'blogger'))) ?>
                                    </option>
                                    <?php endforeach; ?>
                                    <?php foreach ($apiPackages as $plan): ?>
                                    <option
                                        value="<?= bloge_escape((string) ($plan['slug'] ?? '')) ?>"
                                        data-activation-type="api">
                                        <?= bloge_escape((string) ($plan['name'] ?? '')) ?> • API Subscription
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <button class="w-full bg-blue-900 text-white font-bold py-3 rounded-xl hover:bg-blue-800 transition-colors" type="submit">Activate Access</button>
                        </form>
                    </div>

                    <!-- System Metrics Chart Card -->
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 lg:col-span-2">
                        <div class="mb-6 flex items-start justify-between gap-4">
                            <div>
                                <h3 class="font-bold text-blue-900 text-lg">Metrics Distribution</h3>
                                <p class="text-sm text-slate-500 mt-1">Live system data visualization.</p>
                            </div>
                            <!-- Backup Button -->
                            <form action="admin.php" method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= bloge_csrf_token() ?>">
                                <input type="hidden" name="action" value="backup_db">
                                <button type="submit" title="Download Database Backup" class="flex items-center justify-center w-11 h-11 bg-white border border-slate-200 rounded-full text-slate-600 hover:bg-slate-50 transition-colors shrink-0 relative group overflow-hidden shadow-sm">
                                    <?= bloge_icon('cloud-upload', 'w-[22px] h-[22px] group-hover:scale-110 transition-transform') ?>
                                </button>
                            </form>
                        </div>
                        <div id="metricsChart" style="width: 100%; height: 320px;"></div>
                    </div>
                </div>
            </section>
            
            <!-- ENDPOINTS PANEL -->
            <section id="templates" data-admin-panel="templates" class="hidden admin-panel">
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="p-6 border-b border-slate-50 flex items-center justify-between">
                        <h4 class="font-bold text-blue-900 text-lg">Managed Endpoints</h4>
                        <div class="flex items-center gap-3">
                            <a href="<?= bloge_url('index.php') ?>" class="px-4 py-2 bg-blue-50 text-blue-600 rounded-lg text-xs font-bold flex items-center gap-2 hover:bg-blue-100 transition-colors">
                                View Hub <?= bloge_icon('right', 'w-4 h-4') ?>
                            </a>
                            <button onclick="openCreatePackageModal()" class="px-4 py-2 bg-blue-900 text-white rounded-lg text-xs font-bold flex items-center gap-2 hover:bg-blue-800 transition-colors">
                                <?= bloge_icon('plus', 'w-4 h-4') ?> New Endpoint
                            </button>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/50 text-[11px] font-bold text-slate-400 uppercase tracking-widest border-b border-slate-100">
                                <tr>
                                    <th class="px-6 py-4">Overview</th>
                                    <th class="px-6 py-4">Endpoint</th>
                                    <th class="px-6 py-4">Schema</th>
                                    <th class="px-6 py-4">Category</th>
                                    <th class="px-6 py-4">Price</th>
                                    <th class="px-6 py-4">Sales</th>
                                    <th class="px-6 py-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <?php if (empty($PACKAGES)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-20">
                                        <div class="flex flex-col items-center justify-center text-center">
                                            <div class="w-16 h-16 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center mb-4">
                                                <?= bloge_icon('search', 'w-8 h-8') ?>
                                            </div>
                                            <h5 class="text-blue-900 font-bold">No Endpoints Found</h5>
                                            <p class="text-xs text-slate-500 mt-1 max-w-[220px]">Your catalog is currently empty. Start by adding your first template package.</p>
                                            <button onclick="openCreatePackageModal()" class="mt-4 px-5 py-2 bg-blue-900 text-white rounded-lg text-xs font-bold hover:bg-blue-800 transition-colors flex items-center gap-2">
                                                <?= bloge_icon('plus', 'w-3.5 h-3.5') ?> Add New Endpoint
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($PACKAGES as $package): ?>
                                    <tr class="hover:bg-slate-50/30 transition-colors cursor-pointer" onclick="window.location.href='<?= bloge_url('details.php?slug=' . rawurlencode((string) $package['slug'])) ?>'">
                                        <td class="px-6 py-4">
                                            <div class="w-16 h-10 bg-slate-100 rounded overflow-hidden">
                                                <img class="w-full h-full object-cover" src="<?= bloge_escape((string) $package['image']) ?>" alt="<?= bloge_escape((string) $package['name']) ?>" />
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <p class="font-bold text-blue-900 whitespace-nowrap"><?= bloge_escape((string) $package['name']) ?></p>
                                            <p class="text-xs text-slate-500 font-mono"><?= bloge_escape((string) $package['slug']) ?></p>
                                        </td>
                                        <td class="px-6 py-4 font-medium text-slate-700 whitespace-nowrap"><?= bloge_escape(bloge_package_type_label((string) ($package['template_type'] ?? 'blogger'))) ?></td>
                                        <td class="px-6 py-4 font-medium text-slate-700 whitespace-nowrap"><?= bloge_escape((string) $package['category']) ?></td>
                                        <td class="px-6 py-4 font-bold text-emerald-600"><?= bloge_escape((string) $package['price']) ?></td>
                                        <td class="px-6 py-4 font-medium text-slate-700"><?= bloge_escape((string) ($packageSales[$package['slug']] ?? 0)) ?></td>
                                        <td class="px-6 py-4 text-right whitespace-nowrap space-x-2">
                                            <div class="flex items-center justify-end gap-2" onclick="event.stopPropagation();">
                                                <button
                                                    type="button"
                                                    onclick='openEditPackageModal(<?= json_encode($package, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                                    class="w-8 h-8 rounded-full bg-slate-100 text-blue-600 hover:bg-blue-100 flex items-center justify-center transition-colors"
                                                    title="Edit Package">
                                                    <?= bloge_icon('edit', 'w-4 h-4 text-sm inline-block') ?>
                                                </button>
                                                <form method="post" onsubmit="event.stopPropagation(); return confirm('Delete this package permanently?');" class="inline-block">
                                                    <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                                                    <input type="hidden" name="action" value="delete_package" />
                                                    <input type="hidden" name="package_slug" value="<?= bloge_escape((string) $package['slug']) ?>" />
                                                    <button type="submit" class="w-8 h-8 rounded-full bg-red-50 text-red-600 hover:bg-red-100 flex items-center justify-center transition-colors" title="Delete package">
                                                        <?= bloge_icon('delet', 'w-4 h-4 text-sm inline-block') ?>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>



            <!-- API PACKAGES PANEL -->
            <section id="api-packages" data-admin-panel="api-packages" class="hidden admin-panel">
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="p-6 border-b border-slate-50 flex items-center justify-between">
                        <h4 class="font-bold text-blue-900">Existing API Packages</h4>
                        <button onclick="openCreateApiPackageModal()" class="px-5 py-2.5 bg-blue-900 text-white text-xs font-bold rounded-xl hover:bg-blue-800 transition-all flex items-center gap-2 shadow-sm">
                            <?= bloge_icon('plus', 'w-4 h-4') ?> New Package
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/50 text-[11px] font-bold text-slate-400 uppercase tracking-widest border-b border-slate-100">
                                <tr>
                                    <th class="px-6 py-4">Plan</th>
                                    <th class="px-6 py-4">Theme</th>
                                    <th class="px-6 py-4">Price</th>
                                    <th class="px-6 py-4">Billing</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4">CTA</th>
                                    <th class="px-6 py-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <?php if (empty($apiPackages)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-20">
                                        <div class="flex flex-col items-center justify-center text-center">
                                            <div class="w-16 h-16 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center mb-4">
                                                <?= bloge_icon('search', 'w-8 h-8') ?>
                                            </div>
                                            <h5 class="text-blue-900 font-bold">No API Packages</h5>
                                            <p class="text-xs text-slate-500 mt-1 max-w-[220px]">You haven't created any API plans yet. Defining plans allows you to monetize your endpoints.</p>
                                            <button onclick="openCreateApiPackageModal()" class="mt-4 px-5 py-2 bg-blue-900 text-white rounded-lg text-xs font-bold hover:bg-blue-800 transition-colors flex items-center gap-2">
                                                <?= bloge_icon('plus', 'w-3.5 h-3.5') ?> Create New Plan
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($apiPackages as $plan): ?>
                                    <tr class="hover:bg-slate-50/30 transition-colors">
                                        <td class="px-6 py-4">
                                            <p class="font-bold text-blue-900 whitespace-nowrap"><?= bloge_escape((string) ($plan['name'] ?? '')) ?></p>
                                            <p class="text-xs text-slate-500 font-mono"><?= bloge_escape((string) ($plan['slug'] ?? '')) ?></p>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider rounded-lg <?= ($plan['theme'] ?? 'pro') === 'premium' ? 'bg-indigo-100 text-indigo-700' : (($plan['theme'] ?? 'pro') === 'free' ? 'bg-slate-100 text-slate-600' : 'bg-blue-100 text-blue-700') ?>">
                                                <?= bloge_escape(bloge_api_package_theme_label((string) ($plan['theme'] ?? 'pro'))) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 font-bold text-emerald-600"><?= bloge_escape((string) ($plan['currency'] ?? 'USD')) ?> <?= bloge_escape((string) ($plan['price'] ?? '')) ?></td>
                                        <td class="px-6 py-4 text-sm font-medium text-slate-700 whitespace-nowrap"><?= bloge_escape((string) ($plan['billing_note'] ?? '')) ?: 'Custom' ?></td>
                                        <td class="px-6 py-4">
                                            <?php if (!empty($plan['is_featured'])): ?>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 text-amber-700">Featured</span>
                                            <?php else: ?>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-500">Standard</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium text-slate-700 whitespace-nowrap"><?= bloge_escape((string) ($plan['cta_text'] ?? 'Get Started')) ?></td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                <button
                                                    type="button"
                                                    onclick='openEditApiPackageModal(<?= json_encode($plan, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                                    class="w-8 h-8 rounded-full bg-slate-100 text-blue-600 hover:bg-blue-100 flex items-center justify-center transition-colors"
                                                    title="Edit API Package">
                                                    <?= bloge_icon('edit', 'w-4 h-4 text-sm inline-block') ?>
                                                </button>
                                                <form method="post" onsubmit="return confirm('Delete this API package permanently?');" class="inline-block">
                                                    <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                                                    <input type="hidden" name="action" value="delete_api_package" />
                                                    <input type="hidden" name="api_package_slug" value="<?= bloge_escape((string) ($plan['slug'] ?? '')) ?>" />
                                                    <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-full bg-red-50 text-red-600 hover:bg-red-100 transition-colors" title="Delete API package">
                                                        <?= bloge_icon('delet', 'w-4 h-4 text-sm inline-block') ?>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- USERS PANEL -->
            <section id="users" data-admin-panel="users" class="hidden admin-panel">
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="p-6 border-b border-slate-50 flex items-center justify-between">
                        <div>
                            <h4 class="font-bold text-blue-900 text-lg">User Management</h4>
                            <p class="text-sm text-slate-500 mt-1">Monitor platform activity, access state, and permission levels.</p>
                        </div>
                        <!-- Search Bar -->
                        <div class="relative flex items-center">
                            <span class="absolute left-3 text-slate-400">
                                <?= bloge_icon('search', 'w-4 h-4') ?>
                            </span>
                            <input type="text" id="user-search-input" placeholder="Search users..." class="pl-9 pr-4 py-2 bg-transparent border border-slate-200 rounded-lg text-sm w-64 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" />
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/50 text-[11px] font-bold text-slate-400 uppercase tracking-widest border-b border-slate-100">
                                <tr>
                                    <th class="px-6 py-4">User</th>
                                    <th class="px-6 py-4">Role</th>
                                    <th class="px-6 py-4">Activity</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4">Joined Date</th>
                                    <th class="px-6 py-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="user-table-body" class="divide-y divide-slate-50">
                                <?php
                                $totalUserCount = count($users);
                                $visibleStart = max(0, $totalUserCount - 5);
                                ?>
                                <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-20">
                                        <div class="flex flex-col items-center justify-center text-center">
                                            <div class="w-16 h-16 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center mb-4">
                                                <?= bloge_icon('search', 'w-8 h-8') ?>
                                            </div>
                                            <h5 class="text-blue-900 font-bold">No Users Found</h5>
                                            <p class="text-xs text-slate-500 mt-1 max-w-[220px]">The user database is currently empty. New registered users will appear here automatically.</p>
                                        </div>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $index => $userR): ?>
                                    <?php $status = $userStatus($userR); 
                                          $uName = trim((string) ($userR['name'] ?? 'Unknown user'));
                                          $uInit = $userInitials($uName);
                                          $isInitiallyHidden = $index < $visibleStart;
                                    ?>
                                    <tr class="hover:bg-slate-50/30 transition-colors user-row <?= $isInitiallyHidden ? 'hidden' : '' ?>" data-search-terms="<?= bloge_escape(strtolower($uName . ' ' . ($userR['email'] ?? ''))) ?>">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-white text-sm shrink-0 shadow-sm <?= $userAvatarClass((string) ($userR['role'] ?? 'user'), (int) $index) ?>">
                                                    <span class="text-white"><?= bloge_escape($uInit) ?></span>
                                                </div>
                                                <div>
                                                    <p class="font-bold text-blue-900 whitespace-nowrap leading-tight"><?= bloge_escape($uName) ?></p>
                                                    <p class="text-[11px] text-slate-500 font-mono mt-0.5"><?= bloge_escape((string) ($userR['email'] ?? '')) ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 font-medium text-slate-700 whitespace-nowrap"><?= bloge_escape(ucfirst((string) ($userR['role'] ?? 'user'))) ?></td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                <div class="w-24 h-2 bg-slate-100 rounded-full overflow-hidden">
                                                    <div class="h-full bg-blue-500 rounded-full" style="width: <?= $userActivityPercent($userR) ?>%"></div>
                                                </div>
                                                <span class="text-xs font-bold text-slate-500 shadow-sm"><?= bloge_escape((string) $userActivityPercent($userR)) ?>%</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4" data-user-status="<?= (int) ($userR['id'] ?? 0) ?>">
                                            <?php
                                            $lastActivityStr = $userR['last_activity'] ?? null;
                                            $isOnline = false;
                                            if ($lastActivityStr) {
                                                $lastActivityTime = strtotime($lastActivityStr);
                                                if (time() - $lastActivityTime < 300) {
                                                    $isOnline = true;
                                                }
                                            }
                                            ?>
                                            <?php if ($isOnline): ?>
                                            <span class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider rounded-lg border bg-emerald-50 text-emerald-700 border-emerald-200 flex items-center gap-1.5 w-max">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Online
                                            </span>
                                            <?php else: ?>
                                            <span class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider rounded-lg border bg-slate-100 text-slate-600 border-slate-200 flex items-center gap-1.5 w-max">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Offline
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-bold text-blue-900 whitespace-nowrap">
                                            <?= bloge_escape(date('M j, Y', strtotime($userR['created_at'] ?? 'now'))) ?>
                                        </td>
                                        <td class="px-6 py-4 text-right whitespace-nowrap space-x-2">
                                            <div class="flex items-center justify-end gap-2">
                                                <button 
                                                    type="button" 
                                                    class="w-8 h-8 rounded-full bg-slate-100 text-blue-600 hover:bg-blue-100 flex items-center justify-center transition-colors"
                                                    onclick='openEditUserModal(<?= json_encode($userR) ?>)'
                                                    title="Edit User">
                                                    <?= bloge_icon('edit', 'w-4 h-4 text-sm inline-block') ?>
                                                </button>
                                                <form method="post" onsubmit="return confirm('Delete this user permanently?');" class="inline-block">
                                                    <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                                                    <input type="hidden" name="action" value="delete_user" />
                                                    <input type="hidden" name="user_id" value="<?= (int) $userR['id'] ?>" />
                                                    <button type="submit" class="w-8 h-8 rounded-full bg-red-50 text-red-600 hover:bg-red-100 flex items-center justify-center transition-colors" title="Delete User">
                                                        <?= bloge_icon('delet', 'w-4 h-4 text-sm inline-block') ?>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <tr id="user-no-results" class="hidden">
                                        <td colspan="6" class="px-6 py-12">
                                            <div class="flex flex-col items-center justify-center text-center text-slate-400">
                                                <div class="w-12 h-12 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center mb-3">
                                                    <?= bloge_icon('search', 'w-6 h-6') ?>
                                                </div>
                                                <p class="text-sm font-bold text-slate-600">No matches found</p>
                                                <p class="text-[11px] mt-1">Try adjusting your search terms.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- SUPPORT MESSAGES PANEL -->
            <section id="support-messages" data-admin-panel="support-messages" class="hidden admin-panel">
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="p-6 border-b border-slate-50 flex items-center justify-between">
                        <h4 class="font-bold text-blue-900 text-lg">Support Inbox</h4>
                        <span class="px-3 py-1 bg-blue-50 text-blue-600 rounded-full text-[10px] font-black uppercase tracking-widest">
                            <?= $totalSupportMessages ?> Messages
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/50 text-[11px] font-bold text-slate-400 uppercase tracking-widest border-b border-slate-100">
                                <tr>
                                    <th class="px-6 py-4">Sender</th>
                                    <th class="px-6 py-4">Topic</th>
                                    <th class="px-6 py-4">Message</th>
                                    <th class="px-6 py-4">Date</th>
                                    <th class="px-6 py-4 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <?php if (empty($supportMessages)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-20">
                                        <div class="flex flex-col items-center justify-center text-center">
                                            <div class="w-16 h-16 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center mb-4">
                                                <?= bloge_icon('notification', 'w-8 h-8') ?>
                                            </div>
                                            <h5 class="text-blue-900 font-bold">Inbox is Empty</h5>
                                            <p class="text-xs text-slate-500 mt-1 max-w-[220px]">You have no new support requests or messages at the moment.</p>
                                        </div>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($supportMessages as $msg): ?>
                                <tr class="hover:bg-slate-50/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <p class="font-bold text-blue-900"><?= bloge_escape((string)$msg['name']) ?></p>
                                        <p class="text-xs text-slate-500"><?= bloge_escape((string)$msg['email']) ?></p>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-medium text-slate-600">
                                        <span class="px-2 py-1 bg-slate-100 rounded-md text-[10px]"><?= bloge_escape((string)$msg['topic']) ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="space-y-2">
                                            <p class="text-sm text-slate-600 max-w-xs" title="<?= bloge_escape((string)$msg['message']) ?>">
                                                <?= bloge_escape((string)$msg['message']) ?>
                                            </p>
                                            <?php if (!empty($msg['reply_content'])): ?>
                                            <div class="pl-3 border-l-2 border-indigo-200 py-1">
                                                <p class="text-[11px] font-bold text-indigo-600 uppercase tracking-tighter mb-1">Our Reply • <?= date('M d', strtotime((string)$msg['replied_at'])) ?></p>
                                                <p class="text-xs text-slate-500 italic"><?= bloge_escape((string)$msg['reply_content']) ?></p>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-500 font-medium">
                                        <?= date('M d, Y • H:i', strtotime((string)$msg['created_at'])) ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <button 
                                                type="button" 
                                                onclick="openReplyModal(<?= bloge_escape(json_encode($msg)) ?>)"
                                                class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 hover:bg-blue-100 flex items-center justify-center transition-colors"
                                                title="Reply to message">
                                                <?= bloge_icon('edit', 'w-4 h-4') ?>
                                            </button>
                                            <form method="post" onsubmit="return confirm('Delete this message permanently?');" class="inline-block">
                                                <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                                                <input type="hidden" name="action" value="delete_support" />
                                                <input type="hidden" name="message_id" value="<?= bloge_escape((string)$msg['id']) ?>" />
                                                <button type="submit" class="w-8 h-8 rounded-full bg-red-50 text-red-600 hover:bg-red-100 flex items-center justify-center transition-colors" title="Delete message">
                                                    <?= bloge_icon('delet', 'w-4 h-4') ?>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- UNIFIED SETTINGS PANEL -->
            <section id="contact-settings" data-admin-panel="contact-settings" class="hidden admin-panel">

                <!-- Sub-tab bar -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-1.5 mb-6 flex gap-1 overflow-x-auto">
                    <button type="button" data-settings-subtab="general" class="settings-subtab-btn px-4 py-2.5 rounded-lg text-sm font-bold transition-all whitespace-nowrap bg-blue-900 text-white">General</button>
                    <button type="button" data-settings-subtab="hero-media" class="settings-subtab-btn px-4 py-2.5 rounded-lg text-sm font-bold transition-all whitespace-nowrap text-slate-500 hover:text-blue-900 hover:bg-slate-50">Hero Media</button>
                    <button type="button" data-settings-subtab="email" class="settings-subtab-btn px-4 py-2.5 rounded-lg text-sm font-bold transition-all whitespace-nowrap text-slate-500 hover:text-blue-900 hover:bg-slate-50">Email Settings</button>
                    <button type="button" data-settings-subtab="paypal" class="settings-subtab-btn px-4 py-2.5 rounded-lg text-sm font-bold transition-all whitespace-nowrap text-slate-500 hover:text-blue-900 hover:bg-slate-50">
                        PayPal
                        <span class="ml-1.5 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-widest rounded
                            <?= bloge_paypal_setting('mode') === 'live' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                            <?= bloge_paypal_setting('mode') === 'live' ? 'LIVE' : 'SANDBOX' ?>
                        </span>
                    </button>
                    <button type="button" data-settings-subtab="database" class="settings-subtab-btn px-4 py-2.5 rounded-lg text-sm font-bold transition-all whitespace-nowrap text-slate-500 hover:text-blue-900 hover:bg-slate-50">Database</button>
                </div>

                <!-- SUB: General -->
                <div data-settings-pane="general" class="settings-pane">
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
                        <div class="mb-6 flex items-center justify-between">
                            <h3 class="font-bold text-blue-900 text-lg">Contact Settings</h3>
                            <span class="px-3 py-1 bg-blue-50 text-blue-700 text-xs font-bold rounded-lg">Admin</span>
                        </div>

                        <form method="post" enctype="multipart/form-data" class="space-y-6">
                            <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                            <input type="hidden" name="action" value="save_contact_settings" />

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Site Title</label>
                                    <input type="text" name="site_title" value="<?= bloge_escape($contactForm['site_title'] ?: bloge_get_site_title()) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="<?= bloge_escape(SITE_NAME) ?>" />
                                    <p class="text-xs text-slate-400">Appears in the browser tab and search engine results.</p>
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Site Description</label>
                                    <input type="text" name="site_description" value="<?= bloge_escape($contactForm['site_description'] ?: (bloge_get_site_description() ?: 'Get real-time, licensed football data with ' . SITE_NAME . '. We provide high-speed sports stats, live scores, and match analytics with millisecond precision.')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="A short description of your site for SEO..." />
                                    <p class="text-xs text-slate-400">Used for meta description and Open Graph tags.</p>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Custom Header Code</label>
                                <textarea name="site_header_code" rows="5" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-mono text-xs" placeholder="<meta name=&quot;google-site-verification&quot; content=&quot;...&quot;>&#10;<script async src=&quot;https://www.googletagmanager.com/...&quot;></script>"><?= bloge_escape((string) ($contactForm['site_header_code'] ?? '')) ?></textarea>
                                <p class="text-xs text-slate-400">Add meta tags, analytics scripts, or any HTML to the &lt;head&gt; of all pages. Use with caution.</p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">WhatsApp Number</label>
                                    <input type="text" name="whatsapp_number" value="<?= bloge_escape((string) ($contactForm['whatsapp_number'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="0643641248" />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Telegram</label>
                                    <input type="text" name="telegram" value="<?= bloge_escape((string) ($contactForm['telegram'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="@your_channel or https://t.me/..." />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">X (Twitter)</label>
                                    <input type="text" name="x" value="<?= bloge_escape((string) ($contactForm['x'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="@your_account or https://x.com/..." />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Gmail / Email</label>
                                    <input type="email" name="gmail" value="<?= bloge_escape((string) ($contactForm['gmail'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="example@gmail.com" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-slate-50/50 p-6 rounded-xl border border-slate-100">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Site Logo (Recommended: SVG or PNG)</label>
                                    <input type="file" name="site_logo" accept=".png,.jpg,.jpeg,.gif,.webp,.svg,image/*" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                                </div>
                                <?php if (!empty($contactForm['site_logo'])): ?>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900 block">Current Logo Preview</label>
                                    <div class="inline-flex items-center justify-center p-4 bg-white border border-slate-200 rounded-xl shadow-sm min-w-[200px]">
                                        <img src="<?= bloge_escape($contactForm['site_logo']) ?>" alt="Current Logo" class="max-h-12 w-auto" />
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-slate-50/50 p-6 rounded-xl border border-slate-100">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Site Favicon (Icon for Browser Tab)</label>
                                    <input type="file" name="site_favicon" accept=".png,.jpg,.jpeg,.ico,.svg,.webp" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                                </div>
                                <?php if (!empty($contactForm['site_favicon'])): ?>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900 block">Current Favicon Preview</label>
                                    <div class="inline-flex items-center justify-center p-3 bg-white border border-slate-200 rounded-xl shadow-sm">
                                        <img src="<?= bloge_escape($contactForm['site_favicon']) ?>" alt="Current Favicon" class="w-8 h-8 object-contain" />
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <button class="px-6 py-3 bg-blue-900 text-white rounded-xl text-sm font-bold shadow-sm hover:bg-blue-800 transition-colors text-center" type="submit">
                                Save Contact Settings
                            </button>
                        </form>
                    </div>
                </div>

                <!-- SUB: Hero Media -->
                <div data-settings-pane="hero-media" class="settings-pane hidden">
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
                        <div class="mb-6 flex items-center gap-3">
                            <div class="p-2 bg-violet-50 text-violet-600 rounded-lg">
                                <?= bloge_icon('packages', 'w-6 h-6') ?>
                            </div>
                            <div>
                                <h3 class="font-bold text-blue-900 text-lg">Hero Media</h3>
                                <p class="text-xs text-slate-500">Configure the background video and fallback image on the homepage.</p>
                            </div>
                        </div>

                        <form method="post" enctype="multipart/form-data" class="space-y-6">
                            <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                            <input type="hidden" name="action" value="save_contact_settings" />

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                <!-- Video Section -->
                                <div class="space-y-4">
                                    <div class="space-y-2">
                                        <label class="text-sm font-bold text-blue-900">Upload Hero Video</label>
                                        <input type="file" name="hero_video_file" accept="video/mp4,video/webm,video/ogg" class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100 transition-colors file:cursor-pointer p-1.5 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                                        <p class="text-[10px] text-slate-400">Recommended: .mp4 (Web Optimized)</p>
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-sm font-bold text-blue-900">Or use Video URL</label>
                                        <input type="text" name="hero_video_url" value="<?= bloge_escape((string) ($contactForm['hero_video_url'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-violet-500/20 focus:border-violet-500 transition-all font-body" placeholder="assets/video/kora.mp4" />
                                    </div>
                                </div>


                                <!-- Side Image Section -->
                                <div class="space-y-4">
                                    <div class="space-y-2">
                                        <label class="text-sm font-bold text-blue-900">Upload Feature Illustration</label>
                                        <input type="file" name="hero_side_image_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition-colors file:cursor-pointer p-1.5 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                                        <p class="text-[10px] text-slate-400">Large illustration shown next to benefits</p>
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-sm font-bold text-blue-900">Or use Illustration URL</label>
                                        <input type="text" name="hero_side_image_url" value="<?= bloge_escape((string) ($contactForm['hero_side_image_url'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all font-body" placeholder="assets/images/hayachout.png" />
                                    </div>
                                </div>
                            </div>



                            <button class="px-6 py-3 bg-blue-900 text-white rounded-xl text-sm font-bold shadow-sm hover:bg-blue-800 transition-colors text-center" type="submit">
                                Save Hero Media
                            </button>
                        </form>
                    </div>
                </div>

                <!-- SUB: Email Settings -->
                <div data-settings-pane="email" class="settings-pane hidden">
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
                        <div class="mb-6 flex items-center gap-3">
                            <div class="p-2 bg-indigo-50 text-indigo-600 rounded-lg">
                                <?= bloge_icon('email', 'w-6 h-6') ?>
                            </div>
                            <div>
                                <h3 class="font-bold text-blue-900 text-lg">Email & SMTP Settings</h3>
                                <p class="text-xs text-slate-500">Configure how the system sends replies to users.</p>
                            </div>
                        </div>

                        <form method="post" class="space-y-6">
                            <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                            <input type="hidden" name="action" value="save_contact_settings" />

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">SMTP Host</label>
                                    <input type="text" name="smtp_host" value="<?= bloge_escape((string)($contactForm['smtp_host'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="smtp.gmail.com" />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">SMTP Port</label>
                                    <input type="text" name="smtp_port" value="<?= bloge_escape((string)($contactForm['smtp_port'] ?? '587')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="587" />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">SMTP Username</label>
                                    <input type="text" name="smtp_user" value="<?= bloge_escape((string)($contactForm['smtp_user'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="your-email@gmail.com" />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">SMTP Password / App Password</label>
                                    <input type="password" name="smtp_pass" value="<?= bloge_escape((string)($contactForm['smtp_pass'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="••••••••••••" />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Encryption</label>
                                    <select name="smtp_encryption" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body">
                                        <option value="tls" <?= ($contactForm['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS (Recommended)</option>
                                        <option value="ssl" <?= ($contactForm['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                        <option value="none" <?= ($contactForm['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' ?>>None</option>
                                    </select>
                                </div>
                            </div>

                            <div class="bg-amber-50 rounded-xl p-4 border border-amber-100">
                                <div class="flex gap-3">
                                    <div class="text-amber-600 mt-0.5"><?= bloge_icon('notification', 'w-5 h-5') ?></div>
                                    <div class="text-xs text-amber-800 leading-relaxed">
                                        <strong>Important for Gmail users:</strong> Use an "App Password" instead of your regular Gmail password. You can generate one in your Google Account Security settings under 2-Step Verification.
                                    </div>
                                </div>
                            </div>

                            <button class="px-6 py-3 bg-blue-900 text-white rounded-xl text-sm font-bold shadow-sm hover:bg-blue-800 transition-colors text-center" type="submit">
                                Save Email Settings
                            </button>
                        </form>
                    </div>
                </div>

                <!-- SUB: PayPal -->
                <div data-settings-pane="paypal" class="settings-pane hidden">
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
                        <div class="mb-6 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="p-2 bg-amber-50 text-amber-600 rounded-lg">
                                    <?= bloge_icon('key', 'w-6 h-6') ?>
                                </div>
                                <div>
                                    <h3 class="font-bold text-blue-900 text-lg">PayPal Integration</h3>
                                    <p class="text-xs text-slate-500">Configure your PayPal API credentials for processing payments.</p>
                                </div>
                            </div>
                        </div>

                        <form method="post" class="space-y-6">
                            <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                            <input type="hidden" name="action" value="save_contact_settings" />

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Client ID</label>
                                    <input type="text" name="paypal_client_id" value="<?= bloge_escape((string) ($contactForm['paypal_client_id'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all font-mono text-xs" placeholder="AafB_4fwCDX..." />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Secret Key</label>
                                    <input type="password" name="paypal_secret" value="<?= bloge_escape((string) ($contactForm['paypal_secret'] ?? '')) ?>" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all font-mono text-xs" placeholder="••••••••••••" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Environment Mode</label>
                                    <select name="paypal_mode" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
                                        <option value="sandbox" <?= ($contactForm['paypal_mode'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' ?>>Sandbox (Testing)</option>
                                        <option value="live" <?= ($contactForm['paypal_mode'] ?? '') === 'live' ? 'selected' : '' ?>>Live (Production)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="bg-amber-50 rounded-xl p-4 border border-amber-100">
                                <div class="flex gap-3">
                                    <div class="text-amber-600 mt-0.5"><?= bloge_icon('notification', 'w-5 h-5') ?></div>
                                    <div class="text-xs text-amber-800 leading-relaxed">
                                        <strong>Important:</strong> Switch to <strong>Live</strong> mode only after testing with Sandbox. PayPal credentials can be found in your <a href="https://developer.paypal.com/dashboard" target="_blank" class="underline font-bold">PayPal Developer Dashboard</a>.
                                    </div>
                                </div>
                            </div>

                            <button class="px-6 py-3 bg-blue-900 text-white rounded-xl text-sm font-bold shadow-sm hover:bg-blue-800 transition-colors text-center" type="submit">
                                Save PayPal Settings
                            </button>
                        </form>
                    </div>
                </div>

                <!-- SUB: Database -->
                <div data-settings-pane="database" class="settings-pane hidden">
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
                        <div class="mb-6 flex items-center gap-3">
                            <div class="p-2 bg-slate-100 text-slate-600 rounded-lg">
                                <?= bloge_icon('database', 'w-6 h-6') ?>
                            </div>
                            <div>
                                <h3 class="font-bold text-blue-900 text-lg">Database Management</h3>
                                <p class="text-xs text-slate-500">Backup, restore, or reset your platform data.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <!-- Backup & Restore -->
                            <div class="space-y-6">
                                <div class="space-y-3">
                                    <h4 class="text-sm font-bold text-blue-900 flex items-center gap-2">
                                        <?= bloge_icon('cloud-download', 'w-4 h-4') ?> Backup Database
                                    </h4>
                                    <p class="text-xs text-slate-500">Download a full SQL dump of your current database including all tables and data.</p>
                                    <form method="post">
                                        <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                                        <input type="hidden" name="action" value="backup_db" />
                                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-blue-900 text-white rounded-xl text-sm font-bold hover:bg-blue-800 transition-colors shadow-sm">
                                            <?= bloge_icon('cloud-download', 'w-4 h-4') ?> Download SQL Backup
                                        </button>
                                    </form>
                                </div>

                                <div class="pt-6 border-t border-slate-50 space-y-3">
                                    <h4 class="text-sm font-bold text-blue-900 flex items-center gap-2">
                                        <?= bloge_icon('cloud-upload', 'w-4 h-4') ?> Restore Database
                                    </h4>
                                    <p class="text-xs text-slate-500">Upload a previously exported SQL file to restore your database. <span class="text-amber-600 font-bold">This will overwrite current data!</span></p>
                                    <form method="post" enctype="multipart/form-data" class="space-y-4">
                                        <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                                        <input type="hidden" name="action" value="restore_db" />
                                        <div class="relative group">
                                            <input type="file" name="backup_file" accept=".sql" required class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                                        </div>
                                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-indigo-600 text-white rounded-xl text-sm font-bold hover:bg-indigo-700 transition-colors shadow-sm" onclick="return confirm('WARNING: This will replace your entire database. Are you sure you want to continue?');">
                                            <?= bloge_icon('refresh', 'w-4 h-4') ?> Import & Restore
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Dangerous Area -->
                            <div class="bg-red-50/50 p-6 rounded-2xl border border-red-100 space-y-4">
                                <div class="flex items-center gap-3 text-red-600">
                                    <?= bloge_icon('danger-triangle', 'w-6 h-6') ?>
                                    <h4 class="text-sm font-black uppercase tracking-widest">Dangerous Area</h4>
                                </div>
                                <div class="space-y-3">
                                    <h5 class="text-sm font-bold text-red-900">Reset Platform to Defaults</h5>
                                    <p class="text-[11px] text-red-700 leading-relaxed">
                                        This action will permanently delete:
                                        <br/>• All users except for you (the admin).
                                        <br/>• All package assignments and purchase history.
                                        <br/>• All support messages and ratings.
                                        <br/>• All created API packages.
                                    </p>
                                </div>
                                <form method="post" class="pt-2">
                                    <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                                    <input type="hidden" name="action" value="reset_db" />
                                    
                                    <label class="flex items-start gap-2 mb-4 group cursor-pointer bg-red-100/50 p-3 rounded-xl border border-red-200">
                                        <input type="checkbox" name="wipe_uploads" value="1" class="mt-0.5 w-4 h-4 text-red-600 rounded border-red-300 focus:ring-red-500 cursor-pointer" />
                                        <span class="text-[11px] font-bold text-red-900 group-hover:text-red-700 transition-colors leading-relaxed">
                                            Also delete all uploaded files (images, videos, logos, etc.)
                                            <span class="block font-normal mt-0.5 opacity-80">This will empty the /uploads directory entirely.</span>
                                        </span>
                                    </label>

                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-6 py-3 bg-red-600 text-white rounded-xl text-sm font-black uppercase tracking-widest hover:bg-red-700 transition-colors shadow-sm shadow-red-200" onclick="return confirm('CRITICAL WARNING: This action CANNOT BE UNDONE. All data except your admin account will be wiped. Are you absolutely certain?');">
                                        <?= bloge_icon('delet', 'w-4 h-4') ?> Wipe Everything
                                    </button>
                                    <p class="text-[10px] text-center text-red-400 mt-2">Only the primary admin account will be preserved.</p>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            </section>
        </div>

    </main>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="fixed inset-0 z-[100] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" aria-hidden="true" onclick="closeEditUserModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                <div class="bg-white px-8 pt-6 pb-8">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-blue-900" id="modal-title">Edit User</h3>
                        <button type="button" class="text-slate-400 hover:text-slate-600 transition-colors" onclick="closeEditUserModal()">
                            <?= bloge_icon('close', 'w-6 h-6') ?>
                        </button>
                    </div>
                    
                    <form method="post" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                        <input type="hidden" name="action" value="edit_user" />
                        <input type="hidden" name="user_id" id="edit_user_id" />
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Name</label>
                                <input type="text" name="name" id="edit_user_name" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Email (Gmail)</label>
                                <input type="email" name="email" id="edit_user_email" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">New Password (leave blank to keep current)</label>
                                <div class="relative">
                                    <input type="password" name="password" class="w-full pl-4 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" placeholder="••••••••" />
                                    <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-600 transition-colors" onclick="const input = this.previousElementSibling; const isPw = input.type === 'password'; input.type = isPw ? 'text' : 'password'; this.querySelector('.eye-closed-icon').classList.toggle('hidden', isPw); this.querySelector('.eye-icon').classList.toggle('hidden', !isPw);" aria-label="Toggle password visibility">
                                        <span class="eye-closed-icon"><?= bloge_icon('eye-closed', 'w-5 h-5') ?></span>
                                        <span class="eye-icon hidden"><?= bloge_icon('eye', 'w-5 h-5') ?></span>
                                    </button>
                                </div>
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Role</label>
                                <select name="role" id="edit_user_role" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body">
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <label class="text-sm font-bold text-blue-900 block">Active Subscriptions</label>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 max-h-60 overflow-y-auto p-4 bg-slate-50 rounded-xl border border-slate-200">
                                <div>
                                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Templates</h4>
                                    <?php foreach ($PACKAGES as $package): ?>
                                    <label class="flex items-center gap-2 py-1 cursor-pointer group">
                                        <input type="checkbox" name="package_slugs[]" value="<?= bloge_escape((string) $package['slug']) ?>" class="rounded text-blue-600 focus:ring-blue-500" />
                                        <span class="text-sm text-slate-700 group-hover:text-blue-700 transition-colors"><?= bloge_escape((string) $package['name']) ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">API Packages</h4>
                                    <?php foreach ($apiPackages as $plan): ?>
                                    <label class="flex items-center gap-2 py-1 cursor-pointer group">
                                        <input type="checkbox" name="api_package_slugs[]" value="<?= bloge_escape((string) $plan['slug']) ?>" class="rounded text-blue-600 focus:ring-blue-500" />
                                        <span class="text-sm text-slate-700 group-hover:text-blue-700 transition-colors"><?= bloge_escape((string) $plan['name']) ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4">
                            <button type="button" class="px-6 py-2.5 bg-slate-100 text-slate-700 rounded-xl text-sm font-bold hover:bg-slate-200 transition-colors" onclick="closeEditUserModal()">Cancel</button>
                            <button type="submit" class="px-6 py-2.5 bg-blue-900 text-white rounded-xl text-sm font-bold hover:bg-blue-800 transition-colors">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Reply Support Modal -->
    <div id="replySupportModal" class="fixed inset-0 z-[100] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" aria-hidden="true" onclick="closeReplyModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
                <div class="bg-white px-8 pt-6 pb-8">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-blue-900">Reply to Message</h3>
                        <button type="button" class="text-slate-400 hover:text-slate-600 transition-colors" onclick="closeReplyModal()">
                            <?= bloge_icon('close', 'w-6 h-6') ?>
                        </button>
                    </div>
                    
                    <form method="post" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                        <input type="hidden" name="action" value="reply_support" />
                        <input type="hidden" name="message_id" id="reply_message_id" />
                        
                        <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 space-y-3">
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">From</p>
                                    <p class="text-sm font-bold text-blue-900" id="reply_from_name"></p>
                                    <p class="text-xs text-slate-500" id="reply_from_email"></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Topic</p>
                                    <p class="text-xs font-medium text-slate-600" id="reply_topic"></p>
                                </div>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Message</p>
                                <p class="text-sm text-slate-600 mt-1 italic" id="reply_original_message"></p>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900">Your Reply</label>
                            <textarea name="reply_content" id="reply_textarea" rows="4" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body resize-none" placeholder="Write your response here..."></textarea>
                        </div>

                        <div class="flex justify-end gap-3 pt-4">
                            <button type="button" class="px-6 py-2.5 bg-slate-100 text-slate-700 rounded-xl text-sm font-bold hover:bg-slate-200 transition-colors" onclick="closeReplyModal()">Cancel</button>
                            <button type="submit" class="px-6 py-2.5 bg-blue-900 text-white rounded-xl text-sm font-bold hover:bg-blue-800 transition-colors">Send Reply</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openReplyModal(msg) {
            document.getElementById('reply_message_id').value = msg.id;
            document.getElementById('reply_from_name').textContent = msg.name;
            document.getElementById('reply_from_email').textContent = msg.email;
            document.getElementById('reply_topic').textContent = msg.topic;
            document.getElementById('reply_original_message').textContent = msg.message;
            document.getElementById('reply_textarea').value = msg.reply_content || '';
            
            document.getElementById('replySupportModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeReplyModal() {
            document.getElementById('replySupportModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function openEditUserModal(user) {
            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_user_name').value = user.name;
            document.getElementById('edit_user_email').value = user.email;
            document.getElementById('edit_user_role').value = user.role;
            
            // Handle checkboxes for packages
            const packageCheckboxes = document.querySelectorAll('input[name="package_slugs[]"]');
            packageCheckboxes.forEach(cb => {
                cb.checked = user.package_slugs.includes(cb.value);
            });
            
            // Handle checkboxes for api packages
            const apiPackageCheckboxes = document.querySelectorAll('input[name="api_package_slugs[]"]');
            apiPackageCheckboxes.forEach(cb => {
                cb.checked = user.api_package_slugs.includes(cb.value);
            });
            
            document.getElementById('editUserModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeEditUserModal() {
            document.getElementById('editUserModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    </script>

    <!-- Edit Package Modal -->
    <div id="editPackageModal" class="fixed inset-0 z-[100] hidden overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" onclick="closeEditPackageModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                <div class="bg-white px-8 pt-6 pb-8">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-blue-900">Edit Package</h3>
                        <button type="button" class="text-slate-400 hover:text-slate-600 transition-colors" onclick="closeEditPackageModal()">
                            <?= bloge_icon('close', 'w-6 h-6') ?>
                        </button>
                    </div>

                    <form method="post" class="space-y-6" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                        <input type="hidden" name="action" value="edit_package" />
                        <input type="hidden" name="package_slug" id="edit_pkg_slug" />

                        <!-- Basic Info Section -->
                        <div class="space-y-4">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Basic Information</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Name</label>
                                    <input type="text" name="name" id="edit_pkg_name" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Category</label>
                                    <input type="text" name="category" id="edit_pkg_category" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Price</label>
                                    <input type="text" name="price" id="edit_pkg_price" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Rating</label>
                                    <input type="text" name="rating" id="edit_pkg_rating" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" placeholder="5.0" />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Downloads</label>
                                    <input type="text" name="downloads" id="edit_pkg_downloads" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" placeholder="0" />
                                </div>
                            </div>
                            
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Summary</label>
                                <textarea name="summary" id="edit_pkg_summary" rows="2" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all resize-none"></textarea>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Updated Label</label>
                                <input type="text" name="updated_label" id="edit_pkg_updated" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" placeholder="Updated now" />
                            </div>
                        </div>

                        <!-- Media & Files Section -->
                        <div class="space-y-4 pt-4 border-t border-slate-100">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Media & Assets</h4>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900 flex items-center gap-2">
                                        <?= bloge_icon('image', 'w-4 h-4') ?> Main Image
                                    </label>
                                    <input type="file" name="image_file" accept="image/*" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900 flex items-center gap-2">
                                        <?= bloge_icon('grid', 'w-4 h-4') ?> Gallery Images
                                    </label>
                                    <input type="file" name="gallery_files[]" multiple accept="image/*" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                                </div>
                            </div>

                            <div class="space-y-2" id="edit_pkg_file_area">
                                <label class="text-sm font-bold text-blue-900 flex items-center gap-2" id="edit_pkg_file_label">
                                    <?= bloge_icon('code', 'w-4 h-4') ?> Package Content
                                </label>
                                <div id="edit_pkg_blogger_input" class="hidden">
                                    <input type="file" name="xml_file" accept=".xml" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                                    <p class="text-[10px] text-slate-400 mt-1">Upload new Blogger XML file to replace current one</p>
                                </div>
                                <div id="edit_pkg_wordpress_input" class="hidden">
                                    <input type="file" name="project_files[]" multiple webkitdirectory directory class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                                    <p class="text-[10px] text-slate-400 mt-1">Select new project folder to replace current WordPress assets</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-6 border-t border-slate-100">
                            <button type="button" class="px-6 py-2 bg-slate-100 text-slate-700 rounded-xl text-sm font-bold hover:bg-slate-200 transition-colors" onclick="closeEditPackageModal()">Cancel</button>
                            <button type="submit" class="px-6 py-2 bg-blue-900 text-white rounded-xl text-sm font-bold hover:bg-blue-800 transition-colors">Update Everything</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <div id="editApiPackageModal" class="fixed inset-0 z-[100] hidden overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" onclick="closeEditApiPackageModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
                <div class="bg-white px-8 pt-6 pb-8">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-blue-900">Edit API Package</h3>
                        <button type="button" class="text-slate-400 hover:text-slate-600 transition-colors" onclick="closeEditApiPackageModal()">
                            <?= bloge_icon('close', 'w-6 h-6') ?>
                        </button>
                    </div>

                    <form method="post" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                        <input type="hidden" name="action" value="edit_api_package" />
                        <input type="hidden" name="api_package_slug" id="edit_api_slug" />

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Plan Name</label>
                                <input type="text" name="name" id="edit_api_name" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Ribbon Label</label>
                                <input type="text" name="badge_text" id="edit_api_badge" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Theme</label>
                                <select name="theme" id="edit_api_theme" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                    <option value="free">Free</option>
                                    <option value="pro">Pro</option>
                                    <option value="premium">Premium</option>
                                </select>
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Price</label>
                                <input type="text" name="price" id="edit_api_price" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Currency</label>
                                <input type="text" name="currency" id="edit_api_currency" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Billing Note</label>
                                <input type="text" name="billing_note" id="edit_api_billing" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" placeholder="Monthly Billing" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Display Order</label>
                                <input type="number" name="display_order" id="edit_api_order" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Included Features (One per line)</label>
                                <textarea name="included_features" id="edit_api_inc" rows="4" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all resize-none"></textarea>
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Excluded Features (One per line)</label>
                                <textarea name="excluded_features" id="edit_api_exc" rows="4" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all resize-none"></textarea>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">CTA Text</label>
                                <input type="text" name="cta_text" id="edit_api_cta_text" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">CTA URL (Optional)</label>
                                <input type="text" name="cta_url" id="edit_api_cta_url" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="checkbox" name="is_featured" id="edit_api_featured" value="1" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" />
                            <label for="edit_api_featured" class="text-sm font-medium text-slate-700">Display as Featured Plan</label>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button type="button" class="px-6 py-2 bg-slate-100 text-slate-700 rounded-xl text-sm font-bold hover:bg-slate-200 transition-colors" onclick="closeEditApiPackageModal()">Cancel</button>
                            <button type="submit" class="px-6 py-2 bg-blue-900 text-white rounded-xl text-sm font-bold hover:bg-blue-800 transition-colors">Save Plan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openEditApiPackageModal(plan) {
            document.getElementById('edit_api_slug').value = plan.slug || '';
            document.getElementById('edit_api_name').value = plan.name || '';
            document.getElementById('edit_api_badge').value = plan.badge_text || '';
            document.getElementById('edit_api_theme').value = plan.theme || 'pro';
            document.getElementById('edit_api_price').value = plan.price || '';
            document.getElementById('edit_api_currency').value = plan.currency || 'USD';
            document.getElementById('edit_api_billing').value = plan.billing_note || '';
            document.getElementById('edit_api_order').value = plan.display_order || '0';
            document.getElementById('edit_api_cta_text').value = plan.cta_text || 'Get Started';
            document.getElementById('edit_api_cta_url').value = plan.cta_url || '';
            document.getElementById('edit_api_featured').checked = !!plan.is_featured;

            // Handle feature lists
            const parseJsonList = (raw) => {
                try {
                    const arr = JSON.parse(raw || '[]');
                    return Array.isArray(arr) ? arr.join('\n') : '';
                } catch(e) {
                    // Fallback: split by comma if it's a comma-separated string
                    const str = (raw || '');
                    if (str.includes(',')) {
                        return str.split(',').map(s => s.trim()).filter(Boolean).join('\n');
                    }
                    return str;
                }
            };
            document.getElementById('edit_api_inc').value = parseJsonList(plan.included_features);
            document.getElementById('edit_api_exc').value = parseJsonList(plan.excluded_features);

            document.getElementById('editApiPackageModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeEditApiPackageModal() {
            document.getElementById('editApiPackageModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    </script>

    <div id="createPackageModal" class="fixed inset-0 z-[100] hidden overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" onclick="closeCreatePackageModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full">
                <div class="bg-white px-8 pt-6 pb-8">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-blue-900">Deploy New Connector</h3>
                        <button type="button" class="text-slate-400 hover:text-slate-600 transition-colors" onclick="closeCreatePackageModal()">
                            <?= bloge_icon('close', 'w-6 h-6') ?>
                        </button>
                    </div>

                    <form method="post" enctype="multipart/form-data" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                        <input type="hidden" name="action" value="create_package" />

                        <div class="flex gap-2 p-1 bg-slate-100 rounded-xl w-max" data-upload-switch>
                            <label class="cursor-pointer">
                                <input type="radio" name="template_type" value="blogger" class="admin-platform-input hidden" checked />
                                <span class="px-6 py-2 rounded-lg text-sm font-bold text-slate-500 hover:text-slate-700 transition-all admin-platform-label block border border-transparent whitespace-nowrap">Blogger</span>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="template_type" value="wordpress" class="admin-platform-input hidden" />
                                <span class="px-6 py-2 rounded-lg text-sm font-bold text-slate-500 hover:text-slate-700 transition-all admin-platform-label block border border-transparent whitespace-nowrap">WordPress</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Connector Name</label>
                                <input type="text" name="name" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Slug (Optional)</label>
                                <input type="text" name="slug" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Category</label>
                                <input type="text" name="category" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Price</label>
                                <input type="text" name="price" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Rating</label>
                                <input type="text" name="rating" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Downloads</label>
                                <input type="text" name="downloads" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Updated Label</label>
                                <input type="text" name="updated_label" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900">Summary</label>
                            <textarea name="summary" rows="3" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all resize-none"></textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Main Featured Image</label>
                                <input type="file" name="package_image" accept="image/*" required class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Gallery (Multiple)</label>
                                <input type="file" name="gallery_images[]" multiple accept="image/*" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="admin-upload-pane" data-upload-type="blogger">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">Blogger XML File</label>
                                    <input type="file" name="package_xml" accept=".xml" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" data-required-for="blogger" required />
                                </div>
                            </div>
                            <div class="admin-upload-pane hidden" data-upload-type="wordpress">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-blue-900">SDK Source Folder</label>
                                    <input type="file" name="package_project[]" webkitdirectory directory multiple class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-colors file:cursor-pointer p-1 bg-white border border-slate-200 rounded-xl cursor-pointer" data-required-for="wordpress" />
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-6 border-t border-slate-100">
                            <button type="button" class="px-6 py-2 bg-slate-100 text-slate-700 rounded-xl text-sm font-bold hover:bg-slate-200 transition-colors" onclick="closeCreatePackageModal()">Cancel</button>
                            <button type="submit" class="px-6 py-2 bg-blue-900 text-white rounded-xl text-sm font-bold hover:bg-blue-800 transition-colors">Start Deployment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div id="createApiPackageModal" class="fixed inset-0 z-[100] hidden overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" onclick="closeCreateApiPackageModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
                <div class="bg-white px-8 pt-6 pb-8">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-blue-900">Create New API Package</h3>
                        <button type="button" class="text-slate-400 hover:text-slate-600 transition-colors" onclick="closeCreateApiPackageModal()">
                            <?= bloge_icon('close', 'w-6 h-6') ?>
                        </button>
                    </div>

                    <form method="post" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                        <input type="hidden" name="action" value="create_api_package" />

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Plan Name</label>
                                <input type="text" name="name" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" placeholder="Professional API" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Ribbon Label</label>
                                <input type="text" name="badge_text" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" placeholder="Professional" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Theme</label>
                                <select name="theme" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body">
                                    <option value="free">Free</option>
                                    <option value="pro">Pro</option>
                                    <option value="premium">Premium</option>
                                </select>
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Price</label>
                                <input type="text" name="price" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" placeholder="3" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Currency</label>
                                <input type="text" name="currency" value="USD" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" placeholder="USD" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Billing Note</label>
                                <input type="text" name="billing_note" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" placeholder="Per month" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Display Order</label>
                                <input type="number" name="display_order" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Included Features (One per line)</label>
                                <textarea name="included_features" rows="4" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all resize-none font-body"></textarea>
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">Excluded Features (One per line)</label>
                                <textarea name="excluded_features" rows="4" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all resize-none font-body"></textarea>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">CTA Text</label>
                                <input type="text" name="cta_text" value="Get Started" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" />
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900">CTA URL (Optional)</label>
                                <input type="text" name="cta_url" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-body" />
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="checkbox" name="is_featured" id="create_api_featured" value="1" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" />
                            <label for="create_api_featured" class="text-sm font-medium text-slate-700">Display as Featured Plan</label>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button type="button" class="px-6 py-2 bg-slate-100 text-slate-700 rounded-xl text-sm font-bold hover:bg-slate-200 transition-colors" onclick="closeCreateApiPackageModal()">Cancel</button>
                            <button type="submit" class="px-6 py-2 bg-blue-900 text-white rounded-xl text-sm font-bold hover:bg-blue-800 transition-colors">Create Plan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openCreatePackageModal() {
            document.getElementById('createPackageModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeCreatePackageModal() {
            document.getElementById('createPackageModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function openCreateApiPackageModal() {
            document.getElementById('createApiPackageModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeCreateApiPackageModal() {
            document.getElementById('createApiPackageModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function toggleCreateApiForm() {
            openCreateApiPackageModal();
        }

        function openEditPackageModal(pkg) {
            document.getElementById('edit_pkg_slug').value = pkg.slug || '';
            document.getElementById('edit_pkg_name').value = pkg.name || '';
            document.getElementById('edit_pkg_category').value = pkg.category || '';
            document.getElementById('edit_pkg_price').value = pkg.price || '';
            document.getElementById('edit_pkg_summary').value = pkg.summary || '';
            document.getElementById('edit_pkg_rating').value = pkg.rating || '';
            document.getElementById('edit_pkg_downloads').value = pkg.downloads || '';
            document.getElementById('edit_pkg_updated').value = pkg.updated_label || '';

            const isWP = pkg.template_type === 'wordpress';
            document.getElementById('edit_pkg_blogger_input').classList.toggle('hidden', isWP);
            document.getElementById('edit_pkg_wordpress_input').classList.toggle('hidden', !isWP);
            document.getElementById('edit_pkg_file_label').innerHTML = isWP ? `<?= bloge_icon("folder", "w-4 h-4") ?> Project Folder` : `<?= bloge_icon("code", "w-4 h-4") ?> XML File`;

            document.getElementById('editPackageModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeEditPackageModal() {
            document.getElementById('editPackageModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    </script>

    <script>
        (function () {
            const tabLinks = Array.from(document.querySelectorAll('.admin-tab-link[data-admin-tab]'));
            const panels = Array.from(document.querySelectorAll('[data-admin-panel]'));
            const uploadInputs = Array.from(document.querySelectorAll('.admin-platform-input'));
            const uploadOptions = Array.from(document.querySelectorAll('[data-upload-switch] label'));
            const uploadPanes = Array.from(document.querySelectorAll('.admin-upload-pane[data-upload-type]'));
            const uploadHelpBlocks = Array.from(document.querySelectorAll('[data-upload-help]'));
            const activationTypeSelect = document.querySelector('[data-activation-type-select]');
            const activationItemSelect = document.querySelector('[data-activation-item-select]');
            
            const defaultTab = 'overview';
            const panelMap = {
                overview: 'overview',
                templates: 'templates',
                'package-upload': 'package-upload',
                'api-packages': 'api-packages',
                users: 'users',
                'contact-settings': 'contact-settings',
                'support-messages': 'support-messages',
            };

            function normalizeTabFromHash(rawHash) {
                const key = (rawHash || '').replace(/^#/, '').trim();
                return panelMap[key] || defaultTab;
            }

            function applyActiveLink(panelKey) {
                tabLinks.forEach(link => {
                    const isActive = link.dataset.adminTab === panelKey;
                    if(isActive) {
                        link.classList.add('bg-blue-50', 'text-blue-700', 'dark:bg-blue-900/20', 'dark:text-blue-300');
                        link.classList.remove('text-slate-600', 'dark:text-slate-400');
                    } else {
                        link.classList.remove('bg-blue-50', 'text-blue-700', 'dark:bg-blue-900/20', 'dark:text-blue-300');
                        link.classList.add('text-slate-600', 'dark:text-slate-400');
                    }
                });
            }

            function applyVisiblePanel(panelKey) {
                panels.forEach(panel => {
                    const matches = panel.dataset.adminPanel === panelKey;
                    if (matches) panel.classList.remove('hidden');
                    else panel.classList.add('hidden');
                });
            }

            function applyUploadType(rawType) {
                const nextType = rawType === 'wordpress' ? 'wordpress' : 'blogger';

                uploadOptions.forEach(option => {
                    const input = option.querySelector('input');
                    const label = option.querySelector('span');
                    if(input && input.value === nextType) {
                        label.classList.add('bg-white', 'shadow-sm', 'text-blue-900');
                        label.classList.remove('text-slate-500');
                    } else {
                        label.classList.remove('bg-white', 'shadow-sm', 'text-blue-900');
                        label.classList.add('text-slate-500');
                    }
                });

                uploadPanes.forEach(pane => {
                    pane.classList.toggle('hidden', pane.dataset.uploadType !== nextType);
                });

                uploadHelpBlocks.forEach(help => {
                    if (help.dataset.uploadHelp === nextType) help.classList.remove('hidden');
                    else help.classList.add('hidden');
                });

                document.querySelectorAll('[data-required-for]').forEach(field => {
                    field.required = field.dataset.requiredFor === nextType;
                });
            }

            function applyActivationType(rawType) {
                if (!activationItemSelect) return;

                const nextType = rawType === 'wordpress' || rawType === 'api' ? rawType : 'blogger';
                const options = Array.from(activationItemSelect.querySelectorAll('option'));
                let hasVisibleSelectedOption = false;

                options.forEach((option, optionIndex) => {
                    const optionType = option.dataset.activationType || '';
                    const isPlaceholder = optionIndex === 0;
                    const isVisible = isPlaceholder || optionType === nextType;

                    option.hidden = !isVisible;
                    option.disabled = !isVisible;

                    if (isVisible && option.selected && !isPlaceholder) {
                        hasVisibleSelectedOption = true;
                    }
                });

                if (!hasVisibleSelectedOption) activationItemSelect.value = '';
            }

            function activateByHash(hash) {
                const panelKey = normalizeTabFromHash(hash);
                applyVisiblePanel(panelKey);
                applyActiveLink(panelKey);
            }

            window.addEventListener('hashchange', () => activateByHash(window.location.hash));

            uploadInputs.forEach(input => {
                input.addEventListener('change', () => applyUploadType(input.value));
            });

            if (activationTypeSelect) {
                activationTypeSelect.addEventListener('change', () => applyActivationType(activationTypeSelect.value));
                applyActivationType(activationTypeSelect.value); // init
            }

            const activeInput = uploadInputs.find(i => i.checked);
            applyUploadType(activeInput ? activeInput.value : 'blogger'); // init
            
            activateByHash(window.location.hash); // init on load

            // Settings sub-tab switching
            const settingsSubtabBtns = Array.from(document.querySelectorAll('.settings-subtab-btn'));
            const settingsPanes = Array.from(document.querySelectorAll('.settings-pane'));

            settingsSubtabBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const target = btn.dataset.settingsSubtab;
                    settingsSubtabBtns.forEach(b => {
                        if (b.dataset.settingsSubtab === target) {
                            b.classList.add('bg-blue-900', 'text-white');
                            b.classList.remove('text-slate-500', 'hover:text-blue-900', 'hover:bg-slate-50');
                        } else {
                            b.classList.remove('bg-blue-900', 'text-white');
                            b.classList.add('text-slate-500', 'hover:text-blue-900', 'hover:bg-slate-50');
                        }
                    });
                    settingsPanes.forEach(pane => {
                        pane.classList.toggle('hidden', pane.dataset.settingsPane !== target);
                    });
                });
            });

            const userSearchInput = document.getElementById('user-search-input');
            const userRows = Array.from(document.querySelectorAll('.user-row'));
            const userNoResults = document.getElementById('user-no-results');

            if (userSearchInput) {
                userSearchInput.addEventListener('input', (e) => {
                    const term = e.target.value.toLowerCase().trim();
                    let hasResults = false;
                    let visibleCount = 0;
                    const MAX_VISIBLE = 5;

                    if (term === '') {
                        // No search: show only last 5
                        const total = userRows.length;
                        const start = Math.max(0, total - MAX_VISIBLE);
                        userRows.forEach((row, i) => {
                            row.classList.toggle('hidden', i < start);
                        });
                        hasResults = total > 0;
                    } else {
                        userRows.forEach(row => {
                            const terms = row.dataset.searchTerms || '';
                            const matches = terms.includes(term) && visibleCount < MAX_VISIBLE;
                            row.classList.toggle('hidden', !matches);
                            if (matches) {
                                visibleCount++;
                                hasResults = true;
                            }
                        });
                    }

                    if (userNoResults) {
                        userNoResults.classList.toggle('hidden', hasResults);
                    }
                });
            }

            // Initialize ECharts Nightingale Chart
            const chartDom = document.getElementById('metricsChart');
            if (chartDom) {
                const myChart = echarts.init(chartDom);
                const chartData = <?= json_encode($allChartData) ?>;
                
                const option = {
                    tooltip: {
                        trigger: 'item',
                        formatter: function(params) {
                           let val = parseFloat(params.value);
                           let unit = ' KB';
                           if (val >= 1024) { val = (val / 1024).toFixed(2); unit = ' MB'; }
                           return params.name + ' : ' + val + unit + ' (' + params.percent + '%)';
                        }
                    },
                    series: [
                        {
                            name: 'Database Size',
                            type: 'pie',
                            radius: [40, 110],
                            center: ['50%', '45%'],
                            roseType: 'area',
                            itemStyle: {
                                borderRadius: 8,
                                borderColor: '#fff',
                                borderWidth: 4
                            },
                            data: chartData.map(d => ({ value: d.value, name: d.label })),
                            label: {
                                show: true,
                                fontFamily: 'Outfit',
                                fontSize: 11,
                                formatter: function(params) {
                                   let val = parseFloat(params.value);
                                   let unit = ' KB';
                                   if (val >= 1024) { val = (val / 1024).toFixed(2); unit = ' MB'; }
                                   return params.name + '\n' + val + unit;
                                }
                            },
                            emphasis: {
                                label: {
                                    show: true
                                }
                            }
                        }
                    ],
                    color: ['#000666', '#632ce5', '#004b70', '#ba1a1a', '#00a0e9', '#7c4dff', '#00334e']
                };

                option && myChart.setOption(option);
                
                window.addEventListener('resize', () => {
                    myChart.resize();
                });
            }
        })();

        // Mobile Sidebar Toggle
        document.addEventListener('DOMContentLoaded', () => {
            const mobileBtn = document.getElementById('mobile-menu-btn');
            const closeBtn = document.getElementById('sidebar-close-btn');
            const sidebar = document.getElementById('app-sidebar');
            const overlay = document.getElementById('mobile-sidebar-overlay');

            function openSidebar() {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('opacity-0', 'pointer-events-none');
                document.body.style.overflow = 'hidden'; // Prevent background scrolling
            }

            function closeSidebar() {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('opacity-0', 'pointer-events-none');
                document.body.style.overflow = '';
            }

            if (mobileBtn) mobileBtn.addEventListener('click', openSidebar);
            if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
            if (overlay) overlay.addEventListener('click', closeSidebar);
            
            // Close sidebar when clicking a navigation link on mobile
            const navLinks = document.querySelectorAll('.admin-tab-link');
            navLinks.forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth < 1024) { // lg breakpoint
                        closeSidebar();
                    }
                });
            });
        });
    </script>
    <!-- Upload Progress Overlay -->
    <div id="upload-progress-overlay" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 backdrop-blur-md opacity-0 pointer-events-none transition-all duration-500">
        <div id="upload-progress-card" class="bg-white dark:bg-slate-800 rounded-3xl shadow-2xl p-8 w-full max-w-md mx-4 transform scale-95 transition-transform duration-500">
            <div class="flex flex-col items-center text-center">
                <!-- Progress Ring -->
                <div class="relative w-24 h-24 mb-6">
                    <div id="upload-progress-ring" class="absolute inset-0 rounded-full border-4 border-indigo-600 dark:border-indigo-400 border-t-transparent animate-spin opacity-0"></div>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <?= bloge_icon('cloud-download', 'w-10 h-10 text-indigo-600 dark:text-indigo-400 relative z-10') ?>
                    </div>
                </div>
                
                <h3 class="text-xl font-black text-slate-800 dark:text-white mb-2" id="upload-progress-title">جاري الرفع...</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 mb-8 line-clamp-1" id="upload-progress-filename">برجاء الانتظار</p>
                
                <div class="w-full bg-slate-100 dark:bg-slate-700 h-3 rounded-full overflow-hidden mb-4 relative">
                    <div id="upload-progress-bar" class="h-full bg-indigo-600 dark:bg-indigo-400 w-0 transition-all duration-300 ease-out shadow-[0_0_10px_rgba(99,44,229,0.3)]"></div>
                </div>
                
                <div class="flex justify-between w-full items-center">
                    <span class="text-sm font-black text-indigo-600 dark:bg-indigo-400" id="upload-progress-percent">0%</span>
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-widest" id="upload-progress-status">يتم المعالجة</span>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/animations.js"></script>
    <!-- User Search Modal -->
    <div id="userSearchModal" class="fixed inset-0 z-[120] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" aria-hidden="true" onclick="closeUserSearchModal()"></div>
            <div class="relative inline-block bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-md w-full z-10">
                <div class="bg-white px-6 pt-6 pb-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-blue-900">Select Customer</h3>
                        <button type="button" class="text-slate-400 hover:text-slate-600 transition-colors" onclick="closeUserSearchModal()">
                            <?= bloge_icon('close', 'w-5 h-5') ?>
                        </button>
                    </div>
                    <div class="relative mb-4">
                        <span class="absolute inset-y-0 start-0 flex items-center ps-3 text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </span>
                        <input type="text" id="userSearchInput" class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="Search by name or email..." autocomplete="off">
                    </div>
                    <div id="userSearchResults" class="max-h-60 overflow-y-auto space-y-1 custom-scrollbar">
                        <!-- Results injected via JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const allCustomersForSearch = <?= json_encode(array_map(function($c) { return ['id' => $c['id'], 'name' => $c['name'], 'email' => $c['email']]; }, $customers)) ?>;
        
        function openUserSearchModal() {
            document.getElementById('userSearchModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            document.getElementById('userSearchInput').value = '';
            setTimeout(() => document.getElementById('userSearchInput').focus(), 100);
            renderUserSearchResults('');
        }

        function closeUserSearchModal() {
            document.getElementById('userSearchModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function selectUserFromSearch(id, displayName) {
            document.getElementById('selected_user_id').value = id;
            document.getElementById('selected_user_display').textContent = displayName;
            document.getElementById('selected_user_display').classList.remove('text-slate-500');
            document.getElementById('selected_user_display').classList.add('text-slate-900');
            closeUserSearchModal();
        }

        function escapeHtmlText(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function renderUserSearchResults(query) {
            const resultsContainer = document.getElementById('userSearchResults');
            resultsContainer.innerHTML = '';
            
            const lowerQuery = query.toLowerCase();
            let matches = 0;
            
            for (const user of allCustomersForSearch) {
                if (matches >= 3) break; 
                
                if (user.name.toLowerCase().includes(lowerQuery) || user.email.toLowerCase().includes(lowerQuery)) {
                    matches++;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full text-left px-4 py-3 rounded-xl hover:bg-slate-50 transition-colors flex flex-col group';
                    
                    const safeName = escapeHtmlText(user.name);
                    const safeEmail = escapeHtmlText(user.email);
                    
                    btn.onclick = () => selectUserFromSearch(user.id, user.name + ' (' + user.email + ')');
                    
                    btn.innerHTML = `
                        <span class="text-sm font-bold text-blue-900 group-hover:text-indigo-600 transition-colors">${safeName}</span>
                        <span class="text-xs text-slate-500 mt-0.5">${safeEmail}</span>
                    `;
                    resultsContainer.appendChild(btn);
                }
            }
            
            if (matches === 0) {
                resultsContainer.innerHTML = '<div class="py-4 text-center text-sm text-slate-500 font-medium">No customers found.</div>';
            }
        }

        const openSearchBtn = document.getElementById('openUserSearchModal');
        if (openSearchBtn) {
            openSearchBtn.addEventListener('click', openUserSearchModal);
        }
        
        const userSearchInput = document.getElementById('userSearchInput');
        if (userSearchInput) {
            userSearchInput.addEventListener('input', (e) => {
                renderUserSearchResults(e.target.value);
            });
        }
    </script>
    <script>
        (function() {
            const overlay = document.getElementById('upload-progress-overlay');
            const card = document.getElementById('upload-progress-card');
            const ring = document.getElementById('upload-progress-ring');
            const bar = document.getElementById('upload-progress-bar');
            const percentText = document.getElementById('upload-progress-percent');
            const titleText = document.getElementById('upload-progress-title');
            const fileText = document.getElementById('upload-progress-filename');
            const statusText = document.getElementById('upload-progress-status');

            function updateProgress(p) {
                const percent = Math.min(100, Math.max(0, p));
                if (bar) bar.style.width = percent + '%';
                if (percentText) percentText.textContent = Math.round(percent) + '%';
            }

            function showOverlay(title, filename) {
                if (titleText) titleText.textContent = title;
                if (fileText) fileText.textContent = filename || 'برجاء الانتظار';
                if (statusText) statusText.textContent = 'بدء';
                updateProgress(0);
                
                if (overlay) {
                    overlay.classList.remove('opacity-0', 'pointer-events-none');
                    card.classList.remove('scale-95');
                    card.classList.add('scale-100');
                    if (ring) ring.classList.add('opacity-100');
                }
            }

            function hideOverlay() {
                if (overlay) {
                    overlay.classList.add('opacity-0', 'pointer-events-none');
                    card.classList.remove('scale-100');
                    card.classList.add('scale-95');
                    if (ring) ring.classList.remove('opacity-100');
                }
            }

            document.addEventListener('submit', function(e) {
                const form = e.target;
                if (form.tagName !== 'FORM' || form.enctype !== 'multipart/form-data') return;
                
                const fileInputs = form.querySelectorAll('input[type="file"]');
                let hasFiles = false;
                let fileName = '';
                fileInputs.forEach(input => {
                    if (input.files && input.files.length > 0) {
                        hasFiles = true;
                        if (!fileName) {
                            fileName = input.files[0].name + (input.files.length > 1 ? ' (+' + (input.files.length-1) + ')' : '');
                        }
                    }
                });

                if (!hasFiles) return;

                e.preventDefault();
                const formData = new FormData(form);
                const xhr = new XMLHttpRequest();
                const action = form.getAttribute('action') || window.location.href;
                xhr.open('POST', action, true);
                showOverlay('جاري الرفع المعالجة...', fileName);

                xhr.upload.onprogress = function(event) {
                    if (event.lengthComputable) {
                        const percent = (event.loaded / event.total) * 100;
                        updateProgress(percent);
                        if (statusText) statusText.textContent = percent < 100 ? 'جاري الرفع' : 'جاري المعالجة';
                    }
                };

                xhr.onload = function() {
                    updateProgress(100);
                    if (statusText) statusText.textContent = 'تم بنجاح';
                    setTimeout(() => {
                        window.location.href = xhr.responseURL || window.location.href;
                    }, 600);
                };

                xhr.onerror = function() {
                    hideOverlay();
                    alert('حدث خطأ أثناء الرفع.');
                };

                xhr.send(formData);
            });
        })();
    </script>
    <script>
    (function() {
        const BASE = <?= json_encode(BASE_URL) ?>;
        const POLL_INTERVAL = 10000; // poll every 10 seconds

        function updateUserStatuses() {
            fetch(BASE + '/api/user-status.php', { credentials: 'same-origin', cache: 'no-store' })
                .then(r => r.json())
                .then(data => {
                    if (!data.users) return;
                    data.users.forEach(u => {
                        const statusCell = document.querySelector('[data-user-status="' + u.id + '"]');
                        if (statusCell) {
                            if (u.is_online) {
                                statusCell.innerHTML = '<span class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider rounded-lg border bg-emerald-50 text-emerald-700 border-emerald-200 flex items-center gap-1.5 w-max"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Online</span>';
                            } else {
                                statusCell.innerHTML = '<span class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider rounded-lg border bg-slate-100 text-slate-600 border-slate-200 flex items-center gap-1.5 w-max"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Offline</span>';
                            }
                        }
                    });
                })
                .catch(() => {});
        }

        // Initial update after 2 seconds, then every 10s
        setTimeout(updateUserStatuses, 2000);
        setInterval(updateUserStatuses, POLL_INTERVAL);
    })();
    </script>
</body>
</html>
