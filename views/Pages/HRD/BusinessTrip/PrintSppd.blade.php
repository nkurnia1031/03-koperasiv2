<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Perintah Perjalanan Dinas (SPPD) - {{ $trip->trip_number }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 14px; margin: 40px; color: #333; line-height: 1.5; }
        .header { text-align: center; margin-bottom: 40px; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .title { font-size: 20px; font-weight: bold; margin: 0; text-transform: uppercase; }
        .subtitle { font-size: 14px; margin: 5px 0 0 0; }
        .content { margin-bottom: 30px; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .info-table td { padding: 8px; vertical-align: top; }
        .info-table td:first-child { width: 30px; text-align: center; }
        .info-table td:nth-child(2) { width: 200px; font-weight: bold; }
        .signature-section { margin-top: 50px; width: 100%; }
        .signature-box { float: right; width: 300px; text-align: center; }
        .signature-line { margin-top: 80px; border-bottom: 1px solid #333; }
        .footer { clear: both; margin-top: 50px; text-align: center; font-size: 12px; color: #777; }
        @media print {
            body { margin: 0; }
            button { display: none; }
        }
    </style>
</head>
<body>
    <button onclick="window.print()" style="margin-bottom: 20px; padding: 8px 16px; cursor: pointer;">Cetak (Print to PDF)</button>

    <div class="header">
        <h1 class="title">SURAT PERINTAH PERJALANAN DINAS</h1>
        <p class="subtitle">Nomor: {{ $trip->trip_number }}</p>
    </div>

    <div class="content">
        <p>Yang bertanda tangan di bawah ini, memberikan perintah perjalanan dinas kepada:</p>

        <table class="info-table">
            <tr><td>1.</td><td>Nama</td><td>: {{ $employee->nama??'-' }}</td></tr>
            <tr><td>2.</td><td>NIK</td><td>: {{ $employee->nik??'-' }}</td></tr>
            <tr><td>3.</td><td>Nama Dinas</td><td>: {{ $trip->trip_name ?? '-' }}</td></tr>
            <tr><td>4.</td><td>Maksud Perjalanan Dinas</td><td>: {{ $trip->purpose }}</td></tr>
            <tr><td>5.</td><td>Kendaraan Darat</td><td>: {{ $trip->transport_land ?? '-' }}</td></tr>
            <tr><td>6.</td><td>Kendaraan Laut</td><td>: {{ $trip->transport_sea ?? '-' }}</td></tr>
            <tr><td>7.</td><td>Kendaraan Udara</td><td>: {{ $trip->transport_air ?? '-' }}</td></tr>
            <tr><td>8.</td><td>Hotel</td><td>: {{ $trip->hotel_plan ?? '-' }}</td></tr>
            <tr><td>9.</td><td>Tempat Berangkat</td><td>: {{ $trip->origin }}</td></tr>
            <tr><td>10.</td><td>Tempat Tujuan</td><td>: {{ $trip->destination }}</td></tr>
            <tr><td>11.</td><td>Lama Perjalanan Dinas</td><td>: {{ date('d M Y', strtotime($trip->start_date)) }} s/d {{ date('d M Y', strtotime($trip->end_date)) }}</td></tr>
        </table>

        @if(!empty($documents))
        <p><strong>Dokumen Perintah Dinas</strong></p>
        <ul>
            @foreach($documents as $document)
                <li>{{ basename($document->path) }}</li>
            @endforeach
        </ul>
        @endif

        <p>Demikian Surat Perintah Perjalanan Dinas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.</p>
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <p>Dikeluarkan pada tanggal: {{ date('d M Y', strtotime($trip->approved_at ?? $trip->created_at)) }}</p>
            <p>Disetujui Oleh,</p>
            <div class="signature-line"></div>
            <p>( Sistem HRIS )</p>
        </div>
    </div>

    <div class="footer">
        <p>Dokumen ini dihasilkan secara otomatis oleh sistem HRIS KJPPT dan sah.</p>
    </div>
</body>
</html>
