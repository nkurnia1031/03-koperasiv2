@php
    $record = $record ?? (object) [];
    $approvalDecisions = $approvalDecisions ?? [];
    $selectedCodes = json_decode((string) ($record->justification_codes ?? '[]'), true) ?: [];
    $selectedCodes = array_values(array_unique(array_map(static fn ($code): string => strtolower(trim((string) $code)), is_array($selectedCodes) ? $selectedCodes : [])));
    $justificationItems = [];
    $knownCodes = [];
    foreach (($justifications ?? []) as $item) {
        $code = strtolower(trim((string) ($item->code ?? '')));
        if ($code === '') continue;
        $justificationItems[] = $item;
        $knownCodes[$code] = true;
    }
    foreach ($selectedCodes as $code) {
        if (!isset($knownCodes[$code])) {
            $justificationItems[] = (object) ['code' => $code, 'label' => $code, 'active' => 1];
        }
    }
    $weekdays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $formatDay = static function ($value) use ($weekdays): string {
        $timestamp = strtotime((string) $value);
        return $timestamp ? $weekdays[(int) date('w', $timestamp)] . ', ' . date('d/m/Y', $timestamp) : '-';
    };
    $formatDateTime = static function ($value): string {
        $timestamp = strtotime((string) $value);
        return $timestamp ? date('d/m/Y H:i', $timestamp) : '-';
    };
    $formatTime = static function ($value): string {
        $timestamp = strtotime((string) $value);
        return $timestamp ? date('H:i:s', $timestamp) : '-';
    };
    $formatHours = static function ($minutes): string {
        $value = number_format((float) $minutes / 60, 2, ',', '.');
        return rtrim(rtrim($value, '0'), ',') ?: '0';
    };
    $decisionLabels = ['approved' => 'Disetujui', 'rejected' => 'Ditolak', 'returned' => 'Dikembalikan'];
    $lastDecision = $approvalDecisions ? $approvalDecisions[count($approvalDecisions) - 1] : null;
    $employeeNumber = (string) ($record->employee_number ?? $record->nomorPekerja ?? $record->nopek ?? '-');
    $workUnit = implode(' / ', array_values(array_filter([
        (string) ($record->department_name ?? ''),
        (string) ($record->position_name ?? ''),
        (string) ($record->grade_name ?? ''),
    ]))) ?: '-';
    $workDescription = trim(implode(' - ', array_values(array_filter([
        (string) ($record->project ?? ''),
        (string) ($record->reason ?? ''),
    ]))) ?: '-');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} - {{ $record->request_number ?? '-' }}</title>
    <style>
        @page { size: A4; margin: 14mm 16mm; }
        :root { --ink: #111827; --muted: #4b5563; --line: #1f2937; --soft-line: #d1d5db; }
        * { box-sizing: border-box; }
        body { margin: 0; color: var(--ink); background: #fff; font-family: Arial, Helvetica, sans-serif; font-size: 11px; line-height: 1.35; }
        .toolbar { display: flex; justify-content: flex-end; margin: 0 auto 14px; max-width: 900px; }
        .print-button { border: 0; border-radius: 5px; background: #2d9fb0; color: #fff; padding: 8px 14px; cursor: pointer; font-size: 12px; }
        .letter { max-width: 900px; margin: 0 auto; }
        .letterhead { margin: -12px 0 4px; font-family: 'Times New Roman', Times, serif; }
        .letterhead > div { zoom: 100% !important; }
        .letterhead .row { display: flex; flex-wrap: wrap; margin: 0; }
        .letterhead .col-12 { flex: 0 0 100%; max-width: 100%; width: 100%; padding: 0; }
        .letterhead .d-flex { display: flex; }
        .letterhead .align-items-end { align-items: flex-end; }
        .letterhead .justify-content-between { justify-content: space-between; }
        .letterhead .justify-content-center { justify-content: center; }
        .letterhead .text-center { text-align: center; }
        .letterhead .py-2 { padding-top: 7px !important; padding-bottom: 7px !important; }
        .letterhead .pb-4 { padding-bottom: 10px !important; }
        .letterhead .my-2 { margin-top: 7px !important; margin-bottom: 7px !important; }
        .letterhead img { height: auto !important; max-height: 78px; width: auto; }
        .letterhead p { margin: 0; }
        .letterhead a { color: inherit; text-decoration: none; }
        .document-heading { text-align: center; border-top: 2px solid var(--line); border-bottom: 2px solid var(--line); padding: 8px 0 7px; margin: 8px 0 15px; }
        .document-heading h1 { margin: 0; font-family: 'Times New Roman', Times, serif; font-size: 17px; letter-spacing: .02em; text-transform: uppercase; }
        .document-heading p { margin: 3px 0 0; font-size: 11px; }
        .intro { margin: 0 0 8px; }
        .data-table, .approval-table { width: 100%; border-collapse: collapse; }
        .data-table td { padding: 2px 4px; vertical-align: top; }
        .data-table td:first-child { width: 27%; font-weight: 600; }
        .data-table td:nth-child(2) { width: 3%; text-align: center; }
        .section-title { margin: 15px 0 6px; padding-bottom: 3px; border-bottom: 1px solid var(--line); font-size: 12px; text-transform: uppercase; letter-spacing: .03em; }
        .justification-note { margin: 0 0 5px; }
        .justification-list { margin: 0 0 12px; padding-left: 25px; }
        .justification-list li { padding: 1px 0; }
        .justification-list li.not-selected { text-decoration: line-through; color: #4b5563; }
        .justification-list li.selected { font-weight: 600; }
        .approval-table { margin-top: 4px; }
        .approval-table th, .approval-table td { border: 1px solid var(--soft-line); padding: 5px 6px; text-align: left; vertical-align: top; }
        .approval-table th { background: #f3f4f6; font-size: 10px; }
        .status { display: inline-block; font-weight: 700; text-transform: uppercase; }
        .muted { color: var(--muted); }
        .signature-grid { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 30px; page-break-inside: avoid; }
        .signature-card { flex: 1 1 30%; min-width: 150px; min-height: 92px; text-align: center; }
        .signature-card .label { font-weight: 600; }
        .signature-card .space { height: 48px; }
        .signature-card strong { display: block; }
        .signature-card small { display: block; color: var(--muted); }
        .footer { margin-top: 18px; padding-top: 6px; border-top: 1px solid var(--soft-line); color: var(--muted); font-size: 9px; font-style: italic; }
        @media print { body { font-size: 10.5px; } .toolbar { display: none; } .letter { max-width: none; } }
    </style>
</head>
<body>
    <div class="toolbar"><button class="print-button" onclick="window.print()">Cetak surat</button></div>
    <main class="letter">
        <div class="letterhead">@include('Komponen.Kop')</div>

        <div class="document-heading">
            <h1>Surat Perintah Kerja Lembur (SPKL)</h1>
            <p>No. {{ $record->request_number ?? '-' }}</p>
        </div>

        <p class="intro">Memerintahkan untuk bekerja lembur kepada:</p>
        <table class="data-table">
            <tr><td>Nama</td><td>:</td><td>{{ $record->nama ?? '-' }}</td></tr>
            <tr><td>No. Pekerja</td><td>:</td><td>{{ $employeeNumber }}</td></tr>
            <tr><td>Bagian / Fungsi</td><td>:</td><td>{{ $workUnit }}</td></tr>
            <tr><td>Hari / Tanggal</td><td>:</td><td>{{ $formatDay($record->work_date ?? '') }}</td></tr>
            <tr><td>Jam Lembur</td><td>:</td><td>{{ $formatTime($record->planned_start ?? '') }} - {{ $formatTime($record->planned_end ?? '') }}</td></tr>
            <tr><td>Pekerjaan</td><td>:</td><td>{{ $workDescription }}</td></tr>
            <tr><td>Realisasi Jam Lembur</td><td>:</td><td>{{ $formatHours($record->eligible_minutes ?? $record->actual_minutes ?? 0) }} jam ({{ number_format((float) ($record->eligible_minutes ?? $record->actual_minutes ?? 0), 0, ',', '.') }} menit)</td></tr>
            <tr><td>Akumulasi Jam Lembur</td><td>:</td><td>{{ $formatHours($record->monthly_overtime_minutes ?? 0) }} jam <span class="muted">(bulan berjalan sampai tanggal lembur)</span></td></tr>
            <tr><td>Diajukan pada</td><td>:</td><td>{{ $formatDateTime($record->approval_submitted_at ?? $record->submitted_at ?? '') }}</td></tr>
            <tr><td>Status</td><td>:</td><td><span class="status">{{ strtoupper((string) ($record->status ?? '-')) }}</span>@if(!empty($record->current_action_label)) <span class="muted">— {{ $record->current_action_label }}</span>@endif</td></tr>
        </table>

        <h2 class="section-title">Justifikasi lembur</h2>
        <p class="justification-note">Pekerjaan yang dilakukan harus memenuhi sekurang-kurangnya salah satu syarat kerja lembur berikut. Justifikasi yang tidak dipilih dicoret.</p>
        <ol class="justification-list" type="a">
            @forelse($justificationItems as $item)
                @php $code = strtolower(trim((string) ($item->code ?? ''))); $selected = in_array($code, $selectedCodes, true); @endphp
                <li class="{{ $selected ? 'selected' : 'not-selected' }}">{{ $item->label ?? $code }}</li>
            @empty
                <li class="selected">{{ $record->reason ?? '-' }}</li>
            @endforelse
        </ol>

        <h2 class="section-title">Riwayat persetujuan</h2>
        <table class="approval-table">
            <thead><tr><th>Langkah</th><th>Keputusan</th><th>Oleh</th><th>Waktu</th></tr></thead>
            <tbody>
                @forelse($approvalDecisions as $decision)
                    @php $decisionCode = strtolower((string) ($decision->decision ?? '')); @endphp
                    <tr><td>{{ $decision->action_label ?? $decision->approver_role_code ?? '-' }}</td><td>{{ $decisionLabels[$decisionCode] ?? strtoupper($decisionCode ?: '-') }}</td><td>{{ $decision->actor_name ?? '-' }}</td><td>{{ $formatDateTime($decision->decided_at ?? '') }}</td></tr>
                @empty
                    <tr><td colspan="4" class="muted">Belum ada keputusan approval. Menunggu: {{ $record->current_action_label ?? 'langkah berikutnya' }}.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="signature-grid">
            <div class="signature-card"><div class="label">Dibuat oleh</div><div class="space"></div><strong>{{ $record->nama ?? '-' }}</strong><small>Karyawan / pengaju</small></div>
            @if($lastDecision)
                <div class="signature-card"><div class="label">Approval terakhir</div><div class="space"></div><strong>{{ $lastDecision->actor_name ?? '-' }}</strong><small>{{ $decisionLabels[strtolower((string) ($lastDecision->decision ?? ''))] ?? strtoupper((string) ($lastDecision->decision ?? '-')) }} · {{ $formatDateTime($lastDecision->decided_at ?? '') }}</small></div>
            @else
                <div class="signature-card"><div class="label">Approval berikutnya</div><div class="space"></div><strong>{{ $record->current_action_label ?? '-' }}</strong><small>{{ $record->current_approver_role_code ?? 'Menunggu approver' }}</small></div>
            @endif
            <div class="signature-card"><div class="label">Nilai lembur</div><div class="space"></div><strong>Rp {{ number_format((float) ($record->amount ?? 0), 0, ',', '.') }}</strong><small>Data dari kalkulasi HRIS</small></div>
        </div>

        <div class="footer">Dokumen ini dibuat dari sistem HRIS Koperasi Jasa Pekerja Putri Tujuh. Riwayat approval dan justifikasi mengikuti data pengajuan.</div>
    </main>
</body>
</html>
