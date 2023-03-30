@php
    use app\Fungsi;
@endphp
@extends('Layout.html')
@section('js')
@endsection
@section('isi')
    <div class="row">

        <div class="col-lg-12 col-md-12">
            <div class="card card-secondary">
                <div class="card-header ">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Data</h3>
                        <span class="d-flex ">
                            {{--   <a href="namaBarang" class="btn mx-1 btn-info">Data Nama Barang</a>

                        <a href="Kategori" class="btn mx-1 btn-info">Data Kategori</a> --}}

                            <a href="{{ $data['link'] }}-Form" class="btn mx-1 btn-info">Input Data</a>
                        </span>
                    </div>
                </div>
                <table class="table text-nowrap  tb3 w-100">
                    <thead>
                        <tr>
                            <th style="width:1%" class="border-top-0">#</th>
                            <th class="border-top-0 text-nowrap">Nama</th>
                            <th class="border-top-0 text-nowrap">Unit Kerja</th>
                            <th class="border-top-0 text-nowrap">Jabatan</th>
                            <th class="border-top-0 text-nowrap">Level Akses</th>

                            {{-- @foreach ($data['data']->fields->except(['password']) as $v => $e)
                                <th class="border-top-0 text-nowrap">{{ $e->label }}</th>
                            @endforeach --}}
                            <th class="border-top-0">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['data']->data->sortBy('nama_obat')->values() as $no => $e)
                            <tr>
                                <td>{{ $no + 1 }}</td>
                                <td>
                                    {{ $e->nama }}
                                    <div class="text-muted">Nip: {{ $e->nip }}</div>
                                </td>
                                <td>
                                    {{ $e->unitKerja }}
                                    <div class="text-muted d-flex align-items-center"><span class="mr-1">PNS:</span> <span
                                            class="badge badge-{{ $e->pns ? 'primary' : 'secondary' }}">{{ $e->pns ? 'Ya' : 'Tidak' }}</span>
                                    </div>
                                </td>
                                <td>
                                    {{ $e->jabatan->jabatan }}
                                    <div class="text-muted d-flex align-items-center"><span
                                            class="mr-1">Pangkat/Gol:</span> <span
                                            class="">{{ $e->pangkat }}/{{ $e->gol }}</span>
                                    </div>
                                </td>
                                <td>
                                    {{ $e->levelAkses }}
                                    <div class="text-muted d-flex align-items-center"><span class="mr-1">Status
                                            Akses:</span>
                                        <span
                                            class="badge badge-{{ $e->statusAkses ? 'primary' : 'secondary' }}">{{ $e->statusAkses ? 'Ya' : 'Tidak' }}</span>
                                    </div>
                                </td>
                                {{-- @foreach ($data['data']->fields->except(['password']) as $v => $e2)
                                    @switch($v)
                                        @case('idNamaBarang')
                                            <td>{{ $e->kategori }} {{ $e->namaBarang }}</td>
                                        @break

                                        @case('harga')
                                            <td>Rp. {{ number_format($e->$v) }}</td>
                                        @break

                                        @case('alamat')
                                            <td>{!! str_replace(
                                                "\n",
                                                "<div>
                                                                                                                                                                                                                                                            <div>",
                                                $e->$v,
                                            ) !!}</td>
                                        @break

                                        @default
                                            <td class="text-sm font-weight-bold mb-0">{!! $e->$v !!} </td>
                                    @endswitch
                                @endforeach --}}
                                <td>
                                    <a href="{{ $data['link'] }}-Form?key={{ $e->$id }}&" data-toggle="tooltip"
                                        data-original-title="Edit Data"
                                        class="shadow btn text-white btn-sm btn-success mx-1">Edit</a>
                                    <a data-toggle="tooltip" data-original-title="Hapus Data"
                                        onclick="return confirm('Yakin? Menghapus barang akan menyebabkan data transaksi yang berhubungan dengan barang tersebut ikut terhapus')"
                                        href="{{ $data['link'] }}-CRUD?key={{ $e->$id }}&aksi=delete"
                                        class="shadow  btn btn-sm btn-danger mx-1">Hapus</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <!-- Column -->
    </div>
@endsection
