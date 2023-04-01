@php
    use app\Fungsi;
@endphp
@extends('Layout.html')
@section('js')
@endsection
@section('isi')
    <div class="row">

        <div class="col-lg-12 col-md-12">
            <div class="card o-hidden  border-bottom-info shadow  ">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <span>
                        <h6 class="m-0 font-weight-bold text-info">Data</h6>
                    </span>
                    <span> <a href="Master-Anggota-Form" class="btn btn-sm btn-info">Tambah Data</a> <a
                            href="Master-Anggota-Cetak-All" target="_blank" class="btn btn-sm btn-secondary">Cetak Formulir
                            Kolektif</a></span>
                </div>
                <div class="">
                    <table class="table text-nowrap  tb2 w-100">
                        <thead>
                            <tr>
                                <th style="width:1%" class="border-top-0">#</th>
                                <th class="border-top-0 text-nowrap">Nama</th>
                                <th class="border-top-0 text-nowrap">Unit Kerja</th>
                                <th class="border-top-0 text-nowrap">Kontak</th>
                                <th class="border-top-0 text-nowrap">Level Akses</th>
                                <th class="border-top-0 text-nowrap">Total Simpanan</th>

                                {{-- @foreach ($data['data']->fields->except(['password']) as $v => $e)
                                    <th class="border-top-0 text-nowrap">{{ $e->label }}</th>
                                @endforeach --}}
                                <th class="border-top-0">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['data']->data->sortBy('nama')->values() as $no => $e)
                                <tr>
                                    <td>{{ $no + 1 }}</td>
                                    <td>
                                        {{ $e->nama }}
                                        <br>
                                        <small class="text-muted">No. Anggota: {{ $e->noAnggota }}</small>
                                    </td>
                                    <td>
                                        {{ $e->unit }}
                                        <br>
                                        <small class="text-muted">No. Pekerja: {{ $e->nomorPekerja }}</small>
                                        <br>
                                        <small class="text-muted">Pengangkatan: {{ $e->pengangkatanKaryawanTetap }}</small>
                                    </td>
                                    <td>
                                        {{ $e->noTelepon }}
                                        <br>
                                        <small class="text-muted">Email: {{ $e->email }}</small>
                                        <br>
                                        <small class="text-muted text-wrap">Alamat: {{ $e->alamat }},
                                            {{ $e->kelurahan }},
                                            {{ $e->kecamatan }}, {{ $e->kota }} - {{ $e->kodePos }}</small>
                                    </td>
                                    <td>
                                        {{ $e->level }}
                                        <div>
                                            @if (!empty($e->ver))
                                                <small>Status: <span class="badge badge-success">Diverifikasi</span></small>
                                            @else
                                                <small>Status: <span class="badge badge-danger">Tidak
                                                        Diverifikasi</span></small>
                                            @endif
                                        </div>

                                    </td>
                                    <td>
                                        Rp.{{ number_format(25000000) }}
                                        <br>
                                        <small class="text-muted">Pokok: Rp.{{ number_format(500000) }}</small>
                                        <br>
                                        <small class="text-muted">Wajib: Rp.{{ number_format(16500000) }}</small>
                                        <br>

                                        <small class="text-muted">Sukarela: Rp.{{ number_format(8000000) }}</small>
                                    </td>

                                    <td>
                                        <a data-toggle="tooltip" data-original-title="Cetak Kartu"
                                            href="Master-Anggota-Cetak-Kartu?key={{ $e->$id }}"
                                            class="shadow  btn btn-sm btn-secondary mx-1">Cetak Kartu</a>
                                        <a data-toggle="tooltip" data-original-title="Cetak Formulir"
                                            href="Master-Anggota-Cetak?key={{ $e->$id }}"
                                            class="shadow  btn btn-sm btn-dark mx-1">Cetak Formulir</a>
                                        @if (empty($e->ver))
                                            <a data-toggle="tooltip" data-original-title="Verifikasi Anggota"
                                                onclick="return confirm('Anda yakin? ')"
                                                href="Master-Anggota-Verifikasi?key={{ $e->$id }}"
                                                class="shadow  btn btn-sm btn-primary mx-1">Verifikasi</a>
                                        @endif
                                        <a href="Profil?key={{ $e->$id }}&" data-toggle="tooltip"
                                            data-original-title="Profil"
                                            class="shadow btn text-white btn-sm btn-primary mx-1">Profil</a>
                                        <a href="Master-Anggota-Form?key={{ $e->$id }}&" data-toggle="tooltip"
                                            data-original-title="Edit Data"
                                            class="shadow btn text-white btn-sm btn-success mx-1">Edit</a>
                                        <a data-toggle="tooltip" data-original-title="Hapus Data"
                                            onclick="return confirm('Anda yakin? ')"
                                            href="Master-Anggota-CRUD?key={{ $e->$id }}&aksi=delete"
                                            class="shadow  btn btn-sm btn-danger mx-1">Hapus</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>


                </div>
            </div>
        </div>
        <!-- Column -->
    </div>
@endsection
