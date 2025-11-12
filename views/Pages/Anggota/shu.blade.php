<div class="card-body table-responsive" id="app">
    <h6>Riwayat SHU</h6>
    <table class="table  table-hover table-striped" id="idTable" class="w-100">
        <thead>
            <tr>
                <th class="text-center">Tahun</th>
                <th class="text-center">SHU</th>
                @if (in_array($Session['admin']->level, ['Admin']))
                    <th class="text-center">Action</th>
                @endif

            </tr>
        </thead>
        <tbody>
            <tr v-for="(a,index) in data">
                <td class="text-center">@{{ a.tahun }}</td>
                <td class="text-center">Rp.@{{ numberFormat(a.shu) }}</td>
                @if (in_array($Session['admin']->level, ['Admin']))
                    <td>
                        <div class="d-flex w-100">
                            {{-- <a @click="EditData(index)" href="javascript:;" data-toggle="tooltip"
                                data-original-title="Edit Data"
                                class="shadow btn text-white btn-sm btn-success mx-1">Edit</a> --}}
                            <a @click="HapusData(index)" data-toggle="tooltip" data-original-title="Hapus Data"
                                class="shadow  btn btn-sm btn-danger mx-1">Hapus</a>
                        </div>
                    </td>
                @endif
            </tr>
        </tbody>
        @if (in_array($Session['admin']->level, ['Admin']))
            {{-- <tfoot>
                <tr>

                    <th>
                        <input type="number" @keydown="handleKeyDown" v-model="tahun" id="tahunShu"
                            class="form-control">
                    </th>
                    <th>
                        <input type="hidden" v-model="idAnggota" id="idAnggotaShu" name="input[idAnggota]">
                        <input class="form-control" @keydown="handleKeyDown" id="shuShu" type="text"
                            data-inputmask="'alias': 'currency','digits': 2, 'prefix': 'Rp. '">

                    </th>
                    <th class="text-center">

                        <button type="button" @click="onSubmit()" name="aksi"
                            class="btn btn-primary btn-sm">Simpan</button>
                    </th>
                </tr>
            </tfoot> --}}
        @endif

    </table>


</div>
{{-- <div class="card-footer d-flex flex-column mt-3">
    <div class="w-100 d-flex justify-content-end">
        <a href="Profil{{ isset($Request->key) ? '?key=' . $Request->key : '' }}"
            class="btn  btn-secondary shadow text-white me-2">Kembali</a>



    </div>
</div> --}}
