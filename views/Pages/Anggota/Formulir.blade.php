@php
    use app\Fungsi;
@endphp
<style>
    body {
        color: black !important;
        font-size: 9pt;
        font-family: 'Times New Roman', Times, serif !important
    }

    .mb-1 {
        margin-bottom: 0 !important;
    }
</style>

<div class="container">
    @foreach ($data['data']->data as $item)
        @php
            $data['satu'] = $item;
        @endphp
        <div class="row mt-5 justify-content-between">
            <div class="col-7">
                <div class="d-flex align-items-center">
                    <div class="mr-4"><img src="upload/logo2.png" width="120" alt=""></div>
                    <div class="d-flex flex-column">
                        <div><strong>Koperasi Jasa Pekerja Putri Tujuh</strong></div>
                        <div>Gedung Koperasi Putri Tujuh, Jl. Cilacap, Kel. Bukit Datuk, Kec. Dumai Selatan, Kota Dumai,
                            Provinsi Riau. Kode Pos : 28825</div>
                        <div>Telp. (0765) 443369, 443398 Facs. 0765-31532</div>
                        <div>Email : customer.care@koperasi-ppt.com</div>
                        <div>www.koperasi-ppt.com</div>

                    </div>
                </div>

            </div>
            <div class="col-2">
                <div class="d-flex align-items-center d-flex flex-column text-uppercase p-1"
                    style="border: solid 3px black">
                    <img height="150" style="height: 150px !important;" class="img-fluid"
                        src="upload/{{ !empty($data['satu']->foto) ? $data['satu']->foto : 'profil.png' }}"
                        alt="Foto Profil">

                    {{-- <div><strong class="font-weight-bolder text-uppercase">Khusus Karyawan tetap</strong></div>
                    <div class="mt-3">KELOMPOK PERUSAHAAN</div>
                    <div class="font-weight-bold ">PT Pertamina</div> --}}
                </div>

            </div>
        </div>
        <div class="row mb-5">
            <div class="col-12 mt-2">
                <ul class="font-weight-bold">
                    <li>Seluruh data formulir wajib diisi dengan lengkap dan benar</li>
                    <li>Lampirkan Fotocopy KTP, ID Card & NPWP</li>
                    {{-- <li>Simpanan Pokok disetor langsung ke Koperasi Jasa Pekerja Putri Tujuh atau transfer bank melalui
                        :
                        <ul>
                            <li>BANK PERMATA Cabang Hayam Wuruk a/n Koperasi Jasa Pekerja Putri Tujuh No. Acc :
                                0-200-162-099
                                <br>
                                <span class="font-weight-normal"> (Bukti Transfer dikirim ke KAI atau fax ke 021.
                                    65835022)
                                    up. Bag. Keanggotaan, dengan
                                    menyertakan formulir
                                    pendaftaran )</span>
                            </li>
                        </ul>
                    </li> --}}
                </ul>
            </div>
            <div class="col-12 mt-3">
                <h4 class="text-center font-weight-bold">FORMULIR DAFTAR ANGGOTA</h4>
                <p class="font-weight-bold mb-0">Saya yang bertanda tangan di bawah ini mengajukan permohonan untuk
                    menjadi
                    anggota :
                </p>
                <div class="border-1 border border-dark px-3 py-1">
                    <table class="table-borderless w-100">
                        @foreach ($data['data']->fields as $r => $i)
                            @if ($r === 'tandaTangan')
                                @continue
                            @endif
                            @switch($r)
                                @case('jk')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" " style="vertical-align: middle">
                                            <div class="row mx-0 no-gutters mb-1 py-1 align-items-center">
                                                <div class="col-6">
                                                    <div class="d-flex">
                                                        <span class="mx-2">
                                                            <input
                                                                {{ $data['satu']->$r == 'Laki-Laki' ? 'checked' : 'disabled' }}
                                                                type="checkbox" class="mr-1">Laki-Laki
                                                        </span>
                                                        <span class="mx-2">
                                                            <input type="checkbox"
                                                                {{ $data['satu']->$r == 'Perempuan' ? 'checked' : 'disabled' }}
                                                                class="mr-1">Perempuan
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="d-flex align-items-center w-100 ">
                                                        <span class="mr-2">Agama</span>
                                                        <span class="mr-2">:</span>
                                                        <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                            {{ $data['satu']->agama }}
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('statusTempatTinggal')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" " style="vertical-align: middle">
                                            <div class="row mx-0 no-gutters mb-1 py-1 align-items-center">
                                                <div class="col-12">
                                                    <div class="d-flex">
                                                        @foreach (Fungsi::$statusTinggal as $r2 => $et)
                                                            <span class="mx-2">
                                                                <input {{ $data['satu']->$r == $et ? 'checked' : 'disabled' }}
                                                                    type="checkbox" class="mr-1">{{ $et }}
                                                            </span>
                                                        @endforeach


                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('pendidikan')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" " style="vertical-align: middle">
                                            <div class="row mx-0 no-gutters mb-1 py-1 align-items-center">
                                                <div class="col-12">
                                                    <div class="d-flex">
                                                        @foreach (Fungsi::$pendidikan as $r2 => $et)
                                                            <span class="mx-2">
                                                                <input {{ $data['satu']->$r == $et ? 'checked' : 'disabled' }}
                                                                    type="checkbox" class="mr-1">{{ $et }}
                                                            </span>
                                                        @endforeach


                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('statusPerkawinan')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" " style="vertical-align: middle">
                                            <div class="row mx-0 no-gutters mb-1 py-1 align-items-center">
                                                <div class="col-12">
                                                    <div class="d-flex">
                                                        @foreach (Fungsi::$statusPerkawinan as $r2 => $et)
                                                            <span class="mx-2">
                                                                <input {{ $data['satu']->$r == $et ? 'checked' : 'disabled' }}
                                                                    type="checkbox" class="mr-1">{{ $et }}
                                                            </span>
                                                        @endforeach


                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('hubunganAhliWaris')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" " style="vertical-align: middle">
                                            <div class="row mx-0 no-gutters mb-1 py-1 align-items-center">
                                                <div class="col-12">
                                                    <div class="d-flex">
                                                        @foreach (Fungsi::$hubunganAhliWaris as $r2 => $et)
                                                            <span class="mx-2">
                                                                <input {{ $data['satu']->$r == $et ? 'checked' : 'disabled' }}
                                                                    type="checkbox" class="mr-1">{{ $et }}
                                                            </span>
                                                        @endforeach


                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('tempatLahir')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 1%;vertical-align: top">{{ $i->label }}</th>
                                        <th style="width: 1%;vertical-align: top">:</th>
                                        <th class=" " style="vertical-align: top">
                                            <div class="row mx-0 no-gutters mb-1 py-1 ">
                                                <div class="col-6 mr-3">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        {{ $data['satu']->$r }}
                                                    </div>
                                                </div>
                                                <div class="col-1">
                                                    <div class="d-flex align-items-center w-100 ">
                                                        <div class="d-flex flex-column mr-3">
                                                            <div class="d-flex">
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['tgl'][0] }}
                                                                </div>
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['tgl'][1] }}
                                                                </div>

                                                            </div>
                                                            <div class="d-flex  justify-content-around"><span>tgl</span>
                                                                <span>/</span>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex flex-column mr-3">
                                                            <div class="d-flex">
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['bln'][0] }}
                                                                </div>
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['bln'][1] }}

                                                                </div>

                                                            </div>
                                                            <div class="d-flex justify-content-around"><span>bln</span>
                                                                <span>/</span>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex flex-column ">
                                                            <div class="d-flex">
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['thn'][0] }}

                                                                </div>
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['thn'][1] }}

                                                                </div>
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['thn'][2] }}

                                                                </div>
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['thn'][3] }}

                                                                </div>

                                                            </div>
                                                            <div class="d-flex  justify-content-around"><span>thn</span>
                                                            </div>
                                                        </div>

                                                    </div>

                                                </div>
                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('alamat')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 1%;vertical-align: top">{{ $i->label }}
                                        </th>
                                        <th style="width: 1%;vertical-align: top">:</th>
                                        <th class=" " style="vertical-align: top">
                                            <div class="row mx-0 no-gutters mb-1 py-1 ">
                                                <div class="col-12 ">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        {{ $data['satu']->$r }}
                                                    </div>
                                                </div>
                                                <div class="col-12 ">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        <div class="mx-0 no-gutters row">
                                                            <div class="col-6">
                                                                <span class="mr-3">Kelurahan</span> <span
                                                                    class="mr-3">:</span>
                                                                {{ $data['satu']->kelurahan }}
                                                            </div>
                                                            <div class="col-6">
                                                                <span class="mr-3">Kecamatan</span> <span
                                                                    class="mr-3">:</span>
                                                                {{ $data['satu']->kecamatan }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-8 ">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        <span class="mr-3">Kotamadya/ Kabupaten</span> <span
                                                            class="mr-3">:</span>
                                                        {{ $data['satu']->kota }}
                                                    </div>
                                                </div>
                                                <div class="col-3 ml-5 ">
                                                    <div class="d-flex align-items-center">
                                                        <span class="text-nowrap mr-2">Kode Pos</span>
                                                        <div class="d-flex flex-column ">
                                                            <div class="d-flex">
                                                                @foreach (str_split($data['satu']->kodePos) as $ix)
                                                                    <div
                                                                        class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                        {{ $ix }}

                                                                    </div>
                                                                @endforeach



                                                            </div>

                                                        </div>

                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @default
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" ">
                                            <div class="border-1 mb-1 py-1 px-2 border-dark border h-100">
                                                {{ $data['satu']->$r }}
                                            </div>
                                        </th>
                                    </tr>
                            @endswitch
                        @endforeach

                    </table>

                </div>
                <div class="border-1 border border-dark mt-3 px-3 py-1">
                    <table class="table-borderless w-100">
                        @foreach ($data['data']->fields2 as $r => $i)
                            @switch($r)
                                @case('jk')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" " style="vertical-align: middle">
                                            <div class="row mx-0 no-gutters mb-1 py-1 align-items-center">
                                                <div class="col-6">
                                                    <div class="d-flex">
                                                        <span class="mx-2">
                                                            <input
                                                                {{ $data['satu']->$r == 'Laki-Laki' ? 'checked' : 'disabled' }}
                                                                type="checkbox" class="mr-1">Laki-Laki
                                                        </span>
                                                        <span class="mx-2">
                                                            <input type="checkbox"
                                                                {{ $data['satu']->$r == 'Perempuan' ? 'checked' : 'disabled' }}
                                                                class="mr-1">Perempuan
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="d-flex align-items-center w-100 ">
                                                        <span class="mr-2">Agama</span>
                                                        <span class="mr-2">:</span>
                                                        <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                            {{ $data['satu']->agama }}
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('statusTempatTinggal')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" " style="vertical-align: middle">
                                            <div class="row mx-0 no-gutters mb-1 py-1 align-items-center">
                                                <div class="col-12">
                                                    <div class="d-flex">
                                                        @foreach (Fungsi::$statusTinggal as $r2 => $et)
                                                            <span class="mx-2">
                                                                <input {{ $data['satu']->$r == $et ? 'checked' : 'disabled' }}
                                                                    type="checkbox" class="mr-1">{{ $et }}
                                                            </span>
                                                        @endforeach


                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('pendidikan')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" " style="vertical-align: middle">
                                            <div class="row mx-0 no-gutters mb-1 py-1 align-items-center">
                                                <div class="col-12">
                                                    <div class="d-flex">
                                                        @foreach (Fungsi::$pendidikan as $r2 => $et)
                                                            <span class="mx-2">
                                                                <input {{ $data['satu']->$r == $et ? 'checked' : 'disabled' }}
                                                                    type="checkbox" class="mr-1">{{ $et }}
                                                            </span>
                                                        @endforeach


                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('statusPerkawinan')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" " style="vertical-align: middle">
                                            <div class="row mx-0 no-gutters mb-1 py-1 align-items-center">
                                                <div class="col-12">
                                                    <div class="d-flex">
                                                        @foreach (Fungsi::$statusPerkawinan as $r2 => $et)
                                                            <span class="mx-2">
                                                                <input {{ $data['satu']->$r == $et ? 'checked' : 'disabled' }}
                                                                    type="checkbox" class="mr-1">{{ $et }}
                                                            </span>
                                                        @endforeach


                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('hubunganAhliWaris')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" " style="vertical-align: middle">
                                            <div class="row mx-0 no-gutters mb-1 py-1 align-items-center">
                                                <div class="col-12">
                                                    <div class="d-flex">
                                                        @foreach (Fungsi::$hubunganAhliWaris as $r2 => $et)
                                                            <span class="mx-2">
                                                                <input {{ $data['satu']->$r == $et ? 'checked' : 'disabled' }}
                                                                    type="checkbox" class="mr-1">{{ $et }}
                                                            </span>
                                                        @endforeach


                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('tempatLahir')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 1%;vertical-align: top">{{ $i->label }}
                                        </th>
                                        <th style="width: 1%;vertical-align: top">:</th>
                                        <th class=" " style="vertical-align: top">
                                            <div class="row mx-0 no-gutters mb-1 py-1 ">
                                                <div class="col-6 mr-3">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        {{ $data['satu']->$r }}
                                                    </div>
                                                </div>
                                                <div class="col-1">
                                                    <div class="d-flex align-items-center w-100 ">
                                                        <div class="d-flex flex-column mr-3">
                                                            <div class="d-flex">
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['tgl'][0] }}
                                                                </div>
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['tgl'][1] }}
                                                                </div>

                                                            </div>
                                                            <div class="d-flex  justify-content-around"><span>tgl</span>
                                                                <span>/</span>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex flex-column mr-3">
                                                            <div class="d-flex">
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['bln'][0] }}
                                                                </div>
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['bln'][1] }}

                                                                </div>

                                                            </div>
                                                            <div class="d-flex justify-content-around"><span>bln</span>
                                                                <span>/</span>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex flex-column ">
                                                            <div class="d-flex">
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['thn'][0] }}

                                                                </div>
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['thn'][1] }}

                                                                </div>
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['thn'][2] }}

                                                                </div>
                                                                <div
                                                                    class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                    {{ $data['satu']->lahir2['thn'][3] }}

                                                                </div>

                                                            </div>
                                                            <div class="d-flex  justify-content-around"><span>thn</span>
                                                            </div>
                                                        </div>

                                                    </div>

                                                </div>
                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @case('alamat')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 1%;vertical-align: top">{{ $i->label }}
                                        </th>
                                        <th style="width: 1%;vertical-align: top">:</th>
                                        <th class=" " style="vertical-align: top">
                                            <div class="row mx-0 no-gutters mb-1 py-1 ">
                                                <div class="col-12 ">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        {{ $data['satu']->$r }}
                                                    </div>
                                                </div>
                                                <div class="col-12 ">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        <div class="mx-0 no-gutters row">
                                                            <div class="col-6">
                                                                <span class="mr-3">Kelurahan</span> <span
                                                                    class="mr-3">:</span>
                                                                {{ $data['satu']->kelurahan }}
                                                            </div>
                                                            <div class="col-6">
                                                                <span class="mr-3">Kecamatan</span> <span
                                                                    class="mr-3">:</span>
                                                                {{ $data['satu']->kecamatan }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-8 ">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        <span class="mr-3">Kotamadya/ Kabupaten</span> <span
                                                            class="mr-3">:</span>
                                                        {{ $data['satu']->kota }}
                                                    </div>
                                                </div>
                                                <div class="col-3 ml-5 ">
                                                    <div class="d-flex align-items-center">
                                                        <span class="text-nowrap mr-2">Kode Pos</span>
                                                        <div class="d-flex flex-column ">
                                                            <div class="d-flex">
                                                                @foreach (str_split($data['satu']->kodePos) as $ix)
                                                                    <div
                                                                        class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                        {{ $ix }}

                                                                    </div>
                                                                @endforeach



                                                            </div>

                                                        </div>

                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @default
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" ">
                                            <div class="border-1 mb-1 py-1 px-2 border-dark border h-100">
                                                {{ $data['satu']->$r }}
                                            </div>
                                        </th>
                                    </tr>
                            @endswitch
                        @endforeach

                    </table>

                </div>
                <div class="border-1 border border-dark mt-3 px-3 py-1">
                    <table class="table-borderless w-100">
                        <tr>
                            <th colspan="3">
                                <p class="mb-0">Rekening untuk pembayaran SHU (Sisa Hasil Usaha) - sesuai buku bank
                                </p>
                            </th>
                        </tr>
                        @foreach ($data['rekening']->fields as $r => $i)
                            @switch($r)
                                @case('alamat')
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 1%;vertical-align: top">{{ $i->label }}
                                        </th>
                                        <th style="width: 1%;vertical-align: top">:</th>
                                        <th class=" " style="vertical-align: top">
                                            <div class="row mx-0 no-gutters mb-1 py-1 ">
                                                <div class="col-12 ">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        {{ $data['satu']->$r }}
                                                    </div>
                                                </div>
                                                <div class="col-12 ">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        <div class="mx-0 no-gutters row">
                                                            <div class="col-6">
                                                                <span class="mr-3">Kelurahan</span> <span
                                                                    class="mr-3">:</span>
                                                                {{ $data['satu']->kelurahan }}
                                                            </div>
                                                            <div class="col-6">
                                                                <span class="mr-3">Kecamatan</span> <span
                                                                    class="mr-3">:</span>
                                                                {{ $data['satu']->kecamatan }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-8 ">
                                                    <div class="border-1 mb-1 py-1 px-2 w-100 border-dark border ">
                                                        <span class="mr-3">Kotamadya/ Kabupaten</span> <span
                                                            class="mr-3">:</span>
                                                        {{ $data['satu']->kota }}
                                                    </div>
                                                </div>
                                                <div class="col-3 ml-5 ">
                                                    <div class="d-flex align-items-center">
                                                        <span class="text-nowrap mr-2">Kode Pos</span>
                                                        <div class="d-flex flex-column ">
                                                            <div class="d-flex">
                                                                @foreach (str_split($data['satu']->kodePos) as $ix)
                                                                    <div
                                                                        class="border-1 mb-1 py-1 px-2 w-100 border-dark border h-100">
                                                                        {{ $ix }}

                                                                    </div>
                                                                @endforeach



                                                            </div>

                                                        </div>

                                                    </div>
                                                </div>

                                            </div>
                                        </th>
                                    </tr>
                                @break

                                @default
                                    <tr class="my-1">
                                        <th class="text-nowrap" style="width: 19%">{{ $i->label }}</th>
                                        <th style="width: 1%">:</th>
                                        <th class=" ">
                                            <div class="border-1 mb-1 py-1 px-2 border-dark border h-100">
                                                {{ $data['satu']->rek->$r }}
                                            </div>
                                        </th>
                                    </tr>
                            @endswitch
                        @endforeach

                    </table>

                </div>
                <p class="font-weight-bold mb-0">
                    Bersedia memenuhi semua ketentuan yang tertera dalam Anggaran Dasar, Anggaran Rumah Tangga ,
                    Peraturan
                    khusus
                    dan kebijakan - kebijakan lainnya yang terdapat di Koperasi Jasa Pekerja Putri Tujuh
                </p>
                <p class="font-weight-bold mb-0 text-left">
                    Demikian permohonan saya, dan semua data sudah di isi dengan benar.
                </p>
                <div class="row justify-content-end mb-5">
                    <div class="col-4">
                        <table align="center" style="">
                            <tr>
                                <td class=" text-nowrap"> <b style="color:black;"> Dumai, {{ date('d') }}
                                        {{ Fungsi::$bulan[date('n')] }} {{ date('Y') }}</b></td>
                            </tr>
                            <tr>
                                <td class="text-center">
                                    <p style="color:black" class="m-0 p-0 ">
                                        <b style="color:black;">
                                            Pemohon
                                        </b>

                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td class="">
                                    <p style="color:black" class="m-0 p-0 ">

                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-center">
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    {{-- <div class=" mt-3 text-center border-1 border border-dark"
                                        style="width: 50px; height: 40px;">
                                        Materai <br> 6000
                                    </div> --}}


                                    @if (!empty($data['satu']->tandaTangan ?? ''))
                                        <img src="{{ $data['satu']->tandaTangan }}" data-signature-normalize="twice"
                                            alt="Tanda tangan {{ $data['satu']->nama }}"
                                            style="display:block;width:180px;height:68px;object-fit:contain;margin:6px auto;">
                                    @else
                                        <br>
                                        <br>
                                        <br>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td style="color: black;">
                                    <p class="m-0 p-0">
                                        ({{ !empty($data['satu']->tandaTangan ?? '') ? $data['satu']->nama : '..........................................................' }})
                                    </p>
                                    <p class="m-0 p-0 text-center">
                                    </p>
                                    <p class="m-0 p-0 text-center">
                                        Tanda Tangan
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

            </div>



        </div>
    @endforeach

</div>
