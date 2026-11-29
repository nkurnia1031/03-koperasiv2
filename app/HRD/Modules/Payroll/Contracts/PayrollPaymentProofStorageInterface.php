<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Contracts;

interface PayrollPaymentProofStorageInterface
{
    /** @param array<string,mixed> $upload @return array<string,mixed> */
    public function inspect(array $upload): array;

    /** @param array<string,mixed> $inspection @return array{storage_path:string,sha256:string,mime_type:string,extension:string,file_size:int} */
    public function store(array $inspection): array;

    /** @param array<string,mixed> $proof @return array{content:string,mime_type:string,extension:string} */
    public function read(array $proof): array;

    public function delete(string $storagePath): void;
}
