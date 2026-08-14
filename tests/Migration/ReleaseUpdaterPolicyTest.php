<?php

declare(strict_types=1);

namespace Tests\Migration;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'deployment' . DIRECTORY_SEPARATOR . 'ReleaseUpdaterPolicy.php';

final class ReleaseUpdaterPolicyTest extends TestCase
{
    public function testManifestAcceptsAllowedFilesOnly(): void
    {
        $manifest = \KjpptReleaseUpdaterPolicy::validateManifest([
            'schema' => 1,
            'release_id' => 'smoke-001',
            'files' => [
                ['path' => 'app/Example.php', 'sha256' => str_repeat('a', 64)],
                ['path' => 'views/Pages/Example.blade.php', 'sha256' => str_repeat('b', 64)],
            ],
            'delete' => [],
        ], ['app/Example.php', 'views/Pages/Example.blade.php']);

        self::assertSame('smoke-001', $manifest['release_id']);
        self::assertCount(2, $manifest['files']);
    }

    /** @dataProvider unsafePathProvider */
    public function testManifestRejectsProtectedOrUnsafePaths(string $path): void
    {
        $this->expectException(InvalidArgumentException::class);
        \KjpptReleaseUpdaterPolicy::validateManifest([
            'schema' => 1,
            'release_id' => 'smoke-002',
            'files' => [['path' => $path, 'sha256' => str_repeat('a', 64)]],
            'delete' => [],
        ], [$path]);
    }

    /** @return iterable<string, array{string}> */
    public static function unsafePathProvider(): iterable
    {
        yield 'env' => ['.env'];
        yield 'updater' => ['deployment/release-updater.php'];
        yield 'traversal' => ['app/../.env'];
        yield 'upload' => ['upload/avatar.jpg'];
        yield 'outside' => ['config/local.php'];
    }

    public function testManifestRejectsChecksumOrPackageMismatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        \KjpptReleaseUpdaterPolicy::validateManifest([
            'schema' => 1,
            'release_id' => 'smoke-003',
            'files' => [['path' => 'app/Example.php', 'sha256' => 'bad']],
            'delete' => [],
        ], ['app/Example.php']);
    }

    public function testStableUpdaterResetsRuntimeCacheAfterReleaseSwap(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'deployment' . DIRECTORY_SEPARATOR . 'release-updater.php');

        self::assertIsString($source);
        self::assertStringContainsString('kjpptReleaseResetRuntimeCache', $source);
        self::assertStringContainsString('opcache_reset', $source);
        self::assertStringContainsString("'runtime_cache_reset'", $source);
    }
}
