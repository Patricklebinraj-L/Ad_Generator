<?php
/**
 * Root-level media.php - serves generated images directly
 * This bypasses any rewrite rule issues by being directly accessible at /media.php
 */
$relative = basename((string)($_GET['file'] ?? ''));
if (!preg_match('/^[a-zA-Z0-9._-]+\.png$/', $relative)) {
    http_response_code(404);
    exit;
}

// Try multiple possible paths for different hosting environments
$paths = [
    __DIR__ . '/storage/generated-images/' . $relative,           // Standard: project/storage/
    __DIR__ . '/Ad_Generator/storage/generated-images/' . $relative, // If running from htdocs root
    dirname(__DIR__) . '/storage/generated-images/' . $relative,  // Parent directory
];

$path = null;
foreach ($paths as $p) {
    if (is_file($p)) {
        $path = $p;
        break;
    }
}

if (!$path) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/png');
header('Cache-Control: private, max-age=3600');
header('Accept-Ranges: bytes');
header('Content-Length: ' . filesize($path));
readfile($path);