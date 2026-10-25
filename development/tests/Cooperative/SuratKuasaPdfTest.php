<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use OutOfBoundsException;
use PDO;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;
use app\Cooperative\SuratKuasa\SuratKuasaService;
use app\Cooperative\SuratKuasa\SuratKuasaPdfService;
use app\Cooperative\SuratKuasa\SuratKuasaLetterheadSnapshotStore;
use app\Cooperative\SuratKuasa\SuratKuasaSnapshotImage;
use ParagonIE\EasyDB\EasyDB;

final class SuratKuasaPdfTest extends TestCase
{
    public function testApprovalLookupReturnsOnlyTheActiveEventAndItsStoredLetterheadSnapshot(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(<<<'SQL'
CREATE TABLE sk_approval_letterhead_snapshots (id INTEGER PRIMARY KEY, snapshot_key TEXT NOT NULL, snapshot_json TEXT NOT NULL, created_at TEXT NOT NULL);
CREATE TABLE sk_campaigns (id INTEGER PRIMARY KEY, letter_title TEXT NOT NULL, letter_body TEXT NOT NULL);
CREATE TABLE anggota (idAnggota INTEGER PRIMARY KEY, nama TEXT, noAnggota TEXT, nomorPekerja TEXT, bagian TEXT, alamat TEXT, tandaTangan TEXT);
CREATE TABLE sk_approvals (
    id INTEGER PRIMARY KEY,
    campaign_id INTEGER NOT NULL,
    idAnggota INTEGER NOT NULL,
    approval_no TEXT NOT NULL,
    approved_at TEXT NOT NULL,
    document_snapshot TEXT NOT NULL,
    member_snapshot TEXT NOT NULL,
    signature_snapshot TEXT NOT NULL,
    letterhead_snapshot_id INTEGER NOT NULL,
    is_legacy INTEGER NOT NULL DEFAULT 0,
    revoked_at TEXT NULL
);
SQL);

        $letterhead = [
            'cooperative_name' => "KOPERASI UJI\nKOPERASI UJI",
            'address_line' => 'Alamat snapshot lama',
            'left_logo' => 'data:image/png;base64,c25hcHNob3QtbGVmdA==',
            'right_logo' => 'data:image/png;base64,c25hcHNob3QtcmlnaHQ=',
        ];
        $pdo->prepare('INSERT INTO sk_approval_letterhead_snapshots (id,snapshot_key,snapshot_json,created_at) VALUES (1,?,?,?)')
            ->execute(['snapshot-key-old', json_encode($letterhead, JSON_THROW_ON_ERROR), '2026-10-01 00:00:00']);
        $pdo->exec("INSERT INTO sk_campaigns (id,letter_title,letter_body) VALUES (1,'SURAT KUASA','Isi surat campaign')");
        $pdo->exec("INSERT INTO anggota (idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan) VALUES (1,'Nama Profile','PROFILE-001','PROFILE-WORKER','Unit Profile','Alamat Profile','profile-signature')");

        $document = [
            'letter_title' => 'SURAT KUASA SNAPSHOT',
            'letter_body' => 'Isi surat yang disetujui',
            'meeting_name' => 'Rapat Anggota Khusus',
            'campaign_year' => 2026,
        ];
        $member = [
            'idAnggota' => 1,
            'nama' => 'Nama Snapshot Lama',
            'noAnggota' => 'SNAP-001',
            'nomorPekerja' => 'PEKERJA-001',
            'bagian' => 'Unit Snapshot',
            'alamat' => 'Alamat Snapshot Anggota',
        ];
        $insert = $pdo->prepare('INSERT INTO sk_approvals (id,campaign_id,idAnggota,approval_no,approved_at,document_snapshot,member_snapshot,signature_snapshot,letterhead_snapshot_id,is_legacy,revoked_at) VALUES (?,?,?,?,?,?,?,?,?,0,?)');
        $insert->execute([1, 1, 1, '001/SK-A/10/2026', '2026-10-02 03:04:05', json_encode($document, JSON_THROW_ON_ERROR), json_encode($member, JSON_THROW_ON_ERROR), 'data:image/png;base64,c25hcHNob3Qtc2lnbmF0dXJl', 1, null]);
        $insert->execute([2, 1, 1, '002/SK-A/10/2026', '2026-10-03 03:04:05', json_encode($document, JSON_THROW_ON_ERROR), json_encode($member, JSON_THROW_ON_ERROR), 'data:image/png;base64,c25hcHNob3Qtc2lnbmF0dXJl', 1, '2026-10-04 00:00:00']);

        $service = new SuratKuasaService(new EasyDB($pdo, 'sqlite'));
        $letter = $service->approvedLetterForAdmin(1);

        self::assertSame('001/SK-A/10/2026', $letter['approval_no']);
        self::assertSame('Nama Snapshot Lama', $letter['member']['nama']);
        self::assertSame('Alamat Snapshot Anggota', $letter['member']['alamat']);
        self::assertSame('Isi surat yang disetujui', $letter['document']['letter_body']);
        self::assertSame('data:image/png;base64,c25hcHNob3Qtc2lnbmF0dXJl', $letter['signature']);
        self::assertSame($letterhead + ['address_lines' => ['Alamat snapshot lama']], $letter['letterhead']);

        try {
            $service->approvedLetterForAdmin(2);
            self::fail('A revoked approval must not be downloadable as the active letter.');
        } catch (OutOfBoundsException $exception) {
            self::assertStringContainsString('tidak ditemukan', $exception->getMessage());
        }

        try {
            $service->approvedLetterForAdmin(999);
            self::fail('A missing approval must not produce a letter snapshot.');
        } catch (OutOfBoundsException $exception) {
            self::assertStringContainsString('tidak ditemukan', $exception->getMessage());
        }
    }

    public function testLegacyApprovalWithIncompleteSnapshotsRendersStoredValuesWithoutLiveFallback(): void
    {
        $root = dirname(__DIR__, 3);
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(<<<'SQL'
CREATE TABLE sk_approval_letterhead_snapshots (id INTEGER PRIMARY KEY, snapshot_key TEXT NOT NULL, snapshot_json TEXT NOT NULL, created_at TEXT NOT NULL);
CREATE TABLE sk_campaigns (id INTEGER PRIMARY KEY, letter_title TEXT NOT NULL, letter_body TEXT NOT NULL);
CREATE TABLE anggota (
    idAnggota INTEGER PRIMARY KEY,
    nama TEXT NOT NULL,
    noAnggota TEXT,
    nomorPekerja TEXT,
    bagian TEXT,
    alamat TEXT,
    tandaTangan TEXT
);
CREATE TABLE sk_approvals (
    id INTEGER PRIMARY KEY,
    campaign_id INTEGER NOT NULL,
    idAnggota INTEGER NOT NULL,
    approval_no TEXT NOT NULL,
    approved_at TEXT NOT NULL,
    document_snapshot TEXT,
    member_snapshot TEXT,
    signature_snapshot TEXT,
    letterhead_snapshot_id INTEGER,
    is_legacy INTEGER NOT NULL DEFAULT 0,
    revoked_at TEXT NULL
);
SQL);

        $logoLeft = 'data:image/png;base64,' . base64_encode((string) file_get_contents($root . '/upload/koperasi.png'));
        $logoRight = 'data:image/png;base64,' . base64_encode((string) file_get_contents($root . '/upload/logo2.png'));
        $profileSignature = $logoRight;
        $pdo->prepare('INSERT INTO sk_approval_letterhead_snapshots (id,snapshot_key,snapshot_json,created_at) VALUES (1,?,?,?)')
            ->execute(['legacy-incomplete', json_encode(['cooperative_name' => '', 'address_line' => ''], JSON_THROW_ON_ERROR), '2026-10-01 00:00:00']);
        $pdo->prepare('INSERT INTO sk_campaigns (id,letter_title,letter_body) VALUES (1,?,?)')
            ->execute(['SURAT KUASA', 'Isi surat kampanye lama']);
        $pdo->prepare('INSERT INTO anggota (idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan) VALUES (1,?,?,?,?,?,?)')
            ->execute(['Anggota Legacy', 'LEG-001', 'WORKER-LEG-001', 'Unit Legacy', 'Alamat Legacy', $profileSignature]);
        $pdo->prepare('INSERT INTO sk_approvals (id,campaign_id,idAnggota,approval_no,approved_at,document_snapshot,member_snapshot,signature_snapshot,letterhead_snapshot_id,is_legacy,revoked_at) VALUES (1,1,1,?,?,?,?,?,1,1,NULL)')
            ->execute([
                '001/SK-A/10/2024',
                '2024-10-02 03:04:05',
                json_encode(['legacy' => true], JSON_THROW_ON_ERROR),
                json_encode(['nama' => ''], JSON_THROW_ON_ERROR),
                null,
            ]);

        $service = new SuratKuasaService(new EasyDB($pdo, 'sqlite'));
        $letter = $service->approvedLetterForAdmin(1);

        self::assertSame('001/SK-A/10/2024', $letter['approval_no']);
        self::assertSame('2024-10-02 03:04:05', $letter['approved_at']);
        self::assertSame('', $letter['document']['letter_title']);
        self::assertSame('', $letter['document']['letter_body']);
        self::assertSame('', $letter['member']['nama']);
        self::assertSame('', $letter['member']['noAnggota']);
        self::assertSame('', $letter['member']['nomorPekerja']);
        self::assertSame('', $letter['member']['bagian']);
        self::assertSame('', $letter['member']['alamat']);
        self::assertSame('', $letter['signature']);
        self::assertSame('', $letter['letterhead']['cooperative_name']);
        self::assertSame('', $letter['letterhead']['address_line']);
        self::assertSame('', $letter['letterhead']['left_logo']);
        self::assertSame('', $letter['letterhead']['right_logo']);

        $response = (new SuratKuasaPdfService($root))->download($letter);
        self::assertSame(200, $response->status());
        self::assertSame('application/pdf', $response->headers()['Content-Type']);
        self::assertStringStartsWith('%PDF-', $response->body());
    }

    public function testLetterheadAddressAndWebsiteAreRenderedAsSeparateLines(): void
    {
        self::assertSame(
            ['ALAMAT : JL. CILACAP BUKIT DATUK â€“ DUMAI 28825, Telp. 443369, 443398 Facs. 0765-31532', 'Website: https://koperasi-ppt.com/ | Email: kop-ppt@yahoo.com'],
            SuratKuasaLetterheadSnapshotStore::addressLines('ALAMAT : JL. CILACAP BUKIT DATUK â€“ DUMAI 28825, Telp. 443369, 443398 Facs. 0765-31532 Website: https://koperasi-ppt.com/ | Email: kop-ppt@yahoo.com')
        );
    }

    public function testDownloadResponseContainsAValidPdfAndSafeAttachmentHeaders(): void
    {
        $root = dirname(__DIR__, 3);
        $letter = $this->completeLetterSnapshot($root);
        $response = (new SuratKuasaPdfService($root))->download($letter);

        self::assertSame('file', $response->format());
        self::assertSame(200, $response->status());
        self::assertSame('application/pdf', $response->headers()['Content-Type']);
        self::assertSame('attachment; filename="surat-kuasa-approval-91001-001-SK-A-10-2026.pdf"', $response->headers()['Content-Disposition']);
        self::assertSame((string) strlen($response->body()), $response->headers()['Content-Length']);
        self::assertSame('nosniff', $response->headers()['X-Content-Type-Options']);
        self::assertStringStartsWith('%PDF-', $response->body());
        self::assertStringContainsString('/Type /Page', $response->body());
    }

    public function testDownloadedPdfUsesPrintSansSerifForLetterContent(): void
    {
        $root = dirname(__DIR__, 3);
        $letter = $this->completeLetterSnapshot($root);
        $response = (new SuratKuasaPdfService($root))->download($letter);

        preg_match_all('/\/BaseFont\s+\/([^\s\/]+)/', $response->body(), $fontMatches);
        $baseFonts = $fontMatches[1] ?? [];

        self::assertContains('Helvetica', $baseFonts, 'Arial body text should have a sans-serif PDF font.');
        self::assertContains('Helvetica-Bold', $baseFonts, 'Arial bold text should have a sans-serif PDF font.');
    }

    public function testSignatureTableUsesRightAlignedPreviewWidth(): void
    {
        $service = new SuratKuasaPdfService(dirname(__DIR__, 3));
        $compatibilityStyles = new \ReflectionMethod($service, 'applyDompdfCompatibilityStyles');
        $html = '<html><head></head><body><table id="letterhead"></table><table id="identity"></table><table id="signature"></table></body></html>';

        $styledHtml = $compatibilityStyles->invoke($service, $html, false, true);

        self::assertStringContainsString('<table class="sk-signature-block" id="signature">', $styledHtml);
        self::assertStringContainsString(
            '.sk-signature-block { width: 216pt !important; margin-left: auto !important; margin-right: 0 !important; }',
            $styledHtml
        );
        self::assertStringContainsString(
            '.sk-signature-block td { padding: 0 !important; border-bottom: 1px solid #333 !important; }',
            $styledHtml
        );
        self::assertStringContainsString('.sk-signature-block p { text-align: center !important; }', $styledHtml);
    }

    public function testRasterSignatureFitsPreviewBoxWithoutDistortion(): void
    {
        $root = dirname(__DIR__, 3);
        $service = new SuratKuasaPdfService($root);
        $imageDimensions = new \ReflectionMethod($service, 'signatureImageDimensions');

        self::assertSame([80, 80], $imageDimensions->invoke($service, $root . '/upload/logo2.png'));
    }

    public function testSvgSignatureFitsPreviewBoxWithoutDistortion(): void
    {
        $service = new SuratKuasaPdfService(dirname(__DIR__, 3));
        $imageDimensions = new \ReflectionMethod($service, 'signatureSvgDimensions');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="36" viewBox="0 0 120 36"><path d="M4 27 C18 3 28 34 40 15" fill="none" stroke="#111" stroke-width="2"/></svg>';
        $dataUri = 'data:image/svg+xml;base64,' . base64_encode($svg);

        self::assertSame([156.0, 46.8], $imageDimensions->invoke($service, $dataUri));
    }

    public function testLegacySvgWhitespaceIsCroppedToThePreviewAspectRatioForPdf(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="500" height="250" viewBox="0 0 500 250"><g><path d="M 220 110 q 20 -60 50 10 t 55 -5" fill="none" stroke="#153fdb" stroke-width="4"/></g></svg>';
        $dataUri = 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);

        $normalizedDataUri = SuratKuasaSnapshotImage::normalizeSvgForPdf($dataUri);
        self::assertNotSame($dataUri, $normalizedDataUri);
        self::assertStringStartsWith('data:image/svg+xml;base64,', $normalizedDataUri);

        $normalizedSvg = base64_decode(substr($normalizedDataUri, strlen('data:image/svg+xml;base64,')), true);
        self::assertIsString($normalizedSvg);
        $document = new \DOMDocument();
        self::assertTrue($document->loadXML($normalizedSvg));
        $root = $document->documentElement;
        self::assertInstanceOf(\DOMElement::class, $root);
        self::assertSame('xMidYMid meet', $root->getAttribute('preserveAspectRatio'));
        self::assertStringContainsString('M 220 110 q 20 -60 50 10 t 55 -5', $normalizedSvg);

        $viewBox = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox'))) ?: [];
        self::assertCount(4, $viewBox);
        self::assertEqualsWithDelta((float) $viewBox[2], (float) $root->getAttribute('width'), 0.001);
        self::assertEqualsWithDelta((float) $viewBox[3], (float) $root->getAttribute('height'), 0.001);
        self::assertLessThan(500.0, (float) $viewBox[2]);
        self::assertLessThan(250.0, (float) $viewBox[3]);
        self::assertEqualsWithDelta(2.8, (float) $viewBox[2] / (float) $viewBox[3], 0.001);

        $service = new SuratKuasaPdfService(dirname(__DIR__, 3));
        $imageDimensions = new \ReflectionMethod($service, 'signatureSvgDimensions');
        self::assertSame([156.0, 55.71], $imageDimensions->invoke($service, $normalizedDataUri));
    }

    public function testSvgPdfNormalizerLeavesTransformedOrArcPathsUntouched(): void
    {
        $transformed = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 500 250"><g transform="translate(20 10)"><path d="M 220 110 L 230 120"/></g></svg>';
        $arc = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 500 250"><path d="M 220 110 A 10 20 0 0 1 230 120"/></svg>';

        foreach ([$transformed, $arc] as $svg) {
            $dataUri = 'data:image/svg+xml;base64,' . base64_encode($svg);
            $normalizedDataUri = SuratKuasaSnapshotImage::normalizeSvgForPdf($dataUri);
            $normalizedSvg = base64_decode(substr($normalizedDataUri, strlen('data:image/svg+xml;base64,')), true);

            self::assertIsString($normalizedSvg);
            self::assertStringContainsString('viewBox="0 0 500 250"', $normalizedSvg);
            self::assertStringContainsString('d="M 220 110', $normalizedSvg);
        }
    }

    public function testPdfGenerationAllowsIncompleteSnapshotsButRequiresApprovalIdentity(): void
    {
        $letter = $this->completeLetterSnapshot(dirname(__DIR__, 3));
        $letter['approval_no'] = '';
        $letter['approved_at'] = '';
        $letter['document'] = [];
        $letter['member'] = [];
        $letter['signature'] = '';
        $letter['letterhead'] = [
            'cooperative_name' => '',
            'address_line' => '',
            'left_logo' => '',
            'right_logo' => '',
        ];

        $response = (new SuratKuasaPdfService(dirname(__DIR__, 3)))->download($letter);
        self::assertSame(200, $response->status());
        self::assertSame('application/pdf', $response->headers()['Content-Type']);
        self::assertStringStartsWith('%PDF-', $response->body());

        $letter['approval_id'] = 0;
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Persetujuan Surat Kuasa tidak valid.');
        (new SuratKuasaPdfService(dirname(__DIR__, 3)))->download($letter);
    }

    public function testSignatureSvgSnapshotIsSanitizedBeforePreviewOrPdfUse(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="36" viewBox="0 0 120 36"><path d="M4 27 C18 3 28 34 40 15" fill="none" stroke="#111" stroke-width="2" onclick="alert(1)"/></svg>';
        $snapshot = 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);
        $normalized = SuratKuasaSnapshotImage::normalize($snapshot, dirname(__DIR__, 3));

        self::assertStringStartsWith('data:image/svg+xml;base64,', $normalized);
        $safeSvg = base64_decode(substr($normalized, strlen('data:image/svg+xml;base64,')), true);
        self::assertIsString($safeSvg);
        self::assertStringContainsString('<path', $safeSvg);
        self::assertStringNotContainsString('onclick', $safeSvg);
    }

    public function testPdfRendererCanEmbedTheLegacySvgSignatureFormat(): void
    {
        $root = dirname(__DIR__, 3);
        $letter = $this->completeLetterSnapshot($root);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="500" height="250" viewBox="0 0 500 250"><path d="M 220 110 q 20 -60 50 10 t 55 -5" fill="none" stroke="#153fdb" stroke-width="4"/></svg>';
        $letter['signature'] = 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);

        $response = (new SuratKuasaPdfService($root))->download($letter);
        self::assertStringStartsWith('%PDF-', $response->body());
    }

    /** @return array<string,mixed> */
    private function completeLetterSnapshot(string $root): array
    {
        $logoLeft = base64_encode((string) file_get_contents($root . '/upload/koperasi.png'));
        $logoRight = base64_encode((string) file_get_contents($root . '/upload/logo2.png'));

        return [
            'approval_id' => 91001,
            'approval_no' => '001/SK-A/10/2026',
            'approved_at' => '2026-10-21 13:26:01',
            'document' => [
                'letter_title' => 'SURAT KUASA',
                'letter_body' => 'Dalam rangka rapat yang disetujui.\n\nSaya setuju pada snapshot ini.',
                'meeting_name' => 'Rapat Anggota Khusus',
                'campaign_year' => 2026,
            ],
            'member' => [
                'idAnggota' => 1,
                'nama' => 'Anggota Snapshot Uji',
                'noAnggota' => 'SYN-001',
                'nomorPekerja' => 'WORKER-001',
                'bagian' => 'Unit Uji',
                'alamat' => 'Alamat Sintetis',
            ],
            'signature' => 'data:image/png;base64,' . $logoRight,
            'letterhead' => [
                'cooperative_name' => "KOPERASI JASA\nPEKERJA PUTRI TUJUH",
                'address_line' => 'ALAMAT : JL. CILACAP BUKIT DATUK – DUMAI 28825',
                'left_logo' => 'data:image/png;base64,' . $logoLeft,
                'right_logo' => 'data:image/png;base64,' . $logoRight,
            ],
        ];
    }
}
