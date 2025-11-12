@php
    use app\Fungsi;
@endphp
@extends('Layout.html')
@section('js')
    <script>
        const {
            createApp
        } = Vue

        app = createApp({
            data() {
                return {
                    'setuju': false,
                    'ttd': null,
                    'ttd2': '',
                }
            },
            computed: {

            },


            mounted() {
                this.ttd = BikinTtd('#ttd');
                this.ttd.addEventListener("endStroke", () => {
                    this.ttd2 = this.ttd.toDataURL("image/svg+xml");

                });


            },
            beforeUpdated() {


            },
            updated() {


            },
            methods: {
                onSubmit(event) {
                    const form = document.querySelector('#form-input');
                    const formData = new FormData(form);
                    axiosInstance({
                            method: 'post',
                            url: `/SuratKuasaOnline-CRUD`,
                            data: formData
                        })
                        .then(function(response) {
                            data = response.data;

                            if (data.status) {


                                new Toast({
                                    message: data.data.msg,
                                    type: 'success'
                                });
                                setTimeout(function() {
                                    location.href = 'SuratKuasaOnline';
                                }, 2000);

                            } else {
                                new Toast({
                                    message: data.data.msg,
                                    type: 'danger'
                                });
                            }

                        })
                        .catch(function(error) {
                            new Toast({
                                message: error + "<br>",
                                type: 'danger'
                            });

                        });





                }

            }
        }).mount('#app')
    </script>
@endsection
@section('css')
    <style>
        .slide-fade-enter-active {
            transition: all 0.3s ease-out;
        }

        .slide-fade-leave-active {
            transition: all 0.8s cubic-bezier(1, 0.5, 0.8, 1);
        }

        .slide-fade-enter-from,
        .slide-fade-leave-to {
            transform: translateX(20px);
            opacity: 0;
        }

        .table-surat {
            color: black !important
        }

        .table-surat th {

            padding: 0.1rem !important;
        }
    </style>
@endsection
@section('modal')
@endsection
@section('isi')
    <div class="row" id="app">
        <div class="col-lg-12 mb-3 col-md-12">
            <div class="card o-hidden  border-bottom-info shadow  ">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <span>
                        <h6 class="m-0 font-weight-bold text-info">Surat Kuasa Online</h6>
                    </span>
                    <span>
                    </span>
                </div>
                <form @submit.prevent="onSubmit" id="form-input" method="POST">

                    <div class="card-body " style="padding-left: 10%;padding-right: 10%;">
                        <div style="padding-left: 4%;padding-right: 4%;">
                            @include('Komponen.Kop')
                        </div>
                        <div style="color: black;font-size: large;">
                            <div class="w-100 text-center mb-5">
                                <b><u style='font-size: 22pt;font-family: "Times New Roman", Times, serif;'>SURAT
                                        KUASA</u></b>
                            </div>
                            <p>Dalam rangka pelaksanaan Rapat Anggota Tahunan (RAT) Koperasi Jasa Pekerja Putri Tujuh tahun
                                buku {{date('Y')-1}}, sebagai pemenuhan persyaratan keanggotaan atas kehadiran yang ditetapkan pada
                                Tata Tertib Rapat Anggota Tahunan, Saya yang bertanda tangan dibawah ini: </p>
                            <div class="px-3">
                                <table class="table  text-nowrap table-surat table-borderless">
                                    <tr>
                                        <th style=" width: 25%;">Nama</th>
                                        <th style=" width: 3%;">:</th>
                                        <th>{{ $data['anggota']->nama }}</th>
                                    </tr>
                                    <tr>
                                        <th>No Anggota</th>
                                        <th>:</th>
                                        <th>{{ $data['anggota']->noAnggota }}</th>
                                    </tr>
                                    <tr>
                                        <th>Nopeg</th>
                                        <th>:</th>
                                        <th>{{ $data['anggota']->nomorPekerja }}</th>
                                    </tr>
                                    <tr>
                                        <th>Bagian/fungsi</th>
                                        <th>:</th>
                                        <th>{{ $data['anggota']->bagian }}</th>
                                    </tr>
                                    <tr>
                                        <th>Alamat</th>
                                        <th>:</th>
                                        <th>{{ $data['anggota']->alamat }}</th>
                                    </tr>
                                </table>
                            </div>
                            <p>Melalui surat kuasa ini menyatakan <b><u>MENYETUJUI</u></b> segala Keputusan Rapat Anggota
                                Tahunan (RAT) Tahun Buku {{date('Y')-1}} Koperasi Jasa Pekerja Putri Tujuh.</p>
                            <div class="row mt-4 justify-content-between " id="ttdNYa">
                                <div class="col-4">

                                </div>
                                <div class="col-4 mt-5">
                                    <table align="center" style="">
                                        <tr>
                                            <td class=" text-nowrap"> <b style="color:black;"> Dumai, {{ date('d') }}
                                                    {{ Fungsi::$bulan[date('n')] }} {{ date('Y') }}</b></td>
                                        </tr>

                                        <tr>
                                            <td>
                                                <div class="w-100 d-flex  flex-column ">
                                                    <span>
                                                        <canvas id="ttd" class="shadow-sm"></canvas>
                                                        <input v-model="ttd2" type="text"
                                                            style="width: 1px; height: 1px;position: absolute;left: 50%;
                                                            top: 50%;z-index: -9;"
                                                            required id="ttd1" name="input[ttd]">

                                                    </span>
                                                    <span> <a onclick="app.ttd.clear();app.ttd2=null;" href="javascript:;"
                                                            class="btn btn-sm btn-secondary">Clear</a></span>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="color: black;">
                                                <p class="m-0 p-0">
                                                    <b>
                                                        <u> {{ empty($data['anggota']) ? '' : $data['anggota']->nama }}
                                                        </u><br>
                                                    </b>
                                                </p>
                                                <p class="m-0 p-0 text-center">
                                                </p>
                                                <p class="m-0 p-0 text-center">
                                                </p>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </div>
                    <div class="card-footer d-flex flex-column mt-3">
                        <div class="w-100 d-flex justify-content-between align-items-center">
                            <span>
                                <div class="custom-control custom-radio">
                                    <input type="radio" v-model="setuju" :value="true" id="customRadio1"
                                        name="customRadio" class="custom-control-input">
                                    <label class="custom-control-label" style="color: black" for="customRadio1"><strong>Saya
                                            Meyetujui Tanpa Paksaan
                                            Pihak Manapun</strong></label>
                                </div>
                            </span>
                            <button type="submit" v-if="setuju"
                                class="btn  btn-info shadow text-white me-2">Submit</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
