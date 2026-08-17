@php
    use app\Fungsi;
@endphp
@extends('Layout.html')
@section('js')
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
                        <h6 class="m-0 font-weight-bold text-info">Surat kuasa tersimpan</h6>
                    </span>
                    <span>
                        <a href="javascript:;" onclick="$('#print-surat').print()" class="btn btn-sm mb-1 btn-dark"><i
                                class="fa fa-print"></i> Cetak</a>
                    </span>
                </div>

                <div class="px-3 pt-3">
                    <div class="alert alert-success small mb-0" role="status">
                        Surat kuasa Anda sudah tersimpan. Tanda tangan pada dokumen diambil dari profil anggota.
                        Gunakan tombol <strong>Cetak</strong> jika membutuhkan salinannya.
                    </div>
                </div>

                <div class="card-body " id="print-surat" style="padding-left: 10%;padding-right: 10%;">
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
                                        <td class=" text-nowrap"> <b style="color:black;">
                                                Dumai,{{ $data['anggota']->tglSurat }}</b></td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <div class="w-100 d-flex  flex-column ">
                                                <img src="{{ $data['anggota']->surat->ttd }}" data-signature-normalize="twice"
                                                    style="width:220px;height:78px;object-fit:contain" alt="Tanda tangan {{ $data['anggota']->nama }}"
                                                    srcset="">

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


            </div>
        </div>
    </div>
@endsection
