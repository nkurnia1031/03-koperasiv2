<?php

declare(strict_types=1);

namespace app\HRD\Http;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrCsrfException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Support\CsrfGuard;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\SessionAdmin;
use app\HRD\Modules\Identity\Services\LoginRedirectIntent;
use RuntimeException;
use Throwable;

final class HrdRuntime
{
    public function __construct(
        private readonly PermissionGate $permissionGate,
        private readonly CsrfGuard $csrfGuard = new CsrfGuard(),
        private readonly RequestNormalizer $requestNormalizer = new RequestNormalizer(),
        private readonly JsonResponder $jsonResponder = new JsonResponder()
    ) {
    }

    /**
     * @param array<string, mixed> $route
     * @param array<string, mixed> $session
     * @param array<string, string> $headers
     */
    public function dispatch(
        array $route,
        mixed $request,
        array $session,
        string $method,
        callable $handler,
        array $headers = []
    ): HrdResponse {
        $expected = (string) ($route['response'] ?? '');
        $method = strtoupper($method);

        try {
            $admin = SessionAdmin::fromSession($session);
            if (!\app\HRD\Support\SessionAdmin::hasAccountId($admin)) {
                if (isset($_SESSION) && is_array($_SESSION)) {
                    (new LoginRedirectIntent())->capture(
                        $_SESSION,
                        (string) ($route['route'] ?? ''),
                        $method,
                        $request
                    );
                }
                return in_array($expected, ['html', 'redirect'], true)
                    ? HrdResponse::redirect('Login', 302)
                    : $this->failure(new HrAuthorizationException('Silakan login terlebih dahulu.'), 401, $expected);
            }

            if (!in_array($method, $route['methods'] ?? [], true)) {
                return $this->failure(new RuntimeException('Method request tidak diizinkan.'), 405, $expected);
            }

            $this->permissionGate->assertAllowed((int) $admin->idAnggota, (string) ($route['permission'] ?? ''));

            if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                $token = $this->requestNormalizer->csrfToken($request, $headers);
                if (!$this->csrfGuard->valid($token)) {
                    throw new HrCsrfException('Token keamanan tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
                }
            }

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
            error_log(sprintf('[HRD] %s: %s', $exception::class, $exception->getMessage()));
            return $this->failure($exception, 500, $expected);
        }
    }

    private function normalize(mixed $result, string $expected): HrdResponse
    {
        if ($result instanceof HrdResponse) {
            $redirectingHtmlPage = $expected === 'html' && $result->format() === 'redirect';
            if ($result->format() !== $expected && !$redirectingHtmlPage) {
                throw new RuntimeException('Tipe respons handler tidak sesuai manifest.');
            }
            return $result;
        }

        return match ($expected) {
            'html' => is_string($result)
                ? HrdResponse::html($result)
                : throw new RuntimeException('Route HTML harus mengembalikan halaman.'),
            'json' => is_array($result)
                ? HrdResponse::json($result)
                : throw new RuntimeException('Route JSON harus mengembalikan envelope.'),
            'redirect' => throw new RuntimeException('Route redirect harus mengembalikan HrdResponse redirect.'),
            'file' => throw new RuntimeException('Route file harus mengembalikan HrdResponse file.'),
            default => throw new RuntimeException('Tipe respons route HRD tidak dikenal.'),
        };
    }

    private function failure(Throwable $exception, int $status, string $expected): HrdResponse
    {
        $payload = $this->jsonResponder->failure($exception, $this->messageFor($exception, $status));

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

    private function messageFor(Throwable $exception, int $status): ?string
    {
        if ($exception instanceof HrCsrfException
            || $exception instanceof HrValidationException
            || $exception instanceof HrAuthorizationException
            || $exception instanceof HrConflictException
        ) {
            return null;
        }

        return match ($status) {
            405 => 'Method request tidak diizinkan.',
            default => 'Terjadi kesalahan pada layanan HRD. Silakan coba lagi atau hubungi administrator.',
        };
    }
}
