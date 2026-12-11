<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/blogger_preview_renderer.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'message' => 'Method not allowed.',
        'html' => bloge_render_blogger_preview_fallback('Preview Engine', 'Use a POST request to render the visual preview.'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (bloge_current_user() === null) {
    http_response_code(403);
    echo json_encode([
        'ok' => false,
        'message' => 'Authentication required.',
        'html' => bloge_render_blogger_preview_fallback('Preview Engine', 'Please sign in before requesting a visual preview.'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$rawRequestBody = file_get_contents('php://input');
$payload = json_decode((string) $rawRequestBody, true);
$xml = is_array($payload) ? trim((string) ($payload['xml'] ?? '')) : '';

if ($xml === '') {
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'message' => 'Missing data payload.',
        'html' => bloge_render_blogger_preview_fallback('Preview Engine', 'No content was provided to the preview renderer.'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$result = bloge_render_blogger_preview_document($xml);

if (!$result['ok']) {
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'message' => (string) $result['message'],
        'html' => bloge_render_blogger_preview_fallback('Preview Engine', (string) $result['message']),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

echo json_encode([
    'ok' => true,
    'message' => '',
    'html' => (string) $result['html'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
