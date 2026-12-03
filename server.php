<?php

$publicPath = realpath(__DIR__ . '/public');
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$assetPath = realpath($publicPath . DIRECTORY_SEPARATOR . ltrim($uri, '/'));
$publicPrefix = rtrim($publicPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
$isPublicFile = $assetPath !== false
    && is_file($assetPath)
    && str_starts_with(strtolower($assetPath), strtolower($publicPrefix));

if ($uri !== '/' && $isPublicFile && strtolower(pathinfo($assetPath, PATHINFO_EXTENSION)) !== 'php') {
    $extension = strtolower(pathinfo($assetPath, PATHINFO_EXTENSION));
    if (preg_match('/\.(?:avif|css|eot|gif|ico|jpe?g|js|png|svg|webp|woff2?)$/i', $assetPath)) {
        header('Cache-Control: public, max-age=31536000, immutable');
    }

    $contentTypes = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8',
        'svg' => 'image/svg+xml',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
    ];
    header('Content-Type: ' . ($contentTypes[$extension] ?? (mime_content_type($assetPath) ?: 'application/octet-stream')));
    $contents = file_get_contents($assetPath);
    $compressible = in_array($extension, ['css', 'js', 'json', 'svg', 'txt', 'xml'], true);
    if ($compressible) {
        header('Vary: Accept-Encoding');
    }

    if ($compressible && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')) {
        $compressed = gzencode($contents, 6);
        if ($compressed !== false && strlen($compressed) < strlen($contents)) {
            $contents = $compressed;
            header('Content-Encoding: gzip');
        }
    }

    header('Content-Length: ' . strlen($contents));
    echo $contents;
    exit;
}

if (str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')) {
    header('Vary: Accept-Encoding');
    ob_start('ob_gzhandler');
}

require_once $publicPath . '/index.php';
