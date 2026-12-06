<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Contracts;

interface TripReimbursementProofStorageInterface
{
    /** @param array<string, mixed> $upload @return array{tmp_name:string,sha256:string,mime_type:string,extension:string,file_size:int} */
    public function inspect(array $upload): array;

    /** @param array{tmp_name:string,sha256:string,mime_type:string,extension:string,file_size:int} $inspection @return array{storage_path:string,sha256:string,mime_type:string,extension:string,file_size:int} */
    public function store(array $inspection): array;

    /** @param array<string, mixed> $proof @return array{content:string,mime_type:string,extension:string} */
    public function read(array $proof): array;

    public function delete(string $storagePath): void;
}
