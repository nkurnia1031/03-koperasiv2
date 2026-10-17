<?php

declare(strict_types=1);

namespace app\HRD\Modules\ESS\Services;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\ESS\Repositories\EssRepository;
use app\HRD\Support\TransactionManager;

final class EmployeeDocumentService
{
    private const OFFICE_TYPES = [
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'wordprocessingml.document.main+xml'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'spreadsheetml.sheet.main+xml'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'presentationml.presentation.main+xml'],
    ];

    public function __construct(
        private readonly object $connection,
        private readonly EssRepository $employees,
        private readonly TransactionManager $transactions,
        private readonly PermissionGate $permissions,
        private readonly ?string $projectRoot = null,
        private readonly ?int $maxBytes = null
    ) {
    }

    public function maxUploadBytes(): int
    {
        if ($this->maxBytes !== null && $this->maxBytes > 0) return $this->maxBytes;
        $configured = $_ENV['HRD_DOCUMENT_MAX_BYTES'] ?? getenv('HRD_DOCUMENT_MAX_BYTES');
        $requested = is_numeric($configured) && (int) $configured > 0
            ? (int) $configured
            : 20 * 1024 * 1024;
        $limits = array_filter([$this->iniBytes((string) ini_get('upload_max_filesize')), $this->iniBytes((string) ini_get('post_max_size'))], static fn(int $value): bool => $value > 0);
        return $limits !== [] ? min(array_merge([$requested], $limits)) : $requested;
    }

    /** @return list<object> */
    public function ownDocuments(int $actorId): array
    {
        $this->permissions->assertAllowed($actorId, 'hrd.ess.self');
        $employee = $this->employees->employeeForActor($actorId);
        if (!$employee) return [];
        return $this->connection->run(
            'SELECT d.id, d.original_name, d.mime_type, d.file_size, d.created_at, uploader.nama uploaded_by_name
             FROM hr_employee_documents d
             JOIN hr_employees e ON e.id=d.employee_id AND e.deleted_at IS NULL
               AND e.employment_status NOT IN (\'resigned\', \'retired\')
             LEFT JOIN anggota uploader ON uploader.idAnggota=d.uploaded_by
             WHERE d.employee_id=? AND d.archived_at IS NULL
             ORDER BY d.created_at DESC, d.id DESC',
            (int) $employee->id
        ) ?: [];
    }

    /** @return list<object> */
    public function managementDocuments(int $actorId): array
    {
        $this->permissions->assertAllowed($actorId, 'hrd.employee.manage');
        return $this->connection->run(
            'SELECT d.id, d.employee_id, d.original_name, d.mime_type, d.file_size, d.created_at,
                    d.archived_at, employee.nama employee_name, e.employee_number
             FROM hr_employee_documents d
             JOIN hr_employees e ON e.id=d.employee_id
             JOIN anggota employee ON employee.idAnggota=e.idAnggota
             WHERE e.deleted_at IS NULL
             ORDER BY d.created_at DESC, d.id DESC'
        ) ?: [];
    }

    /** @param array<string, mixed> $file */
    public function upload(int $actorId, int $employeeId, array $file): int
    {
        $this->permissions->assertAllowed($actorId, 'hrd.employee.manage');
        $employee = $this->first($this->connection->run(
            'SELECT id, idAnggota FROM hr_employees WHERE id=? AND deleted_at IS NULL AND employment_status=\'active\' LIMIT 1',
            $employeeId
        ));
        if (!$employee) throw new HrValidationException('Pilih karyawan aktif yang valid.', ['employee_id' => ['Karyawan tidak ditemukan atau sudah keluar.']]);
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $message = in_array(($file['error'] ?? null), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Ukuran dokumen melebihi batas upload aplikasi.'
                : 'Pilih dokumen yang akan diunggah.';
            throw new HrValidationException($message, ['document' => ['Upload PDF, DOCX, XLSX, atau PPTX sesuai batas ukuran aplikasi.']]);
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = $tmp !== '' && is_file($tmp) ? (int) filesize($tmp) : 0;
        if ($tmp === '' || !is_uploaded_file($tmp) || $size < 1 || $size > $this->maxUploadBytes()) {
            throw new HrValidationException('Ukuran atau sumber dokumen tidak valid.', ['document' => ['Pilih file yang valid dan tidak melebihi batas upload aplikasi.']]);
        }
        $clientName = str_replace('\\', '/', (string) ($file['name'] ?? ''));
        $originalName = $this->safeName(basename($clientName));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        [$mime, $verifiedExtension] = $this->detectAllowedFormat($tmp, $extension);
        if ($extension !== $verifiedExtension) {
            throw new HrValidationException('Ekstensi tidak cocok dengan isi dokumen.', ['document' => ['Pastikan nama file sesuai dengan format PDF, DOCX, XLSX, atau PPTX.']]);
        }

        $relative = date('Y/m') . '/' . bin2hex(random_bytes(24)) . '.' . $verifiedExtension;
        $target = $this->absolutePath($relative, true);
        if (!move_uploaded_file($tmp, $target)) throw new HrValidationException('Dokumen belum dapat disimpan.');
        $hash = hash_file('sha256', $target) ?: '';
        $documentId = 0;
        try {
            $documentId = (int) $this->transactions->run(function () use ($actorId, $employee, $employeeId, $originalName, $mime, $verifiedExtension, $relative, $size, $hash): int {
                $this->connection->insert('hr_employee_documents', [
                    'employee_id' => $employeeId,
                    'original_name' => $originalName,
                    'storage_path' => $relative,
                    'mime_type' => $mime,
                    'extension' => $verifiedExtension,
                    'file_size' => $size,
                    'sha256' => $hash,
                    'uploaded_by' => $actorId,
                    'created_at' => date('Y-m-d H:i:s'),
                    'archived_at' => null,
                    'archived_by' => null,
                ]);
                $id = (int) $this->connection->lastInsertId();
                $this->audit($actorId, $id, 'hr.employee.document.uploaded', ['employee_id' => $employeeId, 'extension' => $verifiedExtension, 'file_size' => $size]);
                return $id;
            });
        } catch (\Throwable $exception) {
            @unlink($target);
            throw $exception;
        }
        return $documentId;
    }

    public function archive(int $actorId, int $documentId): void
    {
        $this->permissions->assertAllowed($actorId, 'hrd.employee.manage');
        $document = $this->first($this->connection->run(
            'SELECT id, employee_id, original_name FROM hr_employee_documents WHERE id=? AND archived_at IS NULL LIMIT 1',
            $documentId
        ));
        if (!$document) throw new HrValidationException('Dokumen tidak ditemukan atau sudah diarsipkan.');
        $this->transactions->run(function () use ($actorId, $documentId, $document): void {
            $now = date('Y-m-d H:i:s');
            $this->connection->update('hr_employee_documents', ['archived_at' => $now, 'archived_by' => $actorId], ['id' => $documentId]);
            $this->audit($actorId, $documentId, 'hr.employee.document.archived', ['employee_id' => (int) $document->employee_id, 'access_revoked' => true]);
        });
    }

    /** @return array{content:string,mime:string,filename:string} */
    public function downloadOwn(int $actorId, int $documentId): array
    {
        $this->permissions->assertAllowed($actorId, 'hrd.ess.self');
        $employee = $this->employees->employeeForActor($actorId);
        if (!$employee) throw new HrValidationException('Profil HRIS tidak ditemukan atau status hubungan kerjanya sudah berakhir.');
        $document = $this->first($this->connection->run(
            'SELECT d.* FROM hr_employee_documents d
             JOIN hr_employees e ON e.id=d.employee_id AND e.idAnggota=? AND e.deleted_at IS NULL
               AND e.employment_status NOT IN (\'resigned\', \'retired\')
             WHERE d.id=? AND d.employee_id=? AND d.archived_at IS NULL LIMIT 1',
            $actorId,
            $documentId,
            (int) $employee->id
        ));
        return $this->readDocument($actorId, $document, $employeeId = (int) $employee->id);
    }

    /** @return array{content:string,mime:string,filename:string} */
    public function downloadForManagement(int $actorId, int $documentId): array
    {
        $this->permissions->assertAllowed($actorId, 'hrd.employee.manage');
        $document = $this->first($this->connection->run(
            'SELECT d.* FROM hr_employee_documents d JOIN hr_employees e ON e.id=d.employee_id
             WHERE d.id=? AND d.archived_at IS NULL LIMIT 1',
            $documentId
        ));
        return $this->readDocument($actorId, $document, (int) ($document->employee_id ?? 0));
    }

    /** @return array{content:string,mime:string,filename:string} */
    private function readDocument(int $actorId, ?object $document, int $employeeId): array
    {
        if (!$document) throw new HrValidationException('Dokumen tidak ditemukan atau tidak dapat diakses.');
        $path = $this->absolutePath((string) $document->storage_path, false);
        if (!is_file($path)) throw new HrValidationException('Dokumen tidak ditemukan atau tidak dapat diakses.');
        $content = file_get_contents($path);
        if ($content === false) throw new HrValidationException('Dokumen belum dapat dibaca.');
        $this->transactions->run(function () use ($actorId, $document, $employeeId): void {
            $this->audit($actorId, (int) $document->id, 'hr.employee.document.downloaded', ['employee_id' => $employeeId]);
        });
        return ['content' => $content, 'mime' => (string) $document->mime_type, 'filename' => (string) $document->original_name];
    }

    private function audit(int $actorId, int $documentId, string $event, array $payload): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => 'employee_document',
            'aggregate_id' => $documentId,
            'correlation_id' => null,
            'before_payload' => null,
            'after_payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return array{string,string} MIME and extension verified from content. */
    private function detectAllowedFormat(string $path, string $extension): array
    {
        if ($extension === 'pdf') {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
            $prefix = file_get_contents($path, false, null, 0, 1024) ?: '';
            if (in_array($mime, ['application/pdf', 'application/x-pdf'], true) && str_contains($prefix, '%PDF-')) return ['application/pdf', 'pdf'];
            throw new HrValidationException('Isi file bukan PDF yang valid.', ['document' => ['Pilih dokumen PDF yang dapat dibuka.']]);
        }
        if (!isset(self::OFFICE_TYPES[$extension])) {
            throw new HrValidationException('Format dokumen tidak didukung.', ['document' => ['Format yang diizinkan: PDF, DOCX, XLSX, dan PPTX.']]);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
        if (!in_array($mime, ['application/zip', 'application/x-zip', self::OFFICE_TYPES[$extension][0]], true)) {
            throw new HrValidationException('Isi file Office tidak valid.', ['document' => ['Pilih dokumen Office modern yang dapat dibuka.']]);
        }
        $contentTypes = $this->officeContentTypes($path);
        $expected = self::OFFICE_TYPES[$extension][1];
        if ($contentTypes === null || !str_contains($contentTypes, $expected) || stripos($contentTypes, 'macroEnabled') !== false) {
            throw new HrValidationException('Isi file Office tidak valid atau tidak cocok dengan ekstensi.', ['document' => ['Simpan dokumen sebagai DOCX, XLSX, atau PPTX tanpa macro.']]);
        }
        return [self::OFFICE_TYPES[$extension][0], $extension];
    }

    private function officeContentTypes(string $path): ?string
    {
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) return null;
            $entryCount = $zip->numFiles;
            $expandedBytes = 0;
            for ($index = 0; $index < min($entryCount, 1001); $index++) {
                $entry = $zip->statIndex($index);
                $expandedBytes += (int) ($entry['size'] ?? 0);
                if ($expandedBytes > min(100 * 1024 * 1024, $this->maxUploadBytes() * 50)) {
                    $zip->close();
                    return null;
                }
            }
            $typesStat = $entryCount <= 1000 ? $zip->statName('[Content_Types].xml') : false;
            $relationshipsStat = $entryCount <= 1000 ? $zip->statName('_rels/.rels') : false;
            $smallPackageMetadata = is_array($typesStat) && is_array($relationshipsStat)
                && (int) ($typesStat['size'] ?? 0) <= 65536
                && (int) ($relationshipsStat['size'] ?? 0) <= 65536;
            $types = $smallPackageMetadata ? $zip->getFromName('[Content_Types].xml') : false;
            $relationships = $smallPackageMetadata ? $zip->getFromName('_rels/.rels') : false;
            $zip->close();
            return is_string($types) && is_string($relationships) ? $types : null;
        }
        if (class_exists(\PharData::class)) {
            try {
                $archive = new \PharData($path);
                $types = isset($archive['[Content_Types].xml']) ? $archive['[Content_Types].xml']->getContent() : null;
                $relationships = isset($archive['_rels/.rels']);
                return is_string($types) && $relationships ? $types : null;
            } catch (\Throwable) {
                return null;
            }
        }
        return null;
    }

    private function absolutePath(string $relative, bool $create): string
    {
        $relative = str_replace('\\', '/', $relative);
        if ($relative === '' || str_starts_with($relative, '/') || preg_match('/(^|\/)\.\.?($|\/)/', $relative)) {
            throw new \RuntimeException('Lokasi dokumen tidak valid.');
        }
        $root = $this->privateRoot();
        $this->assertPrivateRoot($root);
        $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $directory = dirname($target);
        if ($create && !is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new HrValidationException('Penyimpanan dokumen belum tersedia.');
        }
        if ($create) return $target;
        $realRoot = realpath($root);
        $realTarget = realpath($target);
        if ($realRoot === false || $realTarget === false || !is_file($realTarget)) throw new HrValidationException('Dokumen tidak ditemukan atau tidak dapat diakses.');
        if (!str_starts_with(strtolower($realTarget), strtolower(rtrim($realRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) {
            throw new HrValidationException('Dokumen tidak ditemukan atau tidak dapat diakses.');
        }
        return $realTarget;
    }

    private function privateRoot(): string
    {
        $configured = trim((string) ($_ENV['HRD_PRIVATE_STORAGE_PATH'] ?? getenv('HRD_PRIVATE_STORAGE_PATH') ?: ''));
        if ($configured !== '') return rtrim($configured, '/\\');
        $root = $this->projectRoot ?: dirname(__DIR__, 5);
        return dirname($root, 3) . DIRECTORY_SEPARATOR . 'hrd-private-documents';
    }

    private function safeName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($name)) ?? '';
        $name = str_replace(['/', '\\'], '-', $name);
        $name = function_exists('mb_substr') ? mb_substr($name, 0, 180) : substr($name, 0, 180);
        return $name !== '' ? $name : 'dokumen';
    }

    private function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') return 0;
        $unit = strtolower(substr($value, -1));
        $number = (float) $value;
        return (int) (match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        });
    }

    private function assertPrivateRoot(string $privateRoot): void
    {
        $projectRoot = $this->projectRoot ?: dirname(__DIR__, 5);
        $projectRoot = realpath($projectRoot) ?: $projectRoot;
        $normalizedRoot = rtrim(str_replace('\\', '/', $projectRoot), '/');
        $normalizedPrivateRoot = rtrim(str_replace('\\', '/', realpath($privateRoot) ?: $privateRoot), '/');

        $absolute = str_starts_with($normalizedPrivateRoot, '/')
            || (bool) preg_match('/^[A-Za-z]:\//', $normalizedPrivateRoot);
        if (!$absolute || preg_match('~(^|/)\.\.?(/|$)~', $normalizedPrivateRoot)) {
            throw new \RuntimeException('Lokasi penyimpanan dokumen harus berupa path absolut yang valid.');
        }

        if (DIRECTORY_SEPARATOR === '\\') {
            $normalizedRoot = strtolower($normalizedRoot);
            $normalizedPrivateRoot = strtolower($normalizedPrivateRoot);
        }
        if ($normalizedPrivateRoot === $normalizedRoot
            || str_starts_with($normalizedPrivateRoot . '/', $normalizedRoot . '/')) {
            throw new \RuntimeException('Lokasi penyimpanan dokumen harus berada di luar web root.');
        }
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
