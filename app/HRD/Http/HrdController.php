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
        $workspace = ($definition['workspace'] ?? 'hrd') === 'cooperative' ? 'cooperative' : 'hrd';
        $admin = SessionAdmin::fromSession($session);
        $actorId = $admin !== null ? (int) ($admin->idAnggota ?? 0) : 0;
        $status = 200;
        $debugStage = 'page_context';
        $debugRequestId = $this->startPayrollUatPageDebug();

        try {
            $this->recordPayrollUatPageStage($debugRequestId, 'page_context_start');
            if ($workspace === 'hrd') {
                $pageContext = $this->pageContext ?? new HrdPageContext(new RbacPermissionGate(DB::con()));
                $context = $pageContext->forActor($actorId, $definition['route']);
            } else {
                $context = [
                    'navigation' => [],
                    'activeRoute' => $definition['route'],
                    'workspace' => 'cooperative',
                    'availableWorkspaces' => [],
                ];
            }
            $this->recordPayrollUatPageStage($debugRequestId, 'page_context_complete');
            $debugStage = 'page_payload';
            $this->recordPayrollUatPageStage($debugRequestId, 'page_payload_start');
            $payload = $this->pagePayload($request, $session);
            $this->recordPayrollUatPageStage($debugRequestId, 'page_payload_complete');
        } catch (Throwable $exception) {
            $this->recordPayrollUatPageFailure($debugRequestId, $debugStage);
            HrdRuntime::recordSafeUatExceptionLocation($debugRequestId, $exception);
            error_log(sprintf('[HRD page] %s: %s', $exception::class, $exception->getMessage()));
            $context = [
                'navigation' => [],
                'activeRoute' => $definition['route'],
                'workspace' => $workspace,
                'availableWorkspaces' => [],
            ];
            $payload = ['error' => 'Halaman HRD belum dapat dimuat. Silakan coba lagi.'];
            $status = 500;
        }

        $this->recordPayrollUatPageStage($debugRequestId, 'view_render_start');
        $html = $blade->run($definition['view'], array_merge($payload, $context, [
            'data' => [
                'judul' => $definition['title'],
                'path' => $definition['view'],
                'link' => $definition['route'],
                'icon' => $definition['icon'],
                'induk' => $workspace === 'hrd' ? 'HRD' : 'Access',
                'workspace' => $workspace,
            ],
            'Request' => $request,
            'Session' => $session,
        ]));
        $this->recordPayrollUatPageStage($debugRequestId, 'view_render_complete');

        return HrdResponse::html($html, $status);
    }

    private function startPayrollUatPageDebug(): ?string
    {
        if (getenv('PAYROLL_UAT_CI') !== '1'
            || getenv('PAYROLL_UAT_PAGE_DEBUG') !== '1') {
            return null;
        }

        $requestId = $_SERVER['PAYROLL_UAT_PAGE_DEBUG_REQUEST_ID'] ?? null;

        return is_string($requestId) && preg_match('/^[a-f0-9]{16}$/D', $requestId) === 1
            ? $requestId
            : null;
    }

    private function recordPayrollUatPageStage(?string $requestId, string $stage): void
    {
        if ($requestId === null || !in_array($stage, [
            'page_context_start',
            'page_context_complete',
            'page_payload_start',
            'page_payload_complete',
            'view_render_start',
            'view_render_complete',
        ], true)) {
            return;
        }

        error_log('[DEBUG-P28B-20261127] request_id=' . $requestId . ' page_stage=' . $stage);
    }

    private function recordPayrollUatPageFailure(?string $requestId, string $stage): void
    {
        if ($requestId === null || !in_array($stage, ['page_context', 'page_payload'], true)) {
            return;
        }

        error_log('[DEBUG-P28B-20261127] request_id=' . $requestId . ' page_failure_stage=' . $stage);
    }

    /** @param array<string, mixed> $definition @param array<string, mixed> $payload */
    protected function renderCustomPage(mixed $blade, array $session, array $definition, array $payload = [], int $status = 200): HrdResponse
    {
        if ($blade === null) {
            throw new \RuntimeException('Renderer halaman HRD tidak tersedia.');
        }

        $admin = SessionAdmin::fromSession($session);
        $actorId = $admin !== null ? (int)($admin->idAnggota ?? 0) : 0;
        $context = ($this->pageContext ?? new HrdPageContext(new RbacPermissionGate(DB::con())))
            ->forActor($actorId, (string)$definition['route']);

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
