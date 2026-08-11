@extends('Layout.html')

@section('css')
<style>
    .hrd-employee-page .ess-action { border-color: var(--kj-color-border, #d9e2e1) !important; min-height: 128px; transition: transform .15s ease, box-shadow .15s ease; }
    .ess-action:hover, .ess-action:focus-within { transform: translateY(-2px); box-shadow: 0 .5rem 1rem rgba(32, 52, 81, .12) !important; }
    .hrd-employee-page .ess-icon { width: 2.5rem; height: 2.5rem; display: inline-flex; align-items: center; justify-content: center; border-radius: .75rem; background: var(--kj-color-info-soft, #e7f4f6); color: var(--kj-color-info, #2d8f9c); }
    .hrd-employee-page .ess-status-card { border-left: 3px solid var(--kj-color-info, #2d8f9c) !important; }
    @media (max-width: 575.98px) { .hrd-employee-page .ess-action { min-height: 112px; } .ess-quick-action { font-size: .92rem; } }
</style>
@endsection

@section('isi')
<div class="kj-page hrd-employee-page">
@php
    $employee = $ess['employee'] ?? null;
    $today = $ess['today'] ?? null;
    $requests = $ess['requestCounts'] ?? ['leave' => 0, 'overtime' => 0, 'trip' => 0];
    $notifications = $ess['notifications'] ?? [];
    $approvals = $ess['approvals'] ?? [];
    $quickActions = [
        ['route' => 'HRD-Absensi', 'icon' => 'fa fa-clock', 'label' => 'Absensi', 'description' => 'Check-in atau check-out dengan webcam dan lokasi perangkat.'],
        ['route' => 'HRD-Leave', 'icon' => 'fa fa-calendar-minus', 'label' => 'Cuti & Izin', 'description' => 'Ajukan dan lihat status cuti atau izin Anda.'],
        ['route' => 'HRD-Overtime', 'icon' => 'fa fa-business-time', 'label' => 'Lembur', 'description' => 'Ajukan lembur berdasarkan bukti absensi.'],
        ['route' => 'HRD-BusinessTrip', 'icon' => 'fa fa-route', 'label' => 'Perjalanan Dinas', 'description' => 'Ajukan perjalanan dan settlement pribadi.'],
    ];
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
    <div><span class="text-uppercase text-info small font-weight-bold">Employee Self Service</span><h2 class="mb-1">Beranda Saya</h2><p class="text-muted mb-0">Akses cepat data dan pengajuan pribadi Anda.</p></div>
    <a href="HRD-Notifikasi" class="btn btn-outline-info btn-sm mt-2"><i class="fa fa-bell mr-1"></i>{{ count($notifications) }} notifikasi baru</a>
</div>

@if (!$employee)
<div class="alert alert-warning shadow-sm" role="alert"><strong>Profil karyawan aktif belum tersedia.</strong><br>Data pribadi HRIS belum dapat ditampilkan. Hubungi admin HRD untuk menghubungkan atau mengaktifkan profil kerja Anda.</div>
@else
<div class="card border-0 shadow-sm mb-4"><div class="card-body d-flex flex-wrap align-items-center justify-content-between"><div><div class="h5 mb-1">Hai, {{ $employee->nama }}</div><div class="text-muted small">{{ $employee->employee_number }} · {{ $employee->position_name ?: 'Jabatan belum ditetapkan' }} · {{ $employee->department_name ?: 'Unit belum ditetapkan' }}</div></div><div class="text-sm-right mt-2 mt-sm-0"><span class="badge badge-light border text-capitalize px-2 py-1">{{ str_replace('_', ' ', $employee->employment_type) }}</span><div class="small text-muted mt-1">Jadwal: {{ $employee->schedule_name ?: 'Belum ditetapkan' }}</div></div></div></div>

<div class="row mb-2">
    <div class="col-6 col-lg-3 mb-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="small text-muted">ABSENSI HARI INI</div><strong class="d-block mt-1">{{ $today?->check_in_at ? 'Sudah masuk' : 'Belum masuk' }}</strong><small class="text-muted">{{ $today?->check_in_at ? date('H:i', strtotime($today->check_in_at)) : 'Gunakan kamera & GPS' }}</small></div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="small text-muted">CUTI / IZIN AKTIF</div><strong class="d-block mt-1">{{ (int) $requests['leave'] }}</strong><small class="text-muted">pengajuan berjalan</small></div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="small text-muted">LEMBUR AKTIF</div><strong class="d-block mt-1">{{ (int) $requests['overtime'] }}</strong><small class="text-muted">pengajuan berjalan</small></div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="small text-muted">DINAS AKTIF</div><strong class="d-block mt-1">{{ (int) $requests['trip'] }}</strong><small class="text-muted">pengajuan berjalan</small></div></div></div>
</div>

<h5 class="mb-3">Aksi cepat</h5>
<div class="row">
@foreach ($quickActions as $action)
@php $route = $action['route']; $icon = $action['icon']; $label = $action['label']; $description = $action['description']; @endphp
<div class="col-6 col-lg-3 mb-3"><a class="card border-0 shadow-sm ess-action text-decoration-none text-dark" href="{{ $route }}"><div class="card-body"><span class="ess-icon mb-3"><i class="{{ $icon }}"></i></span><strong class="d-block ess-quick-action">{{ $label }}</strong><small class="text-muted d-none d-sm-block mt-1">{{ $description }}</small></div></a></div>
@endforeach
</div>

<div class="row mt-1">
    <div class="col-lg-6 mb-4"><div class="card shadow-sm border-0 h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Saldo cuti</strong><a href="HRD-Leave" class="small">Lihat pengajuan</a></div><div class="list-group list-group-flush">@forelse ($ess['leaveBalances'] ?? [] as $balance)<div class="list-group-item d-flex justify-content-between"><span>{{ $balance->name }}</span><strong>{{ rtrim(rtrim(number_format((float) $balance->available, 2, ',', '.'), '0'), ',') }} hari</strong></div>@empty<div class="list-group-item text-muted">Saldo belum ditetapkan untuk tahun ini.</div>@endforelse</div></div></div>
    <div class="col-lg-6 mb-4"><div class="card shadow-sm border-0 h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Approval dan notifikasi</strong><a href="HRD-Notifikasi" class="small">Lihat semua</a></div><div class="list-group list-group-flush">@forelse (array_merge($approvals, $notifications) as $item)<div class="list-group-item"><strong class="d-block">{{ $item->action_label ?? $item->title ?? 'Pembaruan HRIS' }}</strong><small class="text-muted">{{ $item->message ?? (($item->entity_type ?? 'Pengajuan') . ' menunggu tindakan Anda') }}</small></div>@empty<div class="list-group-item text-muted">Tidak ada approval atau notifikasi baru.</div>@endforelse</div></div></div>
</div>

<div class="card border-0 shadow-sm"><div class="card-body d-flex flex-wrap justify-content-between align-items-center"><div><strong>Slip gaji pribadi</strong><div class="small text-muted">{{ !empty($ess['payroll']) ? 'Periode '.$ess['payroll']->period_code.' berstatus '.str_replace('_', ' ', $ess['payroll']->status).'.' : 'Belum ada payroll yang dapat ditampilkan.' }}</div></div><span class="badge badge-light border mt-2 mt-sm-0">Download slip akan tersedia setelah payroll difinalkan</span></div></div>
@endif
</div>
@endsection
