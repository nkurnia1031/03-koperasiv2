@php
    use app\Fungsi;
@endphp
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
    </script>
    <script>
        const {
            createApp
        } = Vue

        app = createApp({
            data() {
                return {
                    key: '',
                    index: '',
                    method: 'post',
                    edit: false,
                    tanggapan: false,
                    data: '',
                    fields: '',
                    filter: '',
                    lastQuery: '',
                    // ttdNotulis: null,
                    // ttdKetua: null,
                    // ttdNotulis2: '',
                    // ttdKetua2: '',
                    tambahan: [],
                    request: {
                        'q': null,
                        'SortBy': 'tanggal',
                        'SortWith': 'DESC',
                        'limit': 100
                    },
                    proses: false,
                    prosesFilter: false,
                    form: false,
                    idTable: '#idTable',
                    primary: "",
                    baseURL: "Pegawai",
                    datatable: null
                }
            },
            computed: {
                // a computed getter
                data2() {
                    // `this` points to the component instance
                    if (this.data != '') {

                        return this.data.all();
                    } else {
                        return this.data;

                    }

                },
                fieldBank() {
                    if (!this.fields) return this.fieldholder;
                    return this.fields.where('name', 'bank').first();
                },
                fieldLevel() {
                    if (!this.fields) return this.fieldholder;
                    return this.fields.where('name', 'level').first();
                },
                fieldJk() {
                    if (!this.fields) return this.fieldholder;
                    return this.fields.where('name', 'jk').first();
                },
                fields2() {
                    field = null;
                    // if (app.tambahan.length > 0) {
                    //     if (!app.tanggapan) {
                    //         field = app.tambahan.fieldsAnggota;
                    //     } else {
                    //         field = app.tambahan.fieldsPengurus;
                    //     }
                    // }


                    if (this.fields != '') {
                        r = this.fields;
                        if (field != null) {
                            r = r.whereIn('name', field);
                        }
                        return r.chunk(1).all();
                    } else {
                        return this.fields;

                    }

                }
            },


            mounted() {

                this.GetData();

            },
            beforeUpdated() {


            },
            updated() {


            },
            methods: {
                onAfterEnter() {
                    $('.select').select2({
                        theme: "bootstrap4",

                    });
                    $("#bank1").select2({
                        data: bank,
                        theme: "bootstrap4",
                        tags: true,
                    });
                    $("#bank1").change((e) => {
                        this.fieldBank.val = e.target.value;
                    });
                    $("#level1").change((e) => {
                        this.fieldLevel.val = e.target.value;
                    });
                    $("#jk1").change((e) => {
                        this.fieldJk.val = e.target.value;
                    });


                },
                numberFormat(number, decimals = 0, decimalSeparator = ',', thousandsSeparator = '.') {
                    return numberFormat(number, decimals, decimalSeparator, thousandsSeparator)
                },
                hapusDatatable() {
                    if (app.datatable != null) {
                        app.datatable.destroy();
                        app.datatable = null;
                    }
                },
                inisiasiLagi() {

                    setTimeout(function() {



                        app.datatable = AktifDataTable2(app.idTable);

                        inisiasiAwal();
                    }, 100);
                },
                inArray(needle, haystack) {
                    return inArray(needle, haystack);
                },
                setPDF(pdf) {
                    PDFObject.embed(pdf, "#example1");
                },
                onFilter() {
                    this.prosesFilter = true;
                    const form = document.querySelector('#form-filter');
                    const formData = new FormData(form);
                    const urlSearchParams = new URLSearchParams(formData);
                    const queryString = urlSearchParams.toString();
                    this.lastQuery = queryString;
                    this.GetData("?" + queryString);
                },

                HapusData(index) {
                    if (confirm("Apakah Anda yakin?")) {
                        this.hapusDatatable();

                        const formData = new FormData();
                        const key = app.data.get(index)[app.primary];
                        axiosInstance.delete(`/${this.baseURL}-CRUD?key=` + key, {})
                            .then(function(response) {
                                data = response.data;
                                app.proses = false;
                                if (data.status) {
                                    app.data.forget(index);
                                    app.filter = collect(data.data.filter);

                                    // _.debounce(function() {
                                    //         app.datatable = AktifDataTable2(app.idTable);
                                    //     }, 500),
                                    //     app.datatable = AktifDataTable2(app.idTable);
                                    new Toast({
                                        message: data.data.msg,
                                        type: 'success'
                                    });
                                    app.inisiasiLagi();

                                } else {
                                    new Toast({
                                        message: data.data.msg,
                                        type: 'danger'
                                    });
                                }

                            }).catch(function(error) {
                                new Toast({
                                    message: error,
                                    type: 'danger'
                                });
                                console.log(error);
                            });

                    }
                },
                GetData(request = '') {
                    this.hapusDatatable();

                    axiosInstance.get(`/${this.baseURL}-Api` + request, {

                        })
                        .then(function(response) {
                            data = response.data;
                            if (data.status) {
                                app.fields = collect(data.data.fields);
                                app.tambahan = data.data.tambahan;
                                app.filter = collect(data.data.filter);
                                app.data = collect(data.data.data);
                                app.primary = data.data.primary;
                                app.request = data.data.request;

                                app.inisiasiLagi();


                            } else {
                                new Toast({
                                    message: data.data.msg,
                                    type: 'danger'
                                });
                            }

                        })
                        .catch(function(error) {
                            new Toast({
                                message: error,
                                type: 'danger'
                            });

                        });

                    this.prosesFilter = false;



                },
                Tanggapan(index) {
                    app.EditData(index);
                },
                EditData(index) {
                    this.index = index;
                    const data = app.data.get(index);
                    this.key = data[this.primary];
                    this.fields = this.fields.transform((item, key) => {
                        item.val = data[item.name];

                        if (item.name == 'password') {
                            item.val = '';
                            item.req = false;
                        }
                        return item;
                    });


                    this.form = true;
                    this.edit = true;

                    setTimeout(function() {
                        var target = $('#atas');
                        if (target.length) {
                            $('html, body').stop().animate({
                                scrollTop: target.offset().top
                            }, 1000);
                        }
                    }, 100);

                },
                onSubmit(event) {
                    this.hapusDatatable();
                    this.proses = true;
                    const form = document.querySelector('#form-input');

                    // Membuat objek FormData
                    const formData = new FormData(form);
                    // Mengirim request dengan axios
                    const fileInput = document.getElementById('foto');
                    if (fileInput != null) {
                        if (fileInput.files[0] != undefined) {
                            formData.append('input[foto]', fileInput.files[0]);
                        }
                    }

                    if (this.edit) {
                        formData.append('update', true);

                    }
                    axiosInstance({
                            method: this.method,
                            url: `/${this.baseURL}-CRUD`,
                            data: formData
                        })
                        .then(function(response) {
                            data = response.data;
                            app.proses = false;
                            if (data.status) {
                                if (app.edit) {
                                    app.form = false;
                                    app.edit = false;
                                    var hasil = app.data.get(app.index);
                                    for (let index = 0; index < app.fields.count(); index++) {
                                        var fieldnya = app.fields.get(index);
                                        hasil[fieldnya.name] = data.data.data[fieldnya.name];
                                        // console.log(fieldnya.name, fieldnya.val);

                                    }

                                } else {
                                    app.data.push(data.data.data);

                                }
                                app.filter = collect(data.data.filter);
                                $('#form-input').trigger('reset');
                                app.fields = app.fields.transform((item, key) => {
                                    item.val = "";
                                    return item;
                                });
                                app.GetData();

                                new Toast({
                                    message: data.data.msg,
                                    type: 'success'
                                });




                            } else {
                                new Toast({
                                    message: data.data.msg,
                                    type: 'danger'
                                });
                            }

                        })
                        .catch(function(error) {
                            new Toast({
                                message: error + "<br>",
                                type: 'danger'
                            });

                        });





                }
            }
        }).mount('#app')
    </script>
@endsection
@section('css')
    <link rel="stylesheet" href="assets/mine/kjppt-cooperative-admin.css">
    <style>
        .slide-fade-enter-active {
            transition: all 0.3s ease-out;
        }

        .slide-fade-leave-active {
            transition: all 0.8s cubic-bezier(1, 0.5, 0.8, 1);
        }

        .slide-fade-enter-from,
        .slide-fade-leave-to {
            transform: translateX(20px);
            opacity: 0;
        }
    </style>
@endsection
@section('modal')
    <div class="modal fade" id="staticBackdrop" data-backdrop="static" data-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-body">
                    <div id="example1" style="height: 75vh;: "></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('isi')
    <div class="row cooperative-admin-page" id="app">
        <Transition name="slide-fade" @after-enter="onAfterEnter">
            <div v-if="form" class="col-lg-12 mb-3 col-md-12" id="atas">
                <div class="card o-hidden  border-bottom-info shadow  ">
                    <div class="card-header align-items-center justify-content-between d-flex py-3">
                        <span>
                            <h6 class="m-0 font-weight-bold text-info">Form Input</h6>
                        </span>
                        <span>
                        </span>
                    </div>
                    <form @submit.prevent="onSubmit" id="form-input" method="POST">

                        <div class="card-body">
                            <div class="row" v-if="fields!=''">
                                <div v-for="i in fields2" class="col-12 col-lg-6 row">

                                    <div v-for="data in i" :class="'form-group col-12 col-lg-' + data.pnj">
                                        <label class=" col-form-label ">@{{ data.label }}</label>
                                        <template v-if="inArray(data.name,['alamat','acara','keputusan'])">
                                            <textarea :type="data.type" :required="data.req" :maxlength="data.max" :name="'input[' + data.name + ']'"
                                                class="form-control " v-model="data.val" :id="data.name + '1'" :placeholder="data.label"
                                                :aria-describedby="data.name + '12'"></textarea>
                                        </template>
                                        <template v-else-if="inArray(data.name,['pengawasHadir'])">
                                            <select v-model="data.val" class="form-control select"
                                                data-placeholder="Pilih Pengawas" multiple :id="data.name + '1'"
                                                :required="data.req" :name="'input[' + data.name + '][]'">
                                                <option value=""></option>
                                                <option v-for="i in tambahan.pengawas" :value="i">
                                                    @{{ i }}</option>
                                            </select>
                                        </template>
                                        <template v-else-if="inArray(data.name,['level'])">
                                            <select v-model="data.val" class="form-control select"
                                                data-placeholder="Pilih Level Akses" :id="data.name + '1'"
                                                :required="data.req" :name="'input[' + data.name + ']'">
                                                <option value=""></option>
                                                <option value="Admin">Admin</option>
                                                <option value="Manajemen">Manajemen</option>
                                            </select>
                                        </template>
                                        <template v-else-if="inArray(data.name,['bank'])">
                                            <select v-model="data.val" class="form-control " data-placeholder="Pilih Bank"
                                                :id="data.name + '1'" :required="data.req"
                                                :name="'input[' + data.name + ']'">
                                                <option value=""></option>
                                            </select>
                                        </template>
                                        <template v-else-if="inArray(data.name,['jk'])">
                                            <select v-model="data.val" class="form-control select"
                                                data-placeholder="Pilih Jenis Kelamin" :id="data.name + '1'"
                                                :required="data.req" :name="'input[' + data.name + ']'">
                                                <option value=""></option>
                                                <option value="Laki-Laki">Laki-Laki</option>
                                                <option value="Perempuan">Perempuan</option>
                                            </select>
                                        </template>
                                        <template v-else-if="inArray(data.name,['foto'])">
                                            <div class="custom-file mb-3">
                                                <input type="file" class="custom-file-input"
                                                    :onchange="'previewImage2(\'' + data.name + '1\', null,\'' + data.name + '3\')'"
                                                    accept=".jpg, .png, .gif, .jpeg, .webp" :required="data.req"
                                                    :name="'input[' + data.name + ']'" :id="data.name + '1'">
                                                <label class="custom-file-label" :id="data.name + '3'">Choose
                                                    file...</label>
                                            </div>
                                        </template>
                                        <template v-else-if="inArray(data.name,['ttdNotulis'])">
                                            <div class="w-100 d-flex  flex-column ">
                                                <span>
                                                    <canvas id="ttdNotulis" class="shadow-sm"></canvas>
                                                    <input v-model="ttdNotulis2" type="text"
                                                        style="width: 1px; height: 1px;position: absolute;left: 50%;
                                                        top: 50%;z-index: -9;"
                                                        required :id="data.name + '1'"
                                                        :name="'input[' + data.name + ']'">

                                                </span>
                                                <span> <a onclick="app.ttdNotulis.clear()" href="javascript:;"
                                                        class="btn btn-sm btn-secondary">Clear</a></span>
                                            </div>
                                        </template>
                                        <template v-else-if="inArray(data.name,['ttdKetua'])">
                                            <div class="w-100 d-flex  flex-column ">
                                                <span>
                                                    <canvas id="ttdKetua" class="shadow-sm"></canvas>
                                                    <input v-model="ttdKetua2" type="text"
                                                        style="width: 1px; height: 1px;position: absolute;left: 50%;
                                                        top: 50%;z-index: -9;"
                                                        required :id="data.name + '1'"
                                                        :name="'input[' + data.name + ']'">

                                                </span>
                                                <span> <a onclick="app.ttdKetua.clear()" href="javascript:;"
                                                        class="btn btn-sm btn-secondary">Clear</a></span>
                                            </div>
                                        </template>
                                        <template v-else-if="inArray(data.name,['harga','harga2'])">
                                            <input data-inputmask="'alias': 'currency','digits': 2, 'prefix': 'Rp. '"
                                                :type="data.type" v-model="data.val" :required="data.req"
                                                :maxlength="data.max" :name="'input[' + data.name + ']'"
                                                class="form-control input-mask " :id="data.name + '1'"
                                                :placeholder="data.label" :aria-describedby="data.name + '12'">
                                        </template>

                                        <template v-else>
                                            <input :type="data.type" step="any" v-model="data.val"
                                                :required="data.req" :maxlength="data.max"
                                                :name="'input[' + data.name + ']'" class="form-control "
                                                :id="data.name + '1'" :placeholder="data.label"
                                                :aria-describedby="data.name + '12'">
                                        </template>
                                        <small class="text-danger">@{{ data.small }}</small>
                                    </div>

                                </div>
                            </div>

                        </div>

                        <div class="card-footer d-flex flex-column mt-3">
                            <div class="w-100 d-flex justify-content-end">
                                <button type="reset" id="resetnya" @click="form=false"
                                    class="btn  btn-secondary shadow text-white me-2">Batal</button>
                                <template v-if="edit">

                                    <input type="hidden" name="key" :value="key">
                                    <button type="button" v-if="proses" disabled id="submitButton" name="aksi"
                                        value="update"
                                        class="btn shadow btn-info disabled  text-white  mx-2">Proses...</button>
                                    <button type="submit" v-else id="submitButton" name="aksi" value="update"
                                        class="btn shadow btn-info   text-white  mx-2">Simpan</button>
                                </template>
                                <template v-else>
                                    <button type="button" v-if="proses" disabled id="submitButton" name="aksi"
                                        value="update"
                                        class="btn shadow btn-info disabled  text-white  mx-2">Proses...</button>
                                    <button type="submit" v-else id="submitButton" name="aksi" value="insert"
                                        class="btn shadow btn-info   text-white  mx-2">Simpan</button>
                                </template>


                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>
        <div class="col-lg-12 mb-3 col-md-12">
            <div class="card o-hidden  border-bottom-info shadow  ">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <span>
                        <h6 class="m-0 font-weight-bold text-info">Filter Data</h6>
                    </span>
                    <span>
                    </span>
                </div>
                <form method="POST" @submit.prevent="onFilter" id="form-filter">

                    <div class="card-body">
                        <div class="row" v-if="filter!=''">
                            <div v-for="i in filter" class="col-12 col-lg-3 col-sm-6">
                                <div class=" form-group ">
                                    <label class=" col-form-label ">@{{ i.label }}</label>
                                    <template v-if="i.type=='date'">
                                        <input :name="i.name" type="daterange" class="form-control">
                                        <small class="text-danger"></small>
                                    </template>
                                    <template v-else>
                                        <select :name="i.name + '[]'" data-placeholder="Pilih" multiple
                                            class="select form-control">
                                            <option value=""></option>
                                            <option v-for="i2 in i.isi" :value="i2">@{{ i2 }}
                                            </option>
                                        </select>
                                        <small class="text-danger"></small>
                                    </template>
                                </div>
                            </div>


                        </div>
                        <div class="row">
                            <div class="col-12">
                                <hr>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 col-lg-3 col-sm-6">
                                <div class=" form-group ">
                                    <label class=" col-form-label ">Cari</label>
                                    <input type="text" v-model="request.q" name="q" class="form-control">
                                    <small class="text-danger"></small>
                                </div>
                            </div>
                            <div class="col-12 col-lg-3 col-sm-6">
                                <div class=" form-group ">
                                    <label class=" col-form-label ">Urut Berdasarkan</label>
                                    <select name="SortBy" v-model="request.SortBy" data-placeholder="Pilih"
                                        class="form-control select">
                                        <option value=""></option>
                                        <option v-for="i in fields" :value="i.name">@{{ i.label }}</option>
                                    </select>
                                    <small class="text-danger"></small>
                                </div>
                            </div>
                            <div class="col-12 col-lg-3 col-sm-6">
                                <div class=" form-group ">
                                    <label class=" col-form-label ">Urut Dengan</label>
                                    <select name="SortWith" v-model="request.SortWith" data-placeholder="Pilih"
                                        class="form-control select">
                                        <option value=""></option>
                                        <option value="ASC">Naik (ASC)</option>
                                        <option value="DESC">Turun (DESC)</option>
                                    </select>
                                    <small class="text-danger"></small>
                                </div>
                            </div>
                            <div class="col-12 col-lg-3 col-sm-6">
                                <div class=" form-group ">
                                    <label class=" col-form-label ">Limit Data</label>
                                    <input type="number" v-model="request.limit" name="limit" class="form-control">
                                    <small class="text-danger"></small>
                                </div>
                            </div>
                        </div>


                    </div>
                    <div class="card-footer d-flex flex-column mt-3">
                        <div class="w-100 d-flex justify-content-end">
                            <button type="button" v-if="prosesFilter" disabled id="submitButton" name="aksi"
                                value="update" class="btn shadow btn-info disabled  text-white  mx-2">Proses...</button>
                            <button type="submit" v-else class="btn  btn-info shadow text-white me-2">Filter</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-12 col-md-12">
            <div class="card o-hidden  border-bottom-info shadow  ">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <span>
                        <h6 class="m-0 font-weight-bold text-info">Data</h6>
                    </span>
                    <span class="d-flex flex-wrap justify-content-end"> <a href="#atas" @click="form=!form"
                            class="btn mr-1 mb-1 btn-sm btn-info"><i class="fa fa-plus"></i>
                            Tambah Data</a>
                        <a :href="baseURL + '-Cetak?' + lastQuery" target="_blank"
                            class="btn mr-1 mb-1 btn-sm btn-dark"><i class="fa fa-print"></i> Cetak</a>
                        <a :href="baseURL + '-XLSX?' + lastQuery" target="_blank"
                            class="btn mr-1 mb-1 btn-sm btn-success"><i class="fa fa-file-excel"></i> Export XLSX</a>
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table text-nowrap table-striped  w-100" id="idTable">
                        <thead class="text-center">
                            <tr>
                                <th class="border border-left-0  text-nowrap text-center">Nomor Urut</th>
                                <th v-for="a in fields" class="border text-wrap">@{{ a.label }}</th>
                                <th data-priority="1" class="border border-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(i,index) in data2">
                                <td class="text-center">@{{ index + 1 }}</td>
                                <td class="text-center text-wrap" v-for="a in fields">
                                    <template v-if="inArray(a.name,['alamat'])">
                                        <pre class="text-left text-wrap">@{{ i[a.name] }}</pre>
                                    </template>
                                    <template v-else-if="inArray(a.name,['ttdKetua','ttdNotulis'])">
                                        <img width="100" :src="i[a.name]" alt="" srcset="">
                                    </template>
                                    <template v-else-if="inArray(a.name,['pengawasHadir'])">
                                        <span v-for="i2 in i[a.name]" class="badge badge-dark mb-2 mx-1 text-white"
                                            style="zoom: 120%">@{{ i2 }}</span>
                                    </template>
                                    <template v-else-if="inArray(a.name,['foto'])">
                                        <img :src="'upload/' + i[a.name]" width="100" class="img-thumbnail"
                                            alt="" srcset="">
                                    </template>
                                    <template v-else-if="inArray(a.name,['password'])">
                                        *******
                                    </template>

                                    <template v-else>
                                        <span class="text-nowrap"> @{{ i[a.name] }}</span>
                                    </template>

                                </td>
                                <td>

                                    @if (in_array($Session['admin']->level, ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara I', 'Bendahara II', 'Admin']))
                                        <a @click="HapusData(index)" data-placement="top"
                                            title="Data Akan dihapus selamanya" href="javascript:;"
                                            class="shadow  btn btn-sm btn-danger mx-1">Hapus</a>
                                        <a @click="EditData(index)" href="javascript:;" data-toggle="tooltip"
                                            data-placement="top" title="update sebagian atau seluruh data"
                                            class="shadow btn text-white btn-sm btn-success mx-1">Edit</a>
                                        {{-- <a @click="Tanggapan(index)" href="javascript:;" title="Beri Tanggapan"
                                            class="shadow btn text-white btn-sm btn-success mx-1">Beri Tanggapan</a> --}}
                                    @endif

                                </td>



                            </tr>

                        </tbody>
                    </table>


                </div>
            </div>
        </div>
        <!-- Column -->
    </div>
@endsection
