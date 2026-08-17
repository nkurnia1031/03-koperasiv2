<?php

declare(strict_types=1);

namespace app\Cooperative\Membership;

use Throwable;

final class MemberRegistrationService
{
    private const ACCOUNT_FIELDS = [
        'nama', 'namaKartu', 'jk', 'agama', 'noKTP', 'tempatLahir', 'tanggalLahir',
        'alamat', 'kelurahan', 'kecamatan', 'kota', 'kodePos', 'noTelepon', 'email',
        'statusTempatTinggal', 'pendidikan', 'statusPerkawinan', 'namaAhliWaris',
        'hubunganAhliWaris', 'npwp', 'unit', 'bagian', 'directHire', 'nomorPekerja',
        'pengangkatanKaryawanTetap', 'simpananPokok', 'saldoAwal', 'modalPenyertaan',
    ];

    /** @var callable|null */
    private $photoStorage;

    public function __construct(private readonly object $db, ?callable $photoStorage = null)
    {
        $this->photoStorage = $photoStorage;
    }

    /** @return array{idAnggota:int,noAnggota:string,status:string} */
    public function register(object $request, array $files): array
    {
        $input = $this->normalizeInput($request->input ?? []);
        $validated = $this->validateInput($input, $files);

        $photo = null;
        try {
            $this->db->beginTransaction();
            $this->lockRegistrationSequence();
            $this->assertUnique($validated);
            $photo = $this->storePhoto($files);

            $account = $this->accountData($validated, $photo);
            $idAnggota = (int) $this->db->insertReturnId('anggota', $account);
            if ($idAnggota < 1) {
                throw new \RuntimeException('ID anggota tidak berhasil dibuat.');
            }

            $noAnggota = date('Ymd') . str_pad((string) $idAnggota, 3, '0', STR_PAD_LEFT);
            $this->db->update('anggota', ['noAnggota' => $noAnggota], ['idAnggota' => $idAnggota]);
            $this->db->insert('rekening', $this->rekeningData($validated, $idAnggota));
            $this->writeAudit($idAnggota, $noAnggota, array_keys($validated));
            $this->db->commit();

            return [
                'idAnggota' => $idAnggota,
                'noAnggota' => $noAnggota,
                'status' => 'Menunggu verifikasi Admin',
            ];
        } catch (MembershipValidationException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->removePhoto($photo);
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->removePhoto($photo);
            throw new \RuntimeException(
                'Pendaftaran belum dapat disimpan. Periksa kembali data lalu coba lagi.',
                0,
                $exception
            );
        }
    }

    /** @return array<string, mixed> */
    public function validateInput(array $input, array $files): array
    {
        $errors = [];
        $normalized = $this->normalizeInput($input);

        $this->required($normalized, 'nama', 'Nama lengkap wajib diisi.', $errors);
        $this->required($normalized, 'noKTP', 'Nomor KTP wajib diisi.', $errors);
        $this->required($normalized, 'nomorPekerja', 'Nomor pekerja wajib diisi.', $errors);
        $this->required($normalized, 'email', 'Email wajib diisi.', $errors);
        $this->required($normalized, 'password', 'Password wajib diisi.', $errors);

        $noKtp = preg_replace('/\\D+/', '', (string) ($normalized['noKTP'] ?? '')) ?? '';
        $normalized['noKTP'] = $noKtp;
        if ($noKtp !== '' && strlen($noKtp) !== 16) {
            $errors['noKTP'][] = 'Nomor KTP harus terdiri dari 16 angka.';
        }

        $email = strtolower(trim((string) ($normalized['email'] ?? '')));
        $normalized['email'] = $email;
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'][] = 'Gunakan alamat email yang valid.';
        }

        $workerNumber = trim((string) ($normalized['nomorPekerja'] ?? ''));
        $normalized['nomorPekerja'] = $workerNumber;
        if ($workerNumber !== '' && strlen($workerNumber) < 6) {
            $errors['nomorPekerja'][] = 'Nomor pekerja minimal 6 karakter.';
        }

        $password = (string) ($normalized['password'] ?? '');
        $confirmation = (string) ($normalized['password2'] ?? '');
        if ($password !== '' && strlen($password) < 8) {
            $errors['password'][] = 'Password minimal 8 karakter.';
        }
        if ($password !== $confirmation) {
            $errors['password2'][] = 'Konfirmasi password tidak sama.';
        }

        $signature = trim((string) ($normalized['tandaTangan'] ?? ''));
        if ($signature === '') {
            $errors['tandaTangan'][] = 'Tanda tangan wajib diisi.';
        } elseif (strlen($signature) > 2 * 1024 * 1024) {
            $errors['tandaTangan'][] = 'Ukuran tanda tangan terlalu besar.';
        }

        $this->validatePhoto($files, $errors);

        if ($errors !== []) {
            throw new MembershipValidationException('Periksa kembali data pendaftaran.', $errors);
        }

        return $normalized;
    }

    /** @return array<string, mixed> */
    private function accountData(array $input, ?string $photo): array
    {
        $account = [];
        foreach (self::ACCOUNT_FIELDS as $field) {
            if (array_key_exists($field, $input) && $input[$field] !== '') {
                $account[$field] = $input[$field];
            }
        }
        $account['password'] = password_hash((string) $input['password'], PASSWORD_DEFAULT);
        $account['level'] = 'Anggota';
        $account['status'] = 'Aktif';
        $account['foto'] = $photo;
        $account['tandaTangan'] = $input['tandaTangan'];
        $account['created_at'] = date('Y-m-d H:i:s');

        return $account;
    }

    /** @return array<string, mixed> */
    private function rekeningData(array $input, int $idAnggota): array
    {
        return [
            'idAnggota' => $idAnggota,
            'atasNama' => $input['atasNama'] ?? null,
            'noRekening' => $input['noRekening'] ?? null,
            'bank' => $input['bank'] ?? null,
            'cabang' => $input['cabang'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function assertUnique(array $input): void
    {
        $checks = [
            'noKTP' => 'Nomor KTP',
            'email' => 'Email',
            'nomorPekerja' => 'Nomor pekerja',
        ];
        $errors = [];
        foreach ($checks as $field => $label) {
            $value = trim((string) ($input[$field] ?? ''));
            if ($value === '') {
                continue;
            }
            $rows = $this->db->safeQuery("SELECT idAnggota FROM anggota WHERE `$field` = ? LIMIT 1", [$value]);
            if (!empty($rows)) {
                $errors[$field][] = "$label sudah terdaftar. Gunakan data lain.";
            }
        }
        if ($errors !== []) {
            throw new MembershipValidationException('Data pendaftaran sudah digunakan.', $errors);
        }
    }

    private function lockRegistrationSequence(): void
    {
        // Lock one existing account so duplicate checks are serialized without a schema change.
        $this->db->safeQuery('SELECT idAnggota FROM anggota ORDER BY idAnggota DESC LIMIT 1 FOR UPDATE');
    }

    private function storePhoto(array $files): ?string
    {
        if (is_callable($this->photoStorage)) {
            return ($this->photoStorage)($files);
        }

        $tmpName = (string) ($files['tmp_name'][0] ?? '');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmpName);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $target = dirname(__DIR__, 3) . '/upload/' . $name;
        if (!move_uploaded_file($tmpName, $target)) {
            throw new \RuntimeException('Foto profil tidak dapat disimpan.');
        }
        return $name;
    }

    private function removePhoto(?string $photo): void
    {
        if ($photo === null) {
            return;
        }
        $path = dirname(__DIR__, 3) . '/upload/' . basename($photo);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function writeAudit(int $idAnggota, string $noAnggota, array $fields): void
    {
        $this->db->insert('log', [
            'tipe' => 'Normal',
            'entitas' => 'Anggota',
            'aksi' => 'Pendaftaran anggota',
            'tambahan' => json_encode([
                'registration' => 'public',
                'idAnggota' => $idAnggota,
                'noAnggota' => $noAnggota,
                'fields' => array_values(array_diff($fields, ['password', 'password2'])),
            ], JSON_THROW_ON_ERROR),
            'idAnggota' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return array<string, mixed> */
    private function normalizeInput(mixed $input): array
    {
        if (is_object($input)) {
            $input = get_object_vars($input);
        }
        if (!is_array($input)) {
            return [];
        }
        return array_map(static fn ($value) => is_scalar($value) ? trim((string) $value) : $value, $input);
    }

    private function required(array $input, string $field, string $message, array &$errors): void
    {
        if (trim((string) ($input[$field] ?? '')) === '') {
            $errors[$field][] = $message;
        }
    }

    private function photoError(array $files): int
    {
        return (int) ($files['error'][0] ?? UPLOAD_ERR_NO_FILE);
    }

    /** @param array<string, list<string>> $errors */
    private function validatePhoto(array $files, array &$errors): void
    {
        if ($this->photoError($files) !== UPLOAD_ERR_OK) {
            $errors['foto'][] = 'Foto profil wajib dipilih.';
            return;
        }

        $tmpName = (string) ($files['tmp_name'][0] ?? '');
        $size = (int) ($files['size'][0] ?? 0);
        $mime = is_file($tmpName) ? (new \finfo(FILEINFO_MIME_TYPE))->file($tmpName) : false;
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mime, $allowed, true)) {
            $errors['foto'][] = 'Format foto harus JPG, PNG, GIF, atau WEBP.';
        }
        if ($size < 1 || $size > 5 * 1024 * 1024) {
            $errors['foto'][] = 'Ukuran foto maksimal 5 MB.';
        }
    }
}
