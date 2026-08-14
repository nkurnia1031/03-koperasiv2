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
        self::assertCount(count($guides), array_unique(array_column($guides, 'id')));

        foreach ($guides as $guide) {
            self::assertNotEmpty($guide['title']);
            self::assertNotEmpty($guide['route']);
            self::assertNotEmpty($guide['steps']);
        }
    }

    public function testSearchAndCategoryFilterStayWithinCatalog(): void
    {
        $attendance = GuideCatalog::search('webcam', 'Absensi');
        self::assertCount(1, $attendance);
        self::assertSame('hrd-attendance', $attendance[0]['id']);
        self::assertSame([], GuideCatalog::search('tidak ada di katalog'));
    }

    public function testAttendanceCaptureUsesBakedDesktopAndMobilePngs(): void
    {
        $guide = GuideCatalog::find('hrd-attendance');
        self::assertIsArray($guide);
        self::assertCount(8, $guide['steps']);
        $illustratedSteps = array_values(array_filter(
            $guide['steps'],
            static fn (array $step): bool => !empty($step['screenshots'])
        ));
        self::assertCount(8, $illustratedSteps);

        foreach ($illustratedSteps as $step) {
            self::assertSame(['mobile', 'desktop'], array_keys($step['screenshots']));
            self::assertNotEmpty($step['alt']);
            foreach ($step['screenshots'] as $variant => $relativePath) {
                $path = dirname(__DIR__, 3) . '/' . $relativePath;
                self::assertFileExists($path, $variant);
                $dimensions = getimagesize($path);
                self::assertNotFalse($dimensions, $path);
                self::assertGreaterThan(0, $dimensions[0]);
                self::assertGreaterThan(0, $dimensions[1]);
            }
        }
    }

    public function testPublishedGuideDoesNotDependOnRuntimeSvgAnnotation(): void
    {
        self::assertFileDoesNotExist(dirname(__DIR__, 3) . '/assets/guides/hrd-attendance/01-izin-kamera-lokasi.svg');
    }
}
