<?php

declare(strict_types=1);

namespace Tests\HRD\Runtime;

use PHPUnit\Framework\TestCase;

final class DataTablesWidthContractTest extends TestCase
{
    public function testInteractiveHrdTablesDeclareFullWidth(): void
    {
        $root = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'Pages' . DIRECTORY_SEPARATOR . 'HRD';
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));
        $missing = [];

        foreach ($iterator as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php' || preg_match('/(?:Print|Pdf)/i', $file->getFilename())) {
                continue;
            }

            $content = (string) file_get_contents($file->getPathname());
            preg_match_all('/<table\b[^>]*>/i', $content, $matches);
            foreach ($matches[0] as $table) {
                if (!preg_match('/\bclass\s*=\s*[\"\'][^\"\']*\bw-100\b/i', $table)) {
                    $missing[] = str_replace(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR, '', $file->getPathname());
                }
            }
        }

        self::assertSame([], array_values(array_unique($missing)), 'Tabel HRD non-print harus menggunakan class w-100.');
    }
}
