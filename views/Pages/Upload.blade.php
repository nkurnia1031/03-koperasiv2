@extends('Layout.html')
@php use app\HRD\Support\CsrfGuard; $uploadCsrf = (new CsrfGuard())->token(); @endphp
@section('js')
@endsection
@section('isi')
    <div class="row ">


        <div class="col-xl-12 col-md-12 mb-4">
            <div class="card shadow-sm ">
                <div class="card-body ">
                    <form enctype='multipart/form-data' method="post" action="Proses-Upload">
                        <input type="hidden" name="_hrd_csrf" value="{{ $uploadCsrf }}">

                        <div class="form-group">
                            <label for="exampleInputEmail1">Tahun</label>
                            <input class="form-control" required type="number" name="tahun">
                        </div>
                        <div class="form-group">
                            <label for="exampleInputPassword1">File Excel <small class="text-danger">*Download <a
                                        href="upload/template.xlsx">disini</a> untuk template</small></label>
                            <input required type="file" name="file" class="form-control"
                                accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                            <small class="form-text text-muted">Gunakan file .xlsx dari template resmi, maksimum 10 MB.</small>
                            <small class="text-danger font-weight-bolder">*Silakan hapus column yang tidak ingin di import.
                                pastikan pula data di bawah column
                                tersebut sudah bersih</small>
                        </div>

                        <button type="submit" class="btn btn-primary">Submit</button>
                    </form>

                </div>
            </div>

        </div>





    </div>
@endsection
