<div class="card-body ">
    <div class="row">
        @if ($data['sec'] == 'tanda_tangan')
            <div class="col-12">
                <label class="col-form-label font-weight-bold" for="profile-signature-pad">Tanda Tangan</label>
                <div id="profile-signature-preview"
                    class="profile-signature-preview mb-3 {{ empty($data['key']->tandaTangan ?? '') ? 'd-none' : '' }}">
                    <div class="small text-muted mb-1">Tanda tangan saat ini</div>
                    @if (!empty($data['key']->tandaTangan ?? ''))
                        <img src="{{ $data['key']->tandaTangan }}" data-signature-normalize="twice"
                            alt="Tanda tangan {{ $data['key']->nama }}">
                    @endif
                </div>
                <div class="profile-signature-box mb-2">
                    <canvas id="profile-signature-pad"></canvas>
                </div>
                <input type="hidden" id="profile-tandaTangan" name="input[tandaTangan]"
                    value="{{ $data['key']->tandaTangan ?? '' }}">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="profile-clear-signature">
                    Hapus / Tanda Tangan Ulang
                </button>
                <small class="form-text text-muted">Gambar tanda tangan baru jika ingin mengganti tanda tangan lama.</small>
            </div>
        @else
            @if ($data['sec'] === 'tambahan')
                <div class="col-12">
                    <p class="small text-muted mb-3" data-profile-required-note>
                        Semua kolom pada tab Informasi Tambahan wajib diisi untuk menyimpan profil.
                    </p>
                </div>
            @endif
            @foreach ($data['anggota']->fields->chunk(1) as $v2 => $e2)
                @include('Komponen.input', [
                    'e2' => $e2,
                    'key' => isset($data['key']) ? $data['key'] : null,
                ])
            @endforeach
        @endif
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
