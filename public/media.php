<?php
// Serves product photos from the private storage/uploads folder.
// Only signed-in staff, only files we created (strict name pattern), never anything outside that folder.
require_once __DIR__ . '/../app/bootstrap.php';
if (!user()) { http_response_code(401); exit; }
session_write_close();                       // don't let a page full of photos queue up behind the session lock

$name = (string)($_GET['f'] ?? '');
if (!is_stored_image_name($name)) { if ($name !== '') audit('media_bad_name', $name); http_response_code(404); exit; }
$path = safe_path(UPLOAD_PATH, $name);
if (!$path || !is_file($path) || is_link($path)) { http_response_code(404); exit; }

$type  = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($name, PATHINFO_EXTENSION)];
$mtime = (int)filemtime($path);
$size  = (int)filesize($path);
$etag  = '"' . md5($name . $mtime . $size) . '"';

header('Content-Type: ' . $type);                                    // from our own whitelist, never from file content
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cross-Origin-Resource-Policy: same-origin');
header('Cache-Control: private, max-age=86400');
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
header('Content-Length: ' . $size);
readfile($path);
