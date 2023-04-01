@extends('Layout.html')
@section('js')
@endsection
@section('isi')
    <div class="row align-items-center">

        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Simpanan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Coming soon</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Simpanan Pokok</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Coming soon</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Simpanan Wajib
                            </div>
                            <div class="row no-gutters align-items-center">
                                <div class="col-auto">
                                    <div class="h5 mb-0 mr-3 font-weight-bold text-gray-800">
                                        Coming soon</div>
                                </div>

                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Requests Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Simpanan Sukarela</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"> Coming soon</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-handshake fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row align-items-center">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 mb-2">
                            <div class="d-flex w-100 justify-content-between align-items-center">
                                <span>
                                    <h5 class="text-info">Informasi Pribadi</h5>
                                </span>
                                <div class="d-flex">
                                    @if ($Session['admin']->level == 'Admin')
                                        <a href="Master-Anggota" class="btn mr-2 btn-sm btn-warning"><i
                                                class="fas fa-arrow-left"></i>
                                            Kembali</a>
                                    @endif
                                    <a href="Cetak-Kartu" class="btn mr-2 btn-sm btn-secondary"><i
                                            class="fas fa-address-card"></i> Cetak Kartu</a>
                                    <a href="Master-Anggota-Cetak" class="btn mr-2 btn-sm btn-dark"><i
                                            class="fas fa-print"></i>
                                        Cetak Formulir</a>
                                    <a href="Profil-Update" class="btn mr-2 btn-sm btn-success"><i class="fas fa-edit"></i>
                                        Update Profil</a>

                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4 col-12">
                            @foreach ($data['anggota']->fields->only(['noAnggota', 'nama', 'nomorPekerja', 'unit', 'pengangkatanKaryawanTetap']) as $v => $k)
                                <div class="form-group"><label class="font-weight-bold form-control-label"
                                        for="text-{{ $v }}">{{ $k->label }}</label>
                                    <p class="my-0" id="text-{{ $v }}">
                                        {{ empty($data['key']->$v) ? '-' : $data['key']->$v }}</p>
                                </div>
                            @endforeach

                        </div>
                        <div class="col-lg-8 border-left border-info col-12">
                            <div class="row">
                                <div class="col-lg-6 col-12">
                                    @foreach ($data['anggota']->fields->only(['noTelepon', 'email', 'noKTP', 'npwp']) as $v => $k)
                                        <div class="form-group"><label class="font-weight-bold form-control-label"
                                                for="text-{{ $v }}">{{ $k->label }}</label>
                                            <p class="my-0" id="text-{{ $v }}">
                                                {{ empty($data['key']->$v) ? '-' : $data['key']->$v }}</p>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="col-lg-6 text-center col-12">
                                    <img src="upload/{{ !empty($data['key']->foto) ? $data['key']->foto : 'no-img-placeholder.png' }}"
                                        class="img-thumbnail shadow" alt="Foto Profil">

                                </div>
                                <div class="col-12">
                                    <div class="form-group"><label class="font-weight-bold form-control-label"
                                            for="text-alamat">Alamat</label>
                                        <p class="my-0" id="text-alamat">
                                            {{ empty($data['key']->alamat) ? '-' : $data['key']->alamat }}</p>
                                        <div class="d-flex">
                                            @foreach ($data['anggota']->fields->only(['kelurahan', 'kecamatan', 'kota', 'kodePos']) as $v2 => $k2)
                                                <span class="mr-3 d-flex">
                                                    <label class="font-weight-bold form-control-label">{{ $k2->label }}
                                                        :</label>
                                                    <p class="my-0 ml-2">
                                                        {{ empty($data['key']->$v2) ? '-' : $data['key']->$v2 }},</p>
                                                </span>
                                            @endforeach

                                        </div>
                                    </div>
                                </div>
                            </div>



                        </div>


                    </div>
                </div>
            </div>
        </div>
        <div class="col-4 h-100 mt-3">
            <div class="card shadow h-100">
                <div class="card-body">
                    <div class="row">
                        <div class="col-12">
                            <h5 class="h6 text-info">Rekening untuk pembayaran SHU (Sisa Hasil Usaha) - sesuai
                                buku bank</h5>
                        </div>
                        <div class="col-lg-12 col-12">
                            @foreach ($data['rekening']->fields as $v => $k)
                                <div class="form-group"><label class="font-weight-bold form-control-label"
                                        for="text-{{ $v }}">{{ $k->label }}</label>
                                    <p class="my-0" id="text-{{ $v }}">
                                        {{ empty($data['key']->rek->$v) ? '-' : $data['key']->rek->$v }}</p>
                                </div>
                            @endforeach

                        </div>



                    </div>
                </div>
            </div>
        </div>
        <div class="col-8 mt-3">
            <div class="card shadow">
                <div class="card-body">
                    <div class="row">
                        <div class="col-12">
                            <h5 class="h6 text-info">Informasi Tambahan</h5>
                        </div>
                        <div class="col-lg-6 col-12">
                            @foreach ($data['anggota']->fields->only(['namaIbuKandung', 'namaAhliWaris', 'statusPerkawinan', 'statusTempatTinggal']) as $v => $k)
                                <div class="form-group"><label class="font-weight-bold form-control-label"
                                        for="text-{{ $v }}">{{ $k->label }}</label>
                                    <p class="my-0" id="text-{{ $v }}">
                                        {{ empty($data['key']->$v) ? '-' : $data['key']->$v }}
                                        <strong>{{ $v == 'namaAhliWaris' ? '(' . $data['key']->hubunganAhliWaris . ')' : '' }}</strong>
                                    </p>
                                </div>
                            @endforeach
                        </div>
                        <div class="col-lg-6 border-left border-info col-12">
                            <div class="form-group"><label class="font-weight-bold form-control-label"
                                    for="text-ttl">Tempat, Tanggal Lahir</label>
                                <p class="my-0" id="text-text-ttl">
                                    {{ empty($data['key']->tempatLahir) ? '-' : $data['key']->tempatLahir }},
                                    {{ empty($data['key']->tanggalLahir) ? '-' : $data['key']->tanggalLahir }}</p>
                            </div>
                            @foreach ($data['anggota']->fields->only(['jk', 'agama', 'pendidikan']) as $v => $k)
                                <div class="form-group"><label class="font-weight-bold form-control-label"
                                        for="text-{{ $v }}">{{ $k->label }}</label>
                                    <p class="my-0" id="text-{{ $v }}">
                                        {{ empty($data['key']->$v) ? '-' : $data['key']->$v }}</p>
                                </div>
                            @endforeach
                        </div>




                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
