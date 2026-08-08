<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

use app\HRD\Contracts\HrValidationException;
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
        $data['idAnggota'] = (int) ($input['idAnggota'] ?? 0);
        if ($data['idAnggota'] < 1) {
            $errors['idAnggota'][] = 'Akun wajib dipilih.';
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
        $data['name'] = trim((string) ($input['name'] ?? ''));
        $data['email'] = strtolower(trim((string) ($input['email'] ?? '')));
        if ($data['name'] === '') $errors['name'][] = 'Nama wajib diisi.';
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'][] = 'Gunakan alamat email yang valid.';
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
        $allowedStatus = ['active', 'leave', 'business_trip', 'retired', 'inactive'];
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
            'tax_status' => trim((string) ($input['tax_status'] ?? '')) ?: null,
            'bpjs_health_number' => trim((string) ($input['bpjs_health_number'] ?? '')) ?: null,
            'bpjs_employment_number' => trim((string) ($input['bpjs_employment_number'] ?? '')) ?: null,
            'bank_name' => trim((string) ($input['bank_name'] ?? '')) ?: null,
            'bank_account_number' => trim((string) ($input['bank_account_number'] ?? '')) ?: null,
            'bank_account_holder' => trim((string) ($input['bank_account_holder'] ?? '')) ?: null,
            'base_salary' => $this->money($input['base_salary'] ?? 0, 'base_salary', $errors),
            'fixed_allowance' => $this->money($input['fixed_allowance'] ?? 0, 'fixed_allowance', $errors),
            'other_allowance' => $this->money($input['other_allowance'] ?? 0, 'other_allowance', $errors),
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
        return [
            'phone' => $phone ?: null,
            'national_id' => trim((string) ($input['national_id'] ?? '')) ?: null,
            'npwp' => trim((string) ($input['npwp'] ?? '')) ?: null,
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
