@php
    use app\Fungsi;
@endphp
@extends('Layout.out')
@section('js')

@endsection
@section('css')
    <style>
        .table-surat {
            color: black !important
        }

        .table-surat th {

            padding: 0.1rem !important;
        }
    </style>
    @endsection @section('modal')
    @endsection @section('isi')
    <div class="container-fluid">
        @foreach ($data['data'] as $i)
            @php
                $data['anggota'] = $i;
            @endphp

            <div class="row" style="zoom:85%">
                <div class="col-12">
                    <div class="card-body " id="print-surat">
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
                                                        style="width:220px;height:78px;object-fit:contain" alt="" srcset="">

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
        @endforeach

    </div>
@endsection
