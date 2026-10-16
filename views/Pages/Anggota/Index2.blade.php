@php
    use app\Fungsi;
    use app\Model\AnggotaNew;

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
                    <span>
                        @if ($Session['admin']->level == 'Admin')
                            <a href="Master-Anggota-Form" class="btn btn-sm btn-info">Tambah Data</a>
                            @if (isset($Request->verif))
                                <a href="Master-Anggota" class="btn btn-sm btn-warning">Kembali</a>
                            @else
                                <a href="?verif=true" class="btn btn-sm btn-warning">Verifikasi Anggota Baru <span
                                        class="badge badge-danger">
                                        {{ AnggotaNew::getBelumVerif()->count() }}</span></a>
                            @endif
                        @endif
                        <a href="Master-Anggota-Excel" target="_blank" class="btn btn-sm btn-success">Export Excel</a>
                        <a href="Master-Anggota-Cetak-All" target="_blank" class="btn btn-sm btn-dark">Cetak Formulir
                            Daftar Anggota
                            Kolektif</a>
                    </span>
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
                                {{-- <th class="border-top-0 text-nowrap">Total Simpanan</th> --}}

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

                                        <small>{{ $e->bagian }}</small>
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
                                    {{-- <td>
                                        Rp.{{ number_format(25000000) }}
                                        <br>
                                        <small class="text-muted">Pokok: Rp.{{ number_format(500000) }}</small>
                                        <br>
                                        <small class="text-muted">Wajib: Rp.{{ number_format(16500000) }}</small>
                                        <br>

                                        <small class="text-muted">Sukarela: Rp.{{ number_format(8000000) }}</small>
                                    </td> --}}

                                    <td>
                                        <a href="Master-Anggota-CetakPendaftaran?key={{ $e->$id }}" target="_blank"
                                            class="btn mr-2 btn-sm btn-dark"><i class="fas fa-print"></i>
                                            Cetak Formulir Pendaftaran Anggota</a>
                                        <a href="Master-Anggota-Cetak?key={{ $e->$id }}" target="_blank"
                                            class="btn mr-2 btn-sm btn-dark"><i class="fas fa-print"></i>
                                            Cetak Formulir Daftar Anggota</a>
                                        @if ($Session['admin']->level == 'Admin')
                                            @if (empty($e->ver))
                                                <form method="post" action="Master-Anggota-Verifikasi" class="d-inline"
                                                    onsubmit="return confirm('Anda yakin? ')">
                                                    <input type="hidden" name="_hrd_csrf" value="{{ $_SESSION['_hrd_csrf'] ?? '' }}">
                                                    <input type="hidden" name="key" value="{{ $e->$id }}">
                                                    <button type="submit" data-toggle="tooltip" data-original-title="Verifikasi Anggota"
                                                        class="shadow btn btn-sm btn-primary mx-1">Verifikasi</button>
                                                </form>
                                            @endif
                                        @endif
                                        <a href="Profil?key={{ $e->$id }}&" data-toggle="tooltip"
                                            data-original-title="Profil"
                                            class="shadow btn text-white btn-sm btn-primary mx-1">Profil</a>
                                        @if ($Session['admin']->level == 'Admin')
                                            <a href="Profil-Update?key={{ $e->$id }}&" data-toggle="tooltip"
                                                data-original-title="Edit Data"
                                                class="shadow btn text-white btn-sm btn-success mx-1">Edit</a>
                                            <form method="post" action="Master-Anggota-CRUD" class="d-inline"
                                                onsubmit="return confirm('Anda yakin? ')">
                                                <input type="hidden" name="_hrd_csrf" value="{{ $_SESSION['_hrd_csrf'] ?? '' }}">
                                                <input type="hidden" name="key" value="{{ $e->$id }}">
                                                <input type="hidden" name="aksi" value="delete">
                                                <input type="hidden" name="link" value="Master-Anggota">
                                                <button type="submit" data-toggle="tooltip" data-original-title="Hapus Data"
                                                    class="shadow btn btn-sm btn-danger mx-1">Hapus</button>
                                            </form>
                                        @endif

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
