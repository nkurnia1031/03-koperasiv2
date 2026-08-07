@extends('Layout.out')

@section('css')
    <style>
        .table-bordered td,
        .table-bordered th {
            color: black !important;
            border: 1px solid #000000 !important;
        }

        td,
        th {
            padding: 5px 8px !important;
            color: black !important;
        }

        pre {
            border: 0;
            padding: 0;
            margin: 0;
            font-family: "Source Sans Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            white-space: pre-wrap;
        }
    </style>
@endsection

@section('isi')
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
                        <th colspan="3">Filter Data</th>
                    </tr>
                    @foreach ($data['filter'] as $i)
                        <tr>
                            <td>{{ $i->label }}</td>
                            <td style="width: 1%">:</td>
                            <td>{{ $i->val }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td>Pencarian</td>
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
                <table class="table text-nowrap table-striped table-bordered w-100">
                    <thead>
                        <tr>
                            <th>Nomor Urut</th>
                            @foreach ($data['fields'] as $field)
                                <th>{{ $field->label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['data'] as $no => $item)
                            <tr>
                                <td>{{ $no + 1 }}</td>
                                @foreach ($data['fields'] as $field)
                                    @php
                                        $name = $field->name;
                                        $value = $item->$name ?? '';
                                    @endphp
                                    <td>
                                        @if (in_array($name, ['hargaDasar', 'uangMukaMinimal']))
                                            Rp. {{ number_format((float) $value, 0, ',', '.') }}
                                        @elseif ($name == 'gambar')
                                            {{ !empty($value) ? $GLOBALS['baseURL'] . 'upload/' . $value : '-' }}
                                        @elseif (in_array($name, ['deskripsi', 'fasilitas']))
                                            <pre>{{ $value ?: '-' }}</pre>
                                        @else
                                            {{ $value ?: '-' }}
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
@endsection
