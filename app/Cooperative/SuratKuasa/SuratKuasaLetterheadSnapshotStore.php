<?php

declare(strict_types=1);

namespace app\Cooperative\SuratKuasa;

use JsonException;
use RuntimeException;
use Throwable;

final class SuratKuasaLetterheadSnapshotStore
{
    private readonly string $projectRoot;

    public function __construct(private readonly object $connection, ?string $projectRoot = null)
    {
        $this->projectRoot = $projectRoot ?? dirname(__DIR__, 3);
    }

    /** @return array{snapshot_key:string,snapshot_json:string,snapshot:array<string,string>} */
    public static function currentSnapshotData(?string $projectRoot = null): array
    {
        $root = $projectRoot ?? dirname(__DIR__, 3);
        $snapshot = [
            'cooperative_name' => "KOPERASI JASA\nPEKERJA PUTRI TUJUH",
            'address_line' => 'ALAMAT : JL. CILACAP BUKIT DATUK – DUMAI 28825, Telp. 443369, 443398 Facs. 0765-31532 Website: https://koperasi-ppt.com/ | Email: kop-ppt@yahoo.com',
            'left_logo' => SuratKuasaSnapshotImage::dataUriFromFile($root . '/upload/koperasi.png'),
            'right_logo' => SuratKuasaSnapshotImage::dataUriFromFile($root . '/upload/logo2.png'),
        ];

        try {
            $snapshotJson = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $exception) {
            throw new RuntimeException('Snapshot kop Surat Kuasa tidak dapat disiapkan.', 0, $exception);
        }

        return [
            'snapshot_key' => hash('sha256', $snapshotJson),
            'snapshot_json' => $snapshotJson,
            'snapshot' => $snapshot,
        ];
    }

    /** @return list<string> */
    public static function addressLines(string $addressLine): array
    {
        $normalized = preg_replace('/\s*(Website\s*:)/iu', "\n$1", trim($addressLine), 1) ?? trim($addressLine);
        $lines = preg_split('/\R/u', $normalized) ?: [];

        return array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));
    }

    public function ensureCurrentSnapshot(): int
    {
        $data = self::currentSnapshotData($this->projectRoot);
        $snapshotId = (int) $this->connection->cell(
            'SELECT id FROM sk_approval_letterhead_snapshots WHERE snapshot_key=? LIMIT 1',
            $data['snapshot_key']
        );
        if ($snapshotId > 0) {
            return $snapshotId;
        }

        $driver = method_exists($this->connection, 'getDriver')
            ? strtolower((string) $this->connection->getDriver())
            : 'mysql';
        $insert = $driver === 'sqlite'
            ? 'INSERT OR IGNORE INTO sk_approval_letterhead_snapshots (snapshot_key,snapshot_json,created_at) VALUES (?,?,?)'
            : 'INSERT IGNORE INTO sk_approval_letterhead_snapshots (snapshot_key,snapshot_json,created_at) VALUES (?,?,?)';

        try {
            $this->connection->run($insert, $data['snapshot_key'], $data['snapshot_json'], date('Y-m-d H:i:s'));
        } catch (Throwable $exception) {
            $snapshotId = (int) $this->connection->cell(
                'SELECT id FROM sk_approval_letterhead_snapshots WHERE snapshot_key=? LIMIT 1',
                $data['snapshot_key']
            );
            if ($snapshotId > 0) {
                return $snapshotId;
            }
            throw $exception;
        }

        $snapshotId = (int) $this->connection->cell(
            'SELECT id FROM sk_approval_letterhead_snapshots WHERE snapshot_key=? LIMIT 1',
            $data['snapshot_key']
        );
        if ($snapshotId <= 0) {
            throw new RuntimeException('Snapshot kop Surat Kuasa tidak berhasil disimpan.');
        }

        return $snapshotId;
    }
}
