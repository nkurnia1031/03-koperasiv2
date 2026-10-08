<?php

declare(strict_types=1);

namespace Tests\Cooperative\Membership;

use app\Cooperative\Membership\MemberRegistrationService;
use app\Cooperative\Membership\MembershipValidationException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MemberRegistrationServiceTest extends TestCase
{
    public function testValidationReturnsErrorsPerField(): void
    {
        $service = new MemberRegistrationService(new FakeMembershipConnection());

        try {
            $service->validateInput([
                'nama' => '',
                'noKTP' => '123',
                'nomorPekerja' => '123',
                'email' => 'bukan-email',
                'password' => 'pendek',
                'password2' => 'berbeda',
                'tandaTangan' => '',
            ], ['error' => [UPLOAD_ERR_NO_FILE]]);
            self::fail('Validasi seharusnya gagal.');
        } catch (MembershipValidationException $exception) {
            self::assertArrayHasKey('nama', $exception->errors());
            self::assertArrayHasKey('noKTP', $exception->errors());
            self::assertArrayHasKey('email', $exception->errors());
            self::assertArrayHasKey('password2', $exception->errors());
            self::assertArrayHasKey('foto', $exception->errors());
        }
    }

    public function testRegistrationIsAtomicAndAuditDoesNotContainPassword(): void
    {
        $connection = new FakeMembershipConnection();
        $service = new MemberRegistrationService($connection, static fn (): string => 'photo-demo.jpg');

        $result = $service->register((object) ['input' => $this->validInput()], $this->validPhoto());

        self::assertSame(41, $result['idAnggota']);
        self::assertSame(date('Ymd') . '041', $result['noAnggota']);
        self::assertTrue($connection->committed);
        self::assertFalse($connection->rolledBack);
        self::assertSame('Anggota', $connection->inserts['anggota']['level']);
        self::assertArrayNotHasKey('password2', $connection->inserts['anggota']);
        self::assertStringNotContainsString('rahasia123', $connection->inserts['log']['tambahan']);
    }

    public function testRegistrationRollsBackWhenRekeningCannotBeSaved(): void
    {
        $connection = new FakeMembershipConnection(true);
        $service = new MemberRegistrationService($connection, static fn (): string => 'photo-demo.jpg');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Pendaftaran belum dapat disimpan');
        try {
            $service->register((object) ['input' => $this->validInput()], $this->validPhoto());
        } finally {
            self::assertFalse($connection->committed);
            self::assertTrue($connection->rolledBack);
        }
    }

    /** @return array<string, string> */
    private function validInput(): array
    {
        return [
            'nama' => 'Demo Pendaftar',
            'noKTP' => '1234567890123456',
            'nomorPekerja' => '123456',
            'email' => 'demo.pendaftar@example.test',
            'password' => 'rahasia123',
            'password2' => 'rahasia123',
            'tandaTangan' => 'data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=',
            'atasNama' => 'Demo Pendaftar',
            'noRekening' => '1234567890',
            'bank' => 'Bank Demo',
            'cabang' => 'Dumai',
        ];
    }

    /** @return array<string, array<int, mixed>> */
    private function validPhoto(): array
    {
        $path = tempnam(sys_get_temp_dir(), 'kjppt-photo-');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

        return ['error' => [UPLOAD_ERR_OK], 'tmp_name' => [$path], 'size' => [68]];
    }
}

final class FakeMembershipConnection
{
    public bool $committed = false;
    public bool $rolledBack = false;
    public array $inserts = [];

    public function __construct(private readonly bool $failRekening = false)
    {
    }

    public function safeQuery(string $query, array $parameters = []): array
    {
        return [];
    }

    public function beginTransaction(): void
    {
    }

    public function insertReturnId(string $table, array $data): int
    {
        $this->inserts[$table] = $data;
        return 41;
    }

    public function update(string $table, array $data, array $where): void
    {
    }

    public function insert(string $table, array $data): void
    {
        if ($this->failRekening && $table === 'rekening') {
            throw new RuntimeException('simulated failure');
        }
        $this->inserts[$table] = $data;
    }

    public function commit(): void
    {
        $this->committed = true;
    }

    public function rollBack(): void
    {
        $this->rolledBack = true;
    }

    public function inTransaction(): bool
    {
        return !$this->committed && !$this->rolledBack;
    }
}
