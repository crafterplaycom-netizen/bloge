<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$pathInfo = $_SERVER['PATH_INFO'] ?? '';
$parts = explode('/', ltrim($pathInfo, '/'), 2);
$slug = trim($parts[0] ?? '');
$file = $parts[1] ?? 'index.html';

if ($slug === '') {
    // Fallback to query params for initial redirect if needed
    $slug = trim((string) ($_GET['slug'] ?? ''));
    $file = trim((string) ($_GET['file'] ?? 'index.html'));
    
    if ($slug !== '') {
        bloge_redirect(bloge_url('serve-project.php/' . urlencode($slug) . '/' . ltrim($file, '/')));
    }
    
    http_response_code(400);
    die('Missing slug.');
}

$package = getPackageBySlug($slug);

if (!$package || !bloge_package_is_wordpress($package)) {
    http_response_code(404);
    die('Package not found or not a WordPress template.');
}

$projectPath = (string) ($package['project_path'] ?? '');
$resolvedRoot = bloge_resolve_package_storage_path($projectPath);

if (!$resolvedRoot || !is_dir($resolvedRoot)) {
    http_response_code(404);
    die('Project files not found.');
}

// Sanitize requested file path
$requestedFile = ltrim(str_replace(['../', '..\\'], '', $file), '/\\');
$absolutePath = $resolvedRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $requestedFile);


// Check if file exists and is within project root
$realAbsolutePath = realpath($absolutePath);
if (!$realAbsolutePath || !str_starts_with($realAbsolutePath, realpath($resolvedRoot)) || !is_file($realAbsolutePath)) {
    http_response_code(404);
    die('File not found.');
}

// Determine MIME type
$extension = strtolower(pathinfo($realAbsolutePath, PATHINFO_EXTENSION));
$mimeTypes = [
    'html' => 'text/html',
    'htm'  => 'text/html',
    'css'  => 'text/css',
    'js'   => 'application/javascript',
    'json' => 'application/json',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif'  => 'image/gif',
    'svg'  => 'image/svg+xml',
    'webp' => 'image/webp',
    'woff' => 'font/woff',
    'woff2'=> 'font/woff2',
    'ttf'  => 'font/ttf',
    'otf'  => 'font/otf',
    'php'  => 'text/html', // We serve PHP as HTML source for preview if they are static-ish
];

$contentType = $mimeTypes[$extension] ?? 'application/octet-stream';

// Basic PHP and HTML content modification to handle relative links
$content = file_get_contents($realAbsolutePath);

if ($extension === 'html' || $extension === 'htm' || $extension === 'php') {
    // Content can be modified here if needed, but PATH_INFO handles relative links natively.
}


header('Content-Type: ' . $contentType);
// Remove Content-Length to avoid issues during debugging
echo $content;
exit;


