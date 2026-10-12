<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Services\PtkpStatus;
use DateTimeImmutable;

final class EmployeeInputValidator
{
    /** @return array<string, mixed> */
    public function newAccount(array $input): array
    {
        $errors = [];
        $data = $this->employment($input, $errors);
        $data['name'] = trim((string) ($input['name'] ?? ''));
        $data['worker_number'] = trim((string) ($input['worker_number'] ?? ''));
        $data['email'] = strtolower(trim((string) ($input['email'] ?? '')));
        $data['password'] = (string) ($input['password'] ?? '');
        $data = array_merge($data, $this->personal($input, $errors));
        $confirmation = (string) ($input['password_confirmation'] ?? '');
        if ($data['name'] === '') $errors['name'][] = 'Nama wajib diisi.';
        if ($data['worker_number'] === '') $errors['worker_number'][] = 'Nomor pekerja wajib diisi.';
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'][] = 'Gunakan alamat email yang valid.';
        if (strlen($data['password']) < 8) $errors['password'][] = 'Password sementara minimal 8 karakter.';
        if ($data['password'] !== $confirmation) $errors['password_confirmation'][] = 'Konfirmasi password tidak sama.';

        $this->throwWhenInvalid($errors);
        return $data;
    }

    /** @return array<string, mixed> */
    public function existingAccount(array $input): array
    {
        $errors = [];
        $data = $this->employment($input, $errors);
        $data = array_merge($data, $this->personal($input, $errors));
        $rawAccountId = trim((string) ($input['idAnggota'] ?? ''));
        $accountId = $rawAccountId === ''
            ? false
            : filter_var($rawAccountId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($accountId === false) {
            $errors['idAnggota'][] = 'Akun wajib dipilih.';
            $data['idAnggota'] = 0;
        } else {
            $data['idAnggota'] = $accountId;
        }
        $this->throwWhenInvalid($errors);
        return $data;
    }

    /** @return array<string, mixed> */
    public function update(array $input): array
    {
        $errors = [];
        $data = $this->employment($input, $errors);
        $data = array_merge($data, $this->personal($input, $errors));
        $data['worker_number'] = trim((string) ($input['worker_number'] ?? ''));
        $data['name'] = trim((string) ($input['name'] ?? ''));
        $data['email'] = strtolower(trim((string) ($input['email'] ?? '')));
        $data['password'] = (string) ($input['password'] ?? '');
        $confirmation = (string) ($input['password_confirmation'] ?? '');
        if ($data['name'] === '') $errors['name'][] = 'Nama wajib diisi.';
        if ($data['worker_number'] === '') $errors['worker_number'][] = 'Nomor pekerja wajib diisi.';
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'][] = 'Gunakan alamat email yang valid.';
        if ($data['password'] !== '') {
            if (strlen($data['password']) < 8) $errors['password'][] = 'Password baru minimal 8 karakter.';
            if ($data['password'] !== $confirmation) $errors['password_confirmation'][] = 'Konfirmasi password tidak sama.';
        }
        $this->throwWhenInvalid($errors);
        return $data;
    }

    /** @return array<string, mixed> */
    private function employment(array $input, array &$errors): array
    {
        $number = trim((string) ($input['employee_number'] ?? ''));
        $status = (string) ($input['employment_status'] ?? 'active');
        $type = (string) ($input['employment_type'] ?? 'permanent');
        $joinDate = (string) ($input['join_date'] ?? '');
        // Resign and retirement use the dedicated lifecycle endpoint so access
        // revocation, assignment closure, end date, and audit stay atomic.
        $allowedStatus = ['active', 'leave', 'business_trip', 'inactive'];
        $allowedType = ['permanent', 'contract', 'intern'];
        if ($number === '') $errors['employee_number'][] = 'Nomor karyawan wajib diisi.';
        if (!in_array($status, $allowedStatus, true)) $errors['employment_status'][] = 'Status kerja tidak valid.';
        if (!in_array($type, $allowedType, true)) $errors['employment_type'][] = 'Jenis hubungan kerja tidak valid.';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $joinDate);
        if ($joinDate === '' || !$date || $date->format('Y-m-d') !== $joinDate) {
            $errors['join_date'][] = 'Tanggal bergabung wajib diisi dengan format yang valid.';
        }

        $endDate = trim((string) ($input['end_date'] ?? ''));
        if ($endDate !== '') {
            $parsedEnd = DateTimeImmutable::createFromFormat('!Y-m-d', $endDate);
            if (!$parsedEnd || $parsedEnd->format('Y-m-d') !== $endDate || ($joinDate !== '' && $endDate < $joinDate)) {
                $errors['end_date'][] = 'Tanggal selesai harus valid dan tidak boleh sebelum tanggal bergabung.';
            }
        }

        return [
            'employee_number' => $number,
            'employment_type' => $type,
            'employment_status' => $status,
            'join_date' => $joinDate,
            'end_date' => $endDate !== '' ? $endDate : null,
            'emergency_name' => trim((string) ($input['emergency_name'] ?? '')) ?: null,
            'emergency_phone' => trim((string) ($input['emergency_phone'] ?? '')) ?: null,
            'ptkp_status' => $this->ptkpStatus($input['ptkp_status'] ?? PtkpStatus::NONE, $errors),
            'bpjs_health_number' => trim((string) ($input['bpjs_health_number'] ?? '')) ?: null,
            'bpjs_employment_number' => trim((string) ($input['bpjs_employment_number'] ?? '')) ?: null,
            'bank_name' => trim((string) ($input['bank_name'] ?? '')) ?: null,
            'bank_account_number' => trim((string) ($input['bank_account_number'] ?? '')) ?: null,
            'bank_account_holder' => trim((string) ($input['bank_account_holder'] ?? '')) ?: null,
            'department_id' => $this->optionalId($input['department_id'] ?? null),
            'position_id' => $this->optionalId($input['position_id'] ?? null),
            'grade_id' => $this->optionalId($input['grade_id'] ?? null),
            'location_id' => $this->optionalId($input['location_id'] ?? null),
            'schedule_id' => $this->optionalId($input['schedule_id'] ?? null),
        ];
    }

    /** @return array<string, mixed> */
    private function personal(array $input, array &$errors): array
    {
        $phone = trim((string) ($input['phone'] ?? ''));
        if ($phone !== '' && !preg_match('/^[0-9+() .-]{7,30}$/', $phone)) {
            $errors['phone'][] = 'Nomor HP tidak valid.';
        }
        $birthPlace = trim((string) ($input['birth_place'] ?? ''));
        $birthDate = trim((string) ($input['birth_date'] ?? ''));
        if ($birthDate !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
            if (!$date || $date->format('Y-m-d') !== $birthDate) $errors['birth_date'][] = 'Tanggal lahir tidak valid.';
        }
        return [
            'phone' => $phone ?: null,
            'national_id' => trim((string) ($input['national_id'] ?? '')) ?: null,
            'npwp' => trim((string) ($input['npwp'] ?? '')) ?: null,
            'birth_place' => $birthPlace ?: null,
            'birth_date' => $birthDate !== '' ? $birthDate : null,
            'profile_photo_data' => is_string($input['profile_photo_data'] ?? null) ? $input['profile_photo_data'] : null,
        ];
    }

    private function money(mixed $value, string $field, array &$errors): float
    {
        if ($value === '' || $value === null) return 0.0;
        if (!is_numeric($value) || (float) $value < 0) {
            $errors[$field][] = 'Nilai tidak boleh negatif.';
            return 0.0;
        }
        return round((float) $value, 2);
    }

    private function ptkpStatus(mixed $value, array &$errors): string
    {
        $status = strtoupper(trim((string) $value));
        if (!in_array($status, PtkpStatus::CODES, true)) {
            $errors['ptkp_status'][] = 'Pilih status PTKP yang tersedia atau 0 untuk menonaktifkan pajak.';
            return PtkpStatus::NONE;
        }

        return $status;
    }

    private function optionalId(mixed $value): ?int
    {
        $id = (int) $value;
        return $id > 0 ? $id : null;
    }

    /** @param array<string, list<string>> $errors */
    private function throwWhenInvalid(array $errors): void
    {
        if ($errors !== []) {
            throw new HrValidationException('Periksa kembali data karyawan.', $errors);
        }
    }
}
