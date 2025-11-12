@extends('Layout.html')
@section('js')
    <script>
        localStorage.clear();
    </script>
@endsection
@section('isi')
    <div class="row align-items-center justify-content-center" style="height: 50vh;zoom:120%">
        <div class="col-6">
            <div class="alert alert-success shadow" role="alert">
                <h4 class="alert-heading">Pendaftaran Berhasil!</h4>
                <p>Silahkan menunggu proses verifikasi Admin</p>
                <hr class="my-0">
                <p class="mb-0">Anda dapat login kembali setelah diverifikasi oleh admin</p>
            </div>
        </div>
    </div>
@endsection
