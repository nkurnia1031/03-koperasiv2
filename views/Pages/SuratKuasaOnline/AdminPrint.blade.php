<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pratinjau Surat Kuasa</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        html, body { min-height: 100%; margin: 0; }
        body { background: #eef0f3; color: #111; font-family: Arial, sans-serif; }
        .preview-stage { display: flex; justify-content: center; width: 100%; overflow: hidden; }
        .letter-sheet {
            flex: none;
            width: 210mm;
            min-height: 297mm;
            padding: 16mm 15mm;
            background: #fff;
            color: #111;
            font-family: Arial, sans-serif;
            font-size: 12pt;
            line-height: 1.5;
            transform-origin: top center;
            box-shadow: 0 2px 12px rgb(0 0 0 / 16%);
        }
        .letterhead { display: grid; grid-template-columns: 70px minmax(0, 1fr) 70px; align-items: center; gap: 12px; text-align: center; }
        .letterhead img { display: block; width: 83px; height: 83px; object-fit: contain; margin: auto; }
        .cooperative-name { white-space: pre-line; font-family: "Times New Roman", Times, serif; font-size: 24pt; font-weight: 700; line-height: 1.15; text-transform: uppercase; }
        .address-line { margin-top: 8px; padding: 5px 0; border-top: 2px solid #111; border-bottom: 2px solid #111; text-align: center; font-family: "Arial Narrow", Arial, sans-serif; font-size: 10pt; font-weight: 700; line-height: 1.25; }
        .address-line span { display: block; }
        .letter-heading { margin: 22px 0 0; text-align: center; }
        .letter-heading h1 { display: inline-block; margin: 0; padding: 0 24px 5px; border-bottom: 1px solid #111; font-size: 18pt; }
        .letter-number { margin: 5px 0 22px; text-align: center; font-size: 11pt; }
        .letter-body { white-space: pre-line; overflow-wrap: anywhere; text-align: justify; }
        .identity-table { width: 100%; margin: 16px 0; border-collapse: collapse; }
        .identity-table th { width: 25%; padding: 2px 0; text-align: left; font-weight: 700; }
        .identity-table td { padding: 2px 0; vertical-align: top; }
        .identity-table td:nth-child(2) { width: 3%; }
        .signature-block { width: 18rem; max-width: 100%; margin: 28px 0 0 auto; text-align: center; }
        .signature-image { display: block; width: 13rem; height: 5rem; object-fit: contain; margin: 6px auto; }
        .member-signature-name { padding-bottom: 2px; border-bottom: 1px solid #333; }
        .safe-error { margin: 16px; padding: 12px; background: #fff4d6; border: 1px solid #e6c867; border-radius: 4px; font: 14px/1.5 Arial, sans-serif; }
        @media print {
            html, body { width: auto; height: auto; min-height: 0; overflow: visible; background: #fff; }
            .preview-stage { display: block; width: auto; height: auto !important; overflow: visible !important; }
            .letter-sheet {
                width: 180mm !important;
                max-width: 100% !important;
                height: auto !important;
                min-height: 0 !important;
                max-height: none !important;
                margin: 0 auto !important;
                padding: 0 !important;
                overflow: visible !important;
                border: 0 !important;
                box-shadow: none !important;
                font-size: 12pt;
                line-height: 1.5;
                transform: none !important;
            }
            .letterhead,
            .address-line,
            .letter-heading,
            .identity-table,
            .signature-block { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    @if(!$letter)
        <main class="safe-error" role="alert">{{ $errorMessage }}</main>
    @else
        <main class="preview-stage" data-testid="admin-approved-letter">
            <article class="letter-sheet" data-testid="approved-letter">
                <header class="letterhead sk-letterhead">
                    @if(!empty($letter['letterhead']['left_logo']))
                        <img src="{{ $letter['letterhead']['left_logo'] }}" alt="Logo koperasi">
                    @else
                        <span aria-hidden="true"></span>
                    @endif
                    <div class="cooperative-name">{{ $letter['letterhead']['cooperative_name'] ?? '' }}</div>
                    @if(!empty($letter['letterhead']['right_logo']))
                        <img src="{{ $letter['letterhead']['right_logo'] }}" alt="Logo koperasi">
                    @else
                        <span aria-hidden="true"></span>
                    @endif
                </header>
                @if(!empty($letter['letterhead']['address_lines']))
                    <div class="address-line">
                    @foreach($letter['letterhead']['address_lines'] ?? [$letter['letterhead']['address_line']] as $addressLine)
                        <span>{{ $addressLine }}</span>
                    @endforeach
                    </div>
                @endif
                @if(!empty($letter['document']['letter_title']))
                    <div class="letter-heading">
                        <h1>{{ $letter['document']['letter_title'] }}</h1>
                    </div>
                @endif
                @if(!empty($letter['approval_no']))
                    <p class="letter-number" data-testid="approved-letter-number">
                        Nomor: <strong>{{ $letter['approval_no'] }}</strong>
                    </p>
                @endif

                <p class="letter-body" data-testid="approved-letter-body">{{ $letter['document']['letter_body'] ?? '' }}</p>
                <table class="identity-table">
                    <tbody>
                        <tr><th>Nama</th><td>:</td><td data-testid="approved-member-name">{{ $letter['member']['nama'] ?? '' }}</td></tr>
                        <tr><th>No. Anggota</th><td>:</td><td>{{ $letter['member']['noAnggota'] ?? '' }}</td></tr>
                        <tr><th>No. Pekerja</th><td>:</td><td>{{ $letter['member']['nomorPekerja'] ?? '' }}</td></tr>
                        <tr><th>Bagian/fungsi</th><td>:</td><td>{{ $letter['member']['bagian'] ?? '' }}</td></tr>
                        <tr><th>Alamat</th><td>:</td><td>{{ $letter['member']['alamat'] ?? '' }}</td></tr>
                    </tbody>
                </table>
                <div class="signature-block">
                    @if(!empty($letter['approved_at']))
                        <div>Dumai, {{ $letter['approved_at'] }}</div>
                    @endif
                    @if(!empty($letter['signature']))
                        <img class="signature-image" src="{{ $letter['signature'] }}" alt="Tanda tangan anggota">
                    @endif
                    <div class="member-signature-name">{{ $letter['member']['nama'] ?? '' }}</div>
                </div>
            </article>
        </main>
        <script>
            (() => {
                const stage = document.querySelector('.preview-stage');
                const sheet = document.querySelector('.letter-sheet');
                const fitSheet = () => {
                    if (!stage || !sheet || window.matchMedia('print').matches) return;
                    const availableWidth = Math.max(0, stage.clientWidth - 16);
                    const scale = Math.min(1, availableWidth / sheet.offsetWidth);
                    sheet.style.transform = `scale(${scale})`;
                    stage.style.height = `${Math.ceil(sheet.scrollHeight * scale)}px`;
                };
                window.addEventListener('resize', fitSheet);
                window.addEventListener('load', fitSheet, { once: true });
                if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitSheet);
                fitSheet();
            })();
        </script>
    @endif
</body>
</html>
