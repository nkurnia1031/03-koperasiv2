@extends('Layout.html')
@section('js')
@endsection
@section('isi')
    <!-- Outer Row -->
    <form class="row " action="Master-Anggota-CRUD" enctype="multipart/form-data" autocomplete="off" method="post">
        <input type="hidden" name="_hrd_csrf" value="{{ $_SESSION['_hrd_csrf'] ?? '' }}">
        <div class="col-lg-4 col-12 mb-3">

            <div class="card o-hidden  border-bottom-info shadow mt-3 ">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-info">Pengaturan Umum Aplikasi</h6>
                </div>
                <div class="card-body ">
                    <div class="row">
                        @foreach (collect($data['field'])->chunk(1) as $v2 => $e2)
                            <div class="col-12 col-lg-12">
                                @include('Komponen.input', [
                                    'e2' => $e2,
                                    'key' => isset($data['key']) ? $data['key'] : null,
                                ])
                            </div>
                        @endforeach

                    </div>
                </div>
                <div class="card-footer d-flex flex-column mt-3">
                    <div class="w-100 d-flex justify-content-end">
                        <button type="submit" id="submitButton" name="aksi" value="insert"
                            class="btn shadow btn-info   text-white  mx-2">Simpan</button>
                    </div>
                </div>


            </div>

    </form>
@endsection
