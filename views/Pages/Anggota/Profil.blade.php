@extends('Layout.html')
@section('js')
    <script>
        new QRCode(document.getElementById("qrCode"), {
            text: "{{ $data['key']->noAnggota }};{{ $data['key']->nama }}",
            width: 68,
            height: 68,
            colorDark: "#000000",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });
    </script>
    <script src="assets/mine/jspdf.min.js"></script>
    <script src="assets/mine/html2canvas.min.js"></script>

    <script>
        // Import library

        // Select div element
        const divElement = document.querySelector('#KTA');

        // Select button element
        const downloadBtn = document.querySelector('#downloadPDF');
        const downloadBtn2 = document.querySelector('#downloadImage');

        // Add event listener to button
        downloadBtn.addEventListener('click', () => {
            // Convert div to canvas
            html2canvas(divElement, {
                scrollX: 0,
                scrollY: 0,
                scale: window.devicePixelRatio, // Ensure high resolution
            }).then(canvas => {
                // Convert canvas to image data
                const imageData = canvas.toDataURL('image/png');

                // Create new PDF object
                const pdf = new jsPDF('landscape', 'mm', 'a4');

                // Add image to PDF
                pdf.addImage(imageData, 'PNG', -20, 20);

                // Save PDF and download
                pdf.save('myPdf.pdf');
            });
        });
        downloadBtn2.addEventListener('click', () => {
            // Convert div to canvas
            html2canvas(divElement, {
                scale: 3,
                dpi: 300 // faktor skala 2x
            }).then(canvas => {
                // Convert canvas to image data
                // mengonversi canvas ke URL gambar
                var imgData = canvas.toDataURL('image/png');

                // membuat elemen anchor untuk download
                var downloadLink = document.createElement('a');

                // menambahkan atribut download pada elemen anchor
                downloadLink.download = 'KTA.png';

                // mengatur URL dari elemen anchor
                downloadLink.href = imgData;

                // menambahkan elemen anchor ke dokumen
                document.body.appendChild(downloadLink);

                // mengklik elemen anchor untuk mengunduh gambar
                downloadLink.click();

                // menghapus elemen anchor dari dokumen
                document.body.removeChild(downloadLink);
            });
        });

        function setShu() {
            let jum = $('#select-shu').children('option:selected').data('shu');
            $('#value-shu').html(jum);
        }
        $(document).ready(function() {
            setShu();
            adjustFontSize();
            $('#select-shu').change(function() {
                setShu();

            });

        });

        function adjustFontSize() {
            var container = document.getElementById('tempat-con');
            var text = document.getElementById('text-nama3');
            console.log(text)
            console.log(container)


            // Calculate the scale factor based on container width and text length
            var scaleFactor = container.offsetWidth / (text.scrollWidth + 100);

            // Set the font size using the calculated scale factor
            var fontSize = Math.min(1.2, scaleFactor) * 100 + '%';
            text.style.fontSize = fontSize;
        }

        // Call the adjustFontSize function initially and on window resize
        window.onload = window.onresize = adjustFontSize;
    </script>
@endsection
@section('isi')
@section('css')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@100&family=Montserrat:wght@300&display=swap"
        rel="stylesheet">
    <style>
        .textKartu {
            font-size: calc(1rem);
            /* ukuran font awal */
            line-height: 0;
            /* ketinggian baris */
            max-width: 100%;
            /* batas lebar */
            overflow: hidden;
            /* agar teks melebihi batas tersembunyi */
            text-overflow: ellipsis;
            font-weight: 688;
            /* menambahkan elipsis jika teks melebihi batas */
        }

        .text-nama {
            font-family: 'Montserrat', sans-serif;

            color: #FFFFFF;
            font-weight: 1000;
            margin-left: 20px
        }

        .text-lain {
            font-family: 'Josefin Sans', sans-serif;
            font-size: calc(0.8rem);
            color: #FFFFFF;
            line-height: 0.9 !important;
            font-weight: 600;

        }

        .text-lain2 {
            font-family: 'Josefin Sans', sans-serif;
            font-size: calc(0.9rem);
            color: #FFFFFF;
            line-height: 0.9 !important;
            font-weight: 600;

        }

        .textKartu {
            /* font-size: clamp(1rem, calc(1.2rem + 0.5vw), 2rem); */
            /* 1rem = ukuran font minimum, 2rem = ukuran font maksimum */
        }
    </style>
@endsection
@if (!in_array($data['key']->level, ['Admin', 'Management']))
    <div class="row align-items-center">

        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Simpanan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                Rp.{{ number_format($data['key']->totalSim) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-9 col-md-6 mb-4">
            <div class="row">
                <!-- Earnings (Monthly) Card Example -->
                <div class="col-xl-3 col-md-6 ">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Simpanan Pokok</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        Rp.{{ number_format($data['key']->simpananPokok) }}
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                <!-- Earnings (Monthly) Card Example -->
                <div class="col-xl-3 col-md-6 ">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Simpanan Wajib
                                    </div>
                                    <div class="row no-gutters align-items-center">
                                        <div class="col-auto">
                                            <div class="h5 mb-0 mr-3 font-weight-bold text-gray-800">
                                                Rp.{{ number_format($data['key']->totalWajib) }}
                                            </div>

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
                <div class="col-xl-3 col-md-6 ">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Modal Pernyertaan</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        Rp.{{ number_format($data['key']->modalPenyertaan) }}</div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-handshake fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 ">
                    <div class="card border-left-danger shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                        SHU <select id="select-shu" style="font-weight: bolder;">

                                            @foreach ($data['key']->shu as $v => $k)
                                                <option {{ $k->tahun == $data['key']->tahunMax ? 'selected' : '' }}
                                                    data-shu=" Rp.{{ number_format($k->shu) }}">{{ $k->tahun }}
                                                </option>
                                            @endforeach
                                        </select></div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800" id="value-shu">0</div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-file-invoice fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>




    </div>
@endif
<div class="row align-items-center">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-body">
                <div class="row">
                    <div class="col-12 mb-2">
                        <div class="d-flex w-100 flex-wrap justify-content-between align-items-center">
                            <span>
                                <h5 class="text-info">Informasi Pribadi</h5>
                            </span>
                            <div class="d-flex flex-wrap">
                                @if (in_array($Session['admin']->level, ['Admin','Management', 'Sekretaris' , 'Bendahara I','Bendahara II']))
                                    <span> <a href="Master-Anggota" class="btn mb-1 mr-2 btn-sm btn-warning"><i
                                                class="fas fa-arrow-left"></i>
                                            Kembali</a></span>
                                @endif
                                @if (in_array($Session['admin']->level, ['Admin','Management', 'Sekretaris' , 'Bendahara I','Bendahara II']))
                                
                                    <span> <a href="#KTA" class="btn mb-1 mr-2 btn-sm btn-info"><i
                                                class="fas fa-address-card"></i>
                                            Kartu Anggota</a></span>
                                    <span><a href="Master-Anggota-CetakPendaftaran{{ isset($Request->key) ? '?key=' . $Request->key : '' }}"
                                            target="_blank" class="btn mb-1 mr-2 btn-sm btn-dark"><i
                                                class="fas fa-print"></i>
                                            Cetak Surat Kuasa Potong Gaji</a></span>
                                    <span><a href="Master-Anggota-Cetak{{ isset($Request->key) ? '?key=' . $Request->key : '' }}"
                                            target="_blank" class="btn mb-1 mr-2 btn-sm btn-dark"><i
                                                class="fas fa-print"></i>
                                            Cetak Formulir Daftar Anggota</a></span>
                                @endif

                                @if ($Session['admin']->level == 'Anggota')
                                    <span><a href="Profil-Update" class="btn mb-1 mr-2 btn-sm btn-success"><i
                                                class="fas fa-edit"></i>
                                            Update Profil</a></span>
                                    <span><a href="Master-Anggota-CetakPendaftaran" target="_blank"
                                            class="btn mb-1 mr-2 btn-sm btn-dark"><i class="fas fa-print"></i>
                                            Download Kuasa Potong Gaji</a></span>
                                    <span><a href="Master-Anggota-Cetak" target="_blank"
                                            class="btn mb-1 mr-2 btn-sm btn-dark"><i class="fas fa-print"></i>
                                            Download Formulir Anggota</a></span>
                                @else
                                    @if (isset($Request->key))
                                @if (in_array($Session['admin']->level, ['Admin','Management', 'Sekretaris' , 'Bendahara I','Bendahara II']))

                                            <span><a href="Profil-Update?key={{ $Request->key }}&"
                                                    class="btn mb-1 mr-2 btn-sm btn-success"><i class="fas fa-edit"></i>
                                                    Update Profil</a></span>
                                        @endif
                                    @else
                                        <span><a href="Profil-Update" class="btn mb-1 mr-2 btn-sm btn-success"><i
                                                    class="fas fa-edit"></i>
                                                Update Profil</a></span>
                                    @endif
                                @endif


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
                        <div class="row justify-content-between">
                            <div class="col-lg-6 col-12">
                                @foreach ($data['anggota']->fields->only(['noTelepon', 'email', 'noKTP', 'npwp']) as $v => $k)
                                    <div class="form-group"><label class="font-weight-bold form-control-label"
                                            for="text-{{ $v }}">{{ $k->label }}</label>
                                        <p class="my-0" id="text-{{ $v }}">
                                            {{ empty($data['key']->$v) ? '-' : $data['key']->$v }}</p>
                                    </div>
                                @endforeach
                            </div>
                            <div class="col-lg-3 text-center col-12">
                                <img src="upload/{{ !empty($data['key']->foto) ? $data['key']->foto : 'no-img-placeholder.png' }}"
                                    class="img-thumbnail shadow" alt="Foto Profil">

                            </div>
                            <div class="col-12">
                                <div class="form-group"><label class="font-weight-bold form-control-label"
                                        for="text-alamat">Alamat</label>
                                    <p class="my-0" id="text-alamat">
                                        {{ empty($data['key']->alamat) ? '-' : $data['key']->alamat }}</p>
                                    <div class="d-flex flex-wrap mt-2">
                                        @foreach ($data['anggota']->fields->only(['kelurahan', 'kecamatan', 'kota', 'kodePos']) as $v2 => $k2)
                                            <span class="mr-3 mb-2 d-flex flex-wrap">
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
    @if (!in_array($data['key']->level, ['Admin', 'Management']))
        <div class="col-lg-4 col-12 h-100 mt-3">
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
    @endif

    <div class="col-lg-8 col-12 mt-3">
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
    @if (!in_array($data['key']->level, ['Admin', 'Management']))
        <div class="col-12 h-100 mt-3">
            <div class="card shadow h-100">
                <div class="d-flex justify-content-end">
                    <span> <a href="javascript:;" id="downloadImage" class="btn mb-1 mr-2 btn-sm btn-dark"><i
                                class="fas fa-address-card"></i>
                            Download Image</a></span>
                    <span> <a href="javascript:;" id="downloadPDF" class="btn mb-1 mr-2 btn-sm btn-dark"><i
                                class="fas fa-address-card"></i>
                            Download PDF</a></span>
                    <span> <a href="Master-Anggota-Kartu-All{{ isset($Request->key) ? '?key=' . $Request->key : '' }}"
                            class="btn mb-1 mr-2 btn-sm btn-dark"><i class="fas fa-print"></i>
                            Print</a></span>




                </div>
                <div class="card-body table-responsive">
                    <div class="row justify-content-center " style="min-width: 1200px" id="KTA">
                        <div class="col-lg-4 mx-5 col-5">
                            <img width="400" class="shadow-sm"
                                src="assets/kartu/Salinan dari Blue Purple Creative Business Id Card (1).png"
                                alt="">
                            <div class="d-flex flex-column" style="position: absolute;width: 400px;top: 0;">
                                <div class="" style="height: 54px;">
                                </div>
                                <div class="d-flex" style="height: 199px;">
                                    <div class="w-50 d-flex flex-column" style=" height: 178px;">
                                        <div id="tempat-con" class="d-flex align-items-center"
                                            style="margin-top: 13px;height: 35px;overflow: hidden">
                                            <span id="text-nama3"
                                                class="text-nama  text-nowrap">{{ empty($data['key']->namaKartu) ? $data['key']->nama : $data['key']->namaKartu }}</span>

                                        </div>
                                        <div class="d-flex flex-column"
                                            style="margin-left: 24px;margin-right: 15px;margin-top: 12px;height: 46px;height: 81px;overflow: hidden;padding: 2px;">
                                            <span class="text-lain  text-nowrap">
                                                {{ $data['key']->noTelepon }}
                                            </span>
                                            <span class="text-lain  text-nowrap">
                                                {{ $data['key']->email }}
                                            </span>
                                            <span class="text-lain  text-nowrap" style="margin-top: 4px">
                                                https://koperasi-ppt.com/
                                            </span>
                                            <span class="text-lain  text-warp"
                                                style="margin-top: 4px;height: 22px;overflow: hidden;width: 130px;">
                                                {{ $data['key']->alamat }}

                                            </span>

                                        </div>
                                        <div class="d-flex flex-column"
                                            style="margin-left: 30px;margin-right: 51px;margin-top: 8px;height: 46px;height: 22px;overflow: hidden;padding: 2px;">
                                            <span class="text-lain2 text-nowrap">
                                                {{ $data['key']->noAnggota }}
                                            </span>


                                        </div>
                                    </div>
                                    <div class="w-50 "
                                        style="
                                        height: 163px;
                                        padding-right: 29px;
                                        padding-left: 30px;
                                        /* padding-bottom: 76px; */
                                        ">
                                        <div class=" d-flex justify-content-center align-items-center"
                                            style="position: absolute;margin-top: 35%;margin-left: 22px;z-index: 9;">
                                            <div class="d-flex textKartu align-items-center justify-content-center"
                                                style="width: 101px;background: #2a180e;height: 33px;font-family: 'Josefin Sans', sans-serif;color: #FFFFFF">
                                                <span class=" text-nowrap">{{ $data['key']->level }}</span>
                                            </div>
                                        </div>
                                        <img class="w-100 h-100 shadow"
                                            src="upload/{{ !empty($data['key']->foto) ? $data['key']->foto : 'no-img-placeholder.png' }}"
                                            alt="">


                                    </div>
                                </div>
                                <div class="d-flex justify-content-center" style="height: 67px;margin-top: -75px;">
                                    <div id="qrCode" style="width: 68px;margin-right: 33.5px;"></div>
                                </div>


                            </div>

                        </div>
                        <div class="col-lg-4 col-5">
                            <img width="400" class="shadow-sm"
                                src="assets/kartu/Salinan dari Blue Purple Creative Business Id Card.png"
                                alt="">

                        </div>

                    </div>
                </div>
            </div>
        </div>
    @endif



</div>
@endsection
