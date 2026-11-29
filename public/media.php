<?php
$relative = basename((string)($_GET['file'] ?? ''));
if (!preg_match('/^[a-zA-Z0-9._-]+\.png$/', $relative)) {
    http_response_code(404);
    exit;
}

// Try multiple possible paths for different hosting environments
$paths = [
    dirname(__DIR__) . '/storage/generated-images/' . $relative,  // Standard structure
    __DIR__ . '/../storage/generated-images/' . $relative,        // Alternative
    dirname(__DIR__, 2) . '/storage/generated-images/' . $relative, // From deeper paths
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
readfile($path);
