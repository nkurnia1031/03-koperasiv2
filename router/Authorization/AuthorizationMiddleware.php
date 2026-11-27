<?php

declare(strict_types=1);

namespace router\Authorization;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrCsrfException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Http\HrdResponse;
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
        $this->recordPayrollUatAuthorizationStage($routeName, 'authorization_start');
        $metadata = $registry->resolve($routeName);
        if ($metadata === null) {
            $this->recordPayrollUatAuthorizationStage($routeName, 'route_unregistered');
            $this->recordPayrollUatAuthorizationTerminal($routeName, 'route_unregistered');
            return $this->failure(
                new HrAuthorizationException('Route tidak terdaftar.'),
                404,
                $unregisteredResponse === 'json' ? 'json' : 'html'
            );
        }
        $this->recordPayrollUatAuthorizationStage($routeName, 'route_resolved');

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
                    $this->recordPayrollUatAuthorizationTerminal($routeName, 'session_denied');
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
                $this->recordPayrollUatAuthorizationStage($routeName, 'session_resolved');
            }

            if ($status === 'blocked') {
                $this->recordPayrollUatAuthorizationTerminal($routeName, 'route_unavailable');
                return $this->failure(
                    new HrAuthorizationException('Route ini belum tersedia untuk akses dinamis.'),
                    403,
                    $expected,
                    $workspace
                );
            }

            if ($status === 'unclassified') {
                $this->recordPayrollUatAuthorizationTerminal($routeName, 'route_unavailable');
                return $this->failure(
                    new HrAuthorizationException('Route ini belum tersedia untuk akses dinamis.'),
                    403,
                    $expected,
                    $workspace
                );
            }

            if (!in_array($method, $methods, true)) {
                $this->recordPayrollUatAuthorizationStage($routeName, 'method_denied');
                $this->recordPayrollUatAuthorizationTerminal($routeName, 'method_denied');
                return $this->failure(
                    new RuntimeException('Method request tidak diizinkan.'),
                    405,
                    $expected,
                    $workspace
                );
            }

            if ($isPublic) {
                $this->recordPayrollUatAuthorizationStage($routeName, 'public_route_validated');
                $this->assertCsrfForMutation($request, $headers, $method);
                return null;
            }

            $this->recordPayrollUatAuthorizationStage($routeName, 'permission_check_start');
            $this->permissionGate->assertAllowed((int) $admin->idAnggota, (string) ($metadata['permission'] ?? ''));
            $this->recordPayrollUatAuthorizationStage($routeName, 'permission_check_complete');
            $this->assertCsrfForMutation($request, $headers, $method);

            $this->recordPayrollUatAuthorizationStage($routeName, 'authorization_complete');
            return null;
        } catch (HrCsrfException $exception) {
            $this->recordPayrollUatAuthorizationStage($routeName, 'csrf_denied');
            $this->recordPayrollUatAuthorizationTerminal($routeName, 'csrf_denied');
            return $this->failure($exception, 419, $expected, $workspace);
        } catch (HrAuthorizationException $exception) {
            $this->recordPayrollUatAuthorizationStage($routeName, 'permission_denied');
            $this->recordPayrollUatAuthorizationTerminal($routeName, 'permission_denied');
            return $this->failure($exception, 403, $expected, $workspace);
        } catch (HrConflictException $exception) {
            $this->recordPayrollUatAuthorizationStage($routeName, 'authorization_conflict');
            $this->recordPayrollUatAuthorizationTerminal($routeName, 'authorization_conflict');
            return $this->failure($exception, 409, $expected, $workspace);
        } catch (Throwable $exception) {
            $this->recordPayrollUatAuthorizationStage($routeName, 'unexpected_exception');
            $this->recordPayrollUatAuthorizationTerminal($routeName, 'unexpected_exception');
            return $this->failure($exception, 500, $expected, $workspace);
        }
    }

    private function recordPayrollUatAuthorizationTerminal(string $routeName, string $result): void
    {
        if ($routeName !== 'HRD-Payroll-Components'
            || getenv('PAYROLL_UAT_CI') !== '1'
            || getenv('PAYROLL_UAT_PAGE_DEBUG') !== '1'
            || !in_array($result, [
                'route_unregistered',
                'route_unavailable',
                'session_denied',
                'method_denied',
                'csrf_denied',
                'permission_denied',
                'authorization_conflict',
                'unexpected_exception',
            ], true)) {
            return;
        }

        error_log('[DEBUG-P28B-20261127] authorization_terminal=' . $result);
    }

    private function recordPayrollUatAuthorizationStage(string $routeName, string $stage): void
    {
        if ($routeName !== 'HRD-Payroll-Components'
            || getenv('PAYROLL_UAT_CI') !== '1'
            || getenv('PAYROLL_UAT_PAGE_DEBUG') !== '1'
            || !in_array($stage, [
                'authorization_start',
                'route_unregistered',
                'route_resolved',
                'session_resolved',
                'method_denied',
                'public_route_validated',
                'permission_check_start',
                'permission_check_complete',
                'authorization_complete',
                'csrf_denied',
                'permission_denied',
                'authorization_conflict',
                'unexpected_exception',
            ], true)) {
            return;
        }

        error_log('[DEBUG-P28B-20261127] authorization_stage=' . $stage);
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
