@extends('Layout.html')
@section('js')
    <script>
        var bank = [{
            "id": "Bank BCA (Bank Central Asia) (14)",
            "text": "Bank BCA (Bank Central Asia) (14)"
        }, {
            "id": "Bank Mandiri (8)",
            "text": "Bank Mandiri (8)"
        }, {
            "id": "Bank BNI (Bank Negara Indonesia) (9)",
            "text": "Bank BNI (Bank Negara Indonesia) (9)"
        }, {
            "id": "Bank Syariah Indonesia (Eks BNI SYARIAH) (427)",
            "text": "Bank Syariah Indonesia (Eks BNI SYARIAH) (427)"
        }, {
            "id": "Bank BRI (Bank Rakyat Indonesia) (2)",
            "text": "Bank BRI (Bank Rakyat Indonesia) (2)"
        }, {
            "id": "Bank Syariah Indonesia (Eks BSM) (451)",
            "text": "Bank Syariah Indonesia (Eks BSM) (451)"
        }, {
            "id": "Bank CIMB Niaga (22)",
            "text": "Bank CIMB Niaga (22)"
        }, {
            "id": "Bank CIMB Niaga Syariah (22)",
            "text": "Bank CIMB Niaga Syariah (22)"
        }, {
            "id": "Bank Muamalat (147)",
            "text": "Bank Muamalat (147)"
        }, {
            "id": "Bank BTPN (Bank Tabungan Pensiunan Nasional) (213)",
            "text": "Bank BTPN (Bank Tabungan Pensiunan Nasional) (213)"
        }, {
            "id": "Bank BTPN Syariah (547)",
            "text": "Bank BTPN Syariah (547)"
        }, {
            "id": "Jenius (213)",
            "text": "Jenius (213)"
        }, {
            "id": "Bank Syariah Indonesia (Eks BRI Syariah) (422)",
            "text": "Bank Syariah Indonesia (Eks BRI Syariah) (422)"
        }, {
            "id": "Bank Tabungan Negara (Bank BTN) (200)",
            "text": "Bank Tabungan Negara (Bank BTN) (200)"
        }, {
            "id": "Permata Bank (13)",
            "text": "Permata Bank (13)"
        }, {
            "id": "Bank Danamon (11)",
            "text": "Bank Danamon (11)"
        }, {
            "id": "Bank BII Maybank (16)",
            "text": "Bank BII Maybank (16)"
        }, {
            "id": "Bank Mega (426)",
            "text": "Bank Mega (426)"
        }, {
            "id": "Bank Sinar Mas (153)",
            "text": "Bank Sinar Mas (153)"
        }, {
            "id": "Bank Commonwealth (950)",
            "text": "Bank Commonwealth (950)"
        }, {
            "id": "Bank OCBC NISP (28)",
            "text": "Bank OCBC NISP (28)"
        }, {
            "id": "Bank KB Bukopin (441)",
            "text": "Bank KB Bukopin (441)"
        }, {
            "id": "Bank KB Bukopin Syariah (521)",
            "text": "Bank KB Bukopin Syariah (521)"
        }, {
            "id": "Bank BCA Syariah (536)",
            "text": "Bank BCA Syariah (536)"
        }, {
            "id": "Bank Lippo (26)",
            "text": "Bank Lippo (26)"
        }, {
            "id": "Citibank (31)",
            "text": "Citibank (31)"
        }, {
            "id": "Indosat Dompetku (789)",
            "text": "Indosat Dompetku (789)"
        }, {
            "id": "Telkomsel Tcash (911)",
            "text": "Telkomsel Tcash (911)"
        }, {
            "id": "LinkAja (911)",
            "text": "LinkAja (911)"
        }, {
            "id": "Bank DBS Indonesia (46)",
            "text": "Bank DBS Indonesia (46)"
        }, {
            "id": "Digibank (46)",
            "text": "Digibank (46)"
        }, {
            "id": "SeaBank (Eks Bank Kesejahteraan Ekonomi) (535)",
            "text": "SeaBank (Eks Bank Kesejahteraan Ekonomi) (535)"
        }, {
            "id": "Bank Jago (Eks Bank Artos Indonesia) (542)",
            "text": "Bank Jago (Eks Bank Artos Indonesia) (542)"
        }, {
            "id": "Bank UOB Indonesia (23)",
            "text": "Bank UOB Indonesia (23)"
        }, {
            "id": "TMRW by UOB Indonesia (23)",
            "text": "TMRW by UOB Indonesia (23)"
        }, {
            "id": "Bank Neo Commerce (Akulaku) (490)",
            "text": "Bank Neo Commerce (Akulaku) (490)"
        }, {
            "id": "Allo Bank (Eks Bank Harda) (567)",
            "text": "Allo Bank (Eks Bank Harda) (567)"
        }, {
            "id": "Bank Aladin Syariah (Eks Bank Maybank Indocorp) (947)",
            "text": "Bank Aladin Syariah (Eks Bank Maybank Indocorp) (947)"
        }, {
            "id": "Bank Jabar dan Banten (Bank BJB) (110)",
            "text": "Bank Jabar dan Banten (Bank BJB) (110)"
        }, {
            "id": "Bank DKI Jakarta (111)",
            "text": "Bank DKI Jakarta (111)"
        }, {
            "id": "BPD DIY (Yogyakarta) (112)",
            "text": "BPD DIY (Yogyakarta) (112)"
        }, {
            "id": "Bank JATENG (Jawa Tengah) (113)",
            "text": "Bank JATENG (Jawa Tengah) (113)"
        }, {
            "id": "Bank JATIM (Jawa Timur) (114)",
            "text": "Bank JATIM (Jawa Timur) (114)"
        }, {
            "id": "Bank Jambi (115)",
            "text": "Bank Jambi (115)"
        }, {
            "id": "BPD Aceh (116)",
            "text": "BPD Aceh (116)"
        }, {
            "id": "BPD Aceh Syariah (116)",
            "text": "BPD Aceh Syariah (116)"
        }, {
            "id": "Bank SUMUT (Sumatra Utara) (117)",
            "text": "Bank SUMUT (Sumatra Utara) (117)"
        }, {
            "id": "Bank NAGARI (Bank SUMBAR) (118)",
            "text": "Bank NAGARI (Bank SUMBAR) (118)"
        }, {
            "id": "Bank Riau Kepri (119)",
            "text": "Bank Riau Kepri (119)"
        }, {
            "id": "Bank SUMSEL BABEL (120)",
            "text": "Bank SUMSEL BABEL (120)"
        }, {
            "id": "Bank Lampung (121)",
            "text": "Bank Lampung (121)"
        }, {
            "id": "Bank KALSEL (Bank Kalimantan Selatan) (122)",
            "text": "Bank KALSEL (Bank Kalimantan Selatan) (122)"
        }, {
            "id": "Bank KALBAR (Bank Kalimantan Barat) (123)",
            "text": "Bank KALBAR (Bank Kalimantan Barat) (123)"
        }, {
            "id": "Bank KALTIMTARA (Bank Kalimantan Timur dan Utara) (124)",
            "text": "Bank KALTIMTARA (Bank Kalimantan Timur dan Utara) (124)"
        }, {
            "id": "Bank KALTENG (Bank Kalimantan Tengah) (125)",
            "text": "Bank KALTENG (Bank Kalimantan Tengah) (125)"
        }, {
            "id": "Bank SULSELBAR (Bank Sulawesi Selatan dan Barat) (126)",
            "text": "Bank SULSELBAR (Bank Sulawesi Selatan dan Barat) (126)"
        }, {
            "id": "Bank SULUTGO (Bank Sulawesi Utara dan Gorontalo) (127)",
            "text": "Bank SULUTGO (Bank Sulawesi Utara dan Gorontalo) (127)"
        }, {
            "id": "Bank NTB (128)",
            "text": "Bank NTB (128)"
        }, {
            "id": "Bank NTB Syariah (128)",
            "text": "Bank NTB Syariah (128)"
        }, {
            "id": "Bank BPD Bali (129)",
            "text": "Bank BPD Bali (129)"
        }, {
            "id": "Bank NTT (130)",
            "text": "Bank NTT (130)"
        }, {
            "id": "Bank Maluku MALUT (131)",
            "text": "Bank Maluku MALUT (131)"
        }, {
            "id": "Bank PAPUA (132)",
            "text": "Bank PAPUA (132)"
        }, {
            "id": "Bank Bengkulu (133)",
            "text": "Bank Bengkulu (133)"
        }, {
            "id": "Bank SULTENG (Bank Sulawesi Tengah) (134)",
            "text": "Bank SULTENG (Bank Sulawesi Tengah) (134)"
        }, {
            "id": "Bank SULTRA (135)",
            "text": "Bank SULTRA (135)"
        }, {
            "id": "Bank BPD Banten (137)",
            "text": "Bank BPD Banten (137)"
        }, {
            "id": "Bank Ekspor Indonesia (3)",
            "text": "Bank Ekspor Indonesia (3)"
        }, {
            "id": "Bank Panin (19)",
            "text": "Bank Panin (19)"
        }, {
            "id": "Bank Panin Dubai Syariah (517)",
            "text": "Bank Panin Dubai Syariah (517)"
        }, {
            "id": "Bank Arta Niaga Kencana (20)",
            "text": "Bank Arta Niaga Kencana (20)"
        }, {
            "id": "American Express Bank LTD (30)",
            "text": "American Express Bank LTD (30)"
        }, {
            "id": "Citibank N.A. (31)",
            "text": "Citibank N.A. (31)"
        }, {
            "id": "JP. Morgan Chase Bank, N.A. (32)",
            "text": "JP. Morgan Chase Bank, N.A. (32)"
        }, {
            "id": "Bank of America, N.A (33)",
            "text": "Bank of America, N.A (33)"
        }, {
            "id": "Ing Indonesia Bank (34)",
            "text": "Ing Indonesia Bank (34)"
        }, {
            "id": "Bank Multicor (36)",
            "text": "Bank Multicor (36)"
        }, {
            "id": "Bank Artha Graha Internasional (37)",
            "text": "Bank Artha Graha Internasional (37)"
        }, {
            "id": "Bank Credit Agricole Indosuez (39)",
            "text": "Bank Credit Agricole Indosuez (39)"
        }, {
            "id": "The Bangkok Bank Comp. LTD (40)",
            "text": "The Bangkok Bank Comp. LTD (40)"
        }, {
            "id": "Bank HSBC Indonesia (87)",
            "text": "Bank HSBC Indonesia (87)"
        }, {
            "id": "The Bank of Tokyo Mitsubishi UFJ LTD (42)",
            "text": "The Bank of Tokyo Mitsubishi UFJ LTD (42)"
        }, {
            "id": "Bank Sumitomo Mitsui Indonesia (45)",
            "text": "Bank Sumitomo Mitsui Indonesia (45)"
        }, {
            "id": "Bank Resona Perdania (47)",
            "text": "Bank Resona Perdania (47)"
        }, {
            "id": "Bank Mizuho Indonesia (48)",
            "text": "Bank Mizuho Indonesia (48)"
        }, {
            "id": "Standard Chartered Bank (50)",
            "text": "Standard Chartered Bank (50)"
        }, {
            "id": "Bank ABN AMRO (52)",
            "text": "Bank ABN AMRO (52)"
        }, {
            "id": "Bank Keppel Tatlee Buana (53)",
            "text": "Bank Keppel Tatlee Buana (53)"
        }, {
            "id": "Bank Capital Indonesia (54)",
            "text": "Bank Capital Indonesia (54)"
        }, {
            "id": "Bank BNP Paribas Indonesia (57)",
            "text": "Bank BNP Paribas Indonesia (57)"
        }, {
            "id": "Korea Exchange Bank Danamon (59)",
            "text": "Korea Exchange Bank Danamon (59)"
        }, {
            "id": "RABOBANK Internasional Indonesia (60)",
            "text": "RABOBANK Internasional Indonesia (60)"
        }, {
            "id": "Bank ANZ Indonesia (61)",
            "text": "Bank ANZ Indonesia (61)"
        }, {
            "id": "Bank Woori Saudara (212)",
            "text": "Bank Woori Saudara (212)"
        }, {
            "id": "Bank of China (69)",
            "text": "Bank of China (69)"
        }, {
            "id": "Bank Bumi Arta (76)",
            "text": "Bank Bumi Arta (76)"
        }, {
            "id": "Bank HSBC Indonesia (Eks. Bank Ekonomi) (87)",
            "text": "Bank HSBC Indonesia (Eks. Bank Ekonomi) (87)"
        }, {
            "id": "Bank AntarDaerah (88)",
            "text": "Bank AntarDaerah (88)"
        }, {
            "id": "Bank Haga (89)",
            "text": "Bank Haga (89)"
        }, {
            "id": "Bank IFI (93)",
            "text": "Bank IFI (93)"
        }, {
            "id": "Bank J Trust Indonesia (95)",
            "text": "Bank J Trust Indonesia (95)"
        }, {
            "id": "Bank Mayapada (97)",
            "text": "Bank Mayapada (97)"
        }, {
            "id": "Bank Nusantara Parahyangan (145)",
            "text": "Bank Nusantara Parahyangan (145)"
        }, {
            "id": "Bank Swadesi (Bank of India Indonesia) (146)",
            "text": "Bank Swadesi (Bank of India Indonesia) (146)"
        }, {
            "id": "Bank Mestika Dharma (151)",
            "text": "Bank Mestika Dharma (151)"
        }, {
            "id": "Bank SHINHAN Indonesia (Bank Metro Express) (152)",
            "text": "Bank SHINHAN Indonesia (Bank Metro Express) (152)"
        }, {
            "id": "Bank Maspion Indonesia (157)",
            "text": "Bank Maspion Indonesia (157)"
        }, {
            "id": "Bank Hagakita (159)",
            "text": "Bank Hagakita (159)"
        }, {
            "id": "Bank Ganesha (161)",
            "text": "Bank Ganesha (161)"
        }, {
            "id": "Bank Windu Kentjana (162)",
            "text": "Bank Windu Kentjana (162)"
        }, {
            "id": "Bank ICBC Indonesia (Halim Indonesia Bank) (164)",
            "text": "Bank ICBC Indonesia (Halim Indonesia Bank) (164)"
        }, {
            "id": "Bank Harmoni International (166)",
            "text": "Bank Harmoni International (166)"
        }, {
            "id": "Bank QNB Kesawan (Bank QNB Indonesia) (167)",
            "text": "Bank QNB Kesawan (Bank QNB Indonesia) (167)"
        }, {
            "id": "Bank Himpunan Saudara 1906 (212)",
            "text": "Bank Himpunan Saudara 1906 (212)"
        }, {
            "id": "Bank Swaguna (405)",
            "text": "Bank Swaguna (405)"
        }, {
            "id": "Bank Bisnis Internasional (459)",
            "text": "Bank Bisnis Internasional (459)"
        }, {
            "id": "Bank Sri Partha (466)",
            "text": "Bank Sri Partha (466)"
        }, {
            "id": "Bank Jasa Jakarta (472)",
            "text": "Bank Jasa Jakarta (472)"
        }, {
            "id": "Bank Hana (Eks. Bank Bintang Manunggal) (484)",
            "text": "Bank Hana (Eks. Bank Bintang Manunggal) (484)"
        }, {
            "id": "Bank MNC Internasional (Bank Bumiputera) (485)",
            "text": "Bank MNC Internasional (Bank Bumiputera) (485)"
        }, {
            "id": "Bank Yudha Bhakti (490)",
            "text": "Bank Yudha Bhakti (490)"
        }, {
            "id": "Bank Mitraniaga (491)",
            "text": "Bank Mitraniaga (491)"
        }, {
            "id": "Bank Raya (BRI Agro Niaga) (494)",
            "text": "Bank Raya (BRI Agro Niaga) (494)"
        }, {
            "id": "Bank SBI Indonesia (Bank Indomonex) (498)",
            "text": "Bank SBI Indonesia (Bank Indomonex) (498)"
        }, {
            "id": "Bank Royal Indonesia (501)",
            "text": "Bank Royal Indonesia (501)"
        }, {
            "id": "Bank National Nobu (Bank Alfindo) (503)",
            "text": "Bank National Nobu (Bank Alfindo) (503)"
        }, {
            "id": "Bank Mega Syariah (506)",
            "text": "Bank Mega Syariah (506)"
        }, {
            "id": "Bank Ina Perdana (513)",
            "text": "Bank Ina Perdana (513)"
        }, {
            "id": "Bank Harfa (517)",
            "text": "Bank Harfa (517)"
        }, {
            "id": "Prima Master Bank (520)",
            "text": "Prima Master Bank (520)"
        }, {
            "id": "Bank Persyarikatan Indonesia (521)",
            "text": "Bank Persyarikatan Indonesia (521)"
        }, {
            "id": "Bank Akita (525)",
            "text": "Bank Akita (525)"
        }, {
            "id": "Bank Oke Indonesia (Liman International Bank) (526)",
            "text": "Bank Oke Indonesia (Liman International Bank) (526)"
        }, {
            "id": "Anglomas Internasional Bank (531)",
            "text": "Anglomas Internasional Bank (531)"
        }, {
            "id": "Bank Sahabat Sampoerna (Bank Dipo International) (523)",
            "text": "Bank Sahabat Sampoerna (Bank Dipo International) (523)"
        }, {
            "id": "Bank Purba Danarta (547)",
            "text": "Bank Purba Danarta (547)"
        }, {
            "id": "Bank Multi Arta Sentosa (548)",
            "text": "Bank Multi Arta Sentosa (548)"
        }, {
            "id": "Bank Mayora Indonesia (553)",
            "text": "Bank Mayora Indonesia (553)"
        }, {
            "id": "Bank Index Selindo (555)",
            "text": "Bank Index Selindo (555)"
        }, {
            "id": "Bank Victoria International (566)",
            "text": "Bank Victoria International (566)"
        }, {
            "id": "Bank Eksekutif (558)",
            "text": "Bank Eksekutif (558)"
        }, {
            "id": "Centratama Nasional Bank (559)",
            "text": "Centratama Nasional Bank (559)"
        }, {
            "id": "Bank Fama Internasional (562)",
            "text": "Bank Fama Internasional (562)"
        }, {
            "id": "Bank Mandiri Taspen Pos (Bank Sinar Harapan Bali) (564)",
            "text": "Bank Mandiri Taspen Pos (Bank Sinar Harapan Bali) (564)"
        }, {
            "id": "Bank Agris (Bank Finconesia) (945)",
            "text": "Bank Agris (Bank Finconesia) (945)"
        }, {
            "id": "Bank Merincorp (946)",
            "text": "Bank Merincorp (946)"
        }, {
            "id": "Bank CTBC (China Trust) Indonesia (949)",
            "text": "Bank CTBC (China Trust) Indonesia (949)"
        }, {
            "id": "Bank BJB Syariah (425)",
            "text": "Bank BJB Syariah (425)"
        }, {
            "id": "BPR KS (Karyajatnika Sedaya) (688)",
            "text": "BPR KS (Karyajatnika Sedaya) (688)"
        }, {
            "id": "BPR Supra Artapersada (600)",
            "text": "BPR Supra Artapersada (600)"
        }, {
            "id": "BPR Danagung Abadi (28)",
            "text": "BPR Danagung Abadi (28)"
        }, {
            "id": "BPR Danagung Bakti (28)",
            "text": "BPR Danagung Bakti (28)"
        }, {
            "id": "BPR Danagung Ramulti (28)",
            "text": "BPR Danagung Ramulti (28)"
        }, {
            "id": "Bank IBK Indonesia (945)",
            "text": "Bank IBK Indonesia (945)"
        }];
        $("#bank1").select2({
            data: bank,
            theme: "bootstrap4",
        });
    </script>
    <script>
        const password1 = document.querySelector("#password1");
        const password2 = document.querySelector("#password2");
        const passwordError = document.querySelector("#password-error");
        const submitButton = document.getElementById("submitButton");

        function validatePassword() {
            if (password1.value !== password2.value) {
                password2.classList.add("is-invalid");
                password2.classList.remove("is-valid");

                passwordError.classList.remove("d-none");
                submitButton.disabled = true;

            } else {
                password2.classList.remove("is-invalid");
                password2.classList.add("is-valid");
                passwordError.classList.add("d-none");
                submitButton.disabled = false;
            }
        }

        password1.addEventListener("input", validatePassword);
        password2.addEventListener("input", validatePassword);
    </script>
    <script>
        // Simpan semua input kecuali password ke dalam localStorage ketika ada perubahan nilai pada form
        $("form :input:not(:password,:file)").change(function() {
            var formId = $(this).closest('form').attr('id');
            var formData = JSON.parse(localStorage.getItem(formId)) || {};
            formData[this.id] = $(this).val();
            localStorage.setItem(formId, JSON.stringify(formData));
        });

        // Muat kembali nilai-nilai input dari localStorage ketika halaman dimuat ulang
        $("form :input:not(:password,:file)").each(function() {
            var formId = $(this).closest('form').attr('id');
            var formData = JSON.parse(localStorage.getItem(formId)) || {};
            if (formData.hasOwnProperty(this.id)) {
                $(this).val(formData[this.id]);
            }
        });

        // Hapus semua data yang tersimpan di localStorage ketika tombol reset di klik
        $("form :reset").click(function() {
            var formId = $(this).closest('form').attr('id');
            localStorage.removeItem(formId);
        });
        turnstile.ready(function() {
            turnstile.render('#example-container', {
                sitekey: '{{ $_SERVER['CF_SITE'] }}',
                theme: 'light',
                callback: function(token2) {
                    $('#token').val(token2);
                    $('#btn-daftar').html(
                        '<button type="submit" id="submitButton" name="aksi" value="insert" class="btn shadow btn-info   text-white  mx-2">Daftar</button>'
                        );

                    $('[data-toggle="tooltip"]').tooltip('hide')
                    // console.log(`Challenge Success ${token2}`);
                },
            });
        });
        $(function() {
            $('[data-toggle="tooltip"]').tooltip()
        })
    </script>
@endsection
@section('isi')
    <!-- Outer Row -->
    <form class="row " action="Master-Anggota-CRUD" enctype="multipart/form-data" method="post">
        <div class="col-lg-4 col-12 mb-3">
            <div class="card o-hidden  border-bottom-info shadow ">
                <div class="card-body p-0">
                    <div class=" text-center">
                        <img src="upload/no-img-placeholder.png" class="w-100 rounded-top " id="image-preview">
                        <div class="custom-file">
                            <input type="file" required accept=".jpg, .png, .gif, .jpeg, .webp" onchange="previewImage()"
                                class=" custom-file-input" name="input[]" id="image-source">
                            <label class="custom-file-label text-left" for="image-source">Pilih Foto Profil</label>
                        </div>
                        <div class="input-group ">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card o-hidden  border-bottom-info shadow mt-3 ">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-info">Rekening untuk pembayaran SHU (Sisa Hasil Usaha) - sesuai
                        buku bank</h6>
                </div>
                <div class="card-body ">
                    <div class="row">
                        @foreach ($data['rekening']->fields->chunk(1) as $v2 => $e2)
                            <div class="col-12 col-lg-12">
                                @include('Komponen.input', [
                                    'e2' => $e2,
                                    'key' => isset($data['key']) ? $data['key'] : null,
                                ])
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8 col-12 ">
            <div class="card o-hidden  border-bottom-info shadow  ">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-info">Formulir Pendaftaran Keanggotaan</h6>
                </div>
                <div class="card-body ">
                    <div class="row">
                        @foreach ($data['anggota']->fields->chunk(1) as $v2 => $e2)
                            @include('Komponen.input', [
                                'e2' => $e2,
                                'key' => isset($data['key']) ? $data['key'] : null,
                            ])
                        @endforeach
                        <div class="col-12">
                            <input type="hidden" name="token" id="token">
                            <div id="example-container"></div>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex flex-column mt-3">
                    <div class="w-100 d-flex justify-content-end">
                        <button type="reset" class="btn  btn-secondary shadow text-white me-2">Batal</button>
                        <input type="hidden" name="link" value="BerhasilDaftar">
                        <div id="btn-daftar">
                            <button type="button" disabled="disabled" data-toggle="tooltip" data-placement="top"
                                title="Sedang Proses Validasi Bukan Bot"
                                class="btn btn-block rounded-pill btn-white disabled">Submit</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
