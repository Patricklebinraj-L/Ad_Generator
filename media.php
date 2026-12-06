<?php
declare(strict_types=1);
/**
 * Serves generated images from storage/generated-images.
 *  - ?file=social-xxxx.png            -> inline display
 *  - ?file=social-xxxx.png&download=1 -> forces a download
 * The real MIME type is detected from the bytes: providers such as Cloudflare Flux return
 * JPEG data, which is stored with a ".png" name, so a hard-coded image/png header is wrong.
 */
$relative = basename((string)($_GET['file'] ?? ''));
if (!preg_match('/^[a-zA-Z0-9._-]+\.(png|jpe?g|webp)$/i', $relative)) {
    http_response_code(404);
    exit;
}

$paths = [
    __DIR__ . '/storage/generated-images/' . $relative,
    __DIR__ . '/Ad_Generator/storage/generated-images/' . $relative,
    dirname(__DIR__) . '/storage/generated-images/' . $relative,
];
$path = null;
foreach ($paths as $p) {
    if (is_file($p)) { $path = $p; break; }
}
if (!$path) {
    http_response_code(404);
    exit;
}

$mime = 'image/png';
if (function_exists('finfo_open')) {
    $f = finfo_open(FILEINFO_MIME_TYPE);
    $detected = $f ? finfo_file($f, $path) : false;
    if ($f) finfo_close($f);
    if (is_string($detected) && str_starts_with($detected, 'image/')) $mime = $detected;
}

$size = (int)filesize($path);
$mtime = (int)filemtime($path);
$etag = '"' . md5($relative . $mtime . $size) . '"';

header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $mime);
header('Content-Length: ' . $size);
header('Cache-Control: private, max-age=31536000, immutable');
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
header('Accept-Ranges: bytes');
if (!empty($_GET['download'])) {
    header('Content-Disposition: attachment; filename="' . $relative . '"');
}
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}
readfile($path);
