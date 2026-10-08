<?php

declare(strict_types=1);

namespace app\HRD\Http;

use app\Controller;
use app\DB;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Support\SessionAdmin;
use Throwable;

abstract class HrdController extends Controller
{
    private RequestNormalizer $requestNormalizer;
    private ?HrdPageContext $pageContext;

    public function __construct(?HrdPageContext $pageContext = null, ?RequestNormalizer $requestNormalizer = null)
    {
        $this->pageContext = $pageContext;
        $this->requestNormalizer = $requestNormalizer ?? new RequestNormalizer();
    }

    /** @return array{title:string,view:string,route:string,icon:string} */
    abstract protected function pageDefinition(): array;

    /** Self-service pages are not a workspace for management-only Admin accounts. */
    protected function isEmployeeSelfServicePage(): bool
    {
        return false;
    }

    /** @return array<string, mixed> */
    protected function pagePayload(mixed $request, array $session): array
    {
        return [];
    }

    public function Index(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        if ($blade === null) {
            throw new \RuntimeException('Renderer halaman HRD tidak tersedia.');
        }

        $session = is_array($session) ? $session : $_SESSION;
        $definition = $this->pageDefinition();
        $admin = SessionAdmin::fromSession($session);
        $actorId = $admin !== null ? (int) ($admin->idAnggota ?? 0) : 0;
        $legacyLevel = $admin !== null ? (string) ($admin->level ?? '') : '';
        $status = 200;

        if ($this->isEmployeeSelfServicePage() && strtolower(trim($legacyLevel)) === 'admin') {
            return HrdResponse::redirect('HRD-Dashboard');
        }

        try {
            $pageContext = $this->pageContext ?? new HrdPageContext(new RbacPermissionGate(DB::con()));
            $context = $pageContext
                ->forActor($actorId, $legacyLevel, $definition['route']);
            $payload = $this->pagePayload($request, $session);
        } catch (Throwable $exception) {
            error_log(sprintf('[HRD page] %s: %s', $exception::class, $exception->getMessage()));
            $context = [
                'navigation' => [],
                'activeRoute' => $definition['route'],
                'workspace' => 'hrd',
                'availableWorkspaces' => [],
            ];
            $payload = ['error' => 'Halaman HRD belum dapat dimuat. Silakan coba lagi.'];
            $status = 500;
        }

        $html = $blade->run($definition['view'], array_merge($payload, $context, [
            'data' => [
                'judul' => $definition['title'],
                'path' => $definition['view'],
                'link' => $definition['route'],
                'icon' => $definition['icon'],
                'induk' => 'HRD',
                'workspace' => 'hrd',
            ],
            'Request' => $request,
            'Session' => $session,
        ]));

        return HrdResponse::html($html, $status);
    }

    /** @param array<string, mixed> $definition @param array<string, mixed> $payload */
    protected function renderCustomPage(mixed $blade, array $session, array $definition, array $payload = [], int $status = 200): HrdResponse
    {
        if ($blade === null) {
            throw new \RuntimeException('Renderer halaman HRD tidak tersedia.');
        }

        $admin = SessionAdmin::fromSession($session);
        $actorId = $admin !== null ? (int)($admin->idAnggota ?? 0) : 0;
        $legacyLevel = $admin !== null ? (string)($admin->level ?? '') : '';
        $context = ($this->pageContext ?? new HrdPageContext(new RbacPermissionGate(DB::con())))
            ->forActor($actorId, $legacyLevel, (string)$definition['route']);

        $html = $blade->run((string)$definition['view'], array_merge($payload, $context, [
            'data' => [
                'judul' => (string)$definition['title'],
                'path' => (string)$definition['view'],
                'link' => (string)$definition['route'],
                'icon' => (string)$definition['icon'],
                'induk' => 'HRD',
                'workspace' => 'hrd',
            ],
            'Request' => null,
            'Session' => $session,
        ]));

        return HrdResponse::html($html, $status);
    }

    /** @return array<string, mixed> */
    final protected function input(mixed $request): array
    {
        return $this->requestNormalizer->input($request);
    }

    final protected function value(mixed $request, string $key): mixed
    {
        return $this->input($request)[$key] ?? null;
    }

    /** @param array<string, mixed>|mixed $session */
    final protected function actorId(mixed $session): int
    {
        $session = is_array($session) ? $session : $_SESSION;
        $admin = SessionAdmin::fromSession($session);

        return $admin !== null ? (int) ($admin->idAnggota ?? 0) : 0;
    }
}
