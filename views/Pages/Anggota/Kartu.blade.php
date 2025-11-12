@extends('Layout.out')
@php
    use app\Fungsi;
    if (!empty($Request->key)) {
        $data['data']->data = $data['data']->data->where('idAnggota', $Request->key)->values();
    }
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
@section('js')
    <script>
        @foreach ($data['data']->data as $item)
            @php
                $data['key'] = $item;
            @endphp
            new QRCode(document.getElementById("qrCode-{{ $data['key']->noAnggota }}"), {
                text: "{{ $data['key']->noAnggota }};{{ $data['key']->nama }}",
                width: 68,
                height: 68,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
        @endforeach
        $(document).ready(function() {
            window.print();
        });
    </script>

    <script>
        // Import library

        // Select div element




        $(document).ready(function() {
            adjustFontSize();


        });

        function adjustFontSize() {
            var container = document.getElementByClass('tempat-con');
            var text = document.getElementByClass('text-nama3');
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

@section('isi')
    <div class="container-fluid">
        @foreach ($data['data']->data as $item)
            @php
                $data['key'] = $item;
            @endphp
            <div class="row mt-5 justify-content-between">
                <div class="col-12">
                    <div class="card-body">
                        <div class="row justify-content-center" id="KTA">
                            <div class="col-sm-5 mx-5 col-12">
                                <img width="400" class="shadow-sm"
                                    src="assets/kartu/Salinan dari Blue Purple Creative Business Id Card (1).png"
                                    alt="">
                                <div class="d-flex flex-column" style="position: absolute;width: 400px;top: 0;">
                                    <div class="" style="height: 54px;">
                                    </div>
                                    <div class="d-flex" style="height: 199px;">
                                        <div class="w-50 d-flex flex-column" style=" height: 178px;">
                                            <div class="d-flex tempat-con align-items-center"
                                                style="margin-top: 13px;height: 35px;overflow: hidden">
                                                <span
                                                    class="text-nama text-nama3 text-nowrap">{{ empty($data['key']->namaKartu) ? $data['key']->nama : $data['key']->namaKartu }}</span>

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
                                        <div id="qrCode-{{ $data['key']->noAnggota }}"
                                            style="width: 68px;margin-right: 33.5px;"></div>
                                    </div>


                                </div>

                            </div>
                            <div class="col-sm-5 col-12">
                                <img width="400" class="shadow-sm"
                                    src="assets/kartu/Salinan dari Blue Purple Creative Business Id Card.png"
                                    alt="">

                            </div>

                        </div>
                    </div>
                </div>

            </div>
        @endforeach

    </div>
@endsection
