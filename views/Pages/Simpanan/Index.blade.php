@php
    use app\Fungsi;
@endphp
@extends('Layout.html')

@section('js')
    <script>
        function setNominal() {

            app.request.nominal = removeCurrencyFormat($('#nominal').val());

        }
        $(document).ready(function() {
            $("form :input:not(:password,:file)").change(function() {
                var formId = $(this).closest('form').attr('id');
                var formData = JSON.parse(localStorage.getItem(formId)) || {};
                formData[this.id] = $(this).val();
                localStorage.setItem(formId, JSON.stringify(formData));
                if (this.id == 'bln') {
                    app.request[this.id] = $(this).val();

                }
            });

            // Muat kembali nilai-nilai input dari localStorage ketika halaman dimuat ulang
            $("form :input:not(:password,:file)").each(function() {
                var formId = $(this).closest('form').attr('id');
                var formData = JSON.parse(localStorage.getItem(formId)) || {};
                if (formData.hasOwnProperty(this.id)) {
                    $(this).val(formData[this.id]);
                    app.request[this.id] = formData[this.id];
                    if (this.id == 'nominal') {
                        $(this).val(numberFormat(formData[this.id]));
                        app.request[this.id] = removeCurrencyFormat(formData[this.id]);
                    }

                }
            });

        });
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
                    data: '',
                    fields: '',
                    tambahan: [],
                    filter: '',
                    lastQuery: '',
                    request: {
                        'q': null,
                        'SortBy': 'tanggal',
                        'SortWith': 'DESC',
                        'limit': 100
                    },
                    proses: false,
                    prosesFilter: false,
                    prosesFilter2: false,
                    form: false,
                    idTable: '#idTable',
                    primary: "",
                    baseURL: "Simpanan",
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
                terpilih() {
                    if (this.data != '') {

                        return app.data?.filter(item => item.check === true);
                    } else {
                        return [];

                    }


                },
                simpanan() {
                    let data = [];
                    const groupedData = {};


                    if (this.tambahan.simpanan) {

                        this.tambahan.simpanan.forEach(({
                            idAnggota,
                            bln,
                            jumlah
                        }) => {
                            if (!groupedData[idAnggota]) {
                                groupedData[idAnggota] = {};
                            }
                            if (!groupedData[idAnggota][bln]) {
                                groupedData[idAnggota][bln] = 0;
                            }
                            groupedData[idAnggota][bln] += parseFloat(jumlah);
                        });

                        // Pastikan setiap anggota memiliki data lengkap untuk setiap bulan (1-12)
                        Object.keys(groupedData).forEach(idAnggota => {
                            groupedData[idAnggota]['total'] = 0;
                            groupedData[idAnggota]['check'] = false;
                            for (let i = 1; i <= 12; i++) {
                                if (!groupedData[idAnggota][i]) {
                                    groupedData[idAnggota][i] = 0;
                                }
                                groupedData[idAnggota]['total'] += groupedData[idAnggota][i];

                            }
                        });

                    }
                    return groupedData;


                },
                anggotaRows() {
                    if (Array.isArray(this.data)) {
                        return this.data;
                    }
                    if (this.data && typeof this.data.all === 'function') {
                        return this.data.all();
                    }
                    return [];
                },
                totalSimpananTahun() {
                    return this.anggotaRows.reduce((total, anggota) => {
                        return total + Number(this.simpanan[anggota.idAnggota]?.total || 0);
                    }, 0);
                },
                totalSimpananKeseluruhan() {
                    return this.anggotaRows.reduce((total, anggota) => {
                        return total + Number(anggota.totalSim || 0);
                    }, 0);
                },
                bln2() {
                    if (this.tambahan.bulan && this.request.bln !== undefined) {
                        return this.tambahan.bulan[this.request.bln] || null;
                    }
                    return null;
                },
                fields2() {
                    if (this.fields != '') {

                        return this.fields.chunk(3).all();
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
                    $(".input-mask").inputmask();
                },
                removeCurrencyFormat(value) {
                    return removeCurrencyFormat(value);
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
                        app.datatable = AktifDataTable3(app.idTable);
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
                onSetTahun() {
                    this.prosesFilter2 = true;
                    const form = document.querySelector('#form-filter');
                    const formData = new FormData(form);
                    const urlSearchParams = new URLSearchParams(formData);
                    const queryString = urlSearchParams.toString();
                    this.lastQuery = queryString;
                    this.GetData("?" + queryString);
                },
                @if ($Session['admin']->level == 'Admin')

                    HapusData(idAnggota, bln, index) {
                            if (!window.confirm('Hapus simpanan bulan ini? Data akan dihapus permanen dan dicatat pada log audit.')) {
                                return;
                            }

                            app.data[index]['proses' + app.tambahan.bulan[bln]] = true;

                            thn = app.request.thn;
                            axiosInstance.delete(
                                    `/${this.baseURL}-CRUD?idAnggota=${idAnggota}&bln=${bln}&thn=${thn}`, {})
                                .then(function(response) {
                                    data = response.data;
                                    app.data[index]['proses' + app.tambahan.bulan[bln]] = false;
                                    if (data.status) {
                                        // app.onSetTahun();

                                        const index = app.tambahan.simpanan.findIndex(function(item) {
                                            // Replace 'bln', 'idAnggota', and 'thn' with the actual variables or values
                                            return item.bln == bln && item.idAnggota == idAnggota &&
                                                item
                                                .thn == thn;
                                        });
                                        if (index !== -1) {
                                            // Remove the item from the array
                                            app.tambahan.simpanan.splice(index, 1);
                                        }
                                        new Toast({
                                            message: data.message || (data.data && data.data.msg) || 'Simpanan berhasil dihapus dan dicatat.',
                                            type: 'success'
                                        });

                                    } else {
                                        new Toast({
                                            message: data.message || (data.data && data.data.msg) || 'Simpanan belum dapat dihapus.',
                                            type: 'danger'
                                        });
                                    }

                                }).catch(function(error) {
                                    new Toast({
                                        message: error.response?.data?.message || 'Simpanan belum dapat dihapus. Silakan coba lagi.',
                                        type: 'danger'
                                    });
                                });

                        },
                        AddData(idAnggota, bln, index) {
                            app.data[index]['proses' + app.tambahan.bulan[bln]] = true;

                            thn = app.request.thn;
                            nominal = app.request.nominal;
                            axiosInstance.post(
                                    `/${this.baseURL}-CRUD`, {
                                        input: {
                                            idAnggota: idAnggota,
                                            jumlah: nominal,
                                            thn: thn,
                                            bln: bln
                                        }
                                    })
                                .then(function(response) {
                                    data = response.data;
                                    app.proses = false;
                                    if (data.status) {
                                        app.data[index]['proses' + app.tambahan.bulan[bln]] = false;
                                        app.tambahan.simpanan.push({
                                            idAnggota: idAnggota,
                                            jumlah: nominal,
                                            thn: thn,
                                            bln: bln
                                        });



                                        new Toast({
                                            message: data.data.msg,
                                            type: 'success'
                                        });

                                    } else {
                                        new Toast({
                                            message: data.message || (data.data && data.data.msg) || 'Simpanan belum dapat ditambahkan.',
                                            type: 'danger'
                                        });
                                    }

                                }).catch(function(error) {
                                    new Toast({
                                        message: error.response?.data?.message || 'Simpanan belum dapat ditambahkan. Silakan coba lagi.',
                                        type: 'danger'
                                    });
                                });

                        },
                @endif

                GetData(request = '') {
                    app.data = [];
                    this.prosesFilter = true;

                    axiosInstance.get(`/${this.baseURL}-Api` + request, {

                        })
                        .then(function(response) {
                            data = response.data;
                            app.prosesFilter = false;
                            if (data.status) {
                                // app.fields = collect(data.data.fields);
                                app.data = data.data.data;
                                app.tambahan = data.data.tambahan;
                                app.primary = data.data.primary;
                                app.request = data.data.request;
                                app.hapusDatatable();


                                app.inisiasiLagi();


                            } else {
                                new Toast({
                                    message: data.message || (data.data && data.data.msg) || 'Data Simpanan belum dapat dimuat.',
                                    type: 'danger'
                                });
                            }

                        })
                        .catch(function(error) {
                            new Toast({
                                message: error.response?.data?.message || 'Data Simpanan belum dapat dimuat. Silakan coba lagi.',
                                type: 'danger'
                            });

                        });




                }
                @if ($Session['admin']->level == 'Admin')
                    ,

                    EditData(index) {
                            this.index = index;
                            const data = app.data.get(index);
                            this.key = data[this.primary];
                            this.fields = this.fields.transform((item, key) => {
                                item.val = data[item.name];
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
                            const fileInput = document.getElementById('fileSurat1');
                            if (fileInput != null) {
                                if (fileInput.files[0] != undefined) {
                                    formData.append('input[fileSurat]', fileInput.files[0]);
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
                                        app.inisiasiLagi();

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
                                        message: error.response?.data?.message || 'Data Simpanan belum dapat disimpan. Silakan coba lagi.',
                                        type: 'danger'
                                    });

                                });





                        },
                        MassAdd(event) {

                            this.hapusDatatable();
                            this.prosesFilter = true;
                            const form = document.querySelector('#form-filter');
                            const formData = new FormData(form);
                            formData.append('idAnggota', this.terpilih.map(item => item.idAnggota));
                            app.request.nominal = removeCurrencyFormat(formData.get('nominal'));
                            app.request.bln = removeCurrencyFormat(formData.get('bln'));
                            axiosInstance({
                                    method: "POST",
                                    url: `/${this.baseURL}-MassAdd`,
                                    data: formData
                                })
                                .then(function(response) {
                                    data = response.data;
                                    app.prosesFilter = false;
                                    if (data.status) {
                                        app.onSetTahun();

                                        new Toast({
                                            message: data.data.msg,
                                            type: 'success'
                                        });




                                    } else {
                                        new Toast({
                                            message: data.message || (data.data && data.data.msg) || 'Data Simpanan belum dapat ditambahkan.',
                                            type: 'danger'
                                        });
                                    }

                                })
                                .catch(function(error) {
                                    new Toast({
                                        message: error.response?.data?.message || 'Data Simpanan belum dapat ditambahkan. Silakan coba lagi.',
                                        type: 'danger'
                                    });

                                });





                        },
                        HapusTahun(event) {
                            if (!window.confirm('Hapus seluruh Simpanan pada tahun yang dipilih? Tindakan ini permanen dan dicatat pada log audit.')) {
                                return;
                            }
                            this.hapusDatatable();
                            this.prosesFilter = true;
                            const form = document.querySelector('#form-filter');
                            const formData = new FormData(form);
                            app.request.bln = removeCurrencyFormat(formData.get('bln'));
                            axiosInstance({
                                    method: "POST",
                                    url: `/${this.baseURL}-HapusTahun`,
                                    data: formData
                                })
                                .then(function(response) {
                                    data = response.data;
                                    app.prosesFilter = false;
                                    if (data.status) {
                                        app.onSetTahun();

                                        new Toast({
                                            message: data.message || (data.data && data.data.msg) || 'Simpanan berhasil dihapus dan dicatat.',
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
                                        message: error.response?.data?.message || 'Simpanan belum dapat dihapus. Silakan coba lagi.',
                                        type: 'danger'
                                    });

                                });



                        },
                        MassDelete(event) {
                            if (!window.confirm('Hapus Simpanan anggota yang dipilih pada bulan dan tahun ini? Tindakan ini permanen dan dicatat pada log audit.')) {
                                return;
                            }

                            this.hapusDatatable();
                            this.prosesFilter = true;
                            const form = document.querySelector('#form-filter');
                            const formData = new FormData(form);
                            formData.append('idAnggota', this.terpilih.map(item => item.idAnggota));
                            app.request.nominal = removeCurrencyFormat(formData.get('nominal'));
                            app.request.bln = removeCurrencyFormat(formData.get('bln'));
                            axiosInstance({
                                    method: "POST",
                                    url: `/${this.baseURL}-MassDelete`,
                                    data: formData
                                })
                                .then(function(response) {
                                    data = response.data;
                                    app.prosesFilter = false;
                                    if (data.status) {
                                        app.onSetTahun();

                                        new Toast({
                                            message: data.message || (data.data && data.data.msg) || 'Simpanan berhasil dihapus dan dicatat.',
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
                                        message: error.response?.data?.message || 'Simpanan belum dapat dihapus. Silakan coba lagi.',
                                        type: 'danger'
                                    });

                                });





                        }
                @endif


            }
        }).mount('#app')
    </script>
    <script>
        function toggleCheck() {
            var checkboxes = document.querySelectorAll('.checkdata');
            var checkall = document.getElementById('checkall');
            checkboxes.forEach(function(checkbox) {
                checkbox.checked = checkall.checked;
                checkbox.dispatchEvent(new Event('change'));
            });
        }
    </script>
@endsection
@section('css')
    <link rel="stylesheet" href="assets/mine/kjppt-cooperative-admin.css">
    <style>
        #form-filter button:disabled {
            cursor: not-allowed;
            filter: saturate(.65);
            opacity: .62;
        }

        th.sorting_disabled::after,
        th.sorting_disabled::before {
            display: none !important;
        }

        .cooperative-member-page .font-weight-bold {
            color: #1f2933 !important;
        }

        .simpanan-card {
            border-radius: .75rem;
        }

        .simpanan-card .card-header {
            background: linear-gradient(135deg, rgba(45, 143, 156, .12), rgba(241, 242, 181, .18));
        }

        .simpanan-summary-card {
            border: 1px solid #e3edf4;
            border-left: 4px solid #2d8f9c;
            border-radius: .6rem;
            background: #fff;
            min-height: 76px;
        }

        .simpanan-summary-card .summary-value {
            color: #135058;
            font-size: 1.05rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .simpanan-table-wrap {
            max-height: calc(100vh - 350px);
            overflow: auto;
        }

        #idTable {
            border-collapse: separate;
            border-spacing: 0;
            font-size: .8rem;
        }

        #idTable thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #135058;
            color: #fff;
            border-color: #0f4147 !important;
            vertical-align: middle;
        }

        #idTable tbody td {
            height: 38px;
            vertical-align: middle;
            border-color: #e3edf4 !important;
        }

        #idTable tbody tr:hover td {
            background: #eef8fb;
        }

        .simpanan-amount {
            display: inline-block;
            min-width: 88px;
            text-align: right;
            white-space: nowrap;
        }

        .simpanan-action {
            opacity: .55;
            margin-left: .25rem;
        }

        .simpanan-action:hover {
            opacity: 1;
        }

        .simpanan-empty {
            padding: 3rem 1rem;
            color: #6c7a89;
            text-align: center;
        }

        .cooperative-member-page .simpanan-card .btn:focus-visible,
        .cooperative-member-page .simpanan-card a:focus-visible {
            box-shadow: 0 0 0 3px rgba(45, 143, 156, .3);
            outline: 2px solid transparent;
        }

        @media (max-width: 767.98px) {
            .simpanan-table-wrap {
                max-height: none;
            }

            .simpanan-summary-card {
                margin-bottom: .75rem;
            }
        }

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

        /* HTML: <div class="loader"></div> */
        .loader {
            font-weight: bold;
            font-family: monospace;
            font-size: 30px;
            display: inline-flex;
        }

        .loader::before {
            content: "Loadi";
            animation: l27 2s infinite;
        }

        .loader::after {
            content: "ng...";
            animation: l27 2s infinite 1s;
        }

        @keyframes l27 {

            50%,
            100% {
                transform: rotate(1turn)
            }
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
    <div class="row cooperative-member-page" id="app">
        {{-- <Transition name="slide-fade" @after-enter="onAfterEnter">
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
                                <div v-for="i in fields2" class="col-12 col-lg-6">
                                    <div v-for="data in i" class=" form-group ">
                                        <label class=" col-form-label ">@{{ data.label }}</label>
                                        <template v-if="inArray(data.name,['alamat','isi','tanggapan'])">
                                            <textarea :type="data.type" :required="data.req" :maxlength="data.max" :name="'input[' + data.name + ']'"
                                                class="form-control " v-model="data.val" :id="data.name + '1'" :placeholder="data.label"
                                                :aria-describedby="data.name + '12'"></textarea>
                                        </template>
                                        <template v-else-if="inArray(data.name,['fileSurat'])">
                                            <div class="custom-file mb-3">
                                                <input type="file" class="custom-file-input" accept=".pdf"
                                                    :required="data.req" :name="'input[' + data.name + ']'"
                                                    :id="data.name + '1'">
                                                <label class="custom-file-label" :id="data.name + '1'">Choose
                                                    file...</label>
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
        </Transition> --}}
        <div class="col-lg-12 mb-3 col-md-12">
            <div class="card o-hidden border-bottom-info shadow simpanan-card">

                <div class="card-header py-3">
                    <div>
                        <h6 class="m-0 font-weight-bold text-info">Filter Simpanan</h6>
                        <small class="text-muted">Pilih tahun untuk melihat atau mengelola transaksi simpanan.</small>
                    </div>
                </div>

                <form method="POST" @submit.prevent="MassAdd" id="form-filter">

                    <div class="card-body">
                        <div class="row">
                            <div class="col-12 col-lg-12 col-sm-6">
                                <div class=" form-group ">
                                    <label class=" col-form-label ">Tahun</label>
                                    <div class="input-group ">
                                        <select name="thn" onchange="app.onSetTahun()" id="thn"
                                            v-model="request.thn" data-placeholder="Pilih Tahun"
                                            class="form-control select">
                                            <option value=""></option>
                                            @foreach ($data['tahun'] as $i)
                                                <option value="{{ $i }}">{{ $i }}</option>
                                            @endforeach

                                        </select>
                                        @if ($Session['admin']->level == 'Admin')
                                            <div class="input-group-append">
                                                <button id="button-addon2" type="button" v-if="prosesFilter" disabled
                                                    class="btn  btn-info disabled  text-white  ">Proses...</button>
                                                <template v-else>

                                                    <button class="btn btn-danger" @click="HapusTahun()" type="button"
                                                        title="Hapus seluruh Simpanan pada tahun terpilih dan catat perubahan"
                                                        id="button-addon2">
                                                        Hapus semua Simpanan @{{ request.thn }}</button>
                                                </template>

                                            </div>
                                        @endif

                                    </div>
                                    <small class="text-danger"></small>
                                </div>
                            </div>

                        </div>
                        <div class="row">
                            <div class="col-12">
                                <hr>
                            </div>
                        </div>
                        @if ($Session['admin']->level == 'Admin')
                            <div class="row">
                                <div class="col-12 col-lg-3 col-sm-6">
                                    <div class=" form-group ">
                                        <label class=" col-form-label ">Bulan</label>
                                        <select name="bln" id="bln" v-model="request.bln" data-placeholder="Pilih"
                                            class="form-control select">
                                            <option value=""></option>
                                            @foreach (Fungsi::$bulan as $r => $i)
                                                <option value="{{ $r }}">{{ $i }}</option>
                                            @endforeach

                                        </select>
                                        <small class="text-danger"></small>
                                    </div>
                                </div>
                                <div class="col-12 col-lg-3 col-sm-6">
                                    <div class=" form-group ">
                                        <label class=" col-form-label ">Nominal Simpanan Wajib</label>
                                        <input id="nominal" onchange="setNominal()" type="text"
                                            data-inputmask="'alias': 'currency','digits': 2, 'prefix': 'Rp. '"
                                            name="nominal" v-model="request.nominal" class="form-control input-mask">
                                        <small class="text-danger"></small>
                                    </div>
                                </div>

                            </div>
                        @endif


                    </div>
                    @if ($Session['admin']->level == 'Admin')
                        <div class="card-footer d-flex flex-column mt-3">
                            <div class="w-100 d-flex justify-content-between">
                                <div class="d-flex align-items-end">
                                    <div>
                                        Data Terpilih:
                                        <span class="badge badge-primary">@{{ terpilih.length }}</span>
                                    </div>
                                </div>
                                <div>
                                    <button type="button" v-if="prosesFilter" disabled id="submitButton" name="aksi"
                                        value="update"
                                        class="btn shadow btn-danger disabled  text-white  mx-2">Proses...</button>
                                    <template v-else>
                                        <button v-if="terpilih.length>0" type="button" @click="MassDelete"
                                            class="btn  btn-danger  shadow text-white mr-2">Hapus Data [
                                            @{{ bln2 }} @{{ request.thn }} ]</button>
                                        <button data-toggle="tooltip" data-placement="top" disabled
                                            title="Silahkan Pilih Anggota yang ingin dihapus data simpanannya"
                                            type="button" v-else
                                            class="btn  btn-danger disabled  shadow text-white mr-2">Hapus Data [
                                            @{{ bln2 }} @{{ request.thn }} ]</button>
                                    </template>

                                    <button type="button" v-if="prosesFilter" disabled id="submitButton" name="aksi"
                                        value="update"
                                        class="btn shadow btn-info disabled  text-white  mx-2">Proses...</button>
                                    <template v-else>

                                        <button type="submit" v-if="terpilih.length>0"
                                            class="btn  btn-info shadow text-white me-2">Tambah
                                            Data [
                                            @{{ bln2 }} @{{ request.thn }} ]</button>
                                        <button data-toggle="tooltip" data-placement="top" disabled
                                            title="Silahkan Pilih Anggota yang ingin ditambahkan data simpanannya"
                                            type="submit" v-else
                                            class="btn  btn-info disabled shadow text-white me-2">Tambah
                                            Data [
                                            @{{ bln2 }} @{{ request.thn }} ]</button>
                                    </template>

                                </div>
                            </div>
                        </div>
                    @endif
                </form>
            </div>
        </div>
        <div class="col-lg-12 col-md-12">
            <div class="card o-hidden border-bottom-info shadow simpanan-card">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <span>
                        <h6 class="m-0 font-weight-bold text-info">Data Simpanan @{{ request.thn }}</h6>
                        <small class="text-muted">Ringkasan simpanan anggota pada tahun yang dipilih.</small>
                        @if (($Session['admin']->level ?? '') === 'Anggota')
                            <small class="text-muted d-block mt-1"><i class="fas fa-lock mr-1" aria-hidden="true"></i>Halaman ini hanya menampilkan data simpanan Anda.</small>
                        @endif
                    </span>
                    <span class="d-flex flex-wrap justify-content-end">
                        {{-- <a href="#atas" @click="form=!form"
                            class="btn mr-1 mb-1 btn-sm btn-info"><i class="fa fa-plus"></i>
                            Tambah Data</a> --}}
                        @if (in_array($Session['admin']->level, [
                                'Admin',
                                'Ketua',
                                'Wakil Ketua',
                                'Sekretaris',
                                'Bendahara I',
                                'Bendahara II',
                                'Manajemen',
                            ]))
                            <a :href="baseURL + '-Cetak?' + lastQuery" target="_blank"
                                class="btn mr-1 mb-1 btn-sm btn-dark"><i class="fa fa-print"></i> Cetak</a>
                            <a :href="baseURL + '-XLSX?' + lastQuery" target="_blank"
                                title="Unduh rekap simpanan dalam format Excel"
                                class="btn mr-1 mb-1 btn-sm btn-success"><i class="fa fa-file-excel"></i> Unduh Excel</a>
                        @endif
                    </span>
                </div>

                <div v-if="!prosesFilter" class="card-body border-bottom py-3">
                    <div class="row">
                        <div class="col-12 col-md-4 mb-2 mb-md-0">
                            <div class="simpanan-summary-card p-3 d-flex align-items-center justify-content-between">
                                <div><small class="text-muted d-block">Anggota ditampilkan</small><span class="summary-value">@{{ anggotaRows.length }}</span></div>
                                <i class="fas fa-users text-info fa-lg"></i>
                            </div>
                        </div>
                        <div class="col-12 col-md-4 mb-2 mb-md-0">
                            <div class="simpanan-summary-card p-3 d-flex align-items-center justify-content-between">
                                <div><small class="text-muted d-block">Simpanan wajib @{{ request.thn }}</small><span class="summary-value">Rp @{{ numberFormat(totalSimpananTahun) }}</span></div>
                                <i class="fas fa-calendar-check text-success fa-lg"></i>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="simpanan-summary-card p-3 d-flex align-items-center justify-content-between">
                                <div><small class="text-muted d-block">Total simpanan keseluruhan</small><span class="summary-value">Rp @{{ numberFormat(totalSimpananKeseluruhan) }}</span></div>
                                <i class="fas fa-wallet text-primary fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="!prosesFilter" class="table-responsive simpanan-table-wrap">
                    @if ($Session['admin']->level != 'Anggota')
                        <table v-if="anggotaRows.length > 0" class="table text-nowrap table-striped  w-100" id="idTable">
                            <thead class="text-center">
                                <tr>
                                    <th data-orderable="false"
                                        class="border sorting_disabled border-left-0  text-nowrap text-center"><input
                                            onclick="toggleCheck()" onchange="toggleCheck()" type="checkbox"
                                            name="" id="checkall"></th>

                                    <th class="border border-left-0  text-nowrap text-center">Nomor Urut</th>
                                    <th class="border border-left-0  text-nowrap text-center">Nama</th>
                                    <th class="border border-left-0  text-nowrap text-center">Nomor Pekerja</th>
                                    <th v-for="a in tambahan.bulan" class="border text-nowrap">@{{ a }}
                                    </th>
                                    <th class="border border-left-0  text-nowrap text-center">Simpanan Wajib
                                        @{{ request.thn }}</th>

                                    <th class="border border-left-0  text-nowrap text-center">Simpanan Wajib
                                    </th>
                                    <th class="border border-left-0  text-nowrap text-center">Modal Penyertaan
                                    </th>
                                    <th class="border border-left-0  text-nowrap text-center">Simpanan Pokok
                                    </th>

                                    <th class="border border-left-0  text-nowrap text-center">Total Simpanan Keseluruhan
                                    </th>

                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(i,index) in data">
                                    <td class="text-center"><input type="checkbox" v-model="i.check" class="checkdata"
                                            name="" id=""></td>
                                    <td class="text-center">@{{ index + 1 }}</td>
                                    <td class="text-left">@{{ i.nama }}</td>
                                    <td class="text-center">@{{ i.nomorPekerja }}</td>
                                    <td class="text-center" v-for="(a,index2) in tambahan.bulan">
                                        <div v-if="!i['proses'+a]">
                                            <template v-if="simpanan[i.idAnggota]?.[index2]>0">
                                                <span class="simpanan-amount">Rp @{{ numberFormat(simpanan[i.idAnggota][index2]) }}</span>
                                                @if ($Session['admin']->level == 'Admin')
<a @click="HapusData(i.idAnggota,index2,index)"
                                            title="Data dihapus permanen dan dicatat pada log audit"
                                            href="javascript:;" class="simpanan-action text-danger"><i
                                                class="fa fa-trash-alt"></i></a>
@endif

                                            </template>
                                            <template v-else>
                                                <span class="simpanan-amount text-muted">—</span>
                                                @if ($Session['admin']->level == 'Admin')
<a v-if="!i['proses'+a]" @click="AddData(i.idAnggota,index2,index)" 
                                            title="Menambahkan Simpanan Individu"
                                           href="javascript:;" class="simpanan-action text-info"><i
                                               class="fa fa-plus-square "></i></a>
@endif

                                            </template>
                                        </div>
                                        <div v-else>
                                            <span class="text-muted"><i class="fas fa-spinner fa-pulse"></i></span>

                                    </td>
                                    <td class="text-center  font-weight-bold">Rp @{{ numberFormat(simpanan[i.idAnggota]?.['total']) }}</td>

                                    <td class="text-center  font-weight-bold">Rp @{{ numberFormat(i.totalWajib) }}</td>
                                    <td class="text-center font-weight-bold">Rp @{{ numberFormat(i.modalPenyertaan) }}</td>
                                    <td class="text-center font-weight-bold">Rp @{{ numberFormat(i.simpananPokok) }}</td>
                                    <td class="text-center font-weight-bold">Rp @{{ numberFormat(i.totalSim) }}</td>

                                </tr>

                            </tbody>
                        </table>
                    @else
                        <table v-if="anggotaRows.length > 0" class="table table-bordered w-100" v-for="(i,index) in anggotaRows">
                            <thead>
                                <tr>
                                    <th style="width: 1%">No.</th>
                                    <th>Bulan</th>
                                    <th class="text-center">Nominal</th>
                                </tr>
                            </thead>

                            <tbody>

                                <tr v-for="(a,index2) in tambahan.bulan">
                                    <td>@{{ index2 + 1 }}</td>
                                    <th>@{{ a }}</th>
                                    <td class="text-right">
                                        <template v-if="simpanan[i.idAnggota]?.[index2]>0">
                                            <span class="simpanan-amount">Rp @{{ numberFormat(simpanan[i.idAnggota][index2]) }}</span>
                                        </template>
                                        <template v-else>
                                            <span class="simpanan-amount text-muted">—</span>
                                        </template>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th class="font-weight-bold " colspan="2">
                                        Simpanan Wajib @{{ request.thn }}
                                    </th>
                                    <th class="font-weight-bold text-right">
                                        Rp @{{ numberFormat(simpanan[i.idAnggota]?.['total']) }}
                                    </th>
                                </tr>
                                <tr>
                                    <th class="font-weight-bold " colspan="2">
                                        Simpanan Wajib
                                    </th>
                                    <th class="font-weight-bold text-right">
                                        Rp @{{ numberFormat(i.totalWajib) }}
                                    </th>
                                </tr>
                                <tr>
                                    <th class="font-weight-bold " colspan="2">
                                        Modal Penyertaan
                                    </th>
                                    <th class="font-weight-bold text-right">
                                        Rp @{{ numberFormat(i.modalPenyertaan) }}
                                    </th>
                                </tr>

                                <tr>
                                    <th class="font-weight-bold " colspan="2">
                                        Simpanan Pokok
                                    </th>
                                    <th class="font-weight-bold text-right">
                                        Rp @{{ numberFormat(i.simpananPokok) }}
                                    </th>
                                </tr>
                                <tr>
                                    <th class="font-weight-bold " colspan="2">
                                        Total Simpanan
                                    </th>
                                    <th class="font-weight-bold text-right">
                                        Rp @{{ numberFormat(i.totalSim) }}
                                    </th>
                                </tr>

                            </tfoot>

                        </table>
                    @endif

                    <div v-if="anggotaRows.length === 0" class="simpanan-empty">
                        <i class="fas fa-inbox fa-2x mb-3 text-info"></i>
                        <div class="font-weight-bold">Belum ada data simpanan</div>
                        <small>Data akan muncul setelah anggota memiliki transaksi pada tahun @{{ request.thn }}.</small>
                    </div>



                </div>
                <div v-else>
                    <div class="row justify-content-center align-items-center" style="height: 50vh">
                        <div class="col-6 text-center">
                            <div class="loader" style="zoom:120%"></div>
                        </div>


                    </div>
                </div>
            </div>
        </div>
        <!-- Column -->
    </div>
@endsection
