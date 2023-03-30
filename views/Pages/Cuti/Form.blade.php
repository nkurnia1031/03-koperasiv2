@php
    use app\Fungsi;
@endphp
@extends('Layout.html')
@section('modal')
@endsection
@section('js')
<script>
    function getPegawai(){
        
    }
</script>
@endsection
@section('isi')
    <div class="row">
        <div id="data-karyawan" style="display: none">{!! $data['pegawai']->data->toJson() !!}</div>
        <div class="col-lg-12 col-md-12">
            <div class="card card-{{ isset($Request->key) ? 'success' : 'info' }}">
                <div class="card-header">
                    <h3 class="card-title">Form Input</h3>
                </div>

                <form action="{{ "$data[link]-CRUD" }}" method="post" class="form-horizontal form-material"
                    enctype="multipart/form-data">
                    <div class="card-body">
                        <div class="row ">
                            <div class="col-12">
                                <div class="card ">
                                    <div class="card-body">
                                        <h4 class="h6"><strong>I. Data Pegawai</strong></h4>
                                        <div class="row">
                                            <div class="col-6">
                                                <div class="list-group">
                                                    <div href="#" class="list-group-item list-group-item-action "
                                                        aria-current="true">
                                                        <div
                                                            class="w-100 d-flex align-items-center justify-content-between">
                                                            <span>Pegawai :</span>
                                                            <span><select onchange="getPegawai()" id="idPegawai1"
                                                                    name="input[idPegawai]"
                                                                    class=" form-control select form-control-sm">
                                                                    @foreach ($data['pegawai']->data as $r => $et)
                                                                        <option data-index="{{ $r }}"
                                                                            value="{{ $et->idPegawai }}">
                                                                            {{ $et->nama }}</option>
                                                                    @endforeach
                                                                </select></span>
                                                        </div>
                                                    </div>

                                                    <div href="#" class="list-group-item list-group-item-action "
                                                        aria-current="true">
                                                        <div
                                                            class="w-100 d-flex align-items-center justify-content-between">
                                                            <span>Jabatan :</span>
                                                            <span id="idJabatan"></span>
                                                        </div>
                                                    </div>
                                                    <div href="#" class="list-group-item list-group-item-action "
                                                        aria-current="true">
                                                        <div
                                                            class="w-100 d-flex align-items-center justify-content-between">
                                                            <span>Unit Kerja :</span>
                                                            <span id="unitKerja"></span>
                                                        </div>
                                                    </div>


                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="list-group">
                                                    <div href="#" class="list-group-item list-group-item-action "
                                                        aria-current="true">
                                                        <div
                                                            class="w-100 d-flex align-items-center justify-content-between">
                                                            <span>NIP :</span>
                                                            <span id="nip"></span>
                                                        </div>
                                                    </div>
                                                    <div href="#" class="list-group-item list-group-item-action "
                                                        aria-current="true">
                                                        <div
                                                            class="w-100 d-flex align-items-center justify-content-between">
                                                            <span>Masa Kerja :</span>
                                                            <span id="masakerja"></span>
                                                        </div>
                                                    </div>
                                                    <div href="#" class="list-group-item list-group-item-action "
                                                        aria-current="true">
                                                        <div
                                                            class="w-100 d-flex align-items-center justify-content-between">
                                                            <span>Pangkat / Gol :</span>
                                                            <span id="pangkat"></span>
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                            </div>


                        </div>
                        <div class="card-footer d-flex flex-column mt-3">
                            <div class="w-100 d-flex justify-content-end">
                                <a href="{{ $data['link'] }}" class="btn  btn-secondary shadow text-white me-2">Batal</a>

                                <input type="hidden" name="link" value="{{ $data['link'] }}">
                                @set($id = $data['data']->primary)
                                @isset($Request->key)
                                    @foreach ($data['data']->cekP as $vs => $cek)
                                        <input type="hidden" name="cek[{{ $vs }}]" value="{{ $data['key']->$vs }}">
                                    @endforeach
                                    <input type="hidden" name="key" value="{{ $data['key']->$id }}">
                                    <button type="submit" name="aksi" value="update"
                                        class="btn shadow  btn-success text-white  mx-2">Simpan</button>
                                @else
                                    <button type="submit" name="aksi" value="insert"
                                        class="btn shadow btn-info   text-white  mx-2">Simpan</button>
                                @endisset
                            </div>
                        </div>
                </form>
            </div>
        </div>
    </div>

    </div>
@endsection
