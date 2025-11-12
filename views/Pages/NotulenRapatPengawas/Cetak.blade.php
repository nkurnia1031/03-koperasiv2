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
                    <table class="table  table-striped table-bordered  w-100" id="idTable">
                        <thead class="text-center">
                            <tr>
                                <th style="width: 1%" class="border border-left-0  text-nowrap text-center">Nomor Urut</th>
                                @foreach ($data['fields'] as $a)
                                    <th class="border text-wrap">{{ $a->label }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['data'] as $no => $i)
                                <tr>
                                    <td class="text-center">{{ $no + 1 }}</td>
                                    @foreach ($data['fields'] as $v => $a)
                                        @php
                                            $v = $a->name;
                                        @endphp
                                        <td class="text-center">
                                            @if (in_array($v, ['undanganHadir']))
                                                <pre class="text-left text-nowrap">{{ $i->$v }}</pre>
                                            @elseif(in_array($v, ['ttdKetua', 'ttdNotulis']))
                                                <img width="100" src="{{ $i->$v }}" alt=""
                                                    srcset="">
                                            @elseif(in_array($v, ['pengawasHadir']))
                                                @foreach ($i->$v as $i2)
                                                    <span class="badge badge-dark mb-2 mx-1 text-white"
                                                        style="zoom: 120%">{{ $i2 }}</span>
                                                @endforeach
                                            @elseif(in_array($v, ['acara', 'keputusan']))
                                                {!! $i->$v !!}
                                            @else
                                                <span class=" text-nowrap">{{ $i->$v }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach


                        </tbody>

                    </table>


                </div>
            </div>
        </div>
    </div>
@endsection
