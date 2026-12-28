<?php

declare(strict_types=1);

namespace Tests\HRD\Guide;

use app\HRD\Modules\Guide\GuideCatalog;
use PHPUnit\Framework\TestCase;

final class GuideCatalogTest extends TestCase
{
    public function testCatalogContainsUniqueUsableGuides(): void
    {
        $guides = GuideCatalog::all();
        self::assertNotEmpty($guides);
        self::assertCount(19, $guides);
        self::assertCount(count($guides), array_unique(array_column($guides, 'id')));

        $expectedIds = [
            'hrd-dashboard',
            'hrd-employee-create',
            'hrd-login-as',
            'hrd-attendance',
            'hrd-leave',
            'hrd-overtime',
            'hrd-business-trip',
            'hrd-business-trip-reimburse',
            'hrd-payroll-workflow',
            'hrd-payroll-calendar',
            'hrd-master-data',
            'hrd-ess',
            'hrd-reporting',
            'hrd-approval-notifications',
            'hrd-access-roles',
            'coop-umrah-simulation',
            'coop-surat-kuasa',
            'coop-shu',
            'coop-admin-umrah',
        ];
        self::assertSame($expectedIds, array_column($guides, 'id'));

        foreach ($guides as $guide) {
            self::assertNotEmpty($guide['id']);
            self::assertNotEmpty($guide['title']);
            self::assertNotEmpty($guide['category']);
            self::assertNotEmpty($guide['summary']);
            self::assertNotEmpty($guide['route']);
            self::assertNotEmpty($guide['steps']);
            self::assertIsArray($guide['tips']);

            foreach ($guide['steps'] as $step) {
                self::assertNotEmpty($step['title']);
                self::assertNotEmpty($step['description']);
                self::assertNotEmpty($step['result']);
            }
        }
    }

    public function testBlockedPayrollSlipIsNotPublished(): void
    {
        self::assertNull(GuideCatalog::find('hrd-my-slip'));
        self::assertSame([], GuideCatalog::search('slip'));
    }

    public function testSearchAndCategoryFilterStayWithinCatalog(): void
    {
        $attendance = GuideCatalog::search('webcam', 'Absensi');
        self::assertCount(1, $attendance);
        self::assertSame('hrd-attendance', $attendance[0]['id']);

        $overtime = GuideCatalog::search('lembur', 'Pengajuan');
        self::assertCount(1, $overtime);
        self::assertSame('hrd-overtime', $overtime[0]['id']);

        $trip = GuideCatalog::search('dinas', 'Pengajuan');
        self::assertCount(2, $trip);
        self::assertSame(['hrd-business-trip', 'hrd-business-trip-reimburse'], array_column($trip, 'id'));

        $workflow = GuideCatalog::search('alur payroll', 'Payroll');
        self::assertCount(1, $workflow);
        self::assertSame('hrd-payroll-workflow', $workflow[0]['id']);

        $calendar = GuideCatalog::search('kalender', 'Payroll');
        self::assertCount(1, $calendar);
        self::assertSame('hrd-payroll-calendar', $calendar[0]['id']);

        $suratKuasa = GuideCatalog::search('kuasa', 'Koperasi');
        self::assertCount(1, $suratKuasa);
        self::assertSame('coop-surat-kuasa', $suratKuasa[0]['id']);

        $shu = GuideCatalog::search('SHU', 'Koperasi');
        self::assertCount(1, $shu);
        self::assertSame('coop-shu', $shu[0]['id']);

        $adminUmrah = GuideCatalog::search('tiket', 'Koperasi');
        self::assertCount(1, $adminUmrah);
        self::assertSame('coop-admin-umrah', $adminUmrah[0]['id']);

        self::assertSame([], GuideCatalog::search('tidak ada di katalog'));
    }

    public function testAllPublishedCapturesUseBakedDesktopAndMobilePngs(): void
    {
        $guidesToCheck = ['hrd-attendance', 'hrd-dashboard'];
        foreach ($guidesToCheck as $guideId) {
            $guide = GuideCatalog::find($guideId);
            self::assertIsArray($guide);

            $illustratedSteps = array_values(array_filter(
                $guide['steps'],
                static fn (array $step): bool => !empty($step['screenshots'])
            ));

            self::assertNotEmpty($illustratedSteps, "Guide $guideId should have illustrated steps");

            foreach ($illustratedSteps as $step) {
                self::assertSame(['mobile', 'desktop'], array_keys($step['screenshots']));
                self::assertNotEmpty($step['alt']);
                foreach ($step['screenshots'] as $variant => $relativePath) {
                    $path = dirname(__DIR__, 4) . '/' . $relativePath;
                    self::assertFileExists($path, $variant);
                    $dimensions = getimagesize($path);
                    self::assertNotFalse($dimensions, $path);
                    self::assertGreaterThan(0, $dimensions[0]);
                    self::assertGreaterThan(0, $dimensions[1]);
                }
            }
        }
    }

    public function testPublishedGuideDoesNotDependOnRuntimeSvgAnnotation(): void
    {
        self::assertFileDoesNotExist(dirname(__DIR__, 4) . '/assets/guides/hrd-attendance/01-izin-kamera-lokasi.svg');
    }

    public function testEveryPublishedCaptureMatchesItsManifest(): void
    {
        $projectRoot = dirname(__DIR__, 4);
        $manifestFiles = glob($projectRoot . '/assets/guides/*/manifest.json') ?: [];
        self::assertNotEmpty($manifestFiles);

        foreach ($manifestFiles as $manifestPath) {
            $guideId = basename(dirname($manifestPath));
            self::assertNotNull(GuideCatalog::find($guideId), "Manifest $guideId must have a catalog entry.");

            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            self::assertIsArray($manifest, $manifestPath);
            self::assertIsArray($manifest['steps'] ?? null, $manifestPath);

            foreach ($manifest['steps'] as $manifestStep) {
                foreach (($manifestStep['variants'] ?? []) as $variant) {
                    $relativePath = 'assets/guides/' . $guideId . '/' . ($variant['file'] ?? '');
                    $assetPath = $projectRoot . '/' . $relativePath;
                    self::assertFileExists($assetPath, $relativePath);
                    $dimensions = getimagesize($assetPath);
                    self::assertNotFalse($dimensions, $relativePath);
                    self::assertSame((int) ($variant['width'] ?? 0), $dimensions[0], $relativePath);
                    self::assertSame((int) ($variant['height'] ?? 0), $dimensions[1], $relativePath);
                    self::assertSame((string) ($variant['sha256'] ?? ''), hash_file('sha256', $assetPath), $relativePath);
                }
            }
        }

        foreach (GuideCatalog::all() as $guide) {
            foreach ($guide['steps'] as $step) {
                if (empty($step['screenshots'])) {
                    continue;
                }

                self::assertSame(['mobile', 'desktop'], array_keys($step['screenshots']));
                $guideManifest = json_decode((string) file_get_contents($projectRoot . '/assets/guides/' . $guide['id'] . '/manifest.json'), true);
                self::assertIsArray($guideManifest);
                $manifestFilesByName = [];
                foreach ($guideManifest['steps'] as $manifestStep) {
                    foreach (($manifestStep['variants'] ?? []) as $variant) {
                        $manifestFilesByName[$variant['file']] = $variant;
                    }
                }

                foreach ($step['screenshots'] as $path) {
                    $fileName = basename($path);
                    self::assertArrayHasKey($fileName, $manifestFilesByName, $path);
                    self::assertSame($path, 'assets/guides/' . $guide['id'] . '/' . $fileName);
                    self::assertNotEmpty($step['alt']);
                }
            }
        }
    }

    public function testTextOnlyGuideExplainsUnavailableShuState(): void
    {
        $shu = GuideCatalog::find('coop-shu');
        self::assertIsArray($shu);
        self::assertSame([], array_values(array_filter($shu['steps'], static fn (array $step): bool => !empty($step['screenshots']))));

        $text = json_encode($shu, JSON_UNESCAPED_UNICODE);
        self::assertIsString($text);
        self::assertStringContainsString('belum tersedia', strtolower($text));
    }

    public function testPublishedGuideVideosExistAndAreConfigured(): void
    {
        $projectRoot = dirname(__DIR__, 4);
        $expectedVideos = [
            'hrd-overtime' => 'assets/guides/hrd-overtime/panduan-lembur.mp4',
            'hrd-business-trip' => 'assets/guides/hrd-business-trip/panduan-perjalanan-dinas.mp4',
            'hrd-business-trip-reimburse' => 'assets/guides/hrd-business-trip/panduan-perjalanan-dinas.mp4',
            'hrd-payroll-workflow' => 'assets/guides/hrd-payroll-workflow/panduan-payroll.mp4',
            'hrd-payroll-calendar' => 'assets/guides/hrd-payroll-workflow/panduan-payroll.mp4',
        ];

        $foundVideos = [];
        foreach (GuideCatalog::all() as $guide) {
            if (empty($guide['video'])) {
                continue;
            }
            $video = $guide['video'];
            self::assertIsArray($video, $guide['id']);
            self::assertNotEmpty($video['src'] ?? '', $guide['id']);
            self::assertNotEmpty($video['title'] ?? '', $guide['id']);
            self::assertNotEmpty($video['caption'] ?? '', $guide['id']);

            $assetPath = $projectRoot . '/' . $video['src'];
            self::assertFileExists($assetPath, (string) $video['src']);
            self::assertGreaterThan(0, filesize($assetPath), (string) $video['src']);
            $foundVideos[$guide['id']] = $video['src'];
        }

        foreach ($expectedVideos as $guideId => $expectedRelativePath) {
            self::assertSame($expectedRelativePath, $foundVideos[$guideId] ?? null, $guideId);
        }
    }

    public function testGuideDetailViewDoesNotRenderStepScreenshots(): void
    {
        $detailView = (string) file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/Guide/Detail.blade.php');
        self::assertStringNotContainsString('guide-step__figure', $detailView);
        self::assertStringNotContainsString('guide-step__image', $detailView);
        self::assertStringContainsString('<video', $detailView);
        self::assertStringContainsString('guide-step__result', $detailView);
    }

    public function testOvertimeGuideCoversFullFivePovWorkflowWithDummyUseCase(): void
    {
        $overtime = GuideCatalog::find('hrd-overtime');
        $this->assertGuideContains($overtime, 8, [
            'Rina Wulandari',
            'OVT-20261209-001',
            'Manager SDM',
            'Bendahara I/II',
            'Ketua / Admin',
            'Manajemen Lembur',
        ]);
    }

    public function testBusinessTripGuideCoversEndToEndWorkflowWithDummyUseCase(): void
    {
        $trip = GuideCatalog::find('hrd-business-trip');
        $this->assertGuideContains($trip, 7, [
            'Rina Wulandari',
            'BT-20261209-001',
            'Audit Cabang Dumai',
            'Admin HRD',
            'Bendahara',
            'Ketua',
            'Pembayaran Reimbursement',
        ]);
    }

    public function testPayrollGuideCoversEndToEndWorkflowWithDummyUseCase(): void
    {
        $payroll = GuideCatalog::find('hrd-payroll-workflow');
        $this->assertGuideContains($payroll, 7, [
            'Rina Wulandari',
            'PAY-2026-12',
            '25/01/2027',
            'Kalender Payroll',
            'Adjustment Satu Periode',
            'Bendahara',
            'Ketua',
            'Gate Kesiapan Produksi',
            'Pembayaran Payroll',
            'Slip Gaji Saya',
        ]);
    }

    /** @param list<string> $expectedSubstrings */
    private function assertGuideContains(?array $guide, int $expectedStepCount, array $expectedSubstrings): void
    {
        self::assertIsArray($guide);
        self::assertCount($expectedStepCount, $guide['steps']);

        $payload = json_encode($guide, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        self::assertIsString($payload);
        foreach ($expectedSubstrings as $expected) {
            self::assertStringContainsString($expected, $payload);
        }
    }
}
