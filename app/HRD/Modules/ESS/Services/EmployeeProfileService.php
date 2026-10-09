<?php

declare(strict_types=1);

namespace app\HRD\Modules\ESS\Services;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\ESS\Repositories\EssRepository;
use app\HRD\Support\DataUrlImageStorage;
use app\HRD\Support\TransactionManager;
use DateTimeImmutable;

final class EmployeeProfileService
{
    public function __construct(
        private readonly object $connection,
        private readonly EssRepository $employees,
        private readonly TransactionManager $transactions,
        private readonly PermissionGate $permissions,
        private readonly ?DataUrlImageStorage $images = null
    ) {
    }

    public function profile(int $actorId): ?object
    {
        $this->permissions->assertAllowed($actorId, 'hrd.ess.self');
        return $this->employees->profileForActor($actorId);
    }

    /** @param array<string, mixed> $input */
    public function updateOwnProfile(int $actorId, array $input): object
    {
        $this->permissions->assertAllowed($actorId, 'hrd.ess.self');
        $employee = $this->employees->profileForActor($actorId);
        if (!$employee) {
            throw new HrValidationException('Profil HRIS tidak ditemukan atau status hubungan kerjanya sudah berakhir. Hubungi HRD.');
        }
        $data = $this->validate($input);
        $duplicate = $this->connection->run(
            'SELECT idAnggota FROM anggota WHERE LOWER(email)=LOWER(?) AND idAnggota<>? LIMIT 1',
            $data['email'],
            $actorId
        );
        if (is_array($duplicate) && $duplicate !== []) {
            throw new HrValidationException('Email sudah digunakan akun lain.', ['email' => ['Gunakan email yang berbeda.']]);
        }

        $photo = $this->imageStorage()->store($data['profile_photo_data'], 'storage/hrd/profiles', 'employee-' . $actorId);
        try {
            $this->transactions->run(function () use ($actorId, $employee, $data, $photo): void {
                $account = [
                    'nama' => $data['name'],
                    'email' => $data['email'],
                    'noTelepon' => $data['phone'],
                    'noKTP' => $data['national_id'],
                    'npwp' => $data['npwp'],
                    'tempatLahir' => $data['birth_place'],
                    'tanggalLahir' => $data['birth_date'],
                    'alamat' => $data['address'],
                    'kelurahan' => $data['village'],
                    'kecamatan' => $data['district'],
                    'kota' => $data['city'],
                    'kodePos' => $data['postal_code'],
                    'namaIbuKandung' => $data['mother_name'],
                    'namaAhliWaris' => $data['heir_name'],
                    'statusPerkawinan' => $data['marital_status'],
                    'statusTempatTinggal' => $data['residence_status'],
                    'jk' => $data['gender'],
                    'agama' => $data['religion'],
                    'pendidikan' => $data['education'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($photo !== null) $account['foto'] = $photo;
                $this->connection->update('anggota', $account, ['idAnggota' => $actorId]);
                $this->connection->update('hr_employees', [
                    'emergency_name' => $data['emergency_name'],
                    'emergency_phone' => $data['emergency_phone'],
                    'bank_name' => $data['bank_name'],
                    'bank_account_number' => $data['bank_account_number'],
                    'bank_account_holder' => $data['bank_account_holder'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ], ['id' => (int) $employee->id]);
                $this->connection->insert('hr_audit_logs', [
                    'actor_id' => $actorId,
                    'event_name' => 'hr.employee.profile_updated',
                    'aggregate_type' => 'employee',
                    'aggregate_id' => (int) $employee->id,
                    'correlation_id' => null,
                    'before_payload' => null,
                    'after_payload' => json_encode([
                        'fields' => [
                            'name', 'email', 'phone', 'birth_place', 'birth_date', 'photo',
                            'national_id', 'npwp', 'bank_name', 'bank_account_number', 'bank_account_holder',
                            'address', 'village', 'district', 'city', 'postal_code',
                            'mother_name', 'heir_name', 'marital_status',
                            'residence_status', 'gender', 'religion', 'education',
                            'emergency_name', 'emergency_phone',
                        ],
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            });
        } catch (\Throwable $exception) {
            $this->imageStorage()->delete($photo);
            throw $exception;
        }

        if ($photo !== null && !empty($employee->foto) && $employee->foto !== $photo) {
            $this->imageStorage()->delete((string) $employee->foto);
        }
        return $this->employees->profileForActor($actorId)
            ?? throw new HrValidationException('Profil belum dapat dimuat kembali.');
    }

    /** @return array<string, mixed> */
    private function validate(array $input): array
    {
        $errors = [];
        $name = trim((string) ($input['name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $nationalId = trim((string) ($input['national_id'] ?? ''));
        $npwp = trim((string) ($input['npwp'] ?? ''));
        $birthPlace = trim((string) ($input['birth_place'] ?? ''));
        $birthDate = trim((string) ($input['birth_date'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));
        $village = trim((string) ($input['village'] ?? ''));
        $district = trim((string) ($input['district'] ?? ''));
        $city = trim((string) ($input['city'] ?? ''));
        $postalCode = trim((string) ($input['postal_code'] ?? ''));
        $motherName = trim((string) ($input['mother_name'] ?? ''));
        $heirName = trim((string) ($input['heir_name'] ?? ''));
        $maritalStatus = trim((string) ($input['marital_status'] ?? ''));
        $residenceStatus = trim((string) ($input['residence_status'] ?? ''));
        $gender = trim((string) ($input['gender'] ?? ''));
        $religion = trim((string) ($input['religion'] ?? ''));
        $education = trim((string) ($input['education'] ?? ''));
        $emergencyName = trim((string) ($input['emergency_name'] ?? ''));
        $emergencyPhone = trim((string) ($input['emergency_phone'] ?? ''));
        $bankName = trim((string) ($input['bank_name'] ?? ''));
        $bankAccountNumber = trim((string) ($input['bank_account_number'] ?? ''));
        $bankAccountHolder = trim((string) ($input['bank_account_holder'] ?? ''));
        if ($name === '' || mb_strlen($name) > 160) $errors['name'][] = 'Nama wajib diisi dan maksimal 160 karakter.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors['email'][] = 'Gunakan alamat email yang valid.';
        foreach ([
            'address' => [$address, 4000, 'Alamat'],
            'village' => [$village, 255, 'Kelurahan/desa'],
            'district' => [$district, 255, 'Kecamatan'],
            'city' => [$city, 255, 'Kota/kabupaten'],
            'postal_code' => [$postalCode, 32, 'Kode pos'],
            'national_id' => [$nationalId, 32, 'No. KTP'],
            'npwp' => [$npwp, 32, 'NPWP'],
            'bank_name' => [$bankName, 255, 'Nama bank'],
            'bank_account_number' => [$bankAccountNumber, 255, 'Nomor rekening'],
            'bank_account_holder' => [$bankAccountHolder, 255, 'Nama pemilik rekening'],
            'mother_name' => [$motherName, 255, 'Nama ibu kandung'],
            'heir_name' => [$heirName, 255, 'Nama ahli waris'],
            'marital_status' => [$maritalStatus, 255, 'Status perkawinan'],
            'residence_status' => [$residenceStatus, 255, 'Status tempat tinggal'],
            'gender' => [$gender, 255, 'Jenis kelamin'],
            'religion' => [$religion, 255, 'Agama'],
            'education' => [$education, 255, 'Pendidikan'],
        ] as $field => [$value, $limit, $label]) {
            if (mb_strlen($value) > $limit) $errors[$field][] = $label . ' terlalu panjang.';
        }
        foreach (['phone' => $phone, 'emergency_phone' => $emergencyPhone] as $field => $value) {
            if ($value !== '' && !preg_match('/^[0-9+() .-]{7,30}$/', $value)) $errors[$field][] = 'Nomor telepon tidak valid.';
        }
        if (mb_strlen($birthPlace) > 120) $errors['birth_place'][] = 'Tempat lahir maksimal 120 karakter.';
        if ($birthDate !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
            if (!$date || $date->format('Y-m-d') !== $birthDate || $birthDate > date('Y-m-d')) $errors['birth_date'][] = 'Tanggal lahir tidak valid.';
        }
        if (mb_strlen($emergencyName) > 160) $errors['emergency_name'][] = 'Nama kontak darurat maksimal 160 karakter.';
        $photoData = is_string($input['profile_photo_data'] ?? null) ? $input['profile_photo_data'] : null;
        if ($errors !== []) throw new HrValidationException('Periksa kembali data profil.', $errors);
        return [
            'name' => $name,
            'email' => $email,
            'phone' => $phone !== '' ? $phone : null,
            'national_id' => $nationalId !== '' ? $nationalId : null,
            'npwp' => $npwp !== '' ? $npwp : null,
            'birth_place' => $birthPlace !== '' ? $birthPlace : null,
            'birth_date' => $birthDate !== '' ? $birthDate : null,
            'address' => $address !== '' ? $address : null,
            'village' => $village !== '' ? $village : null,
            'district' => $district !== '' ? $district : null,
            'city' => $city !== '' ? $city : null,
            'postal_code' => $postalCode !== '' ? $postalCode : null,
            'mother_name' => $motherName !== '' ? $motherName : null,
            'heir_name' => $heirName !== '' ? $heirName : null,
            'marital_status' => $maritalStatus !== '' ? $maritalStatus : null,
            'residence_status' => $residenceStatus !== '' ? $residenceStatus : null,
            'gender' => $gender !== '' ? $gender : null,
            'religion' => $religion !== '' ? $religion : null,
            'education' => $education !== '' ? $education : null,
            'emergency_name' => $emergencyName !== '' ? $emergencyName : null,
            'emergency_phone' => $emergencyPhone !== '' ? $emergencyPhone : null,
            'bank_name' => $bankName !== '' ? $bankName : null,
            'bank_account_number' => $bankAccountNumber !== '' ? $bankAccountNumber : null,
            'bank_account_holder' => $bankAccountHolder !== '' ? $bankAccountHolder : null,
            'profile_photo_data' => $photoData,
        ];
    }

    private function imageStorage(): DataUrlImageStorage
    {
        return $this->images ?? new DataUrlImageStorage();
    }
}
