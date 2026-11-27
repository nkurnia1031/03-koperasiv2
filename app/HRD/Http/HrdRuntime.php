<?php

declare(strict_types=1);

namespace app\HRD\Http;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrCsrfException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Support\JsonResponder;
use Throwable;

/** Normalizes HRD handler values after the root router authorizes the request. */
final class HrdRuntime
{
    public function __construct(private readonly JsonResponder $jsonResponder = new JsonResponder())
    {
    }

    /** @param array<string, mixed> $route */
    public function respond(array $route, callable $handler): HrdResponse
    {
        $expected = (string) ($route['response'] ?? '');

        try {
            return $this->normalize($handler(), $expected);
        } catch (HrCsrfException $exception) {
            return $this->failure($exception, $this->jsonResponder->statusFor($exception), $expected);
        } catch (HrValidationException $exception) {
            return $this->failure($exception, $this->jsonResponder->statusFor($exception), $expected);
        } catch (HrAuthorizationException $exception) {
            return $this->failure($exception, $this->jsonResponder->statusFor($exception), $expected);
        } catch (HrConflictException $exception) {
            return $this->failure($exception, $this->jsonResponder->statusFor($exception), $expected);
        } catch (Throwable $exception) {
            $requestId = $_SERVER['PAYROLL_UAT_PAGE_DEBUG_REQUEST_ID'] ?? null;
            self::recordSafeUatExceptionLocation(is_string($requestId) ? $requestId : null, $exception);
            error_log(sprintf('[HRD] %s: %s', $exception::class, $exception->getMessage()));
            return $this->failure($exception, 500, $expected);
        }
    }

    public static function recordSafeUatExceptionLocation(?string $requestId, Throwable $exception): void
    {
        if (getenv('PAYROLL_UAT_CI') !== '1'
            || getenv('PAYROLL_UAT_PAGE_DEBUG') !== '1'
            || $requestId === null
            || preg_match('/^[a-f0-9]{16}$/D', $requestId) !== 1) {
            return;
        }

        $workspace = realpath(dirname(__DIR__, 3));
        $exceptionFile = realpath($exception->getFile());
        if ($workspace === false || $exceptionFile === false
            || !str_starts_with($exceptionFile, $workspace . DIRECTORY_SEPARATOR)) {
            return;
        }

        $relativeFile = str_replace(DIRECTORY_SEPARATOR, '/', substr($exceptionFile, strlen($workspace) + 1));
        if (preg_match('/^[A-Za-z0-9._/-]+$/', $relativeFile) !== 1) {
            return;
        }

        error_log(sprintf(
            '[DEBUG-P28B-20261127] request_id=%s php_location=%s:%d',
            $requestId,
            $relativeFile,
            $exception->getLine()
        ));
    }

    private function normalize(mixed $result, string $expected): HrdResponse
    {
        if ($result instanceof HrdResponse) {
            $redirectingHtmlPage = $expected === 'html' && $result->format() === 'redirect';
            if ($result->format() !== $expected && !$redirectingHtmlPage) {
                throw new \RuntimeException('Tipe respons handler tidak sesuai registry.');
            }

            return $result;
        }

        return match ($expected) {
            'html' => is_string($result)
                ? HrdResponse::html($result)
                : throw new \RuntimeException('Route HTML harus mengembalikan halaman.'),
            'json' => is_array($result)
                ? HrdResponse::json($result)
                : throw new \RuntimeException('Route JSON harus mengembalikan envelope.'),
            'redirect' => throw new \RuntimeException('Route redirect harus mengembalikan HrdResponse redirect.'),
            'file' => throw new \RuntimeException('Route file harus mengembalikan HrdResponse file.'),
            default => throw new \RuntimeException('Tipe respons route HRD tidak dikenal.'),
        };
    }

    private function failure(Throwable $exception, int $status, string $expected): HrdResponse
    {
        $payload = $this->jsonResponder->failure($exception);

        if ($expected !== 'json') {
            $message = htmlspecialchars((string) $payload['message'], ENT_QUOTES, 'UTF-8');
            return HrdResponse::html(
                '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>HRD</title></head>'
                . '<body><main style="max-width:680px;margin:64px auto;font-family:sans-serif">'
                . '<h1>Permintaan belum dapat diproses</h1><p>' . $message . '</p>'
                . '<p><a href="HRD-Dashboard">Kembali ke Dashboard HRD</a></p></main></body></html>',
                $status
            );
        }

        return HrdResponse::json($payload, $status);
    }
}
