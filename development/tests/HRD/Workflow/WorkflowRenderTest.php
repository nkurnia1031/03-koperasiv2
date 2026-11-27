<?php

declare(strict_types=1);

namespace Tests\HRD\Workflow;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdPageContext;
use eftec\bladeone\BladeOne;
use PHPUnit\Framework\TestCase;

final class WorkflowRenderTest extends TestCase
{
    private string $cacheDirectory;

    protected function setUp(): void
    {
        $this->cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrd-workflow-' . bin2hex(random_bytes(5));
        mkdir($this->cacheDirectory, 0777, true);
        $GLOBALS['msg'] = new class { public function display(): string { return ''; } };
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->cacheDirectory);
        unset($GLOBALS['msg']);
    }

    public function testApprovalPageRendersHtmlWithWorkflowNavigation(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return true; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $controller = new class(new HrdPageContext($gate)) extends HrdController {
            protected function pageDefinition(): array
            {
                return ['title' => 'Approval HRD', 'view' => 'Pages.HRD.Workflow.Inbox', 'route' => 'HRD-Approval', 'icon' => 'fa fa-check-circle'];
            }

            protected function pagePayload(mixed $request, array $session): array
            {
                return ['inbox' => [], 'notifications' => [], 'canDecide' => true];
            }
        };
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);
        $html = (string) $controller->Index(null, ['admin' => (object) ['idAnggota' => 0, 'level' => 'Admin', 'nama' => 'Admin']], $blade)->body();

        self::assertStringContainsString('Approval HRD', $html);
        self::assertStringContainsString('Tidak ada approval yang menunggu tindakan', $html);
        self::assertStringContainsString('HRD-Approval-Decide', $html);
        self::assertStringNotContainsString($this->cacheDirectory, $html);
    }

    public function testPayrollInboxLinksToRevisionReviewWithoutDirectDecisionActions(): void
    {
        $html = $this->renderInbox([(object) [
            'id' => 21,
            'entity_type' => 'payroll_period',
            'entity_id' => 3,
            'status' => 'in_progress',
            'requester_id' => 9,
            'requester_name' => 'Pemohon Uji',
            'action_label' => 'Pimpinan',
            'approver_role_code' => 'pimpinan',
            'submitted_at' => '2026-11-27 10:00:00',
        ]]);

        self::assertStringContainsString('href="HRD-Payroll-Review?period_id=3"', $html);
        self::assertStringContainsString('Review payroll', $html);
        self::assertStringNotContainsString('data-id="21" data-decision="approved"', $html);
        self::assertStringNotContainsString('data-id="21" data-decision="returned"', $html);
    }

    /** @param list<object> $inbox */
    private function renderInbox(array $inbox): string
    {
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);

        return $blade->run('Pages.HRD.Workflow.Inbox', [
            'inbox' => $inbox,
            'notifications' => [],
            'data' => ['judul' => 'Approval HRD', 'path' => 'Pages.HRD.Workflow.Inbox', 'link' => 'HRD-Approval', 'icon' => 'fa fa-check-circle', 'induk' => 'HRD', 'workspace' => 'hrd'],
            'navigation' => [],
            'activeRoute' => 'HRD-Approval',
            'workspace' => 'hrd',
            'availableWorkspaces' => [],
            'Session' => [],
            'Request' => null,
        ]);
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) return;
        foreach (scandir($directory) ?: [] as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $directory . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($directory);
    }
}
