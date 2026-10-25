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
                    Verif: true,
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
                        'SortBy': 'noAnggota',
                        'SortWith': 'DESC',
                        'limit': 100,
                        'verif': true,
                        'view': 'active',
                        'status': ['Aktif']
                    },
                    memberView: 'active',
                    memberViewLabels: {
                        active: 'Anggota aktif',
                        retired: 'Anggota pensiun',
                        stopped: 'Anggota berhenti',
                        all: 'Semua anggota',
                        verification: 'Verifikasi anggota baru',
                        custom: 'Filter anggota'
                    },
                    proses: false,
                    prosesFilter: false,
                    form: false,
                    idTable: '#idTable',
                    primary: "",
                    baseURL: "Anggota",
                    status: ['Aktif', 'Pensiun', 'Berhenti'],
                    statusUp: '',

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
                setNoVerif() {
                    this.setMemberView('verification');
                },
                setVerif() {
                    this.setMemberView('active');

                },
                setMemberView(view) {
                    const filters = {
                        active: ['Aktif'],
                        retired: ['Pensiun'],
                        stopped: ['Berhenti'],
                        all: [],
                        verification: []
                    };
                    if (!Object.prototype.hasOwnProperty.call(filters, view)) {
                        return;
                    }

                    const params = new URLSearchParams();
                    if (this.request.q) {
                        params.set('q', this.request.q);
                    }
                    params.set('SortBy', this.request.SortBy || 'noAnggota');
                    params.set('SortWith', this.request.SortWith || 'DESC');
                    params.set('limit', this.request.limit || 100);
                    params.set('verif', view === 'verification' ? 'false' : 'true');
                    params.set('view', view);
                    filters[view].forEach(status => params.append('status[]', status));

                    this.memberView = view;
                    this.lastQuery = params.toString();
                    this.GetData('?' + this.lastQuery);

                },

                onAfterEnter() {
                    $(".input-mask").inputmask();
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
                updateStatus(id, status) {
                    app.key = id;
                    app.statusUp = status;
                    $('#statusUp').val(status).trigger('change');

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
                                app.filter = collect(data.data.filter);
                                app.data = collect(data.data.data);
                                app.primary = data.data.primary;
                                app.request = data.data.request;
                                app.memberView = data.data.request.view || app.memberView;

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
                                message: error + "<br>",
                                type: 'danger'
                            });

                        });





                },
                setStatus() {
                    this.proses = true;

                    // Membuat objek FormData
                    const formData = new FormData();
                    // Mengirim request dengan axios
                    app.statusUp = $('#statusUp').val();
                    formData.append('update', true);
                    formData.append('input[status]', app.statusUp);
                    formData.append('key', this.key);

                    axiosInstance({
                            method: this.method,
                            url: `/${this.baseURL}-CRUD`,
                            data: formData
                        })
                        .then(function(response) {
                            data = response.data;
                            app.proses = false;
                            $('#modal-status').modal('hide');
                            app.data.transform(item => {
                                if (item.idAnggota == app.key) {
                                    item.status = app.statusUp;
                                }
                                return item;
                            });
                            // console.log(app.data);

                            new Toast({
                                message: data.data.msg,
                                type: 'success'
                            });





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
        <div class="modal fade" id="modal-status" data-backdrop="static" data-keyboard="false" tabindex="-1"
            aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-sm modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-body" v-if="!proses">
                        <select name="status" id="statusUp" data-placeholder="Pilih" class="form-control select">
                            <option v-for="a in status" :value="a">@{{ a }}</option>
                        </select>
                        <input type="hidden" name="idAnggota" v-model="key">

                    </div>
                    <div v-else class="modal-body">
                        <div class="d-flex justify-content-center">
                            <div class="spinner-border" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-warning btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="button" @click="setStatus()" class="btn btn-primary btn-sm">Submit</button>
                    </div>
                </div>
            </div>
        </div>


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
                                    <input type="hidden" v-model="request.verif" name="verif" class="form-control">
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
                <div class="card-header member-list-header py-3">
                    <h6 class="m-0 font-weight-bold text-info">Data anggota</h6>
                    @if (!empty($data['canLoginAsMember']))
                        <p class="small text-muted mb-0 mt-1">Login-as hanya tersedia di local dev. Pilih anggota aktif-terverifikasi; tombol untuk kembali ke Admin tampil selama mode uji.</p>
                    @endif
                    <div class="member-list-actions">
                        {{-- <a href="#atas" @click="form=!form"
                            class="btn mr-1 mb-1 btn-sm btn-info"><i class="fa fa-plus"></i>
                            Tambah Data</a> --}}
                        @if (!empty($data['canCreateMemberRecords']))
                            <a href="Master-Anggota-Form" class="btn btn-sm btn-info">
                                <i class="fas fa-plus mr-1"></i>Tambah data
                            </a>
                        @endif

                            <div class="dropdown member-view-dropdown">
                                <button type="button" class="btn btn-sm btn-warning dropdown-toggle"
                                    id="member-view-menu" data-toggle="dropdown" aria-haspopup="true"
                                    aria-expanded="false">
                                    <i class="fas fa-filter mr-1"></i>
                                    @{{ memberViewLabels[memberView] || 'Tampilan anggota' }}
                                    <span class="badge badge-danger ml-1">{{ $data['pendingVerificationCount'] ?? 0 }}</span>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="member-view-menu">
                                    <h6 class="dropdown-header">Tampilkan daftar</h6>
                                    <a class="dropdown-item" href="javascript:;" @click="setMemberView('active')">
                                        <i class="fas fa-user-check fa-fw mr-2 text-success"></i>Anggota aktif
                                    </a>
                                    <a class="dropdown-item" href="javascript:;" @click="setMemberView('retired')">
                                        <i class="fas fa-user-clock fa-fw mr-2 text-warning"></i>Anggota pensiun
                                    </a>
                                    <a class="dropdown-item" href="javascript:;" @click="setMemberView('stopped')">
                                        <i class="fas fa-user-slash fa-fw mr-2 text-danger"></i>Anggota berhenti
                                    </a>
                                    <a class="dropdown-item" href="javascript:;" @click="setMemberView('all')">
                                        <i class="fas fa-users fa-fw mr-2 text-info"></i>Semua anggota
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item font-weight-bold" href="javascript:;"
                                        @click="setMemberView('verification')">
                                        <i class="fas fa-user-plus fa-fw mr-2 text-primary"></i>Verifikasi anggota baru
                                        <span class="badge badge-danger float-right">{{ $data['pendingVerificationCount'] ?? 0 }}</span>
                                    </a>
                                </div>
                            </div>
                        @if (!empty($data['canExportMemberData']))
                            <a :href="baseURL + '-Cetak?' + lastQuery" target="_blank"
                                class="btn btn-sm btn-dark"><i class="fa fa-print mr-1"></i>Cetak</a>
                            <a href="Master-Anggota-Cetak-All" target="_blank" class="btn btn-sm btn-dark"><i
                                    class="fa fa-print"></i> Cetak Surat Kuasa Potong Gaji Anggota
                                Kolektif</a>
                            <a href="Master-Anggota-Kartu-All" target="_blank" class="btn btn-sm btn-dark"><i
                                    class="fa fa-print"></i> Cetak Kartu Anggota Kolektif</a>
                            <a :href="baseURL + '-XLSX?' + lastQuery" target="_blank"
                                class="btn btn-sm btn-success"><i class="fa fa-file-excel mr-1"></i>Export XLSX</a>
                        @endif

                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table text-nowrap table-striped  w-100" id="idTable">
                        <thead>
                            <tr>
                                <th style="width:1%" class="border-top-0">#</th>
                                <th class="border-top-0 text-nowrap">Nama</th>
                                <th class="border-top-0 text-nowrap">Unit Kerja</th>
                                <th class="border-top-0 text-nowrap">Kontak</th>
                                <th class="border-top-0 text-nowrap">Level Akses</th>
                                <th class="border-top-0 text-nowrap">Total Simpanan</th>

                                {{-- @foreach ($data['data']->fields->except(['password']) as $v => $e)
                                    <th class="border-top-0 text-nowrap">{{ a.label }}</th>
                                @endforeach --}}
                                <th class="border-top-0 ">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>

                            <tr v-for="(a,index) in data">
                                <td>@{{ index + 1 }}</td>
                                <td>
                                    @{{ a.nama }}
                                    <br>
                                    <small class="text-muted">No. Anggota: @{{ a.noAnggota }}</small>
                                    <br>
                                    @if (!empty($data['canManageMemberRecords']))
                                        <a :onclick="'app.updateStatus(' + a.idAnggota + ',\'' + a.status + '\')'"
                                            href="#modal-status" data-toggle="modal">
                                    @endif
                                    <span v-if="a.status=='Aktif'"
                                        class="badge badge-success">@{{ a.status }}</span>
                                    <span v-else-if="a.status=='Pensiun'"
                                        class="badge badge-warning">@{{ a.status }}</span>
                                    <span v-else="a.status=='Berhenti'"
                                        class="badge badge-danger">@{{ a.status }}</span>
                                    @if (!empty($data['canManageMemberRecords']))
                                        </a>
                                    @endif
                                    @if (!empty($data['canLoginAsMember']))
                                        <form v-if="a.level === 'Anggota' && a.status === 'Aktif' && a.ver"
                                            method="post" action="Anggota-Login-As" class="d-block mt-1"
                                            onsubmit="return confirm('Masuk sebagai anggota ini untuk uji coba local dev? Sesi Admin dapat dipulihkan melalui tombol Kembali ke Admin.');">
                                            <input type="hidden" name="_hrd_csrf" value="{{ (new \app\HRD\Support\CsrfGuard())->token() }}">
                                            <input type="hidden" name="key" :value="a.idAnggota">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Uji tampilan sebagai anggota">
                                                <i class="fas fa-user-secret mr-1" aria-hidden="true"></i>Uji sebagai
                                            </button>
                                        </form>
                                    @endif

                                </td>
                                <td>
                                    @{{ a.unit }}
                                    <br>
                                    <small class="text-muted">@{{ a.bagian }}</small><br>
                                    <small class="text-muted">No. Pekerja: @{{ a.nomorPekerja }}</small>
                                    <br>
                                    <small class="text-muted">Pengangkatan: @{{ a.pengangkatanKaryawanTetap }}</small>
                                </td>
                                <td>
                                    @{{ a.noTelepon }}
                                    <br>
                                    <small class="text-muted">Email: @{{ a.email }}</small>
                                    <br>
                                    <small class="text-muted text-wrap">Alamat: @{{ a.alamat }},
                                        @{{ a.kelurahan }},
                                        @{{ a.kecamatan }}, @{{ a.kota }} - @{{ a.kodePos }}</small>
                                </td>
                                <td>
                                    @{{ a.level }}
                                    <div>

                                        <small v-if="a.ver">Status: <span
                                                class="badge badge-success">Diverifikasi</span></small>
                                        <small v-else>Status: <span class="badge badge-danger">Tidak
                                                Diverifikasi</span></small>
                                    </div>

                                </td>
                                <td>
                                    Rp.@{{ numberFormat(a.totalSim) }}
                                    <br>
                                    <small class="text-muted">Pokok: Rp.@{{ numberFormat(a.simpananPokok) }}</small>
                                    <br>
                                    <small class="text-muted">Wajib: Rp.@{{ numberFormat(a.totalWajib) }}</small>
                                    <br>

                                    <small class="text-muted">Modal Penyertaan: Rp.@{{ numberFormat(a.modalPenyertaan) }}</small>
                                </td>

                                <td>
                                    @if (!empty($data['canExportMemberData']))
                                        <a :href="'Master-Anggota-CetakPendaftaran?key=' + a.idAnggota" target="_blank"
                                            class="btn mr-2 btn-sm btn-dark"><i class="fas fa-print"></i>
                                            Cetak Surat Kuasa Potong Gaji</a>
                                        <a :href="'Master-Anggota-Cetak?key=' + a.idAnggota" target="_blank"
                                            class="btn mr-2 btn-sm btn-dark"><i class="fas fa-print"></i>
                                            Cetak Formulir Daftar Anggota</a>
                                    @endif
                                    @if (!empty($data['canApproveMembers']))
                                        <form v-if="!a.ver" method="post" action="Master-Anggota-Verifikasi" class="d-inline"
                                            onsubmit="return confirm('Anda yakin? ')">
                                            <input type="hidden" name="_hrd_csrf" value="{{ $_SESSION['_hrd_csrf'] ?? '' }}">
                                            <input type="hidden" name="key" :value="a.idAnggota">
                                            <button type="submit" data-toggle="tooltip" data-original-title="Verifikasi Anggota"
                                                class="shadow btn btn-sm btn-primary mx-1">Verifikasi</button>
                                        </form>
                                    @endif
                                    <a :href="'Profil?key=' + a.idAnggota" data-toggle="tooltip"
                                        data-original-title="Profil"
                                        class="shadow btn text-white btn-sm btn-primary mx-1">Profil</a>
                                    @if (!empty($data['canEditMemberProfiles']))
                                        <a :href="'Profil-Update?key=' + a.idAnggota" data-toggle="tooltip"
                                            data-original-title="Edit Data"
                                            class="shadow btn text-white btn-sm btn-success mx-1">Edit</a>
                                    @endif
                                    @if (!empty($data['canManageMemberRecords']))
                                        <a :onclick="'app.HapusData(' + index + ')'" data-placement="top"
                                            title="Data Akan dihapus selamanya" href="javascript:;"
                                            class="shadow  btn btn-sm btn-danger mx-1">Hapus</a>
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
