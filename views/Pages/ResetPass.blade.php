@extends('Layout.html')
@section('js')
    <script>
        const password1 = document.querySelector("#password1");
        const password2 = document.querySelector("#password2");
        const passwordError = document.querySelector("#password-error");
        const submitButton = document.getElementById("submitButton");

        function validatePassword() {
            if (password1.value !== password2.value) {
                password2.classList.add("is-invalid");
                password2.classList.remove("is-valid");

                passwordError.classList.remove("d-none");
                submitButton.disabled = true;

            } else {
                password2.classList.remove("is-invalid");
                password2.classList.add("is-valid");
                passwordError.classList.add("d-none");
                submitButton.disabled = false;
            }
        }

        password1.addEventListener("input", validatePassword);
        password2.addEventListener("input", validatePassword);
    </script>
@endsection
@section('isi')
    <!-- Outer Row -->
    <div class="row">
        <div class="col-12">
            {{ $GLOBALS['msg']->display() }}
        </div>
    </div>
    @if (isset($Request->token))
        <form class="row " enctype="multipart/form-data" method="post">
            <input type="hidden" name="_hrd_csrf" value="{{ (new \app\HRD\Support\CsrfGuard())->token() }}">

            <div class="col-lg-12 col-12 ">
                <div class="card o-hidden  border-bottom-info shadow  ">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-info">Form Reset Password</h6>
                    </div>
                    <div class="card-body ">
                        <div class="row">
                            @foreach ($data['anggota']->fields->chunk(1) as $v2 => $e2)
                                @include('Komponen.input', [
                                    'e2' => $e2,
                                    'key' => isset($data['key']) ? $data['key'] : null,
                                ])
                            @endforeach
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-column mt-3">
                        <div class="w-100 d-flex justify-content-end">
                            <button type="submit" class="btn shadow btn-info   text-white  mx-2">Submit</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @else
        <form class="row " enctype="multipart/form-data" method="get">
            <div class="col-lg-12 col-12 ">
                <div class="card o-hidden  border-bottom-info shadow  ">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-info">Konfirmasi Token</h6>
                    </div>
                    <div class="card-body ">
                        <div class="row">
                            <div class="form-group col-12 col-lg-12">
                                <input type="number" required name="token" class="form-control "
                                    placeholder="Contoh: 982930" aria-describedby="zz">
                                <small class="text-danger">Silahkan masukan token yang dikirimkan ke Email anda</small>
                            </div>

                        </div>
                    </div>
                    <div class="card-footer d-flex flex-column mt-3">
                        <div class="w-100 d-flex justify-content-end">
                            <button type="submit" class="btn shadow btn-info   text-white  mx-2">Submit</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif

@endsection
