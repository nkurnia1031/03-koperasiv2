@extends('Layout.html')

@section('isi')
<div class="kj-page guide-page"><div class="kj-panel kj-state"><span class="kj-state__icon"><i class="fas fa-book-open" aria-hidden="true"></i></span><h2 class="kj-state__title">Panduan tidak ditemukan</h2><p class="kj-state__message">Panduan yang Anda cari belum tersedia atau sudah dipindahkan.</p><a class="kj-btn kj-btn--secondary" href="HRD-Guide">Kembali ke daftar panduan</a></div></div>
@endsection

@section('css')
<link rel="stylesheet" href="assets/mine/kjppt-guide.css?v={{ is_file('assets/mine/kjppt-guide.css') ? filemtime('assets/mine/kjppt-guide.css') : '1' }}">
@endsection
