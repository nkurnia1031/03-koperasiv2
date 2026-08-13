<?php

declare(strict_types=1);

namespace app\Access\Http;

use app\Access\Kernel\AccessRouteCatalog;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrCsrfException;
use app\HRD\Http\HrdResponse;
use app\HRD\Http\RequestNormalizer;
use app\HRD\Support\CsrfGuard;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\SessionAdmin;
use app\HRD\Contracts\PermissionGate;
use RuntimeException;
use Throwable;

final class AccessRouteGuard
{
    public function __construct(
        private readonly PermissionGate $permissionGate,
        private readonly ?AccessRouteCatalog $catalog = null,
        private readonly ?CsrfGuard $csrfGuard = null,
        private readonly ?RequestNormalizer $requestNormalizer = null,
        private readonly ?JsonResponder $jsonResponder = null
    ) {
    }

    /**
     * Returns null when the request may continue, otherwise a response that must be emitted.
     *
     * @param array<string, mixed> $legacyRoute
     * @param array<string, mixed> $session
     * @param array<string, string> $headers
     */
    public function authorize(
        string $routeName,
        array $legacyRoute,
        mixed $request,
        array $session,
        string $method,
        array $headers = []
    ): ?HrdResponse {
        $metadata = ($this->catalog ?? new AccessRouteCatalog())->forRoute($routeName, $legacyRoute);
        $expected = (string) $metadata['response'];
        $method = strtoupper($method);

        try {
            if ($metadata['permission'] === 'auth: public') {
                return $this->methodFailureIfNeeded($metadata, $method);
            }

            $admin = SessionAdmin::fromSession($session);
            if (!SessionAdmin::hasAccountId($admin)) {
                return $this->failure(new HrAuthorizationException('Silakan login terlebih dahulu.'), 401, $expected);
            }

            if ($metadata['status'] === 'blocked' || $metadata['status'] === 'unclassified') {
                throw new HrAuthorizationException('Route ini belum tersedia untuk akses dinamis.');
            }
            if (!in_array($method, $metadata['methods'], true)) {
                throw new RuntimeException('Method request tidak diizinkan.');
            }

            $this->permissionGate->assertAllowed((int) $admin->idAnggota, (string) $metadata['permission']);
            if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                $normalizer = $this->requestNormalizer ?? new RequestNormalizer();
                $guard = $this->csrfGuard ?? new CsrfGuard();
                $token = $normalizer->csrfToken($request, $headers);
                if (!$guard->valid($token)) {
                    throw new HrCsrfException('Token keamanan tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
                }
            }

            return null;
        } catch (HrCsrfException $exception) {
            return $this->failure($exception, 419, $expected);
        } catch (HrAuthorizationException $exception) {
            return $this->failure($exception, 403, $expected);
        } catch (HrConflictException $exception) {
            return $this->failure($exception, 409, $expected);
        } catch (Throwable $exception) {
            return $this->failure($exception, $exception instanceof RuntimeException ? 405 : 500, $expected);
        }
    }

    /** @param array<string, mixed> $metadata */
    private function methodFailureIfNeeded(array $metadata, string $method): ?HrdResponse
    {
        if (!in_array($method, $metadata['methods'], true)) {
            return $this->failure(new RuntimeException('Method request tidak diizinkan.'), 405, (string) $metadata['response']);
        }
        return null;
    }

    private function failure(Throwable $exception, int $status, string $expected): HrdResponse
    {
        $responder = $this->jsonResponder ?? new JsonResponder();
        $payload = $responder->failure($exception, $status === 405 ? 'Method request tidak diizinkan.' : null);
        if ($expected !== 'json') {
            $message = htmlspecialchars((string) $payload['message'], ENT_QUOTES, 'UTF-8');
            return HrdResponse::html(
                '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Permintaan tidak dapat diproses</title></head>'
                . '<body><main style="max-width:680px;margin:64px auto;font-family:sans-serif">'
                . '<h1>Permintaan belum dapat diproses</h1><p>' . $message . '</p>'
                . '<p><a href="Login">Kembali ke Login</a></p></main></body></html>',
                $status
            );
        }

        return HrdResponse::json($payload, $status);
    }
}
