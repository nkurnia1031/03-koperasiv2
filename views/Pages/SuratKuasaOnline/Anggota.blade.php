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
                }
            },
            computed: {

            },

            mounted() {
                const signatureInput = document.getElementById('ttd');
                if (signatureInput && signatureInput.value && typeof normalizeSignatureTwice === 'function') {
                    signatureInput.value = normalizeSignatureTwice(signatureInput.value);
                }
            },

            beforeUpdated() {


            },
            updated() {


            },
            methods: {
                onSubmit(event) {
                    const form = document.querySelector('#form-input');
                    if (!form.checkValidity()) {
                        form.classList.add('was-validated');
                        form.reportValidity();
                        return;
                    }

                    if (!@json(!empty($data['anggota']->tandaTangan ?? ''))) {
                        new Toast({
                            message: 'Tanda tangan belum tersedia di profil anggota. Silakan isi tanda tangan terlebih dahulu.',
                            type: 'danger'
                        });
                        return;
                    }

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
                                message: 'Surat kuasa belum dapat dikirim. Periksa koneksi lalu coba lagi.',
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

        .surat-kuasa-card {
            border-radius: .75rem;
        }

        .surat-kuasa-content {
            max-width: 980px;
            margin: 0 auto;
        }

        .surat-kuasa-signature {
            min-width: 250px;
        }

        .surat-kuasa-signature img {
            display: block;
            width: 220px;
            height: 78px;
            object-fit: contain;
            margin: 6px auto;
        }

        @media (max-width: 575.98px) {
            .surat-kuasa-signature {
                min-width: 0;
                width: 100%;
            }

            .table-surat {
                white-space: normal !important;
            }
        }
    </style>
@endsection
@section('modal')
@endsection
@section('isi')
    <div class="row" id="app">
        <div class="col-lg-12 mb-3 col-md-12">
            <div class="card o-hidden border-bottom-info shadow surat-kuasa-card">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <span>
                        <h6 class="m-0 font-weight-bold text-info">Buat surat kuasa</h6>
                    </span>
                    <span>
                    </span>
                </div>
                <form @submit.prevent="onSubmit" id="form-input" method="POST">

                    <div class="card-body surat-kuasa-content px-3 px-md-5">
                        <div class="alert alert-info small" role="status">
                            <strong>Periksa data sebelum mengirim.</strong> Surat kuasa memakai tanda tangan yang tersimpan
                            di profil Anda. Jika data belum sesuai, perbarui profil terlebih dahulu.
                        </div>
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
                            <div class="row mt-4 justify-content-between" id="ttdNYa">
                                <div class="col-12 col-md-4"></div>

                                <div class="col-12 col-md-4 mt-5 surat-kuasa-signature">
                                    <table align="center" style="">
                                        <tr>
                                            <td class=" text-nowrap"> <b style="color:black;"> Dumai, {{ date('d') }}
                                                    {{ Fungsi::$bulan[date('n')] }} {{ date('Y') }}</b></td>
                                        </tr>

                                        <tr>
                                        <td>
                                                @if (!empty($data['anggota']->tandaTangan ?? ''))
                                                    <img src="{{ $data['anggota']->tandaTangan }}" data-signature-normalize="twice"
                                                        alt="Tanda tangan {{ $data['anggota']->nama }}">
                                                    <input type="hidden" id="ttd" name="input[ttd]"
                                                        value="{{ $data['anggota']->tandaTangan }}">
                                                    <small class="d-block text-center text-muted">Tanda tangan diambil dari profil anggota</small>
                                                @else
                                                    <div class="alert alert-warning small mb-0" role="alert">
                                                        Tanda tangan belum tersedia. Lengkapi tanda tangan di
                                                        <a href="Profil?sec=tanda_tangan" class="alert-link">profil anggota</a> terlebih dahulu.
                                                    </div>
                                                    <input type="hidden" id="ttd" name="input[ttd]" value="">
                                                @endif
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
                                        name="customRadio" class="custom-control-input" required>
                                    <label class="custom-control-label" style="color: black" for="customRadio1"><strong>Saya
                                            menyetujui tanpa paksaan pihak mana pun</strong></label>
                                </div>
                            </span>
                            <button type="submit" v-if="setuju"
                                class="btn btn-info shadow text-white me-2">Kirim surat kuasa</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
