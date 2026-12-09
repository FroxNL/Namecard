<?php

declare(strict_types=1);

final class Photos
{
    public const MAX_BYTES = 12 * 1024 * 1024;

    /** @var array<string, string> */
    private const MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/heic' => 'heic',
        'image/heif' => 'heif',
    ];

    /** @param array<string, mixed>|null $file */
    public static function storeUploaded(int $contactId, ?array $file, string $side): ?string
    {
        if ($side !== 'front' && $side !== 'back') {
            return 'photo_failed';
        }
        if ($file === null || !isset($file['error'])) {
            return null;
        }
        $err = (int) $file['error'];
        if ($err === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            return 'photo_too_big';
        }
        if ($err !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            return 'photo_failed';
        }
        if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            return 'photo_too_big';
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        if (!isset(self::MIMES[$mime])) {
            return 'photo_type';
        }

        $dir = storage_path('uploads');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return 'photo_failed';
        }

        $stored = bin2hex(random_bytes(16));
        $destMime = $mime;
        $ext = self::MIMES[$mime];
        if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            $jpeg = $dir . '/' . $stored . '.jpg';
            if (!self::reencode($file['tmp_name'], $mime, $jpeg)) {
                return 'photo_failed';
            }
            $dest = $jpeg;
            $destMime = 'image/jpeg';
            $ext = 'jpg';
        } else {
            $dest = $dir . '/' . $stored . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                return 'photo_failed';
            }
        }

        $original = self::safeOriginal((string) ($file['name'] ?? 'card.' . $ext));
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            self::deleteSideRows($contactId, $side);
            $stmt = $pdo->prepare('INSERT INTO contact_photos (contact_id, side, stored_name, original_name, mime) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$contactId, $side, basename($dest), $original, $destMime]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            @unlink($dest);
            app_log('photo store: ' . $e->getMessage());

            return 'photo_failed';
        }

        return null;
    }

    public static function removeSide(int $contactId, string $side): void
    {
        if ($side !== 'front' && $side !== 'back') {
            return;
        }
        self::deleteSideRows($contactId, $side);
    }

    public static function deleteForContact(int $contactId): void
    {
        $stmt = Database::pdo()->prepare('SELECT stored_name FROM contact_photos WHERE contact_id = ?');
        $stmt->execute([$contactId]);
        $names = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($names as $name) {
            self::unlinkStored((string) $name);
        }
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT id, contact_id, side, stored_name, original_name, mime FROM contact_photos WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function absolutePath(string $storedName): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp|gif|heic|heif)$/', $storedName)) {
            return null;
        }
        $path = storage_path('uploads/' . $storedName);

        return is_file($path) ? $path : null;
    }

    private static function deleteSideRows(int $contactId, string $side): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT stored_name FROM contact_photos WHERE contact_id = ? AND side = ?');
        $stmt->execute([$contactId, $side]);
        $names = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $del = $pdo->prepare('DELETE FROM contact_photos WHERE contact_id = ? AND side = ?');
        $del->execute([$contactId, $side]);
        foreach ($names as $name) {
            self::unlinkStored((string) $name);
        }
    }

    private static function unlinkStored(string $storedName): void
    {
        $path = self::absolutePath($storedName);
        if ($path !== null) {
            @unlink($path);
        }
    }

    private static function safeOriginal(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^\p{L}\p{N}._\- ]/u', '', $name) ?? 'card';
        $name = trim($name);
        if ($name === '') {
            $name = 'card';
        }

        return mb_substr($name, 0, 180);
    }

    private static function reencode(string $tmp, string $mime, string $dest): bool
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmp),
            'image/png' => @imagecreatefrompng($tmp),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
            'image/gif' => @imagecreatefromgif($tmp),
            default => false,
        };
        if (!$img instanceof GdImage) {
            return false;
        }
        if ($mime === 'image/jpeg') {
            $img = self::applyOrientation($img, $tmp);
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $max = 2000;
        $scale = min(1, $max / max($w, $h, 1));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $nw, $nh, $white);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $ok = imagejpeg($dst, $dest, 86);
        imagedestroy($dst);

        return $ok;
    }

    private static function applyOrientation(GdImage $img, string $path): GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 0);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $img;
        }
        $rot = imagerotate($img, $angle, 0);
        if ($rot instanceof GdImage) {
            imagedestroy($img);

            return $rot;
        }

        return $img;
    }
}
