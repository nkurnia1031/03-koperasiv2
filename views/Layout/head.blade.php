<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="Koperasi Jasa Pekerja Putri Tujuh">
    <link rel="icon" href="upload/logo2.png" />

    <title>{{ (($data['workspace'] ?? '') === 'hrd') ? 'HRIS KJPPT — ' : '' }}{{ $data['judul'] }} | Koperasi Jasa Pekerja Putri Tujuh</title>
    <link href="assets/vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Custom styles for this template-->
    <link href="assets/css/sb-admin-2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/mine/datatables.min.css" />
    <link rel="stylesheet" href="assets/mine/select2.min.css" />
    <link rel="stylesheet" href="assets/mine/select2-bootstrap4.min.css" />
    <link rel="stylesheet" href="assets/mine/Toast.min.css" />
    <link rel="stylesheet" href="assets/mine/daterangepicker.css" />
    <link rel="stylesheet" href="assets/mine/c3.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

    {{-- <link rel="stylesheet" href="assets/mine/toggle-switchy.css" /> --}}
    {{-- <link rel="stylesheet" href="assets/mine/fontawesome-free/css/all.min.css" /> --}}
    {{--
    <link rel="stylesheet" href="assets/mine/fontawesome-free/css/all.min.css" /> --}}

    <link rel="stylesheet" href="assets/mine/summernote-0.8.18-dist/summernote-lite.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/styles/default.min.css">

    {{--
    <link rel="stylesheet" href="assets/mine/summernote-0.8.18-dist/summernote-lite.css" /> --}}
    @yield('css')
    <style type="text/css">
        .rounded-circle {
            aspect-ratio: 1 / 1;
        }

        .card-header {
            flex-wrap: wrap;
        }

        .bg-1 {
            background: #F1F2B5;
            /* fallback for old browsers */
            background: -webkit-linear-gradient(to right, #135058, #F1F2B5);
            /* Chrome 10-25, Safari 5.1-6 */
            background: linear-gradient(to right, #135058, #F1F2B5);
            /* W3C, IE 10+/ Edge, Firefox 16+, Chrome 26+, Opera 12+, Safari 7+ */
        }
        .bg-3{
            background: #135058 ;
          
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-size: .85rem;
        }

        .bg-2 {
            background-color: #01212c;
            background-image: -webkit-linear-gradient(-65.3deg, #00292d 50%, #01212c 50%);

        }

        th {
            vertical-align: middle !important
        }

        .page-item.active .page-link {
            z-index: 3;
            color: #fff;
            background-color: #36b9cc;
            border-color: #36b9cc;
        }
    </style>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit"></script>
</head>
