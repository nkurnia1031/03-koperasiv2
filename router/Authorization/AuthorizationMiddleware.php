<?php

declare(strict_types=1);

namespace router\Authorization;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrCsrfException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Http\HrdResponse;
use app\HRD\Http\HrdRuntime;
use app\HRD\Http\RequestNormalizer;
use app\HRD\Modules\Identity\Services\LoginRedirectIntent;
use app\HRD\Support\CsrfGuard;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\SessionAdmin;
use router\RouteRegistry;
use RuntimeException;
use Throwable;

/** The single request gate used before a registered handler is dispatched. */
final class AuthorizationMiddleware
{
    public function __construct(
        private readonly PermissionGate $permissionGate,
        private readonly ?CsrfGuard $csrfGuard = null,
        private readonly ?RequestNormalizer $requestNormalizer = null,
        private readonly ?JsonResponder $jsonResponder = null
    ) {
    }

    /**
     * Returns null when the request may continue, otherwise a response that must be emitted.
     *
     * @param array<string, mixed> $metadata
     * @param array<string, mixed> $session
     * @param array<string, string> $headers
     */
    public function authorize(
        string $routeName,
        RouteRegistry $registry,
        mixed $request,
        array $session,
        string $method,
        array $headers = [],
        string $unregisteredResponse = 'html'
    ): ?HrdResponse {
        $metadata = $registry->resolve($routeName);
        if ($metadata === null) {
            return $this->failure(
                new HrAuthorizationException('Route tidak terdaftar.'),
                404,
                $unregisteredResponse === 'json' ? 'json' : 'html'
            );
        }

        $expected = (string) ($metadata['response'] ?? 'html');
        $method = strtoupper($method);
        $methods = is_array($metadata['methods'] ?? null) ? $metadata['methods'] : [];
        $status = (string) ($metadata['status'] ?? 'unclassified');
        $isPublic = ($metadata['permission'] ?? null) === 'auth: public';
        $workspace = (string) ($metadata['workspace'] ?? '');
        $admin = null;

        try {
            if (!$isPublic) {
                $admin = SessionAdmin::fromSession($session);
                if (!SessionAdmin::hasAccountId($admin)) {
                    if ($workspace === 'hrd') {
                        if (isset($_SESSION) && is_array($_SESSION)) {
                            (new LoginRedirectIntent())->capture(
                                $_SESSION,
                                (string) ($metadata['route'] ?? $routeName),
                                $method,
                                $request
                            );
                        }
                        if (in_array($expected, ['html', 'redirect'], true)) {
                            return HrdResponse::redirect('Login', 302);
                        }
                    }
                    return $this->failure(
                        new HrAuthorizationException('Silakan login terlebih dahulu.'),
                        401,
                        $expected,
                        $workspace
                    );
                }
            }

            if ($status === 'blocked') {
                throw new HrAuthorizationException('Route ini belum tersedia untuk akses dinamis.');
            }

            if ($status === 'unclassified') {
                throw new HrAuthorizationException('Route ini belum tersedia untuk akses dinamis.');
            }

            if (!in_array($method, $methods, true)) {
                return $this->failure(
                    new RuntimeException('Method request tidak diizinkan.'),
                    405,
                    $expected,
                    $workspace
                );
            }

            if ($isPublic) {
                $this->assertCsrfForMutation($request, $headers, $method);
                return null;
            }

            $this->permissionGate->assertAllowed((int) $admin->idAnggota, (string) ($metadata['permission'] ?? ''));
            $this->assertCsrfForMutation($request, $headers, $method);

            return null;
        } catch (HrCsrfException $exception) {
            return $this->failure($exception, 419, $expected, $workspace);
        } catch (HrAuthorizationException $exception) {
            return $this->failure($exception, 403, $expected, $workspace);
        } catch (HrConflictException $exception) {
            return $this->failure($exception, 409, $expected, $workspace);
        } catch (Throwable $exception) {
            $requestId = $_SERVER['PAYROLL_UAT_PAGE_DEBUG_REQUEST_ID'] ?? null;
            HrdRuntime::recordSafeUatExceptionLocation(is_string($requestId) ? $requestId : null, $exception);
            if (getenv('PAYROLL_UAT_CI') === '1'
                && getenv('PAYROLL_UAT_PAGE_DEBUG') === '1'
                && is_string($requestId)
                && preg_match('/^[a-f0-9]{16}$/D', $requestId) === 1) {
                error_log('[DEBUG-P28B-20261127] request_id=' . $requestId . ' authorization_failure=generic_exception');
            }
            return $this->failure($exception, 500, $expected, $workspace);
        }
    }

    /** @param array<string, string> $headers */
    private function assertCsrfForMutation(mixed $request, array $headers, string $method): void
    {
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $normalizer = $this->requestNormalizer ?? new RequestNormalizer();
        $guard = $this->csrfGuard ?? new CsrfGuard();
        if (!$guard->valid($normalizer->csrfToken($request, $headers))) {
            throw new HrCsrfException('Token keamanan tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
    }

    private function failure(Throwable $exception, int $status, string $expected, string $workspace = ''): HrdResponse
    {
        $responder = $this->jsonResponder ?? new JsonResponder();
        $payload = $responder->failure($exception, $status === 405 ? 'Method request tidak diizinkan.' : null);
        if ($expected !== 'json') {
            $message = htmlspecialchars((string) $payload['message'], ENT_QUOTES, 'UTF-8');
            $backRoute = $workspace === 'hrd' ? 'HRD-Dashboard' : 'Login';
            return HrdResponse::html(
                '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Permintaan tidak dapat diproses</title></head>'
                . '<body><main style="max-width:680px;margin:64px auto;font-family:sans-serif">'
                . '<h1>Permintaan belum dapat diproses</h1><p>' . $message . '</p>'
                . '<p><a href="' . $backRoute . '">Kembali</a></p></main></body></html>',
                $status
            );
        }

        return HrdResponse::json($payload, $status);
    }
}
