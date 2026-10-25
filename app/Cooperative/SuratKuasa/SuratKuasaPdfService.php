<?php

declare(strict_types=1);

namespace app\Cooperative\SuratKuasa;

use DateTimeImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use RuntimeException;
use app\HRD\Http\HrdResponse;

final class SuratKuasaPdfService
{
    private const SVG_SIGNATURE_PLACEHOLDER = 'KJPPT_APPROVAL_SIGNATURE_SVG_PLACEHOLDER';
    private const SIGNATURE_BLOCK_WIDTH_PT = 216;
    private const SIGNATURE_IMAGE_WIDTH_PX = 208;
    private const SIGNATURE_IMAGE_MAX_HEIGHT_PT = 60;

    private readonly string $projectRoot;

    public function __construct(?string $projectRoot = null)
    {
        $this->projectRoot = $projectRoot ?? dirname(__DIR__, 3);
    }

    /** @param array<string,mixed> $letter */
    public function download(array $letter): HrdResponse
    {
        $content = $this->render($letter);
        $approvalId = filter_var($letter['approval_id'] ?? null, FILTER_VALIDATE_INT);
        $number = preg_replace('/[^A-Za-z0-9]+/', '-', (string) ($letter['approval_no'] ?? '')) ?: 'approval';
        $filename = 'surat-kuasa-approval-' . (int) $approvalId . '-' . trim($number, '-') . '.pdf';

        return HrdResponse::file($content, 'application/pdf', $filename);
    }

    /** @param array<string,mixed> $letter */
    public function render(array $letter): string
    {
        SuratKuasaApprovalSnapshotValidator::assertRenderable($letter);
        $temporaryDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kjppt-sk-pdf-' . bin2hex(random_bytes(8));
        if (!mkdir($temporaryDirectory, 0700) && !is_dir($temporaryDirectory)) {
            throw new RuntimeException('Ruang sementara dokumen tidak dapat disiapkan.');
        }

        $temporaryFiles = [];
        try {
            $leftLogo = $this->optionalImagePath(
                (string) $letter['letterhead']['left_logo'],
                $temporaryDirectory,
                'logo-left'
            );
            $rightLogo = $this->optionalImagePath(
                (string) $letter['letterhead']['right_logo'],
                $temporaryDirectory,
                'logo-right'
            );
            $signatureDataUri = SuratKuasaSnapshotImage::normalizeOptional((string) ($letter['signature'] ?? ''), $this->projectRoot);
            $isSvgSignature = str_starts_with($signatureDataUri, 'data:image/svg+xml;base64,');
            if ($isSvgSignature) {
                $signatureDataUri = SuratKuasaSnapshotImage::normalizeSvgForPdf($signatureDataUri);
            }
            $signature = $signatureDataUri === '' || $isSvgSignature
                ? null
                : SuratKuasaSnapshotImage::writeToFile(
                    $signatureDataUri,
                    $this->projectRoot,
                    $temporaryDirectory,
                    'signature'
                );
            $temporaryFiles = array_values(array_filter([$leftLogo, $rightLogo, $signature], static fn (?string $path): bool => is_string($path)));

            Settings::setTempDir($temporaryDirectory);

            $document = new PhpWord();
            $document->setDefaultFontName('Arial');
            $document->setDefaultFontSize(12);
            $section = $document->addSection([
                'pageSizeW' => 11906,
                'pageSizeH' => 16838,
                'marginTop' => 760,
                'marginBottom' => 760,
                'marginLeft' => 900,
                'marginRight' => 900,
            ]);

            $this->addLetterhead($section, $letter['letterhead'], $leftLogo, $rightLogo);
            $this->addLetterContent($section, $letter, $signature, $isSvgSignature);

            $htmlPath = $temporaryDirectory . DIRECTORY_SEPARATOR . 'surat-kuasa.html';
            $pdfPath = $temporaryDirectory . DIRECTORY_SEPARATOR . 'surat-kuasa.pdf';
            $htmlWriter = IOFactory::createWriter($document, 'HTML');
            $htmlWriter->save($htmlPath);
            $html = @file_get_contents($htmlPath);
            if (!is_string($html) || $html === '') {
                throw new RuntimeException('PHPWord belum menghasilkan isi surat untuk renderer PDF.');
            }
            if ($isSvgSignature) {
                [$signatureWidthPt, $signatureHeightPt] = $this->signatureSvgDimensions($signatureDataUri);
                $signatureHtml = '<img alt="Tanda tangan anggota" style="width:' . $signatureWidthPt . 'pt;height:' . $signatureHeightPt . 'pt;display:block;margin:6px auto" src="'
                    . htmlspecialchars($signatureDataUri, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
                $html = str_replace(self::SVG_SIGNATURE_PLACEHOLDER, $signatureHtml, $html, $replacements);
                if ($replacements !== 1) {
                    throw new RuntimeException('Tanda tangan snapshot tidak dapat ditempatkan ke dalam surat.');
                }
            }
            $hasSignatureBlock = trim((string) ($letter['approved_at'] ?? '')) !== ''
                || $signature !== null
                || trim((string) ($letter['member']['nama'] ?? '')) !== '';
            $html = $this->applyDompdfCompatibilityStyles(
                $html,
                trim((string) ($letter['letterhead']['address_line'] ?? '')) !== '',
                $hasSignatureBlock
            );

            $options = new Options();
            $options->setIsRemoteEnabled(false);
            $options->setIsPhpEnabled(false);
            $options->setChroot([$temporaryDirectory]);
            $options->setTempDir($temporaryDirectory);
            $pdfRenderer = new Dompdf($options);
            $pdfRenderer->loadHtml($html, 'UTF-8');
            $pdfRenderer->setPaper('A4', 'portrait');
            $pdfRenderer->render();
            $pdf = $pdfRenderer->output();
            if (!is_string($pdf) || !str_starts_with($pdf, '%PDF-')) {
                throw new RuntimeException('Renderer belum menghasilkan file PDF yang valid.');
            }

            return $pdf;
        } finally {
            Settings::setTempDir(sys_get_temp_dir());
            foreach (array_merge($temporaryFiles, [
                $temporaryDirectory . DIRECTORY_SEPARATOR . 'surat-kuasa.html',
                $temporaryDirectory . DIRECTORY_SEPARATOR . 'surat-kuasa.pdf',
            ]) as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
            if (is_dir($temporaryDirectory)) {
                @rmdir($temporaryDirectory);
            }
        }
    }

    /** @param array<string,mixed> $letterhead */
    private function addLetterhead(object $section, array $letterhead, ?string $leftLogo, ?string $rightLogo): void
    {
        $header = $section->addTable(['alignment' => 'center', 'borderSize' => 0, 'cellMargin' => 0, 'width' => 10000]);
        $row = $header->addRow(1180);
        $leftCell = $row->addCell(1650, ['valign' => 'center']);
        if ($leftLogo !== null) {
            $leftCell->addImage($leftLogo, ['width' => 83, 'height' => 83, 'alignment' => 'center']);
        }
        $middle = $row->addCell(6700, ['valign' => 'center']);
        $cooperativeName = trim((string) ($letterhead['cooperative_name'] ?? ''));
        if ($cooperativeName !== '') {
            foreach (preg_split('/\R/u', $cooperativeName) ?: [$cooperativeName] as $nameLine) {
                $middle->addText($nameLine, [
                    'name' => 'Times New Roman',
                    'size' => 24,
                    'bold' => true,
                    'allCaps' => true,
                ], ['alignment' => 'center', 'spaceAfter' => 0, 'lineHeight' => 1.15]);
            }
        }
        $rightCell = $row->addCell(1650, ['valign' => 'center']);
        if ($rightLogo !== null) {
            $rightCell->addImage($rightLogo, ['width' => 83, 'height' => 83, 'alignment' => 'center']);
        }

        $address = trim((string) ($letterhead['address_line'] ?? ''));
        if ($address !== '') {
            $addressLine = $section->addTable([
                'alignment' => 'center',
                'borderTopSize' => 10,
                'borderTopColor' => '000000',
                'borderBottomSize' => 10,
                'borderBottomColor' => '000000',
                'cellMargin' => 45,
                'width' => 10000,
            ]);
            $addressCell = $addressLine->addRow()->addCell(10000);
            foreach (SuratKuasaLetterheadSnapshotStore::addressLines($address) as $addressText) {
                $addressCell->addText($addressText, [
                    'name' => 'Arial Narrow',
                    'size' => 10,
                    'bold' => true,
                ], ['alignment' => 'center', 'spaceAfter' => 0, 'lineHeight' => 1.1]);
            }
        }
        $section->addTextBreak(1);
    }

    /** @param array<string,mixed> $letter */
    private function addLetterContent(object $section, array $letter, ?string $signature, bool $isSvgSignature): void
    {
        $document = $letter['document'];
        $member = $letter['member'];
        $title = trim((string) ($document['letter_title'] ?? ''));
        if ($title !== '') {
            $section->addText($title, [
                'name' => 'Arial',
                'size' => 18,
                'bold' => true,
                'underline' => 'single',
            ], ['alignment' => 'center', 'spaceAfter' => 80]);
        }
        $approvalNumber = trim((string) ($letter['approval_no'] ?? ''));
        if ($approvalNumber !== '') {
            $section->addText('Nomor: ' . $approvalNumber, [
                'name' => 'Arial',
                'size' => 11,
            ], ['alignment' => 'center', 'spaceAfter' => 330]);
        }

        foreach ($this->paragraphs((string) ($document['letter_body'] ?? '')) as $paragraph) {
            $section->addText($paragraph, [
                'name' => 'Arial',
                'size' => 12,
            ], ['alignment' => 'both', 'spaceAfter' => 160, 'lineHeight' => 1.5]);
        }

        $identity = $section->addTable(['alignment' => 'left', 'borderSize' => 0, 'cellMargin' => 0, 'width' => 10000]);
        foreach ([
            'Nama' => (string) ($member['nama'] ?? ''),
            'No. Anggota' => (string) ($member['noAnggota'] ?? ''),
            'No. Pekerja' => (string) ($member['nomorPekerja'] ?? ''),
            'Bagian/fungsi' => (string) ($member['bagian'] ?? ''),
            'Alamat' => (string) ($member['alamat'] ?? ''),
        ] as $label => $value) {
            $row = $identity->addRow();
            $row->addCell(2500)->addText($label, ['name' => 'Arial', 'size' => 12, 'bold' => true], ['spaceAfter' => 35, 'lineHeight' => 1.5]);
            $row->addCell(250)->addText(':', ['name' => 'Arial', 'size' => 12], ['spaceAfter' => 35, 'lineHeight' => 1.5]);
            $row->addCell(7250)->addText($value, ['name' => 'Arial', 'size' => 12], ['spaceAfter' => 35, 'lineHeight' => 1.5]);
        }

        $approvedAt = trim((string) ($letter['approved_at'] ?? ''));
        $memberName = trim((string) ($member['nama'] ?? ''));
        if ($approvedAt !== '' || $signature !== null || $memberName !== '') {
            $section->addTextBreak(1);
            $signatureTableWidthTwips = self::SIGNATURE_BLOCK_WIDTH_PT * 20;
            $signatureTable = $section->addTable(['alignment' => 'right', 'borderSize' => 0, 'cellMargin' => 0, 'width' => $signatureTableWidthTwips]);
            $signatureCell = $signatureTable->addRow()->addCell($signatureTableWidthTwips);
            if ($approvedAt !== '') {
                $signatureCell->addText('Dumai, ' . $this->formatApprovedAt($approvedAt), [
                    'name' => 'Arial',
                    'size' => 12,
                ], ['alignment' => 'center', 'spaceAfter' => 0]);
            }
            if ($isSvgSignature) {
                $signatureCell->addText(self::SVG_SIGNATURE_PLACEHOLDER, ['name' => 'Arial', 'size' => 1, 'color' => 'FFFFFF'], ['alignment' => 'center', 'spaceAfter' => 0]);
            } elseif (is_string($signature)) {
                [$signatureWidth, $signatureHeight] = $this->signatureImageDimensions($signature);
                $signatureCell->addImage($signature, [
                    'width' => $signatureWidth,
                    'height' => $signatureHeight,
                    'alignment' => 'center',
                ]);
            }
            if ($memberName !== '') {
                $signatureCell->addText($memberName, [
                    'name' => 'Arial',
                    'size' => 12,
                ], ['alignment' => 'center', 'spaceAfter' => 0]);
            }
        }
    }

    private function applyDompdfCompatibilityStyles(string $html, bool $hasAddressLine, bool $hasSignatureBlock): string
    {
        $html = str_replace(
            ["font-family: 'Arial';", "font-family: 'Arial Narrow';"],
            ['font-family: Arial, Helvetica, sans-serif;', 'font-family: Arial, Helvetica, sans-serif;'],
            $html
        );

        $headerTableCount = 0;
        $html = preg_replace('/<table\b/i', '<table class="sk-letterhead"', $html, 1, $headerTableCount) ?? $html;
        if ($headerTableCount !== 1) {
            throw new RuntimeException('Tabel kop surat tidak dapat disiapkan untuk renderer PDF.');
        }

        if ($hasAddressLine) {
            $addressMarked = false;
            $html = preg_replace_callback('/<table\b[^>]*>/i', static function (array $matches) use (&$addressMarked): string {
                $table = $matches[0];
                if (!$addressMarked
                    && str_contains($table, 'border-top-width: 0.5pt')
                    && str_contains($table, 'border-bottom-width: 0.5pt')) {
                    $addressMarked = true;
                    return preg_replace('/^<table\b/i', '<table class="sk-address-line"', $table, 1) ?? $table;
                }

                return $table;
            }, $html) ?? $html;

            if (!$addressMarked) {
                throw new RuntimeException('Garis kop surat tidak dapat disiapkan untuk renderer PDF.');
            }
        }

        if ($hasSignatureBlock) {
            $signatureTableCount = preg_match_all('/<table\b/i', $html, $tables, PREG_OFFSET_CAPTURE);
            if (!is_int($signatureTableCount) || $signatureTableCount < 3) {
                throw new RuntimeException('Tabel tanda tangan tidak dapat disiapkan untuk renderer PDF.');
            }

            $signatureTableOffset = $tables[0][$signatureTableCount - 1][1];
            $html = substr_replace($html, '<table class="sk-signature-block"', $signatureTableOffset, strlen('<table'));
        }

        $styles = '<style>'
            . 'body { font-family: Arial, Helvetica, sans-serif; }'
            . 'p { margin-top: 0 !important; }'
            . 'table { border: 0 none !important; border-collapse: collapse !important; border-spacing: 0 !important; }'
            . 'td, th { border: 0 none !important; padding: 1.5pt 0 !important; }'
            . '.sk-letterhead td { padding: 0 !important; }'
            . '.sk-address-line { border-top: 0.5pt solid #000 !important; border-bottom: 0.5pt solid #000 !important; }'
            . '.sk-address-line td { padding: 3.75pt 0 !important; }'
            . '.sk-signature-block { width: ' . self::SIGNATURE_BLOCK_WIDTH_PT . 'pt !important; margin-left: auto !important; margin-right: 0 !important; }'
            . '.sk-signature-block td { padding: 0 !important; border-bottom: 1px solid #333 !important; }'
            . '.sk-signature-block p { text-align: center !important; }'
            . '</style>';
        $html = preg_replace('/<\/head>/i', $styles . '</head>', $html, 1, $headCount) ?? $html;
        if ($headCount !== 1) {
            throw new RuntimeException('Gaya kop surat tidak dapat disiapkan untuk renderer PDF.');
        }

        return $html;
    }

    /** @return list<string> */
    private function paragraphs(string $body): array
    {
        $paragraphs = preg_split('/\R\s*\R/u', trim(str_replace(["\r\n", "\r"], "\n", $body))) ?: [];
        return array_values(array_filter(array_map('trim', $paragraphs), static fn (string $paragraph): bool => $paragraph !== ''));
    }

    private function formatApprovedAt(string $timestamp): string
    {
        try {
            return (new DateTimeImmutable($timestamp))->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return $timestamp;
        }
    }

    /** @return array{int,int} */
    private function signatureImageDimensions(string $path): array
    {
        $imageSize = @getimagesize($path);
        if (!is_array($imageSize) || $imageSize[0] <= 0 || $imageSize[1] <= 0) {
            throw new RuntimeException('Ukuran tanda tangan snapshot tidak dapat dibaca.');
        }

        $maxWidth = self::SIGNATURE_IMAGE_WIDTH_PX;
        $maxHeight = (int) round(self::SIGNATURE_IMAGE_MAX_HEIGHT_PT / 0.75);
        $scale = min($maxWidth / $imageSize[0], $maxHeight / $imageSize[1]);

        return [
            max(1, (int) round($imageSize[0] * $scale)),
            max(1, (int) round($imageSize[1] * $scale)),
        ];
    }

    /** @return array{float,float} */
    private function signatureSvgDimensions(string $dataUri): array
    {
        $prefix = 'data:image/svg+xml;base64,';
        $svg = str_starts_with($dataUri, $prefix)
            ? base64_decode(substr($dataUri, strlen($prefix)), true)
            : false;
        if (!is_string($svg) || $svg === '') {
            throw new RuntimeException('Ukuran tanda tangan SVG tidak dapat dibaca.');
        }

        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $root = $document->documentElement;
        if (!$loaded || !$root instanceof \DOMElement || strtolower($root->localName) !== 'svg') {
            throw new RuntimeException('Tanda tangan SVG tidak dapat disiapkan untuk renderer PDF.');
        }

        $viewBox = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox'))) ?: [];
        $sourceWidth = count($viewBox) === 4 ? (float) $viewBox[2] : 0.0;
        $sourceHeight = count($viewBox) === 4 ? (float) $viewBox[3] : 0.0;
        if ($sourceWidth <= 0 || $sourceHeight <= 0) {
            $sourceWidth = $this->svgLength($root->getAttribute('width'));
            $sourceHeight = $this->svgLength($root->getAttribute('height'));
        }

        if ($sourceWidth <= 0 || $sourceHeight <= 0) {
            return [
                self::SIGNATURE_IMAGE_WIDTH_PX * 0.75,
                (float) self::SIGNATURE_IMAGE_MAX_HEIGHT_PT,
            ];
        }

        $maxWidthPt = self::SIGNATURE_IMAGE_WIDTH_PX * 0.75;
        $maxHeightPt = (float) self::SIGNATURE_IMAGE_MAX_HEIGHT_PT;
        $scale = min($maxWidthPt / $sourceWidth, $maxHeightPt / $sourceHeight);

        return [round($sourceWidth * $scale, 2), round($sourceHeight * $scale, 2)];
    }

    private function svgLength(string $value): float
    {
        if (preg_match('/^\s*(\d+(?:\.\d+)?)/', $value, $matches) !== 1) {
            return 0.0;
        }

        return (float) $matches[1];
    }

    private function optionalImagePath(string $value, string $directory, string $basename): ?string
    {
        $normalized = SuratKuasaSnapshotImage::normalizeOptional($value, $this->projectRoot);
        if ($normalized === '') {
            return null;
        }

        return SuratKuasaSnapshotImage::writeToFile($normalized, $this->projectRoot, $directory, $basename);
    }
}
