<?php
declare(strict_types=1);

const UPLOAD_DIR = 'uploads';
const UPLOAD_MAX_BYTES = 10 * 1024 * 1024;
const UPLOAD_TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

/** An upload rejected for a reason that can be shown to the admin as is. */
final class UploadException extends RuntimeException
{
}

/**
 * Normalizes $_FILES[$field] (single or multiple) into a list of file arrays.
 */
function uploaded_files(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || !isset($f['name'])) {
        return [];
    }
    if (!is_array($f['name'])) {
        return ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$f];
    }
    $list = [];
    foreach (array_keys($f['name']) as $i) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $list[] = ['name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $list;
}

/**
 * Validates and stores an uploaded image. Returns the relative path (uploads/…).
 *
 * @throws UploadException with a user-facing message
 */
function store_image(array $file, int $maxSide = 1600): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $tooBig = in_array($file['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        throw new UploadException($tooBig ? 'Файл слишком большой.' : 'Не удалось загрузить файл.');
    }
    if (!function_exists('imagecreatetruecolor')) {
        throw new UploadException('На хостинге не включено расширение PHP GD — без него фото нельзя обработать. Включите GD в панели управления хостингом.');
    }
    if (!is_uploaded_file($file['tmp_name']) || $file['size'] > UPLOAD_MAX_BYTES) {
        throw new UploadException('Файл слишком большой (максимум 10 МБ).');
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !isset(UPLOAD_TYPES[$info[2]])) {
        throw new UploadException('Поддерживаются только изображения JPG, PNG и WebP.');
    }
    if ($info[0] * $info[1] > 40_000_000) {
        throw new UploadException('Слишком большое разрешение изображения.');
    }

    $root = dirname(__DIR__) . '/' . UPLOAD_DIR . '/' . date('Y/m');
    if (!is_dir($root) && !mkdir($root, 0775, true) && !is_dir($root)) {
        throw new UploadException('Папка uploads недоступна для записи.');
    }
    $name = bin2hex(random_bytes(12));

    if (extension_loaded('gd') && ($image = gd_load($file['tmp_name'], $info[2]))) {
        $image = gd_fix_orientation($image, $file['tmp_name'], $info[2]);
        $image = gd_fit($image, $maxSide);
        $ext = function_exists('imagewebp') ? 'webp' : 'jpg';
        $target = "$root/$name.$ext";
        $ok = $ext === 'webp' ? imagewebp($image, $target, 82) : imagejpeg($image, $target, 85);
        imagedestroy($image);
        if (!$ok) {
            throw new UploadException('Не удалось сохранить изображение.');
        }
    } else {
        $ext = UPLOAD_TYPES[$info[2]];
        $target = "$root/$name.$ext";
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new UploadException('Не удалось сохранить изображение.');
        }
    }
    @chmod($target, 0644);
    return UPLOAD_DIR . '/' . date('Y/m') . "/$name.$ext";
}

function delete_upload(?string $path): void
{
    if (!$path || !preg_match('#^uploads/\d{4}/\d{2}/[a-f0-9]{24}\.(jpg|png|webp)$#', $path)) {
        return;
    }
    $full = dirname(__DIR__) . '/' . $path;
    if (is_file($full)) {
        @unlink($full);
    }
}

/** @return resource|\GdImage|false */
function gd_load(string $path, int $type)
{
    switch ($type) {
        case IMAGETYPE_JPEG:
            return @imagecreatefromjpeg($path);
        case IMAGETYPE_PNG:
            return @imagecreatefrompng($path);
        case IMAGETYPE_WEBP:
            return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false;
    }
    return false;
}

/** @param resource|\GdImage $image @return resource|\GdImage */
function gd_fix_orientation($image, string $path, int $type)
{
    if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return $image;
    }
    $exif = @exif_read_data($path);
    $angle = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
    return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
}

/** @param resource|\GdImage $image @return resource|\GdImage */
function gd_fit($image, int $maxSide)
{
    $w = imagesx($image);
    $h = imagesy($image);
    $scale = min(1, $maxSide / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $out = imagecreatetruecolor($nw, $nh);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagecopyresampled($out, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($image);
    return $out;
}
