<div class="card-body ">
    <div class="row">
        @foreach ($data['anggota']->fields->chunk(1) as $v2 => $e2)
            @include('Komponen.input', [
                'e2' => $e2,
                'key' => isset($data['key']) ? $data['key'] : null,
            ])
        @endforeach
    </div>
</div>
<div class="card-footer d-flex flex-column mt-3">
    <div class="w-100 d-flex justify-content-end">
        {{-- <button type="reset" class="btn  btn-secondary shadow text-white me-2">Batal</button> --}}
        <a href="Profil{{ isset($Request->key) ? '?key=' . $Request->key : '' }}"
            class="btn  btn-secondary shadow text-white me-2">Batal</a>

        <input type="hidden" name="link" value="Profil{{ isset($Request->key) ? '?key=' . $Request->key : '' }}">
        @set($id = $data['data']->primary)
        @isset($data['key'])
            @foreach ($data['data']->cekP as $vs => $cek)
                <input type="hidden" name="cek[{{ $vs }}]" value="{{ $data['key']->$vs }}">
            @endforeach
            <input type="hidden" name="key" value="{{ $data['key']->$id }}">
            <button type="submit" id="submitButton" name="aksi" value="update"
                class="btn shadow btn-info   text-white  mx-2">Simpan</button>
        @else
            <button type="submit" id="submitButton" name="aksi" value="insert"
                class="btn shadow btn-info   text-white  mx-2">Simpan</button>
        @endisset

    </div>
</div>
