<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip Settlement - {{ $trip->trip_number }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 14px; margin: 40px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; }
        .title { font-size: 24px; font-weight: bold; margin: 0; }
        .subtitle { font-size: 16px; margin: 5px 0 0 0; color: #666; }
        .info-table, .expense-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .info-table td { padding: 5px; }
        .info-table td:first-child { font-weight: bold; width: 150px; }
        .expense-table th, .expense-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .expense-table th { background-color: #f5f5f5; font-weight: bold; }
        .text-right { text-align: right !important; }
        .footer { margin-top: 50px; text-align: left; font-size: 12px; color: #777; border-top: 1px solid #eee; padding-top: 10px; }
        .status-badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 12px; }
        .status-verified { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        @media print {
            body { margin: 0; }
            button { display: none; }
        }
    </style>
</head>
<body>
    <button onclick="window.print()" style="margin-bottom: 20px; padding: 8px 16px; cursor: pointer;">Cetak (Print to PDF)</button>

    <div class="header">
        <h1 class="title">TRIP SETTLEMENT</h1>
        <p class="subtitle">{{ $trip->trip_number }}</p>
    </div>

    <table class="info-table">
        <tr><td>Nama Karyawan</td><td>: {{ $employee->nama??'-' }} ({{ $employee->nik??'-' }})</td></tr>
        <tr><td>Nama Dinas</td><td>: {{ $trip->trip_name ?? '-' }}</td></tr>
        <tr><td>Tanggal Perjalanan</td><td>: {{ date('d M Y', strtotime($trip->start_date)) }} - {{ date('d M Y', strtotime($trip->end_date)) }}</td></tr>
        <tr><td>Tujuan</td><td>: {{ $trip->purpose }}</td></tr>
        <tr><td>Rute</td><td>: {{ $trip->origin }} &rarr; {{ $trip->destination }}</td></tr>
        <tr><td>Status Verifikasi</td><td>: <span class="status-badge {{ $settlement->status === 'verified' ? 'status-verified' : '' }}">{{ strtoupper($settlement->status) }}</span></td></tr>
    </table>

    @if(!empty($costPlans))
    <h3>Komponen Klaim Manual Admin</h3>
    <table class="expense-table">
        <thead>
            <tr>
                <th>Komponen</th>
                <th>Keterangan</th>
                <th class="text-right">Nominal (IDR)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($costPlans as $cost)
            <tr>
                <td>{{ $cost->expense_type }}</td>
                <td>{{ $cost->description ?? '-' }}</td>
                <td class="text-right">{{ number_format($cost->planned_amount, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <table class="expense-table">
        <thead>
            <tr>
                <th>Jenis Biaya</th>
                <th>Keterangan</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Unit Price (IDR)</th>
                <th class="text-right">Total (IDR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($expenses as $exp)
            <tr>
                <td>{{ $exp->expense_type }}</td>
                <td>{{ $exp->description ?? '-' }}</td>
                <td class="text-right">{{ number_format($exp->quantity, 2, ',', '.') }}</td>
                <td class="text-right">{{ number_format($exp->unit_amount, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($exp->total_amount, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="text-center">Tidak ada rincian biaya.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4" class="text-right">Total Biaya (A)</th>
                <th class="text-right">{{ number_format($settlement->total_expense, 0, ',', '.') }}</th>
            </tr>
            <tr>
                <th colspan="4" class="text-right">Uang Muka Diterima (B)</th>
                <th class="text-right">{{ number_format($settlement->advance_amount, 0, ',', '.') }}</th>
            </tr>
            @if($settlement->payable_to_employee > 0)
            <tr>
                <th colspan="4" class="text-right">Dibayar ke Karyawan (A - B)</th>
                <th class="text-right">{{ number_format($settlement->payable_to_employee, 0, ',', '.') }}</th>
            </tr>
            @elseif($settlement->refundable_by_employee > 0)
            <tr>
                <th colspan="4" class="text-right">Dikembalikan Karyawan (B - A)</th>
                <th class="text-right">{{ number_format($settlement->refundable_by_employee, 0, ',', '.') }}</th>
            </tr>
            @else
            <tr>
                <th colspan="4" class="text-right">Selisih</th>
                <th class="text-right">0</th>
            </tr>
            @endif
        </tfoot>
    </table>

    <div class="footer">
        <p>Dicetak pada: {{ date('d M Y H:i:s') }}</p>
        <p>Dokumen ini dihasilkan secara otomatis oleh sistem HRIS KJPPT dan sah tanpa tanda tangan basah bila status Verified.</p>
    </div>
</body>
</html>
