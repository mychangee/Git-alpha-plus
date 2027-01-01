<?php
require_once dirname(__DIR__, 3) . '/wp-load.php';

$src = isset($_GET['src']) ? esc_url_raw(wp_unslash($_GET['src'])) : '';
$width = isset($_GET['w']) ? max(1, min(2000, (int) $_GET['w'])) : 0;
$height = isset($_GET['h']) ? max(1, min(2000, (int) $_GET['h'])) : 0;
$crop = !empty($_GET['zc']) && '0' !== (string) $_GET['zc'];
$quality = isset($_GET['q']) ? max(1, min(100, (int) $_GET['q'])) : 90;

if ($src === '') {
    status_header(400);
    exit;
}

$src_path = rawurldecode((string) wp_parse_url($src, PHP_URL_PATH));
$theme_path = (string) wp_parse_url(get_template_directory_uri() . '/', PHP_URL_PATH);
$uploads = wp_upload_dir();
$uploads_path = (string) wp_parse_url($uploads['baseurl'] . '/', PHP_URL_PATH);
$local_file = '';

if (strpos($src_path, $theme_path) === 0) {
    $local_file = get_template_directory() . '/' . ltrim(substr($src_path, strlen($theme_path)), '/');
} elseif (strpos($src_path, $uploads_path) === 0) {
    $local_file = $uploads['basedir'] . '/' . ltrim(substr($src_path, strlen($uploads_path)), '/');
}

if ($local_file === '') {
    $target = wp_validate_redirect($src, '');
    if ($target !== '') {
        wp_redirect($target, 302);
        exit;
    }
    status_header(400);
    exit;
}

$real = realpath($local_file);
$theme_root = realpath(get_template_directory());
$uploads_root = realpath($uploads['basedir']);
$allowed = false;
if ($real && $theme_root && strpos($real, $theme_root . DIRECTORY_SEPARATOR) === 0) {
    $allowed = true;
}
if ($real && $uploads_root && strpos($real, $uploads_root . DIRECTORY_SEPARATOR) === 0) {
    $allowed = true;
}
if (!$allowed || !is_file($real) || !getimagesize($real)) {
    status_header(404);
    exit;
}

$cache_dir = trailingslashit($uploads['basedir']) . 'git-thumb-cache';
wp_mkdir_p($cache_dir);
$extension = strtolower(pathinfo($real, PATHINFO_EXTENSION));
$extension = in_array($extension, array('jpg', 'jpeg', 'png', 'gif', 'webp'), true) ? $extension : 'jpg';
$cache_name = md5($real . '|' . filemtime($real) . '|' . $width . '|' . $height . '|' . (int) $crop . '|' . $quality) . '.' . $extension;
$cache_file = trailingslashit($cache_dir) . $cache_name;

if (!is_file($cache_file)) {
    $editor = wp_get_image_editor($real);
    if (is_wp_error($editor)) {
        status_header(500);
        exit;
    }
    if ($width && $height) {
        $editor->resize($width, $height, $crop);
    } elseif ($width) {
        $editor->resize($width, null, false);
    } elseif ($height) {
        $editor->resize(null, $height, false);
    }
    $editor->set_quality($quality);
    $saved = $editor->save($cache_file);
    if (is_wp_error($saved)) {
        status_header(500);
        exit;
    }
    $cache_file = $saved['path'];
}

$mimes = array(
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
);
$mime = isset($mimes[$extension]) ? $mimes[$extension] : 'image/jpeg';
header('Content-Type: ' . $mime);
header('Cache-Control: public, max-age=2592000');
header('Content-Length: ' . filesize($cache_file));
readfile($cache_file);
exit;
