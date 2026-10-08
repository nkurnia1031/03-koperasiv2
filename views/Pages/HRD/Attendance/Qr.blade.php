<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Absensi KJ-PPT</title>
    <style>
        body { margin: 0; padding: 32px; background: #f4f7f9; color: #183153; font-family: Arial, sans-serif; }
        h1 { margin: 0 0 22px; text-align: center; }
        .sheet { width: min(100%, 420px); margin: 0 auto; padding: 28px; border-radius: 16px; background: #fff; box-shadow: 0 8px 25px #0002; text-align: center; }
        .qr { display: flex; justify-content: center; margin: 24px 0; }
        .note { color: #667; font-size: 14px; line-height: 1.5; }
        .actions { margin: 20px auto; text-align: center; }
        .actions button { padding: 10px 20px; border: 0; border-radius: 6px; background: #17a2b8; color: #fff; cursor: pointer; }
        @media print { body { padding: 0; background: #fff; } .actions { display: none; } .sheet { box-shadow: none; border: 1px solid #ccc; } }
    </style>
</head>
<body>
    <h1>QR Absensi KJ-PPT</h1>
    <div class="actions"><button type="button" onclick="window.print()">Cetak QR</button></div>
    <main class="sheet">
        <h2>ABSENSI KARYAWAN</h2>
        <p class="note">Pindai QR ini untuk membuka halaman absensi. Sistem menentukan Masuk atau Pulang dari status absensi Anda.</p>
        <div id="qrAttendance" class="qr" aria-label="QR untuk membuka halaman absensi"></div>
    </main>
    <script src="assets/mine/qrcode.min.js"></script>
    <script>
        const attendanceUrl = new URL('HRD-Absensi?via=qr', window.location.href).href;
        new QRCode(document.getElementById('qrAttendance'), { text: attendanceUrl, width: 260, height: 260 });
    </script>
</body>
</html>
