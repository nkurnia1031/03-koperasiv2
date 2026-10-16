@extends('Layout.out2')
@section('js')
    <script>
        const {
            createApp
        } = Vue

        app = createApp({
            data() {
                return {
                    user: '',
                    email: '',
                    pass: '',
                    csrf: '{{ (new \app\HRD\Support\CsrfGuard())->token() }}',
                    token: window.KJPPT_TURNSTILE_BYPASSED ? 'dev_bypass' : '',
                    reset: false,
                    proses: false
                }
            },
            mounted() {
                if (!window.KJPPT_TURNSTILE_BYPASSED) {
                    this.renderCF();
                }
            },
            methods: {
                renderCF() {
                    if (window.KJPPT_TURNSTILE_BYPASSED) {
                        app.token = 'dev_bypass';
                        return;
                    }
                    app.token = '';
                    turnstile.ready(function() {
                        turnstile.render('#example-container', {
                            sitekey: '{{ $_SERVER['CF_SITE'] }}',
                            theme: 'light',
                            callback: function(token2) {
                                app.token = token2;
                                $('[data-toggle="tooltip"]').tooltip('hide')
                                // console.log(`Challenge Success ${token2}`);
                            },
                        });
                    });

                },
                onSubmit(event) {
                    this.proses = true;

                    axiosInstance.post('/ProsesLogin', {
                            _hrd_csrf: this.csrf,
                            username: this.user,
                            password: this.pass,
                            token: this.token || 'dev_bypass'
                        })
                        .then(function(response) {
                            app.proses = false;

                            data = response.data;
                            if (data.status) {

                                if (data.data.jwt) {
                                    new Toast({
                                        message: data.data.msg,
                                        type: 'success'
                                    });
                                    localStorage.setItem('jwt', data.data.jwt);
                                    setTimeout(function() {
                                        location.href = data.data.redirect || 'Beranda';
                                    }, 2000);
                                } else {
                                    new Toast({
                                        message: data.data.msg,
                                        type: 'warning'
                                    });
                                    setTimeout(function() {

                                        location.href = data.data.redirect || 'OTPLogin';
                                    }, 3000);
                                }


                            } else {
                                new Toast({
                                    message: data.data.msg,
                                    type: 'danger'
                                });
                            }
                            app.token = window.KJPPT_TURNSTILE_BYPASSED ? 'dev_bypass' : '';
                            if (!window.KJPPT_TURNSTILE_BYPASSED && window.turnstile) {
                                turnstile.reset('#example-container');
                            }

                        })
                        .catch(function(error) {
                            app.proses = false;
                            app.token = window.KJPPT_TURNSTILE_BYPASSED ? 'dev_bypass' : '';
                            if (!window.KJPPT_TURNSTILE_BYPASSED && window.turnstile) {
                                turnstile.reset('#example-container');
                            }
                            new Toast({
                                message: error,
                                type: 'danger'
                            });
                            console.log(error);
                        });

                },
                toggleReset(event) {
                    this.reset = !this.reset;
                    setTimeout(() => {
                        app.renderCF();
                    }, 200);
                },
                onReset(event) {
                    this.proses = true;
                    axiosInstance.post('/ResetPass', {
                            _hrd_csrf: this.csrf,
                            email: this.email,
                            token: this.token || 'dev_bypass'
                        })
                        .then(function(response) {
                            app.proses = false;

                            data = response.data;
                            if (data.status) {
                                new Toast({
                                    message: data.data.msg,
                                    type: 'success'
                                });
                                app.token = window.KJPPT_TURNSTILE_BYPASSED ? 'dev_bypass' : '';

                                if (!window.KJPPT_TURNSTILE_BYPASSED && window.turnstile) {
                                    turnstile.reset('#example-container');
                                }
                                setTimeout(function() {
                                    location.href = 'TokenReset';
                                }, 2000);

                            } else {
                                new Toast({
                                    message: data.data.msg,
                                    type: 'danger'
                                });
                            }

                        })
                        .catch(function(error) {
                            app.proses = false;
                            app.token = window.KJPPT_TURNSTILE_BYPASSED ? 'dev_bypass' : '';

                            if (!window.KJPPT_TURNSTILE_BYPASSED && window.turnstile) {
                                turnstile.reset('#example-container');
                            }
                            new Toast({
                                message: error,
                                type: 'danger'
                            });
                            console.log(error);
                        });

                }

            }
        }).mount('#app')
        $(function() {
            $('[data-toggle="tooltip"]').tooltip()
        })
    </script>
@endsection
@section('isi')
    <style>
        input:-internal-autofill-selected {
            appearance: menulist-button;
            background-image: none !important;
            background-color: #ffffff2e !important;
            color: fieldtext !important;
        }

        .corner-div {
            position: fixed;
            bottom: 10%;
            right: -16%;
            z-index: 2;
            /* menempatkan corner-div di atas content */
            transition: 1s ease;
            /* animasi transisi 3 detik */
        }

        .corner-div:hover {

            right: 0;
        }
    </style>
    <!-- Outer Row -->
    <div class="container">
        <div class="row justify-content-center align-items-center" style="height: 100vh">
            <div class="col-lg-5 col-12 ">
                <div class="card o-hidden  border-0  " style="background-color: #fff0">
                    <div class="card-body p-0">
                        <!-- Nested Row within Card Body -->
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="p-5" id="app">
                                    <div class="text-center">
                                        <img src="upload/logo2.png" width="200" alt="" srcset="">
                                        <h1 class="h3 text-white mb-0">Koperasi Jasa <br> Pekerja
                                            Putri Tujuh</h1>
                                        <h1 class="h4 text-white mb-4">
                                            <Transition name="custom-classes2"
                                                enter-active-class="animate__animated animate__rubberBand ">
                                                <small v-if="!reset">Masuk dengan nomor pegawai dan password anda</small>
                                                <small v-else>Silahkan Input Email akun anda untuk menerima <strong>kode
                                                        konfirmasi</strong>
                                                </small>
                                            </Transition>
                                        </h1>
                                    </div>
                                    <Transition name="custom-classes"
                                        enter-active-class="animate__animated animate__rubberBand ">
                                        <form v-if="!reset" class="user" @submit.prevent="onSubmit" method="POST">
                                            {{-- {{ $GLOBALS['msg']->display() }} --}}
                                            <div class="form-group">
                                                <div class="d-flex align-items-center mb-3">
                                                    <div class="bg-white rounded-circle p-3"
                                                        style="margin-right: -10%;z-index: 2;">
                                                        <i style="width: 20px;height: 20px;"
                                                            class="text-center fas fa-user"></i>
                                                    </div>
                                                    <input type="text"
                                                        class="form-control form-control-lg border-0 rounded-pill"
                                                        style="padding-left: 12%;color:white;background-color: #ffffff2e !important"
                                                        id="exampleInputEmail" v-model="user" placeholder="Nomor Pekerja"
                                                        aria-describedby="emailHelp" name="user" autocomplete="off"
                                                        required="">
                                                </div>
                                            </div>
                                            <div class="form-group mb-3">
                                                <div class="d-flex align-items-center ">
                                                    <input type="password"
                                                        class="form-control form-control-lg border-0 rounded-pill"
                                                        style="padding-right: 12%;color:white;background-color: #ffffff2e !important"
                                                        id="exampleInputpass" v-model="pass" placeholder="********"
                                                        aria-describedby="emailHelp" name="pass" autocomplete="off"
                                                        required="">
                                                    <div class="bg-white rounded-circle p-3"
                                                        style="margin-left: -10%;z-index: 2;">
                                                        <i style="width: 20px;height: 20px;"
                                                            class="text-center fas fa-lock"></i>
                                                    </div>
                                                </div>
                                                <a @click="toggleReset()" href="javascript:;" class="text-white ml-3">Lupa
                                                    Password?</a>
                                            </div>

                                            <div class="text-center">
                                                <div id="example-container"></div>
                                            </div>

                                            <div class="d-flex flex-row-reverse">
                                                <button disabled="disabled" v-if="proses"
                                                    class="btn btn-block rounded-pill btn-secondary disabled">Proses...</button>
                                                <button disabled="disabled" data-toggle="tooltip" data-placement="top"
                                                    title="Sedang Proses Validasi Bukan Bot " v-else-if="!token"
                                                    class="btn btn-block rounded-pill bg-white disabled">Login</button>
                                                <button v-else type="submit" name="login" value="1"
                                                    class="btn bg-white btn-block rounded-pill">Login</button>
                                            </div>
                                            <div class="d-flex mt-2 flex-row-reverse">
                                                <a href="Daftar" class="btn btn-info btn-block rounded-pill">Daftar</a>
                                            </div>
                                        </form>
                                        <form v-else class="user" @submit.prevent="onReset" method="POST">
                                            {{-- {{ $GLOBALS['msg']->display() }} --}}
                                            <div class="form-group">
                                                <div class="d-flex align-items-center mb-3">
                                                    <div class="bg-white rounded-circle p-3"
                                                        style="margin-right: -10%;z-index: 2;">
                                                        <i style="width: 20px;height: 20px;"
                                                            class="text-center fas fa-envelope"></i>
                                                    </div>
                                                    <input type="email"
                                                        class="form-control form-control-lg border-0 rounded-pill"
                                                        style="padding-left: 12%;color:white;background-color: #ffffff2e !important"
                                                        v-model="email" placeholder="Fulan@mail.com"
                                                        aria-describedby="emailHelp" name="email"
                                                        autocomplete="new-password" required="">
                                                </div>
                                            </div>
                                            <div class="text-center">
                                                <div id="example-container"></div>
                                            </div>

                                            <div class="d-flex flex-row-reverse">
                                                <button disabled="disabled" v-if="proses"
                                                    class="btn btn-block rounded-pill btn-secondary disabled">Proses...</button>
                                                <button disabled="disabled" data-toggle="tooltip" data-placement="top"
                                                    title="Sedang Proses Validasi Bukan Bot" v-else-if="!token"
                                                    class="btn btn-block rounded-pill bg-white disabled">Sedang Proses
                                                    Validasi Bukan Bot...</button>

                                                <button v-else type="submit" name="login" value="1"
                                                    class="btn bg-white btn-block rounded-pill">Submit</button>
                                            </div>
                                            <div class="d-flex mt-2 flex-row-reverse">
                                                <a href="javascript:;" @click="toggleReset()"
                                                    class="btn btn-info btn-block rounded-pill">Kembali</a>
                                            </div>
                                        </form>

                                    </Transition>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
