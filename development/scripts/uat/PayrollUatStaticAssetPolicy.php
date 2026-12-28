<?php

declare(strict_types=1);

final class PayrollUatStaticAssetPolicy
{
    private const PUBLIC_UPLOAD_LOGOS = [
        'upload/logo.png',
        'upload/logo2.png',
        'upload/koperasi.png',
    ];

    private const STATIC_EXTENSIONS = [
        'css', 'gif', 'ico', 'jpeg', 'jpg', 'js', 'png', 'svg', 'ttf', 'webp', 'woff', 'woff2',
    ];

    public static function isAllowedPublicAsset(string $root, string $relativePath): bool
    {
        if ($relativePath === '' || str_contains($relativePath, "\0") || str_contains($relativePath, '\\')) {
            return false;
        }
        $segments = explode('/', $relativePath);
        if (in_array('..', $segments, true) || in_array('.', $segments, true)) {
            return false;
        }

        $resolvedRoot = realpath($root);
        if ($resolvedRoot === false) {
            return false;
        }
        $rootPrefix = rtrim($resolvedRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $isPublicUploadLogo = in_array($relativePath, self::PUBLIC_UPLOAD_LOGOS, true);
        $isPublicAsset = str_starts_with($relativePath, 'assets/')
            || $relativePath === 'favicon.svg'
            || $isPublicUploadLogo;
        if (!$isPublicAsset) {
            return false;
        }

        $candidatePath = realpath($resolvedRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
        if ($candidatePath === false || !is_file($candidatePath) || !str_starts_with($candidatePath, $rootPrefix)) {
            return false;
        }

        if ($relativePath === 'favicon.svg' && $candidatePath !== $resolvedRoot . DIRECTORY_SEPARATOR . 'favicon.svg') {
            return false;
        }

        if ($isPublicUploadLogo) {
            $uploadRoot = realpath($resolvedRoot . DIRECTORY_SEPARATOR . 'upload');
            if ($uploadRoot === false) {
                return false;
            }
            $expectedLogoPath = rtrim($uploadRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . basename($relativePath);
            if ($candidatePath !== $expectedLogoPath) {
                return false;
            }
        }

        if (str_starts_with($relativePath, 'assets/')) {
            $assetsRoot = realpath($resolvedRoot . DIRECTORY_SEPARATOR . 'assets');
            if ($assetsRoot === false) {
                return false;
            }
            $assetsPrefix = rtrim($assetsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if (!str_starts_with($candidatePath, $assetsPrefix)) {
                return false;
            }
        }

        return in_array(strtolower(pathinfo($candidatePath, PATHINFO_EXTENSION)), self::STATIC_EXTENSIONS, true);
    }
}
