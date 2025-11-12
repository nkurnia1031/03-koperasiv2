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
    <div class="container-fluid">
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
                        <thead>
                            <tr>
                                <th class="border border-left-0 text-nowrap" rowspan="2">Tanggal</th>
                                <th class="border text-nowrap text-center" colspan="2">Nomor</th>
                                <th class="border" rowspan="2">Dari Mana</th>
                                <th class="border " rowspan="2">Kepada</th>
                                <th class="border " rowspan="2">Tanggal dan Nomor Surat</th>
                                <th class="border " rowspan="2">Tanggal Dikirim</th>
                                <th class="border " rowspan="2">Maksud Surat</th>
                                <th class="border " rowspan="2">Keterangan</th>
                                <th class="border " data-priority="1" rowspan="2">File Surat</th>
                            </tr>
                            <tr>
                                <th class="border text-nowrap text-center" data-order="1">Urut</th>
                                <th class="border text-nowrap text-center">Bendel</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['data'] as $no => $i)
                                <tr>

                                    <td>{{ $i->tanggal }}</td>
                                    <td>{{ $no + 1 }}</td>
                                    <td>{{ $i->bendel }}</td>
                                    <td>{{ $i->dari }}</td>
                                    <td>{{ $i->kepada }}</td>
                                    <td>{{ $i->tanggalSurat }}
                                        <div>Nomor: {{ $i->noSurat }}</div>
                                    </td>
                                    <td>{{ $i->tanggalKirim }} </td>
                                    <td>
                                        <pre>{{ $i->maksudSurat }}</pre>
                                    </td>
                                    <td>
                                        <pre>{{ $i->ket }}</pre>
                                    </td>
                                    <td>
                                        @if (!empty($i->fileSurat))
                                            {{ $GLOBALS['baseURL'] . 'upload/' . $i->fileSurat }}
                                        @else
                                            -
                                        @endif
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
