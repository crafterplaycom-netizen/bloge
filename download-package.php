<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$package = getPackageBySlug($slug);

if (!$package) {
    http_response_code(404);
    echo '<h1>Package not found</h1>';
    exit;
}

$redirectPath = 'download-package.php?slug=' . rawurlencode((string) $package['slug']);
$currentUser = bloge_current_user();

if ($currentUser === null) {
    bloge_set_flash('info', 'Please log in before downloading a package.');
    bloge_redirect(bloge_url('login.php?redirect=' . rawurlencode($redirectPath)));
}

if (!bloge_can_access_package($currentUser, (string) $package['slug'])) {
    bloge_set_flash('error', 'This package is not unlocked on your account yet.');
    bloge_redirect(bloge_url('details.php?slug=' . urlencode((string) $package['slug'])));
}

try {
    bloge_stream_package_download($package);
} catch (Throwable $exception) {
    bloge_set_flash('error', $exception->getMessage());
    bloge_redirect(bloge_url('details.php?slug=' . urlencode((string) $package['slug'])));
}
