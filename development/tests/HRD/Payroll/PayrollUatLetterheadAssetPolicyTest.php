<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use PHPUnit\Framework\TestCase;

final class PayrollUatLetterheadAssetPolicyTest extends TestCase
{
    private string $tempRoot;

    protected function setUp(): void
    {
        $this->tempRoot = sys_get_temp_dir() . '/payroll-uat-logo-test-' . bin2hex(random_bytes(8));
        mkdir($this->tempRoot . '/workspace/upload', 0700, true);
        mkdir($this->tempRoot . '/workspace/assets/css', 0700, true);
        mkdir($this->tempRoot . '/runner-temp', 0700, true);
        file_put_contents($this->tempRoot . '/workspace/favicon.svg', '<svg></svg>');
        file_put_contents($this->tempRoot . '/workspace/assets/css/app.css', 'body{}');
        file_put_contents($this->tempRoot . '/workspace/assets/evil.php', '<?php echo 1;');
        file_put_contents($this->tempRoot . '/workspace/upload/private-proof.png', 'secret');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempRoot);
    }

    public function testSyntheticLetterheadFixtureCreatesAndCleansUpSidebarLogoAndLetterheadFiles(): void
    {
        require_once dirname(__DIR__, 4) . '/development/scripts/uat/PreparePayroll28BCiLetterheadAssets.php';

        $workspace = realpath($this->tempRoot . '/workspace');
        $runnerTemp = realpath($this->tempRoot . '/runner-temp');
        self::assertIsString($workspace);
        self::assertIsString($runnerTemp);

        $context = [
            'root' => $workspace,
            'upload' => $workspace . DIRECTORY_SEPARATOR . 'upload',
            'marker' => $runnerTemp . DIRECTORY_SEPARATOR . 'payroll-ci-letterhead-test.json',
        ];

        \createPayrollCiLetterheadAssets($context);

        foreach (['koperasi.png', 'logo.png', 'logo2.png'] as $filename) {
            $path = $context['upload'] . DIRECTORY_SEPARATOR . $filename;
            self::assertFileExists($path, $filename . ' must be generated for HRD sidebar and letterhead rendering.');
            $bytes = file_get_contents($path);
            self::assertIsString($bytes);
            self::assertStringStartsWith("\x89PNG\r\n\x1a\n", $bytes, $filename . ' must be a valid PNG.');
        }

        \cleanupPayrollCiLetterheadAssets($context);

        foreach (['koperasi.png', 'logo.png', 'logo2.png'] as $filename) {
            self::assertFileDoesNotExist($context['upload'] . DIRECTORY_SEPARATOR . $filename);
        }
        self::assertFileExists($context['upload'] . DIRECTORY_SEPARATOR . 'private-proof.png');
        self::assertFileDoesNotExist($context['marker']);
    }

    public function testSyntheticLetterheadFixturePreservesPreExistingTrackedLogos(): void
    {
        require_once dirname(__DIR__, 4) . '/development/scripts/uat/PreparePayroll28BCiLetterheadAssets.php';

        $workspace = realpath($this->tempRoot . '/workspace');
        $runnerTemp = realpath($this->tempRoot . '/runner-temp');
        self::assertIsString($workspace);
        self::assertIsString($runnerTemp);

        $context = [
            'root' => $workspace,
            'upload' => $workspace . DIRECTORY_SEPARATOR . 'upload',
            'marker' => $runnerTemp . DIRECTORY_SEPARATOR . 'payroll-ci-letterhead-existing.json',
        ];

        $trackedLogoPath = $context['upload'] . DIRECTORY_SEPARATOR . 'logo.png';
        file_put_contents($trackedLogoPath, 'tracked-logo-bytes');

        \createPayrollCiLetterheadAssets($context);

        self::assertSame('tracked-logo-bytes', file_get_contents($trackedLogoPath));
        self::assertFileExists($context['upload'] . DIRECTORY_SEPARATOR . 'koperasi.png');
        self::assertFileExists($context['upload'] . DIRECTORY_SEPARATOR . 'logo2.png');

        \cleanupPayrollCiLetterheadAssets($context);

        self::assertSame('tracked-logo-bytes', file_get_contents($trackedLogoPath));
        self::assertFileDoesNotExist($context['upload'] . DIRECTORY_SEPARATOR . 'koperasi.png');
        self::assertFileDoesNotExist($context['upload'] . DIRECTORY_SEPARATOR . 'logo2.png');
        self::assertFileDoesNotExist($context['marker']);
    }

    public function testStaticAssetPolicyAllowsOnlyPublicAssetsAndExplicitUploadLogos(): void
    {
        $policyPath = dirname(__DIR__, 4) . '/development/scripts/uat/PayrollUatStaticAssetPolicy.php';
        self::assertFileExists($policyPath, 'PayrollUatStaticAssetPolicy.php must exist.');
        require_once $policyPath;

        $workspace = realpath($this->tempRoot . '/workspace');
        self::assertIsString($workspace);

        file_put_contents($workspace . '/upload/logo.png', 'png');
        file_put_contents($workspace . '/upload/logo2.png', 'png');
        file_put_contents($workspace . '/upload/koperasi.png', 'png');

        self::assertTrue(\PayrollUatStaticAssetPolicy::isAllowedPublicAsset($workspace, 'upload/logo.png'));
        self::assertTrue(\PayrollUatStaticAssetPolicy::isAllowedPublicAsset($workspace, 'upload/logo2.png'));
        self::assertTrue(\PayrollUatStaticAssetPolicy::isAllowedPublicAsset($workspace, 'upload/koperasi.png'));
        self::assertTrue(\PayrollUatStaticAssetPolicy::isAllowedPublicAsset($workspace, 'assets/css/app.css'));
        self::assertTrue(\PayrollUatStaticAssetPolicy::isAllowedPublicAsset($workspace, 'favicon.svg'));

        self::assertFalse(\PayrollUatStaticAssetPolicy::isAllowedPublicAsset($workspace, 'upload/private-proof.png'));
        self::assertFalse(\PayrollUatStaticAssetPolicy::isAllowedPublicAsset($workspace, 'assets/evil.php'));
        self::assertFalse(\PayrollUatStaticAssetPolicy::isAllowedPublicAsset($workspace, 'upload/../favicon.svg'));
        self::assertFalse(\PayrollUatStaticAssetPolicy::isAllowedPublicAsset($workspace, ''));
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $items = scandir($directory) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $directory . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path) && !is_link($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }
}
