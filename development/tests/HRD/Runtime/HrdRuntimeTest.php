<?php

declare(strict_types=1);

namespace Tests\HRD\Runtime;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Http\HrdRuntime;
use app\HRD\Support\CsrfGuard;
use PHPUnit\Framework\TestCase;

final class HrdRuntimeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
    }

    public function testHtmlAndJsonRoutesKeepTheirDeclaredResponseType(): void
    {
        $runtime = $this->runtime(true);
        $session = $this->session();

        $html = $runtime->dispatch($this->route('html'), null, $session, 'GET', static fn (): string => '<h1>HRD</h1>');
        $json = $runtime->dispatch($this->route('json'), null, $session, 'GET', static fn (): array => [
            'status' => true, 'message' => 'OK', 'data' => [], 'errors' => [],
        ]);

        self::assertSame(200, $html->status());
        self::assertSame('html', $html->format());
        self::assertSame(200, $json->status());
        self::assertSame('json', $json->format());
    }

    public function testFileRouteRequiresExplicitFileResponse(): void
    {
        $response = $this->runtime(true)->dispatch(
            $this->route('file'),
            null,
            $this->session(),
            'GET',
            static fn (): \app\HRD\Http\HrdResponse => \app\HRD\Http\HrdResponse::file('xlsx', 'application/test', 'report.xlsx')
        );

        self::assertSame(200, $response->status());
        self::assertSame('file', $response->format());
        self::assertSame('attachment; filename="report.xlsx"', $response->headers()['Content-Disposition']);
    }

    public function testWrongMethodAndPermissionUseRealHttpStatuses(): void
    {
        $session = $this->session();
        $method = $this->runtime(true)->dispatch(
            $this->route('json', ['POST']), null, $session, 'GET', static fn (): array => []
        );
        $permission = $this->runtime(false)->dispatch(
            $this->route('json'), null, $session, 'GET', static fn (): array => []
        );

        self::assertSame(405, $method->status());
        self::assertSame(403, $permission->status());
        self::assertFalse($permission->body()['status']);
    }

    public function testMutationRequiresCsrfFromBodyOrHeader(): void
    {
        $guard = new CsrfGuard('_runtime_test_csrf');
        $runtime = $this->runtime(true, $guard);
        $session = $this->session();
        $route = $this->route('json', ['POST']);

        $missing = $runtime->dispatch($route, [], $session, 'POST', static fn (): array => []);
        $body = $runtime->dispatch($route, ['_hrd_csrf' => $guard->token()], $session, 'POST', fn (): array => $this->success());
        $header = $runtime->dispatch($route, [], $session, 'POST', fn (): array => $this->success(), ['X-HRD-CSRF' => $guard->token()]);

        self::assertSame(419, $missing->status());
        self::assertSame(200, $body->status());
        self::assertSame(200, $header->status());
    }

    public function testResponseMismatchIsSanitizedAsServerError(): void
    {
        $response = $this->runtime(true)->dispatch(
            $this->route('html'), null, $this->session(), 'GET', static fn (): array => ['raw' => 'array']
        );

        self::assertSame(500, $response->status());
        self::assertSame('html', $response->format());
        self::assertStringNotContainsString('array', (string) $response->body());
    }

    public function testHtmlRouteMayRedirectBeforeRendering(): void
    {
        $response = $this->runtime(true)->dispatch(
            $this->route('html'),
            null,
            $this->session(),
            'GET',
            static fn (): \app\HRD\Http\HrdResponse => \app\HRD\Http\HrdResponse::redirect('HRD-Dashboard')
        );

        self::assertSame(303, $response->status());
        self::assertSame('redirect', $response->format());
        self::assertSame('HRD-Dashboard', $response->headers()['Location']);
    }

    public function testLegacyArraySessionIsAcceptedAsAuthenticatedAdmin(): void
    {
        $session = ['admin' => ['idAnggota' => 1, 'level' => 'Admin', 'nama' => 'Admin']];
        $response = $this->runtime(true)->dispatch(
            $this->route('json'), null, $session, 'GET', fn (): array => $this->success()
        );

        self::assertSame(200, $response->status());
        self::assertTrue($response->body()['status']);
    }

    public function testInvalidSessionRedirectsForWorkspaceSwitch(): void
    {
        $response = $this->runtime(true)->dispatch(
            ['methods' => ['POST'], 'permission' => 'hrd.workspace.switch', 'response' => 'redirect'],
            null,
            ['admin' => (object) ['level' => 'Admin', 'nama' => 'Admin']],
            'POST',
            static fn (): array => []
        );

        self::assertSame(302, $response->status());
        self::assertSame('redirect', $response->format());
    }

    public function testGuestAttendanceStoresSafeReturnTargetForLogin(): void
    {
        $_SESSION = [];
        $response = $this->runtime(true)->dispatch(
            ['route' => 'HRD-Absensi', 'methods' => ['GET'], 'permission' => 'hrd.attendance.self', 'response' => 'html'],
            (object) ['via' => 'qr'],
            [],
            'GET',
            static fn (): string => '<h1>Absensi</h1>'
        );

        self::assertSame(302, $response->status());
        self::assertSame('Login', $response->headers()['Location']);
        self::assertSame('HRD-Absensi?via=qr', $_SESSION[\app\HRD\Modules\Identity\Services\LoginRedirectIntent::SESSION_KEY] ?? null);
    }

    private function runtime(bool $allowed, ?CsrfGuard $guard = null): HrdRuntime
    {
        $gate = new class($allowed) implements PermissionGate {
            public function __construct(private readonly bool $allowed) {}
            public function allows(int $actorId, string $permission): bool { return $this->allowed; }
            public function assertAllowed(int $actorId, string $permission): void
            {
                if (!$this->allowed) {
                    throw new HrAuthorizationException('Tidak diizinkan.');
                }
            }
        };

        return new HrdRuntime($gate, $guard ?? new CsrfGuard('_runtime_test_csrf'));
    }

    /** @return array<string, mixed> */
    private function route(string $response, array $methods = ['GET']): array
    {
        return ['methods' => $methods, 'permission' => 'hrd.test', 'response' => $response];
    }

    /** @return array<string, mixed> */
    private function session(): array
    {
        return ['admin' => (object) ['idAnggota' => 1, 'level' => 'Admin', 'nama' => 'Admin']];
    }

    /** @return array<string, mixed> */
    private function success(): array
    {
        return ['status' => true, 'message' => 'OK', 'data' => null, 'errors' => []];
    }
}
