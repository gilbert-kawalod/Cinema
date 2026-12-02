<?php

class ImageResolver
{
    public static function resolve(?string $image): string
    {
        if (!$image) {
            return '';
        }

        if (
            filter_var($image, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($image, PHP_URL_SCHEME)), ['http', 'https'], true)
        ) {
            return $image;
        }

        $publicRoot = realpath(BASE_PATH . '/public');
        if ($publicRoot === false) {
            return '';
        }

        $relativePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($image, '/\\'));
        $imagePath = realpath($publicRoot . DIRECTORY_SEPARATOR . $relativePath);
        if ($imagePath !== false && strpos($imagePath, $publicRoot . DIRECTORY_SEPARATOR) === 0) {
            return $image;
        }

        $normalizedImage = str_replace('\\', '/', $image);
        $filename = str_starts_with($normalizedImage, 'uploads/films/')
            ? substr($normalizedImage, strlen('uploads/films/'))
            : $normalizedImage;
        if ($filename === '' || basename($filename) !== $filename) {
            return '';
        }

        $uploadsRoot = realpath(BASE_PATH . '/uploads/films');
        if ($uploadsRoot === false) {
            return '';
        }

        $uploadedImage = realpath($uploadsRoot . DIRECTORY_SEPARATOR . $filename);
        if ($uploadedImage === false || strpos($uploadedImage, $uploadsRoot . DIRECTORY_SEPARATOR) !== 0) {
            return '';
        }

        return APP_BASE_URL . '/uploads/films/' . rawurlencode($filename);
    }
}
