<?php

declare(strict_types=1);

namespace app\HRD\Modules\ESS\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Modules\ESS\Repositories\EssRepository;
use app\HRD\Modules\ESS\Services\EmployeeSelfServiceFacade;
use app\HRD\Modules\Workflow\Repositories\WorkflowRepository;
use app\HRD\Support\JsonResponder;

final class EssController extends HrdController
{
    protected function pageDefinition(): array
    {
        return ['title' => 'Beranda Saya', 'view' => 'Pages.HRD.ESS.Index', 'route' => 'HRD-ESS', 'icon' => 'fa fa-home'];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        return ['ess' => $this->facade()->home($this->actorId($session))];
    }

    public function StatusApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success(
            $this->facade()->home($this->actorId($session)),
            'Ringkasan beranda pribadi berhasil dimuat.'
        );
    }

    private function facade(): EmployeeSelfServiceFacade
    {
        $db = DB::con();
        return new EmployeeSelfServiceFacade(new EssRepository($db), new WorkflowRepository($db));
    }
}
