@extends('Layout.html')
@section('js')
    <script>
        $(document).ready(function() {
            document.getElementById("countdown").addEventListener("countdownFinished", () => {
                app.reset = true;
            });
        });
    </script>
    <script>
        const {
            createApp
        } = Vue

        app = createApp({
            data() {
                return {
                    token: window.KJPPT_TURNSTILE_BYPASSED ? 'dev_bypass' : '',
                    otp: '',
                    reset: false,
                    proses: false
                }
            },
            mounted() {
                const btsOtp = '{{ $Session['temp_login']->batas_otp }}';
                if (moment().isSameOrAfter(btsOtp)) {
                    this.reset = true;
                }
                $(document).ready(function() {
                    startCountdown(btsOtp, "countdown");
                    if (!window.KJPPT_TURNSTILE_BYPASSED) {
                        app.renderCF();
                    }

                });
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
                    axiosInstance.post('/OTPLogin', {
                            otp: this.otp,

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

                ResendOtp() {
                    this.proses = true;
                    this.reset = false;
                    axiosInstance.post('/ReSentOpt', {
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
                                startCountdown(data.data.btsOtp, "countdown");

                                // turnstile.reset('#example-container');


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
    <div id="app">

        <!-- Outer Row -->
        <div class="row">
            <div class="col-12">
                {{-- {{ $GLOBALS['msg']->display() }} --}}
            </div>
        </div>

        <form class="row justify-content-center " @submit.prevent="onSubmit" enctype="multipart/form-data" method="post">
            <div class="col-lg-5 col-12 ">
                <div class="card o-hidden  border-bottom-info shadow  ">
                    <div class="card-header py-3 d-flex justify-content-between">
                        <h6 class="m-0 font-weight-bold text-info">Konfirmasi OTP </h6>
                        <h6 class="m-0 font-weight-bold text-danger"><span
                                id="countdown">{{ $Session['temp_login']->batas_otp }}</span></h6>
                    </div>
                    <div class="card-body ">
                        <div class="row">
                            <div class="form-group col-12 col-lg-12">
                                <input type="text" v-model.trim="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" required name="otp"
                                    class="form-control " placeholder="Contoh: 082930" aria-describedby="otp"
                                    autocomplete="one-time-code" v-on:input="otp = otp.replace(/\D/g, '').slice(0, 6)">
                                <small class="text-danger">Silahkan masukan otp yang dikirimkan ke Email anda</small>
                            </div>
                            <div class="form-group col-12">
                                <div class="text-center">
                                    <div id="example-container"></div>
                                </div>
                            </div>

                        </div>

                    </div>
                    <div class="card-footer d-flex flex-column mt-3">
                        <div class="w-100 d-flex justify-content-end">
                            <button type="button" @click="ResendOtp()" v-if="reset" class="btn  btn-secondary ">Kirim
                                Ulang</button>
                            <button type="button"
                                title="Kirim Ulang
                            Tersedia
                            Setelah Countdown"
                                data-toggle="tooltip" data-placement="top" v-else disabled
                                class="btn  btn-secondary disabled ">Kirim Ulang</button>

                            <button type="submit" class="btn shadow btn-info   text-white  mx-2">Submit</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
