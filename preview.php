<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/blogger_preview_renderer.php';

$slug = trim((string) ($_REQUEST['slug'] ?? ''));
$package = getPackageBySlug($slug);

if (!$package) {
    http_response_code(404);
    echo bloge_render_blogger_preview_fallback('Preview', 'Package not found.');
    exit;
}

if (bloge_package_is_wordpress($package)) {
    bloge_set_flash('info', 'Live configuration preview is available only for REST API packages.');
    bloge_redirect(bloge_url('details.php?slug=' . urlencode((string) $package['slug'])));
}

$previewXml = trim((string) ($_POST['xml'] ?? ''));

if ($previewXml === '') {
    $xmlPath = (string) ($package['xml_path'] ?? '');
    $workspaceRoot = realpath(__DIR__) ?: __DIR__;
    $normalizedXmlRelativePath = ltrim(str_replace(['../', '..\\'], '', $xmlPath), '/\\');
    $candidateXmlPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $normalizedXmlRelativePath);
    $resolvedXmlPath = realpath($candidateXmlPath);

    if ($resolvedXmlPath !== false && str_starts_with($resolvedXmlPath, $workspaceRoot) && is_file($resolvedXmlPath)) {
        $previewXml = (string) file_get_contents($resolvedXmlPath);
    }
}

if ($previewXml === '') {
    http_response_code(422);
    echo bloge_render_blogger_preview_fallback('Preview', 'No preview payload was provided.');
    exit;
}

$result = bloge_render_blogger_preview_document($previewXml);

if (!$result['ok']) {
    http_response_code(422);
    echo bloge_render_blogger_preview_fallback('Preview', (string) $result['message']);
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
echo (string) $result['html'];
