<?php
namespace Oop\Project\Traits;

trait ManagesFiles
{
    private static $uploadDir = "public/uploads/";
    
    public static function uploadFile(array $file, ?string $uploadFile = null, $allowedExt = ['jpg', 'png', 'jpeg', 'gif'])
    {
        // Only the extension of a name the visitor typed is trusted, so the
        // name itself is thrown away: a name like "../../config.php" would
        // otherwise write outside the uploads folder, and a repeated name
        // would overwrite another product's picture.
        $originalName = basename((string) ($file['name'] ?? ''));
        $extfile = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (! in_array($extfile, $allowedExt, true)) {
            return null;
        }

        // The file has to be a real picture, whatever the name says.
        $info = @getimagesize($file['tmp_name'] ?? '');
        if ($info === false) {
            return null;
        }

        $realPath = realpath(__DIR__ . "/../../") . "/" . self::$uploadDir;

        if (isset($uploadFile)) {
            $pathFolder = $realPath . self::safeFolder($uploadFile);
        } else {
            $pathFolder = $realPath;
        }

        if (! is_dir($pathFolder)) {
            mkdir($pathFolder, 0755, true);
        }

        $fileName = bin2hex(random_bytes(8)) . '.' . $extfile;
        $fullPath = $pathFolder . '/' . $fileName;

        if (move_uploaded_file($file['tmp_name'], $fullPath)) {
            return rtrim(self::safeFolder($uploadFile), '/') . '/' . $fileName;
        }

        return null;
    }

    /** Keep a folder name inside the uploads directory: no "..", no absolute paths. */
    private static function safeFolder(?string $folder): string
    {
        if ($folder === null || $folder === '') {
            return '';
        }

        $parts = array_filter(
            explode('/', str_replace('\\', '/', $folder)),
            fn ($part) => $part !== '' && $part !== '.' && $part !== '..'
        );

        return '/'.implode('/', array_map(fn ($part) => preg_replace('/[^A-Za-z0-9_-]/', '', $part), $parts));
    }
}