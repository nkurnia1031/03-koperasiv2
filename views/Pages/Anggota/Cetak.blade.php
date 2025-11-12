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
                        <thead class="text-center">
                            <tr>
                                <th class="border  text-nowrap text-center">Nomor Urut</th>
                                @foreach ($data['fields'] as $no => $i)
                                    <th class="border text-nowrap">{{ $i->label }}</th>
                                @endforeach
                                <th>Bank</th>
                                <th>No. Rekening</th>
                                <th>SHU</th>
                                <th>Total Simpanan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['data'] as $no => $i)
                                <tr>
                                    <td class="text-center">{{ $no + 1 }}</td>
                                    @foreach ($data['fields'] as $no2 => $i2)
                                        <td>
                                            @php
                                                $t = $i2->name;
                                            @endphp
                                            @if (in_array($i2->name, ['alamat', 'instansi', 'keperluan']))
                                                <pre>{{ $i->$t }}</pre>
                                            @elseif (in_array($i2->name, ['foto']))
                                                <img src="upload/{{ $i->$t }}" width="100" class="img-thumbnail"
                                                    alt="" srcset="">
                                            @elseif (in_array($i2->name, ['simpananPokok', 'saldoAwal', 'modalPenyertaan']))
                                                Rp.{{ number_format($i->$t) }}
                                            @else
                                                {{ $i->$t }}
                                            @endif


                                        </td>
                                    @endforeach
                                    <td>{{ $i->rek->bank }}</td>
                                    <td>{{ $i->rek->noRekening }}</td>
                                    <td>
                                        <ul class="p-0" style="list-style: none">
                                            @foreach ($i->shu as $i2)
                                                <li>
                                                    <div class="d-flex w-100 justify-content-between">
                                                        <strong>{{ $i2->tahun }}</strong>
                                                        <span class="ml-5">Rp.{{ number_format($i2->shu) }}</span>
                                                    </div>

                                                </li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td> Rp.{{ number_format($i->totalSim) }}</td>
                                </tr>
                            @endforeach


                        </tbody>

                    </table>


                </div>
            </div>
        </div>
    </div>
@endsection
