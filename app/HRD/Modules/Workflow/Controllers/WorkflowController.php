<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workflow\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdPageContext;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\SessionAdmin;

final class WorkflowController extends HrdController
{
    protected function pageDefinition(): array
    {
        return ['title' => 'Approval HRD', 'view' => 'Pages.HRD.Workflow.Inbox', 'route' => 'HRD-Approval', 'icon' => 'fa fa-check-circle'];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        $service = $this->service();
        return ['inbox' => $service->inboxFor($this->actorId($session)), 'notifications' => $service->notifications($this->actorId($session), true)];
    }

    public function InboxApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success($this->service()->inboxFor($this->actorId($session)), 'Inbox approval berhasil dimuat.');
    }

    public function DetailApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success($this->service()->detail((int) ($this->value($request, 'request_id') ?? 0)), 'Detail approval berhasil dimuat.');
    }

    public function submit(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $id = $this->service()->submit((string) ($input['entity_type'] ?? ''), (int) ($input['entity_id'] ?? 0), $this->actorId($session));
        return (new JsonResponder())->success(['request_id' => $id], 'Pengajuan approval berhasil dikirim.');
    }

    public function decide(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $this->service()->decide((int) ($input['request_id'] ?? 0), $this->actorId($session), (string) ($input['decision'] ?? ''), $input['note'] ?? null);
        return (new JsonResponder())->success(null, 'Keputusan approval berhasil disimpan.');
    }

    public function notificationsApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $unread = filter_var($this->value($request, 'unread') ?? false, FILTER_VALIDATE_BOOLEAN);
        return (new JsonResponder())->success($this->service()->notifications($this->actorId($session), $unread), 'Notifikasi berhasil dimuat.');
    }

    public function readNotification(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $this->service()->markNotificationRead((int) ($this->value($request, 'notification_id') ?? 0), $this->actorId($session));
        return (new JsonResponder())->success(null, 'Notifikasi ditandai sudah dibaca.');
    }

    public function NotificationsPage(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        if ($blade === null) throw new \RuntimeException('Renderer notifikasi tidak tersedia.');
        $session = is_array($session) ? $session : $_SESSION;
        $admin = SessionAdmin::fromSession($session);
        $context = (new HrdPageContext(new RbacPermissionGate(DB::con())))->forActor(
            $this->actorId($session),
            (string) ($admin->level ?? ''),
            'HRD-Notifikasi'
        );
        return HrdResponse::html($blade->run('Pages.HRD.Workflow.Notifications', [
            'notifications' => $this->service()->notifications($this->actorId($session)),
            'data' => ['judul' => 'Notifikasi', 'path' => 'Pages.HRD.Workflow.Notifications', 'link' => 'HRD-Notifikasi', 'icon' => 'fa fa-bell', 'induk' => 'HRD', 'workspace' => 'hrd'],
            'Request' => $request, 'Session' => $session,
            ...$context,
        ]));
    }

    private function service(): WorkflowService
    {
        $db = DB::con();
        return WorkflowServiceFactory::make($db);
    }
}
