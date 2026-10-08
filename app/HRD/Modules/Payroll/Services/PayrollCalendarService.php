<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Support\TransactionManager;

final class PayrollCalendarService
{
    private const DEFAULT_PROVIDER_URL = 'https://api-hari-libur.vercel.app/api?year={year}';

    public function __construct(private readonly object $connection, private readonly TransactionManager $transactions)
    {
    }

    /** @return list<object> */
    public function list(int $year): array
    {
        $this->assertYear($year);
        return $this->connection->run(
            'SELECT id, holiday_date, name, location_id, is_collective_leave, day_type, paid_minutes,
                    source, source_reference, is_override, override_reason, active, deleted_at
             FROM hr_holidays WHERE YEAR(holiday_date)=? ORDER BY holiday_date ASC, location_id IS NOT NULL DESC',
            $year
        ) ?: [];
    }

    public function override(array $input, int $actorId): int
    {
        $date = $this->date($input['holiday_date'] ?? null, 'holiday_date');
        $dayType = (string) ($input['day_type'] ?? 'national_holiday');
        if (!in_array($dayType, ['national_holiday', 'company_workday'], true)) {
            throw new HrValidationException('Tipe kalender tidak valid.', ['day_type' => ['Pilih libur nasional atau hari kerja.']]);
        }
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 160) {
            throw new HrValidationException('Nama hari wajib diisi.', ['name' => ['Masukkan nama maksimal 160 karakter.']]);
        }
        $reason = trim((string) ($input['override_reason'] ?? ''));
        if ($reason === '') {
            throw new HrValidationException('Alasan perubahan wajib diisi.', ['override_reason' => ['Jelaskan alasan override.']]);
        }
        $paidMinutes = $dayType === 'national_holiday'
            ? $this->minutes($input['paid_minutes'] ?? 480)
            : 0;

        return (int) $this->transactions->run(function () use ($date, $dayType, $name, $reason, $paidMinutes, $actorId): int {
            $existing = $this->first($this->connection->run(
                'SELECT * FROM hr_holidays WHERE holiday_date=? AND location_id IS NULL LIMIT 1 FOR UPDATE',
                $date
            ));
            $data = [
                'name' => $name,
                'is_collective_leave' => 0,
                'day_type' => $dayType,
                'paid_minutes' => $paidMinutes,
                'source' => 'admin_override',
                'source_reference' => null,
                'is_override' => 1,
                'override_reason' => $reason,
                'updated_by' => $actorId,
                'active' => 1,
                'deleted_at' => null,
            ];
            if ($existing) {
                $this->connection->update('hr_holidays', $data, ['id' => (int) $existing->id]);
                return (int) $existing->id;
            }
            $this->connection->insert('hr_holidays', $data + [
                'holiday_date' => $date,
                'location_id' => null,
                'created_by' => $actorId,
            ]);
            return (int) $this->connection->lastInsertId();
        });
    }

    /** @return array{year:int,imported:int,skipped:int,source:string,used_cache:bool,message:string} */
    public function sync(int $year, int $actorId): array
    {
        $this->assertYear($year);
        $url = $this->providerUrl($year);
        try {
            $payload = $this->fetch($url);
            $items = $this->items($payload);
        } catch (HrConflictException $exception) {
            if ($this->cachedCount($year) < 1) {
                throw $exception;
            }

            return [
                'year' => $year,
                'imported' => 0,
                'skipped' => 0,
                'source' => 'local_cache',
                'used_cache' => true,
                'message' => 'Sumber online sedang tidak tersedia. Kalender lokal yang sudah tersimpan tetap digunakan.',
            ];
        }
        $imported = 0;
        $skipped = 0;
        $this->transactions->run(function () use ($items, $url, $actorId, &$imported, &$skipped): void {
            foreach ($items as $item) {
                $date = $this->extractDate($item);
                $name = $this->extractName($item);
                if ($date === null || $name === null || $this->isCollectiveLeave($item)) {
                    $skipped++;
                    continue;
                }
                $existing = $this->first($this->connection->run(
                    'SELECT id, is_override FROM hr_holidays WHERE holiday_date=? AND location_id IS NULL LIMIT 1 FOR UPDATE',
                    $date
                ));
                if ($existing && (int) $existing->is_override === 1) {
                    $skipped++;
                    continue;
                }
                $data = [
                    'name' => $name,
                    'is_collective_leave' => 0,
                    'day_type' => 'national_holiday',
                    'paid_minutes' => PaidMinutesResolver::DAILY_MINUTES,
                    'source' => 'api',
                    'source_reference' => $url,
                    'is_override' => 0,
                    'override_reason' => null,
                    'updated_by' => $actorId,
                    'active' => 1,
                    'deleted_at' => null,
                ];
                if ($existing) {
                    $this->connection->update('hr_holidays', $data, ['id' => (int) $existing->id]);
                } else {
                    $this->connection->insert('hr_holidays', $data + [
                        'holiday_date' => $date,
                        'location_id' => null,
                        'created_by' => $actorId,
                    ]);
                }
                $imported++;
            }
        });
        return [
            'year' => $year,
            'imported' => $imported,
            'skipped' => $skipped,
            'source' => $url,
            'used_cache' => false,
            'message' => 'Kalender libur nasional berhasil diperbarui dari sumber online.',
        ];
    }

    private function providerUrl(int $year): string
    {
        $template = $this->environment('HR_HOLIDAY_API_URL') ?: self::DEFAULT_PROVIDER_URL;
        if (str_contains($template, '{year}')) {
            return str_replace('{year}', (string) $year, $template);
        }
        return $template . (str_contains($template, '?') ? '&' : '?') . 'year=' . $year;
    }

    private function fetch(string $url): string
    {
        if (!function_exists('curl_init')) {
            throw new HrConflictException('Server belum menyediakan cURL untuk mengambil kalender. Gunakan input manual.');
        }
        $handle = curl_init($url);
        if ($handle === false) {
            throw new HrConflictException('Sumber kalender tidak dapat dibuka. Gunakan input manual atau periksa konfigurasi API.');
        }
        $apiKey = $this->environment('HR_HOLIDAY_API_KEY');
        if (str_contains($apiKey, "\r") || str_contains($apiKey, "\n")) {
            curl_close($handle);
            throw new HrConflictException('Konfigurasi API hari libur tidak valid.');
        }
        $headers = ['Accept: application/json'];
        if ($apiKey !== '') {
            $headers[] = 'x-api-key: ' . $apiKey;
        }
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        if (!is_string($body) || $status < 200 || $status >= 300) {
            throw new HrConflictException('Kalender dari API tidak dapat diambil. Data lokal tidak diubah.');
        }
        return $body;
    }

    /** @return list<array<string,mixed>> */
    private function items(string $payload): array
    {
        $decoded = json_decode($payload, true);
        if (!is_array($decoded)) {
            throw new HrConflictException('Format kalender dari API tidak dikenali. Data lokal tidak diubah.');
        }
        $items = array_is_list($decoded) ? $decoded : ($decoded['data'] ?? null);
        if (!is_array($items) || !array_is_list($items)) {
            throw new HrConflictException('Format kalender dari API tidak dikenali. Data lokal tidak diubah.');
        }
        return array_values(array_filter($items, static fn($item): bool => is_array($item)));
    }

    /** @param array<string,mixed> $item */
    private function extractDate(array $item): ?string
    {
        $date = trim((string) ($item['holiday_date'] ?? $item['date'] ?? $item['tanggal'] ?? ''));
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))
            ? $date
            : null;
    }

    /** @param array<string,mixed> $item */
    private function extractName(array $item): ?string
    {
        $name = trim((string) ($item['name'] ?? $item['localName'] ?? $item['holiday'] ?? $item['nama'] ?? $item['description'] ?? $item['keterangan'] ?? ''));
        return $name === '' ? null : mb_substr($name, 0, 160);
    }

    /** @param array<string,mixed> $item */
    private function isCollectiveLeave(array $item): bool
    {
        $type = strtolower(trim((string) ($item['type'] ?? $item['category'] ?? '')));
        $name = strtolower(trim((string) ($item['name'] ?? $item['holiday'] ?? $item['nama'] ?? $item['description'] ?? $item['keterangan'] ?? '')));
        return (bool) ($item['is_collective_leave'] ?? false)
            || (bool) ($item['is_joint_leave'] ?? false)
            || (bool) ($item['is_cuti_bersama'] ?? false)
            || str_contains($type, 'collective')
            || str_contains($type, 'bersama')
            || str_contains($name, 'cuti bersama');
    }

    private function assertYear(int $year): void
    {
        if ($year < 2000 || $year > 2100) {
            throw new HrValidationException('Tahun kalender tidak valid.');
        }
    }

    private function date(mixed $value, string $field): string
    {
        $date = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new HrValidationException('Tanggal kalender tidak valid.', [$field => ['Gunakan format tanggal yang benar.']]);
        }
        return $date;
    }

    private function minutes(mixed $value): int
    {
        $minutes = filter_var($value, FILTER_VALIDATE_INT);
        if ($minutes === false || $minutes < 0 || $minutes > 1440) {
            throw new HrValidationException('Menit berbayar tidak valid.', ['paid_minutes' => ['Gunakan angka 0 sampai 1440.']]);
        }
        return (int) $minutes;
    }

    private function cachedCount(int $year): int
    {
        $rows = $this->connection->run(
            'SELECT COUNT(*) AS total FROM hr_holidays WHERE YEAR(holiday_date)=? AND active=1 AND deleted_at IS NULL',
            $year
        );
        $row = $this->first($rows);
        return $row ? (int) ($row->total ?? 0) : 0;
    }

    private function environment(string $key): string
    {
        $value = trim((string) ($_ENV[$key] ?? ''));
        if ($value !== '') {
            return $value;
        }
        return trim((string) (getenv($key) ?: ''));
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
