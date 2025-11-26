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
                    data: '',
                    fields: '',
                    filter: '',
                    lastQuery: '',
                    request: {
                        'q': null,
                        'SortBy': 'tgl_terakhir',
                        'SortWith': 'DESC',
                        'limit': 100
                    },
                    proses: false,
                    prosesFilter: false,
                    form: false,
                    idTable: '#idTable',
                    primary: "id",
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
                    if (this.fields != '') {

                        return this.fields.chunk(5).all();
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
                        axiosInstance.delete('/Sessions-Delete?key=' + key, {})
                            .then(function(response) {
                                data = response.data;
                                app.proses = false;
                                if (data.status) {
                                    app.data.forget(index);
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
                    axiosInstance.get('/Sessions-Api' + request, {

                        })
                        .then(function(response) {
                            data = response.data;
                            if (data.status) {
                                app.fields = collect(data.data.fields);
                                app.filter = collect(data.data.filter);
                                app.data = collect(data.data.data);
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
@endsection
@section('isi')
    <div class="row" id="app">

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

                </div>
                <div class="">
                    <table class="table text-nowrap table-striped  w-100" id="idTable">
                        <thead>
                            <tr>
                                <th class="border border-left-0 text-nowrap">No.</th>
                                <th class="border">Agent</th>
                                <th class="border">Pertama Login </th>
                                <th class="border">Login Terakhir </th>
                                <th class="border">Ip Address</th>
                                <th class="border">kota </th>
                                <th data-priority="1" class="border border-right">Aksi</th>
                            </tr>

                        </thead>
                        <tbody>
                            <tr v-for="(i,index) in data2">

                                <td>@{{ index + 1 }}</td>
                                <td style="width: 25%">
                                    <pre class="text-left text-wrap">
                                        <code class="language-json"  v-html="i.agent"></code>
                                    </pre>
                                </td>
                                <td>@{{ i.tgl_pertama }}</td>
                                <td>@{{ i.tgl_terakhir }}</td>
                                <td>@{{ i.ip }}</td>
                                <td>@{{ i.kota }}</td>
                                <td>

                                    <a @click="HapusData(index)" data-toggle="tooltip" data-placement="top"
                                        title="Data Akan dihapus selamanya" href="javascript:;"
                                        class="shadow  btn btn-sm btn-danger mx-1">Hapus</a>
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
