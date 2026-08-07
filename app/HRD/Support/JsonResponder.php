<?php

declare(strict_types=1);

namespace app\HRD\Support;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use Throwable;

final class JsonResponder
{
    /** @return array{status:bool,message:string,data:mixed,errors:array<string,mixed>} */
    public function success(mixed $data = null, string $message = 'Berhasil.'): array
    {
        return [
            'status' => true,
            'message' => $message,
            'data' => $data,
            'errors' => [],
        ];
    }

    /** @return array{status:bool,message:string,data:null,errors:array<string,mixed>} */
    public function failure(Throwable $exception, ?string $fallback = null): array
    {
        $status = 500;
        $message = $fallback ?? 'Terjadi kesalahan. Silakan coba lagi atau hubungi administrator.';
        $errors = [];

        if ($exception instanceof HrValidationException) {
            $status = 422;
            $message = $exception->getMessage();
            $errors = $exception->errors();
        } elseif ($exception instanceof HrAuthorizationException) {
            $status = 403;
            $message = $exception->getMessage();
        } elseif ($exception instanceof HrConflictException) {
            $status = 409;
            $message = $exception->getMessage();
        }

        return [
            'status' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ];
    }

    public function send(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
