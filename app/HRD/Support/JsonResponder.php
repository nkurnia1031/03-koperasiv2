<?php

declare(strict_types=1);

namespace app\HRD\Support;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrCsrfException;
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
        $message = $fallback ?? 'Terjadi kesalahan. Silakan coba lagi atau hubungi administrator.';
        $errors = [];

        if ($exception instanceof HrValidationException) {
            $message = $exception->getMessage();
            $errors = $exception->errors();
        } elseif ($exception instanceof HrCsrfException) {
            $message = $exception->getMessage();
        } elseif ($exception instanceof HrAuthorizationException) {
            $message = $exception->getMessage();
        } elseif ($exception instanceof HrConflictException) {
            $message = $exception->getMessage();
        }

        return [
            'status' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ];
    }

    public function statusFor(Throwable $exception): int
    {
        return match (true) {
            $exception instanceof HrValidationException => 422,
            $exception instanceof HrCsrfException => 419,
            $exception instanceof HrAuthorizationException => 403,
            $exception instanceof HrConflictException => 409,
            default => 500,
        };
    }

    public function send(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
