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
        'message' => 'You must be logged in to upload a logo.',
    ]);
}

try {
    bloge_require_valid_csrf($_POST['csrf_token'] ?? null);
} catch (RuntimeException $exception) {
    $respond(422, [
        'success' => false,
        'message' => $exception->getMessage(),
    ]);
}

if (!isset($_FILES['logo']) || !is_array($_FILES['logo'])) {
    $respond(422, [
        'success' => false,
        'message' => 'Please choose a logo file first.',
    ]);
}

$file = $_FILES['logo'];
$errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

if ($errorCode !== UPLOAD_ERR_OK) {
    $message = match ($errorCode) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The logo file is too large.',
        UPLOAD_ERR_PARTIAL => 'The logo upload was interrupted. Please try again.',
        UPLOAD_ERR_NO_FILE => 'Please choose a logo file first.',
        default => 'Unable to upload the selected logo file.',
    };

    $respond(422, [
        'success' => false,
        'message' => $message,
    ]);
}

$tmpPath = (string) ($file['tmp_name'] ?? '');
$originalName = (string) ($file['name'] ?? 'logo');
$fileSize = (int) ($file['size'] ?? 0);
$maxLogoFileSize = 3 * 1024 * 1024;

if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
    $respond(422, [
        'success' => false,
        'message' => 'The uploaded logo file is invalid.',
    ]);
}

if ($fileSize <= 0 || $fileSize > $maxLogoFileSize) {
    $respond(422, [
        'success' => false,
        'message' => 'The logo must be smaller than 3 MB.',
    ]);
}

$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
$allowedMimeByExtension = [
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
];

if (!isset($allowedMimeByExtension[$extension])) {
    $respond(422, [
        'success' => false,
        'message' => 'Only PNG, JPG, GIF, and WEBP logos are allowed.',
    ]);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$detectedMime = (string) $finfo->file($tmpPath);

if ($detectedMime !== $allowedMimeByExtension[$extension]) {
    $respond(422, [
        'success' => false,
        'message' => 'The uploaded logo format does not match the selected file.',
    ]);
}

$uploadDirectory = __DIR__ . '/uploads/logos';
if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
    $respond(500, [
        'success' => false,
        'message' => 'Unable to create the logo storage folder.',
    ]);
}

$baseName = pathinfo($originalName, PATHINFO_FILENAME);
$safeBaseName = preg_replace('/[^a-z0-9_-]+/i', '-', $baseName);
$safeBaseName = trim((string) $safeBaseName, '-');
$safeBaseName = $safeBaseName !== '' ? $safeBaseName : 'logo';
$uniqueName = sprintf(
    '%d-%s-%s.%s',
    (int) ($currentUser['id'] ?? 0),
    $safeBaseName,
    bin2hex(random_bytes(5)),
    $extension
);
$targetPath = $uploadDirectory . '/' . $uniqueName;

if (!move_uploaded_file($tmpPath, $targetPath)) {
    $respond(500, [
        'success' => false,
        'message' => 'Unable to save the logo file on the server.',
    ]);
}

/**
 * Delete the previous logo only if it is a local file inside uploads/logos
 * and belongs to the current user.
 */
$deleteLocalLogo = static function (string $logoUrl) use ($currentUser, $uploadDirectory): void {
    $trimmedUrl = trim($logoUrl);
    if ($trimmedUrl === '') {
        return;
    }

    $parsedPath = parse_url($trimmedUrl, PHP_URL_PATH);
    if (!is_string($parsedPath) || $parsedPath === '') {
        return;
    }

    $baseUrlPath = parse_url(bloge_url(''), PHP_URL_PATH);
    $normalizedBasePath = is_string($baseUrlPath) ? rtrim($baseUrlPath, '/') : '';
    if ($normalizedBasePath !== '' && str_starts_with($parsedPath, $normalizedBasePath . '/')) {
        $parsedPath = substr($parsedPath, strlen($normalizedBasePath) + 1);
    } else {
        $parsedPath = ltrim($parsedPath, '/');
    }

    $parsedPath = ltrim(str_replace(['\\', '..'], ['/', ''], $parsedPath), '/');
    if (!str_starts_with($parsedPath, 'uploads/logos/')) {
        return;
    }

    $fileName = basename($parsedPath);
    $userPrefix = (string) ((int) ($currentUser['id'] ?? 0)) . '-';
    if (!str_starts_with($fileName, $userPrefix)) {
        return;
    }

    $resolvedUploadDirectory = realpath($uploadDirectory);
    if ($resolvedUploadDirectory === false) {
        return;
    }

    $candidatePath = $uploadDirectory . '/' . $fileName;
    $resolvedCandidatePath = realpath($candidatePath);
    if ($resolvedCandidatePath === false || !str_starts_with($resolvedCandidatePath, $resolvedUploadDirectory . DIRECTORY_SEPARATOR)) {
        return;
    }

    if (is_file($resolvedCandidatePath)) {
        @unlink($resolvedCandidatePath);
    }
};

// Remove the specific previous logo currently used by the form (if local).
$deleteLocalLogo((string) ($_POST['previous_logo_url'] ?? ''));

// Keep only the latest uploaded logo for this user.
$userPrefixPattern = $uploadDirectory . DIRECTORY_SEPARATOR . (string) ((int) ($currentUser['id'] ?? 0)) . '-*';
$userLogos = glob($userPrefixPattern) ?: [];
foreach ($userLogos as $logoPath) {
    if (!is_string($logoPath) || $logoPath === '' || !is_file($logoPath)) {
        continue;
    }

    if (realpath($logoPath) === realpath($targetPath)) {
        continue;
    }

    @unlink($logoPath);
}

$respond(200, [
    'success' => true,
    'url' => bloge_url('uploads/logos/' . rawurlencode($uniqueName)),
    'fileName' => $uniqueName,
]);
