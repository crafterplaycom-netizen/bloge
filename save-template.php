<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json; charset=utf-8');

$respond = static function (int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $respond(405, [
        'success' => false,
        'message' => 'Invalid request method.',
    ]);
}

$currentUser = bloge_current_user();
if ($currentUser === null) {
    $respond(401, [
        'success' => false,
        'message' => 'You must be logged in to save configuration changes.',
    ]);
}

if (!bloge_is_admin($currentUser)) {
    $respond(403, [
        'success' => false,
        'message' => 'Only admin users can save configuration changes.',
    ]);
}

$rawRequestBody = file_get_contents('php://input');
$payload = json_decode((string) $rawRequestBody, true);
$request = is_array($payload) ? $payload : $_POST;

$slug = trim((string) ($request['slug'] ?? ''));
$xml = (string) ($request['xml'] ?? '');
$csrfToken = (string) ($request['csrf_token'] ?? '');

try {
    bloge_require_valid_csrf($csrfToken);
} catch (RuntimeException $exception) {
    $respond(422, [
        'success' => false,
        'message' => $exception->getMessage(),
    ]);
}

if ($slug === '') {
    $respond(422, [
        'success' => false,
        'message' => 'Package slug is required.',
    ]);
}

if (trim($xml) === '') {
    $respond(422, [
        'success' => false,
        'message' => 'Configuration payload is required.',
    ]);
}

$package = getPackageBySlug($slug);
if ($package === null) {
    $respond(404, [
        'success' => false,
        'message' => 'Package not found.',
    ]);
}

$xmlPath = (string) ($package['xml_path'] ?? '');
$normalizedRelativePath = ltrim(str_replace(['../', '..\\'], '', $xmlPath), '/\\');

if ($normalizedRelativePath === '') {
    $respond(422, [
        'success' => false,
        'message' => 'Invalid package XML path.',
    ]);
}

$workspaceRoot = realpath(__DIR__) ?: __DIR__;
$candidatePath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $normalizedRelativePath);
$candidateDirectory = dirname($candidatePath);
$resolvedDirectory = realpath($candidateDirectory);

if ($resolvedDirectory === false || !str_starts_with($resolvedDirectory, $workspaceRoot)) {
    $respond(422, [
        'success' => false,
        'message' => 'Configuration path is outside of the workspace.',
    ]);
}

$resolvedCandidatePath = realpath($candidatePath);
$targetPath = $resolvedCandidatePath !== false ? $resolvedCandidatePath : $candidatePath;

if (!str_starts_with($targetPath, $workspaceRoot)) {
    $respond(422, [
        'success' => false,
        'message' => 'Configuration path is outside of the workspace.',
    ]);
}

$writeResult = @file_put_contents($targetPath, $xml, LOCK_EX);
if ($writeResult === false) {
    $respond(500, [
        'success' => false,
        'message' => 'Unable to save configuration changes on the server.',
    ]);
}

$respond(200, [
    'success' => true,
    'message' => 'Configuration updated successfully.',
    'path' => $normalizedRelativePath,
    'bytes' => $writeResult,
]);
