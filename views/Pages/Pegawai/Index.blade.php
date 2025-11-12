@php
    use app\Fungsi;
@endphp
@extends('Layout.html')
@section('js')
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

                    // app.ttdKetua2 = '';
                    // app.ttdNotulis2 = '';
                    // if (!app.tanggapan) {

                    // } else {

                    // }
                    // app.ttdNotulis = BikinTtd('#ttdNotulis');
                    // app.ttdNotulis.addEventListener("endStroke", () => {
                    //     app.ttdNotulis2 = app.ttdNotulis.toDataURL("image/svg+xml");

                    // });
                    // app.ttdKetua = BikinTtd('#ttdKetua');
                    // app.ttdKetua.addEventListener("endStroke", () => {
                    //     app.ttdKetua2 = app.ttdKetua.toDataURL("image/svg+xml");

                    // });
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

                        // if (app.ttdNotulis != null) {
                        //     app.ttdNotulis.clear();
                        // }
                        // if (app.ttdKetua != null) {
                        //     app.ttdKetua.clear();
                        // }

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
    <div class="row" id="app">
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
                                        <template v-else-if="inArray(data.name,['jk'])">
                                            <select v-model="data.val" class="form-control select"
                                                data-placeholder="Pilih Jenis Kelamin" :id="data.name + '1'"
                                                :required="data.req" :name="'input[' + data.name + ']'">
                                                <option value=""></option>
                                                <option value="Laki-Laki">Laki-Laki</option>
                                                <option value="Perempuan">Perempuan</option>
                                            </select>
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
