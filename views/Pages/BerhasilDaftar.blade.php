@extends('Layout.html')
@section('js')
    <script>
        localStorage.clear();
    </script>
@endsection
@section('isi')
    <div class="row align-items-center justify-content-center py-5">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-lg-5">
                    <div class="text-success mb-3" aria-hidden="true"><i class="fas fa-check-circle fa-2x"></i></div>
                    <p class="small text-uppercase text-muted mb-2">Langkah berikutnya</p>
                    <h1 class="h4 text-dark mb-3">Data pendaftaran sudah diterima</h1>
                    <p class="text-muted mb-4">Admin akan memeriksa data dan dokumen Anda. Anda belum dapat login sebelum proses verifikasi selesai.</p>
                    <ol class="pl-3 text-muted mb-4">
                        <li class="mb-2">Simpan nomor referensi yang tampil pada pesan pendaftaran.</li>
                        <li class="mb-2">Tunggu konfirmasi dari Admin koperasi.</li>
                        <li>Login setelah akun dinyatakan terverifikasi.</li>
                    </ol>
                    <a href="Login" class="btn btn-info text-white">Kembali ke halaman login</a>
                    <a href="Beranda" class="btn btn-link">Ke beranda</a>
                </div>
            </div>
        </div>
    </div>
@endsection
