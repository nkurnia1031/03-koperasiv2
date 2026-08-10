<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} - {{ $record->request_number }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 12px; color: #333; line-height: 1.5; padding: 20px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .header h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .header p { margin: 5px 0 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid #999; }
        th, td { padding: 8px; text-align: left; }
        th { background-color: #f4f4f4; width: 30%; }
        .signature-box { margin-top: 40px; text-align: center; }
        .signature-col { display: inline-block; width: 30%; margin: 0 1%; vertical-align: top; }
        .signature-space { height: 80px; }
        @media print {
            body { padding: 0; }
            button { display: none; }
        }
    </style>
</head>
<body>
    <button onclick="window.print()" style="margin-bottom: 20px; padding: 10px 20px; cursor: pointer;">Print PDF</button>

    <div class="header">
        <h1>SURAT PERINTAH KERJA LEMBUR</h1>
        <p>No: {{ $record->request_number }}</p>
    </div>

    <table>
        <tr>
            <th>Nomor Pekerja</th>
            <td>{{ $record->nopek }}</td>
        </tr>
        <tr>
            <th>Nama Pekerja</th>
            <td>{{ $record->nama }}</td>
        </tr>
        <tr>
            <th>Tanggal Lembur</th>
            <td>{{ date('d F Y', strtotime($record->work_date)) }}</td>
        </tr>
        <tr>
            <th>Waktu Rencana</th>
            <td>{{ date('H:i', strtotime($record->planned_start)) }} s/d {{ date('H:i', strtotime($record->planned_end)) }}</td>
        </tr>
        <tr>
            <th>Total Jam Lembur (Eligible)</th>
            <td>{{ round((float)($record->eligible_minutes ?? 0) / 60, 2) }} Jam ({{ $record->eligible_minutes }} menit)</td>
        </tr>
        <tr>
            <th>Pekerjaan / Justifikasi</th>
            <td>{{ $record->project ? '['.$record->project.'] ' : '' }}{{ $record->reason }}</td>
        </tr>
        <tr>
            <th>Status</th>
            <td>{{ strtoupper($record->status) }}</td>
        </tr>
        <tr>
            <th>Riwayat Persetujuan</th>
            <td>{{ $record->approvals ?: '-' }}</td>
        </tr>
    </table>

    <div class="signature-box">
        <div class="signature-col">
            <p>Dibuat Oleh,</p>
            <div class="signature-space"></div>
            <p><strong>{{ $record->nama }}</strong></p>
        </div>
        <div class="signature-col">
            <p>Mengetahui,</p>
            <div class="signature-space"></div>
            <p><strong>Manager / Pengawas</strong></p>
        </div>
        <div class="signature-col">
            <p>Disetujui,</p>
            <div class="signature-space"></div>
            <p><strong>Ketua KJPPT</strong></p>
        </div>
    </div>
</body>
</html>
