<?php

declare(strict_types=1);

namespace app\HRD\Modules\Reporting\Controllers;

use app\DB;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\Reporting\Repositories\DashboardRepository;
use app\HRD\Modules\Reporting\Services\XlsxReportBuilder;
use app\HRD\Support\JsonResponder;

final class ReportingController extends HrdController
{
    protected function pageDefinition(): array
    {
        return ['title' => 'Dashboard & Laporan HRD', 'view' => 'Pages.HRD.Reporting.Index', 'route' => 'HRD-Reporting', 'icon' => 'fa fa-chart-bar'];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        $date = date('Y-m-d');
        return ['summary' => $this->repository()->summary($date), 'reportDate' => $date];
    }

    public function AttendanceApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        [$from, $to] = $this->period($request);
        return (new JsonResponder())->success([
            'rows' => $this->repository()->attendance($from, $to),
            'filters' => ['from' => $from, 'to' => $to],
        ], 'Laporan absensi berhasil dimuat.');
    }

    public function AttendanceExport(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        [$from, $to] = $this->period($request);
        $rows = array_map(static fn (object $row): array => [
            $row->work_date,
            $row->employee_number,
            $row->nama,
            $row->check_in_at,
            $row->check_out_at,
            (int) $row->late_minutes,
            (int) $row->early_leave_minutes,
            $row->status,
            $row->validity_status ?? 'accepted',
        ], $this->repository()->attendance($from, $to, 1000));

        $content = (new XlsxReportBuilder())->build(
            'Laporan Absensi HRIS KJPPT',
            ['Dari' => $from, 'Sampai' => $to],
            ['Tanggal', 'Nomor Karyawan', 'Nama', 'Masuk', 'Pulang', 'Terlambat', 'Pulang Cepat', 'Status', 'Keabsahan'],
            $rows
        );

        return HrdResponse::file(
            $content,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            "laporan-absensi-{$from}-{$to}.xlsx"
        );
    }

    /** @return array{0:string,1:string} */
    private function period(mixed $request): array
    {
        $input = $this->input($request);
        $from = $this->date((string) ($input['from'] ?? date('Y-m-01')));
        $to = $this->date((string) ($input['to'] ?? date('Y-m-d')));
        if (!$from || !$to || $to < $from || strtotime($to) - strtotime($from) > 93 * 86400) {
            throw new HrValidationException('Periode laporan absensi maksimal 93 hari.');
        }
        return [$from, $to];
    }

    private function repository(): DashboardRepository
    {
        return new DashboardRepository(DB::con());
    }

    private function date(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
            && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))
            ? $value
            : null;
    }
}
