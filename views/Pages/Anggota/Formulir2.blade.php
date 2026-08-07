@extends('Layout.out')
@section('js')
@endsection
@section('isi')
    @php
        use app\Fungsi;
    @endphp
    <style>
        body {
            color: black !important;
            font-size: 9pt
        }

        .mb-1 {
            margin-bottom: 0 !important;
        }
    </style>

    <div class="container">
        @foreach ($data['data']->data as $item)
            @php
                $data['satu'] = $item;
            @endphp
            <div class="row  justify-content-center ">

                <div class="col-12">
                    @include('Komponen.Kop')
                </div>
                <div class="col-7 text-center" style="">
                    <h5><b>FORMULIR PENDAFTARAN ANGGOTA</b></h5>
                    <h5><b>KOPERASI JASA PEKERJA PUTRI TUJUH (KOP-PPT)</b></h5>
                    <h5><b><u>DAN SURAT KUASA PEMOTONGAN GAJI</u></b></h5>
                </div>
            </div>
            <div class="row justify-content-center" style=" font-size: 14pt !important;">
                <div class="col-12 mb-4">
                    Saya yang bertanda tangan di bawah ini :
                </div>
                <div class="col-6 mb-4">
                    <table class="">
                        <tr>
                            <th>Nama</th>
                            <th style="width: 1%">:</th>
                            <th>
                                <div class="border-bottom  mb-3 py-1 ml-2  border-dark w-100">{{ $data['satu']->nama }}
                                </div>
                            </th>

                        </tr>
                        <tr>
                            <th>No. Pekerja</th>
                            <th style="width: 1%">:</th>
                            <th>
                                <div class="border-bottom  mb-3 py-1 ml-2 border-dark w-100">
                                    {{ $data['satu']->nomorPekerja }}
                                </div>

                            </th>

                        </tr>

                        <tr>
                            <th>Bagian</th>
                            <th style="width: 1%">:</th>
                            <th>
                                <div class="border-bottom  mb-3 py-1 ml-2 border-dark w-100">{{ $data['satu']->unit }}</div>

                            </th>
                        </tr>
                        <tr>
                            <th>Telepon Kantor/HP</th>
                            <th style="width: 1%">:</th>
                            <th>
                                <div class="border-bottom  mb-3 py-1 ml-2 border-dark w-100">{{ $data['satu']->noTelepon }}
                                </div>

                            </th>
                        </tr>
                    </table>
                </div>
                <div class="col-12">
                    <p>Bersama ini mengajukan permohonan untuk menjadi Anggota Koperasi Jasa Pekerja Putri Tujuh (KOP-PPT)
                        dan
                        sekaligus
                        memberikan kuasa kepada HC PT KPI RU II untuk memotong gaji saya dengan rincian sbb :</p>
                    <ol>
                        <li>Simpanan Pokok sebesar Rp. 500.000,- (lima ratus ribu rupiah) dibayar cash sebanyak 1 (satu)
                            kali, pada
                            bulan ............................</li>
                        <li>Simpanan Wajib sebesar Rp. 200.000,- (dua ratus ribu rupiah) dipotong setiap bulan, terhitung
                            mulai bulan ............................</li>
                    </ol>
                    <p>
                        Dan uang tersebut agar diserahkan kepada KOP-PPT untuk dikelola sesuai tujuan koperasi.

                    </p>
                    <p>
                        Demikian formulir ini saya isi, dengan kemauan sendiri tanpa ada paksaan / tekanan dari pihak
                        manapun.

                    </p>
                    <div class="row justify-content-start mb-5">
                        <div class="col-4">
                            <table align="center" style="">
                                <tr>
                                    <td class=" text-nowrap"> <b style="color:black;"> Dumai, {{ date('d') }}
                                            {{ Fungsi::$bulan[date('n')] }} {{ date('Y') }}</b></td>
                                </tr>
                                <tr>
                                    <td class="text-center">
                                        <p style="color:black" class="m-0 p-0 ">
                                            <b style="color:black;">
                                                Yang memberi kuasa,
                                            </b>

                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="">
                                        <p style="color:black" class="m-0 p-0 ">

                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-center">
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        {{-- <div class=" mt-3 text-center border-1 border border-dark"
                                            style="width: 100px; height: 60px;">
                                            Materai <br> 6000
                                        </div> --}}


                                    @if (!empty($data['satu']->tandaTangan ?? ''))
                                        <img src="{{ $data['satu']->tandaTangan }}" data-signature-normalize="twice"
                                            alt="Tanda tangan {{ $data['satu']->nama }}"
                                            style="display:block;width:220px;height:78px;object-fit:contain;margin:6px auto;">
                                    @else
                                        <br>
                                        <br>
                                        <br>
                                    @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="color: black;">
                                        <p class="m-0 p-0">
                                        ({{ !empty($data['satu']->tandaTangan ?? '') ? $data['satu']->nama : '..........................................................' }})
                                        </p>
                                        <p class="m-0 p-0 text-center">
                                        </p>
                                        <p class="m-0 p-0 text-center">
                                            Tanda Tangan
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>












            </div>
            <div class="row mt-4 mb-5">
                <div class="col-12 my-1 py-5">
                    <br>
                    <br>

                </div>
            </div>
        @endforeach

    </div>
@endsection
