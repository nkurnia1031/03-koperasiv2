<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use app\Upload;
use PHPUnit\Framework\TestCase;

final class UploadTest extends TestCase
{
    private string $temporaryFile;

    protected function setUp(): void
    {
        $this->temporaryFile = tempnam(sys_get_temp_dir(), 'upload-test-');
        file_put_contents($this->temporaryFile, 'fixture');
    }

    protected function tearDown(): void
    {
        if (is_file($this->temporaryFile)) {
            unlink($this->temporaryFile);
        }
    }

    public function testOnlyUsableXlsxFilesWithinTenMegabytesAreAccepted(): void
    {
        self::assertNull(Upload::validateSpreadsheetFile([
            'error' => UPLOAD_ERR_OK,
            'name' => 'template.xlsx',
            'size' => 7,
            'tmp_name' => $this->temporaryFile,
        ]));
    }

    public function testNonXlsxFileIsRejected(): void
    {
        self::assertSame(
            'Format file tidak valid. Gunakan file Excel .xlsx dari template resmi.',
            Upload::validateSpreadsheetFile([
                'error' => UPLOAD_ERR_OK,
                'name' => 'data.csv',
                'size' => 7,
                'tmp_name' => $this->temporaryFile,
            ])
        );
    }

    public function testOversizedFileIsRejected(): void
    {
        self::assertSame(
            'Ukuran file tidak valid atau melebihi batas 10 MB.',
            Upload::validateSpreadsheetFile([
                'error' => UPLOAD_ERR_OK,
                'name' => 'data.xlsx',
                'size' => 10485761,
                'tmp_name' => $this->temporaryFile,
            ])
        );
    }
}
