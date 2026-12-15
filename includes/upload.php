<?php
/**
 * Загрузка картинки с автосжатием до $maxWidth по ширине.
 * Возвращает имя нового файла (всегда .webp) или false.
 */
function upload_image(array $file, string $subdir, int $maxWidth = 1920): string|false {
    if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return false;

    $info = @getimagesize($file['tmp_name']);
    if (!$info) return false;
    [$w, $h, $type] = $info;

    switch ($type) {
        case IMAGETYPE_JPEG: $src = imagecreatefromjpeg($file['tmp_name']); break;
        case IMAGETYPE_PNG:  $src = imagecreatefrompng($file['tmp_name']); break;
        case IMAGETYPE_WEBP: $src = imagecreatefromwebp($file['tmp_name']); break;
        case IMAGETYPE_GIF:  $src = imagecreatefromgif($file['tmp_name']); break;
        default: return false;
    }
    if (!$src) return false;

    // Сжимаем, если шире $maxWidth
    if ($w > $maxWidth) {
        $newW = $maxWidth;
        $newH = (int)round($h * $maxWidth / $w);
        $dst = imagecreatetruecolor($newW, $newH);
        // Сохраняем прозрачность (PNG/GIF/WebP)
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
        imagedestroy($src);
        $src = $dst;
    }

    $dir = UPLOADS_DIR . '/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0777, true);

    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.webp';
    imagewebp($src, $dir . '/' . $name, 82);
    imagedestroy($src);
    return $name;
}