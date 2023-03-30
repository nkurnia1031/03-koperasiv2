@extends('Layout.html')
@section('isi')
    <!-- Outer Row -->
    <div class="row justify-content-center align-items-center">
        <div class="col-lg-5 col-12 my-5 py-5">
            <div class="card o-hidden  border-bottom-info shadow-lg ">
                <div class="card-body p-0">
                    <!-- Nested Row within Card Body -->
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="p-5">
                                <div class="text-center">

                                    <h1 class="h4 text-gray-900 mb-0">Koperasi Jasa Pekerja Putri Tujuh</h1>
                                    <h1 class="h5 text-muted mb-4"><small>Masuk dengan nomor pegawai dan password anda
                                        </small></h1>
                                </div>
                                <form class="user" method="post">
                                    <div class="form-group">
                                        <div class="input-group mb-3">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text " id="basic-addon1"><i
                                                        class="fas fa-user"></i></span>
                                            </div>
                                            <input type="text" class="form-control " id="exampleInputEmail"
                                                placeholder="Nomor Pekerja" aria-describedby="emailHelp" name="user"
                                                autocomplete="off" required="">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="input-group mb-3">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text " id="basic"><i
                                                        class="fas fa-key"></i></span>
                                            </div>
                                            <input type="password" class="form-control " name="pass" autocomplete="off"
                                                required="" placeholder="*********">

                                        </div>
                                    </div>
                                    <hr>
                                    <div class="d-flex flex-row-reverse">
                                        <button type="submit" name="login" value="1"
                                            class="btn btn-info ">Login</button>

                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
