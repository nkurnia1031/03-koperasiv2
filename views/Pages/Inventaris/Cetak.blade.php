@php
    use app\Fungsi;
@endphp
@extends('Layout.out')
@section('js')
@endsection
@section('css')
    <style>
        .table-bordered td,
        .table-bordered th {
            color: black !important;
            border: 1px solid #000000 !important;
        }

        td,
        th {
            padding-top: 5px !important;
            padding-bottom: 5px !important;
            padding-left: 8px !important;
            padding-right: 8px !important;
            color: black !important;

        }

        .nol {
            padding: 0px !important;

        }

        pre {
            border: 0;
            padding: 0;
            font-family: "Source Sans Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
        }

        .list-group-item {
            color: black !important;

            border: 1px solid rgb(0 0 0) !important;
            padding-top: 5px !important;
            padding-bottom: 5px !important;
            padding-left: 8px !important;
            padding-right: 8px !important;
        }
    </style>
    @endsection @section('modal')
    @endsection @section('isi')
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h2 style="color:black">{{ $data['judul'] }}</h2>
                <table class="table table-borderless w-50">
                    <tr>
                        <td>Tanggal Export</td>
                        <td style="width: 1%">:</td>
                        <td>{{ $data['tglExport'] }}</td>
                    </tr>
                    <tr>
                        <th colspan="2">Filter Data</th>
                    </tr>
                    @foreach ($data['filter'] as $i)
                        <tr>
                            <td>{{ $i->label }}</td>
                            <td style="width: 1%">:</td>

                            <td>{{ $i->val }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <th>Pencarian</th>
                        <td style="width: 1%">:</td>

                        <td>{{ $data['request']['q'] }}</td>
                    </tr>
                    <tr>
                        <td>Urut Berdasarkan</td>
                        <td style="width: 1%">:</td>

                        <td>{{ $data['request']['SortBy'] }}</td>
                    </tr>
                    <tr>
                        <td>Urut Dengan</td>
                        <td style="width: 1%">:</td>

                        <td>{{ $data['request']['SortWith'] }}</td>
                    </tr>
                    <tr>
                        <td>Limit Data</td>
                        <td style="width: 1%">:</td>

                        <td>{{ $data['request']['limit'] }}</td>
                    </tr>
                </table>

            </div>
            <div class="col-12">
                <div class="">
                    <table class="table text-nowrap table-striped table-bordered  w-100" id="idTable">
                        <thead class="text-center">
                            <tr>
                                <th rowspan="3" class="border border-left-0  text-nowrap text-center">Nomor Urut</th>
                                <th rowspan="3" class="border text-nowrap">Nama Barang</th>
                                <th colspan="4" class="border text-center text-nowrap">Pembelian</th>
                                <th colspan="2" class="border text-center text-nowrap">Taksiran</th>
                                <th rowspan="3" class="border ">Keadaan Barang (%)</th>
                                <th rowspan="3" class="border border-right">Keterangan</th>
                            </tr>
                            <tr>
                                <th rowspan="2" class="border text-wrap">Tanggal</th>
                                <th rowspan="2" class="border text-wrap">Jumlah (m/kg/kw)</th>
                                <th rowspan="2" class="border text-wrap">Jumlah (Rp)</th>
                                <th rowspan="2" class="border text-wrap">Jumlah (Rp)</th>
                                <th colspan="2" class="border text-center">Umur</th>
                            </tr>
                            <tr>
                                <th class="border ">Teknis</th>
                                <th class="border ">Ekonomis</th>
                            </tr>
                            <tr>
                                <td class="text-center">1</td>
                                <td class="text-center">2</td>
                                <td class="text-center">3</td>
                                <td class="text-center">4</td>
                                <td class="text-center">5</td>
                                <td class="text-center">6</td>
                                <td class="text-center">7</td>
                                <td class="text-center">8</td>
                                <td class="text-center">9</td>
                                <td class="text-center">10</td>





                            </tr>

                        </thead>
                        <tbody>
                            @foreach ($data['data'] as $no => $i)
                                <tr>
                                    <td class="text-center">{{ $no + 1 }}</td>
                                    <td>{{ $i->namaBarang }}</td>
                                    <td>{{ $i->tanggal }} </td>
                                    <td class="text-center">{{ $i->jumlah }} </td>
                                    <td>Rp. {{ @number_format($i->harga) }} </td>
                                    <td>Rp. {{ @number_format($i->harga2) }} </td>
                                    <td>{{ $i->umurTeknis }} </td>
                                    <td>{{ $i->umurEkonomis }} </td>
                                    <td class="text-center">{{ $i->keadaanBarang }} </td>
                                    <td>
                                        <pre>{{ $i->ket }}</pre>
                                    </td>




                                </tr>
                            @endforeach


                        </tbody>
                    </table>


                </div>
            </div>
        </div>
    </div>
@endsection
