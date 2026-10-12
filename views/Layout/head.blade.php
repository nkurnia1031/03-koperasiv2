@php
    $isHrdHead = (($data['workspace'] ?? '') === 'hrd');
    $isCooperativeHead = !$isHrdHead;
    $hrisDesignVersion = is_file('assets/mine/kjppt-design-system.css') ? (string) filemtime('assets/mine/kjppt-design-system.css') : '1';
    $hrisShellVersion = is_file('assets/mine/kjppt-hris-shell.css') ? (string) filemtime('assets/mine/kjppt-hris-shell.css') : '1';
    $dataTablesVersion = is_file('assets/mine/kjppt-datatables.css') ? (string) filemtime('assets/mine/kjppt-datatables.css') : '1';
    $businessTripVersion = is_file('assets/mine/kjppt-business-trip.css') ? (string) filemtime('assets/mine/kjppt-business-trip.css') : '1';
    $cooperativeShellVersion = is_file('assets/mine/kjppt-cooperative-shell.css') ? (string) filemtime('assets/mine/kjppt-cooperative-shell.css') : '1';
    $cooperativeNavigationVersion = is_file('assets/mine/kjppt-cooperative-navigation.css') ? (string) filemtime('assets/mine/kjppt-cooperative-navigation.css') : '1';
    $cooperativeScrollbarVersion = is_file('assets/mine/simple-scrollbar.css') ? (string) filemtime('assets/mine/simple-scrollbar.css') : '1';
    $toastVersion = is_file('assets/mine/Toast.min.css') ? (string) filemtime('assets/mine/Toast.min.css') : '1';
@endphp
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="{{ $isHrdHead ? 'HRIS KJPPT untuk layanan karyawan dan pengelolaan sumber daya manusia.' : 'Sistem informasi Koperasi Jasa Pekerja Putri Tujuh.' }}">
    <meta name="author" content="Koperasi Jasa Pekerja Putri Tujuh">
    {{-- <link rel="icon" type="image/svg+xml" href="favicon.svg"> --}}
    <link rel="alternate icon" type="image/png" href="upload/logo2.png">

    <title>{{ $isHrdHead ? 'HRIS KJPPT - ' : '' }}{{ $data['judul'] }} | Koperasi Jasa Pekerja Putri Tujuh</title>
    <link href="assets/vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    @if ($isHrdHead)
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @else
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    @endif

    <link href="assets/css/sb-admin-2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/mine/datatables.min.css">
    <link rel="stylesheet" href="assets/mine/kjppt-datatables.css?v={{ $dataTablesVersion }}">
    <link rel="stylesheet" href="assets/mine/select2.min.css">
    <link rel="stylesheet" href="assets/mine/select2-bootstrap4.min.css">
    <link rel="stylesheet" href="assets/mine/Toast.min.css?v={{ $toastVersion }}">
    <link rel="stylesheet" href="assets/mine/daterangepicker.css">
    <link rel="stylesheet" href="assets/mine/c3.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="assets/mine/summernote-0.8.18-dist/summernote-lite.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/styles/default.min.css">
    <link rel="stylesheet" href="assets/mine/simple-scrollbar.css?v={{ $cooperativeScrollbarVersion }}">
    @if ($isHrdHead)
    <link rel="stylesheet" href="assets/mine/kjppt-design-system.css?v={{ $hrisDesignVersion }}">
    <link rel="stylesheet" href="assets/mine/kjppt-hris-shell.css?v={{ $hrisShellVersion }}">
    <link rel="stylesheet" href="assets/mine/kjppt-business-trip.css?v={{ $businessTripVersion }}">
    @elseif ($isCooperativeHead)
    <link rel="stylesheet" href="assets/mine/kjppt-cooperative-shell.css?v={{ $cooperativeShellVersion }}">
    <link rel="stylesheet" href="assets/mine/kjppt-cooperative-navigation.css?v={{ $cooperativeNavigationVersion }}">
    @endif

    @yield('css')
    <style type="text/css">
        .rounded-circle { aspect-ratio: 1 / 1; }
        .card-header { flex-wrap: wrap; }
        .bg-1 {
            background: #F1F2B5;
            background: -webkit-linear-gradient(to right, #135058, #F1F2B5);
            background: linear-gradient(to right, #135058, #F1F2B5);
        }
        .bg-3 { background: #135058; }
        html { scroll-behavior: smooth; }
        body { font-size: .85rem; }
        .bg-2 {
            background-color: #01212c;
            background-image: -webkit-linear-gradient(-65.3deg, #00292d 50%, #01212c 50%);
        }
        th { vertical-align: middle !important; }
        .page-item.active .page-link {
            z-index: 3;
            color: #fff;
            background-color: #36b9cc;
            border-color: #36b9cc;
        }
    </style>
    @php($turnstileBypassed = \app\Fungsi::bypassAuthChallenges())
    <script>
        window.KJPPT_TURNSTILE_BYPASSED = @json($turnstileBypassed);
        if (window.KJPPT_TURNSTILE_BYPASSED && !window.turnstile) {
            window.turnstile = {
                ready(callback) {
                    if (typeof callback === 'function') {
                        callback();
                    }
                },
                render(target, options) {
                    if (options && typeof options.callback === 'function') {
                        options.callback('dev_bypass');
                    }
                    return target;
                },
                reset() {}
            };
        }
    </script>
    @unless ($turnstileBypassed)
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit"></script>
    @endunless
</head>
