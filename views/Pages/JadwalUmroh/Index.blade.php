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
                    tambahan: {
                        paket: []
                    },
                    lastQuery: '',
                    request: {
                        'q': null,
                        'SortBy': 'tanggalBerangkat',
                        'SortWith': 'ASC',
                        'limit': 100,
                        'arsip': 'aktif'
                    },
                    arsip: 'aktif',
                    forceIndex: null,
                    isAdmin: @json(($Session['admin']->level ?? '') === 'Admin'),
                    proses: false,
                    prosesFilter: false,
                    form: false,
                    pluginRefreshTimer: null,
                    idTable: '#idTable',
                    primary: "",
                    baseURL: "JadwalUmroh",
                    datatable: null
                }
            },
            computed: {
                data2() {
                    if (this.data != '') {
                        return this.data.all();
                    }

                    return this.data;
                },
                fields2() {
                    if (this.fields != '') {
                        return this.fields.chunk(3).all();
                    }

                    return this.fields;
                }
            },
            mounted() {
                this.GetData();
            },
            updated() {
                this.refreshEnhancedInputs();
            },
            methods: {
                onAfterEnter() {
                    this.initEnhancedInputs();
                    inisiasiAwal();
                },
                getField(name) {
                    if (this.fields == '') {
                        return null;
                    }

                    return this.fields.all().find((item) => item.name == name);
                },
                setFieldValue(name, value) {
                    const field = this.getField(name);
                    if (field != null) {
                        field.val = value;
                    }
                },
                initEnhancedInputs() {
                    this.$nextTick(() => {
                        $('.select').each(function() {
                            if (!$(this).hasClass('select2-hidden-accessible')) {
                                $(this).select2({
                                    theme: "bootstrap4",
                                });
                            }
                        });

                        $('.select[data-field]').off('change.umroh').on('change.umroh', function() {
                            app.setFieldValue($(this).data('field'), $(this).val());
                        });

                        $(".input-mask").inputmask();
                        $('.input-mask[data-field]').off('input.umroh change.umroh blur.umroh').on('input.umroh change.umroh blur.umroh', function() {
                            app.setFieldValue($(this).data('field'), $(this).val());
                        });

                        this.refreshEnhancedInputs();
                    });
                },
                refreshEnhancedInputs() {
                    clearTimeout(this.pluginRefreshTimer);
                    this.pluginRefreshTimer = setTimeout(() => {
                        $('.select[data-field]').each(function() {
                            const data = app.getField($(this).data('field'));
                            if (data != null) {
                                $(this).val(data.val).trigger('change.select2');
                            }
                        });
                    }, 0);
                },
                syncEnhancedInputs() {
                    $('.input-mask[data-field]').each(function() {
                        app.setFieldValue($(this).data('field'), $(this).val());
                    });
                    $('.select[data-field]').each(function() {
                        app.setFieldValue($(this).data('field'), $(this).val());
                    });
                },
                numberFormat(number, decimals = 0, decimalSeparator = ',', thousandsSeparator = '.') {
                    return numberFormat(number, decimals, decimalSeparator, thousandsSeparator)
                },
                rupiah(number) {
                    if (number == null || number === '') {
                        return '-';
                    }

                    return 'Rp. ' + this.numberFormat(number);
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
                errorMessage(error) {
                    return error?.response?.data?.data?.msg || error?.response?.data?.message || error?.message || 'Permintaan belum dapat diproses.';
                },
                forceItem() {
                    return this.forceIndex === null ? null : this.data.get(this.forceIndex);
                },
                changeScope(scope) {
                    this.arsip = scope;
                    this.request.arsip = scope;
                    this.GetData();
                },
                paketLabel(idPaketUmroh) {
                    const paket = (this.tambahan.paket || []).find((item) => item.idPaketUmroh == idPaketUmroh);

                    return paket ? paket.namaPaket : idPaketUmroh;
                },
                onFilter() {
                    this.prosesFilter = true;
                    const form = document.querySelector('#form-filter');
                    const formData = new FormData(form);
                    formData.set('arsip', this.arsip);
                    const urlSearchParams = new URLSearchParams(formData);
                    const queryString = urlSearchParams.toString();
                    this.lastQuery = queryString;
                    this.GetData("?" + queryString);
                },
                HapusData(index) {
                    const item = app.data.get(index);
                    if (confirm("Arsipkan jadwal ini? Jadwal tidak akan tersedia untuk transaksi baru, tetapi seluruh tabungan dan riwayat tetap tersimpan.")) {
                        this.hapusDatatable();

                        const key = item[app.primary];
                        axiosInstance.delete(`/${this.baseURL}-CRUD?key=` + key, {})
                            .then(function(response) {
                                data = response.data;
                                app.proses = false;
                                if (data.status) {
                                    app.GetData();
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
                                    message: app.errorMessage(error),
                                    type: 'danger'
                                });
                            });
                    }
                },
                RestoreData(index) {
                    const key = app.data.get(index)[app.primary];
                    axiosInstance.post(`/${this.baseURL}-Restore?key=` + key, {})
                        .then(function(response) {
                            data = response.data;
                            if (data.status) {
                                app.GetData();
                            }
                            new Toast({
                                message: data.data.msg,
                                type: data.status ? 'success' : 'danger'
                            });
                        }).catch(function(error) {
                            new Toast({
                                message: app.errorMessage(error),
                                type: 'danger'
                            });
                        });
                },
                openForceDelete(index) {
                    this.forceIndex = index;
                    $('#forceDeleteModal').modal('show');
                },
                ForceDelete() {
                    const item = this.forceItem();
                    if (!item || item.jumlahTabungan > 0) {
                        return;
                    }

                    const key = item[this.primary];
                    axiosInstance.delete(`/${this.baseURL}-ForceDelete?key=` + key, {})
                        .then(function(response) {
                            data = response.data;
                            $('#forceDeleteModal').modal('hide');
                            if (data.status) {
                                app.GetData();
                            }
                            new Toast({
                                message: data.data.msg,
                                type: data.status ? 'success' : 'danger'
                            });
                        }).catch(function(error) {
                            new Toast({
                                message: app.errorMessage(error),
                                type: 'danger'
                            });
                        });
                },
                GetData(request = '') {
                    this.hapusDatatable();

                    if (!request) {
                        const params = new URLSearchParams();
                        params.set('arsip', this.arsip);
                        request = '?' + params.toString();
                    }
                    this.lastQuery = request.replace(/^\?/, '');

                    axiosInstance.get(`/${this.baseURL}-Api` + request, {})
                        .then(function(response) {
                            data = response.data;
                            if (data.status) {
                                app.fields = collect(data.data.fields);
                                app.filter = collect(data.data.filter);
                                app.data = collect(data.data.data);
                                app.tambahan = data.data.tambahan;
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
                                message: app.errorMessage(error),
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
                            }, 500);
                        }
                    }, 100);
                },
                resetForm() {
                    this.form = false;
                    this.edit = false;
                    this.key = '';
                    $('#form-input').trigger('reset');
                    if (this.fields != '') {
                        this.fields = this.fields.transform((item, key) => {
                            item.val = item.name == 'status' ? 'Dibuka' : '';
                            return item;
                        });
                    }
                },
                onSubmit(event) {
                    this.hapusDatatable();
                    this.proses = true;
                    const form = document.querySelector('#form-input');
                    const formData = new FormData(form);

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
                                app.form = false;
                                app.edit = false;
                                app.GetData();
                                $('#form-input').trigger('reset');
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
                            app.proses = false;
                            new Toast({
                                message: app.errorMessage(error),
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

@section('isi')
    <div class="row cooperative-admin-page" id="app">
        <Transition name="slide-fade" @after-enter="onAfterEnter">
            <div v-if="form" class="col-lg-12 mb-3 col-md-12" id="atas">
                <div class="card o-hidden border-bottom-info shadow">
                    <div class="card-header align-items-center justify-content-between d-flex py-3">
                        <h6 class="m-0 font-weight-bold text-info">@{{ edit ? 'Edit Jadwal' : 'Tambah Jadwal' }}</h6>
                    </div>
                    <form @submit.prevent="onSubmit" id="form-input" method="POST">
                        <div class="card-body">
                            <div class="row" v-if="fields!=''">
                                <div v-for="i in fields2" class="col-12 col-lg-4">
                                    <div v-for="data in i" class="form-group">
                                        <label class="col-form-label">@{{ data.label }}</label>

                                        <template v-if="data.name=='idPaketUmroh'">
                                            <select v-model="data.val" class="form-control select" :data-field="data.name" required
                                                :id="data.name + '1'" :name="'input[' + data.name + ']'">
                                                <option value=""></option>
                                                <option v-for="paket in tambahan.paket" :value="paket.idPaketUmroh">
                                                    @{{ paket.namaPaket }} - @{{ rupiah(paket.hargaDasar) }}
                                                </option>
                                            </select>
                                        </template>

                                        <template v-else-if="data.name=='catatan'">
                                            <textarea rows="4" :required="data.req" :maxlength="data.max"
                                                :name="'input[' + data.name + ']'" class="form-control" v-model="data.val"
                                                :id="data.name + '1'" :placeholder="data.label"></textarea>
                                        </template>

                                        <template v-else-if="data.name=='hargaPaket'">
                                            <input data-inputmask="'alias': 'currency','digits': 2, 'prefix': 'Rp. '"
                                                type="text" v-model="data.val" :required="data.req"
                                                :maxlength="data.max" :name="'input[' + data.name + ']'"
                                                class="form-control input-mask" :data-field="data.name" :id="data.name + '1'"
                                                :placeholder="data.label">
                                        </template>

                                        <template v-else-if="data.type=='select'">
                                            <select v-model="data.val" class="form-control select" :data-field="data.name" :required="data.req"
                                                :id="data.name + '1'" :name="'input[' + data.name + ']'">
                                                <option value=""></option>
                                                <option v-for="opsi in data.isi" :value="opsi">@{{ opsi }}</option>
                                            </select>
                                        </template>

                                        <template v-else>
                                            <input :type="data.type" step="any" v-model="data.val" :required="data.req"
                                                :maxlength="data.max" :name="'input[' + data.name + ']'"
                                                class="form-control" :id="data.name + '1'" :placeholder="data.label">
                                        </template>

                                        <small class="text-danger">@{{ data.small }}</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer d-flex flex-column mt-3">
                            <div class="w-100 d-flex justify-content-end">
                                <button type="reset" @click="resetForm" class="btn btn-secondary shadow text-white mr-2">Batal</button>
                                <template v-if="edit">
                                    <input type="hidden" name="key" :value="key">
                                </template>
                                <button type="button" v-if="proses" disabled class="btn shadow btn-info disabled text-white mx-2">Proses...</button>
                                <button type="submit" v-else class="btn shadow btn-info text-white mx-2">Simpan</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>

        <div class="col-lg-12 mb-3 col-md-12">
            <div class="card o-hidden border-bottom-info shadow">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <h6 class="m-0 font-weight-bold text-info">Filter Data</h6>
                </div>
                <form method="POST" @submit.prevent="onFilter" id="form-filter">
                    <div class="card-body">
                        <div class="row" v-if="filter!=''">
                            <div v-for="i in filter" class="col-12 col-lg-3 col-sm-6">
                                <div class="form-group">
                                    <label class="col-form-label">@{{ i.label }}</label>
                                    <select :name="i.name + '[]'" data-placeholder="Pilih" multiple class="select form-control">
                                        <option value=""></option>
                                        <option v-for="i2 in i.isi" :value="i2">@{{ i.name == 'idPaketUmroh' ? paketLabel(i2) : i2 }}</option>
                                    </select>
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
                                <div class="form-group">
                                    <label class="col-form-label">Cari</label>
                                    <input type="text" v-model="request.q" name="q" class="form-control">
                                </div>
                            </div>
                            <div class="col-12 col-lg-3 col-sm-6">
                                <div class="form-group">
                                    <label class="col-form-label">Urut Berdasarkan</label>
                                    <select name="SortBy" v-model="request.SortBy" data-placeholder="Pilih"
                                        class="form-control select">
                                        <option value=""></option>
                                        <option v-for="i in fields" :value="i.name">@{{ i.label }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12 col-lg-3 col-sm-6">
                                <div class="form-group">
                                    <label class="col-form-label">Urut Dengan</label>
                                    <select name="SortWith" v-model="request.SortWith" data-placeholder="Pilih"
                                        class="form-control select">
                                        <option value=""></option>
                                        <option value="ASC">Naik (ASC)</option>
                                        <option value="DESC">Turun (DESC)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12 col-lg-3 col-sm-6">
                                <div class="form-group">
                                    <label class="col-form-label">Limit Data</label>
                                    <input type="number" v-model="request.limit" name="limit" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-column mt-3">
                        <div class="w-100 d-flex justify-content-end">
                            <button type="button" v-if="prosesFilter" disabled class="btn shadow btn-info disabled text-white mx-2">Proses...</button>
                            <button type="submit" v-else class="btn btn-info shadow text-white mr-2">Filter</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-12 col-md-12">
            <div class="card o-hidden border-bottom-info shadow">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <h6 class="m-0 font-weight-bold text-info">Data Jadwal</h6>
                    <span class="d-flex flex-wrap justify-content-end">
                        <a href="#atas" @click="form=!form" class="btn mr-1 mb-1 btn-sm btn-info">
                            <i class="fa fa-plus"></i> Tambah Data
                        </a>
                        <a :href="baseURL + '-Cetak?' + lastQuery" target="_blank" class="btn mr-1 mb-1 btn-sm btn-dark">
                            <i class="fa fa-print"></i> Cetak
                        </a>
                        <a :href="baseURL + '-XLSX?' + lastQuery" target="_blank" class="btn mr-1 mb-1 btn-sm btn-success">
                            <i class="fa fa-file-excel"></i> Export XLSX
                        </a>
                    </span>
                </div>
                <div class="px-3 pb-3 d-flex flex-wrap align-items-center">
                    <span class="text-muted small mr-3 mb-1">Tampilkan:</span>
                    <button v-for="tab in [{key:'aktif',label:'Aktif'}, {key:'nonaktif',label:'Nonaktif'}, {key:'diarsipkan',label:'Diarsipkan'}, {key:'semua',label:'Semua'}]"
                        type="button" @click="changeScope(tab.key)"
                        :class="['btn btn-sm mr-1 mb-1', arsip == tab.key ? 'btn-info text-white' : 'btn-outline-info']">
                        @{{ tab.label }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table text-nowrap table-striped w-100" id="idTable">
                        <thead class="text-center">
                            <tr>
                                <th class="border border-left-0 text-nowrap text-center">Nomor Urut</th>
                                <th v-for="a in fields" class="border text-wrap">@{{ a.label }}</th>
                                <th data-priority="1" class="border border-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(i,index) in data2">
                                <td class="text-center">@{{ index + 1 }}</td>
                                <td class="text-center text-wrap" v-for="a in fields">
                                    <template v-if="a.name=='idPaketUmroh'">
                                        <span>@{{ i.namaPaket || paketLabel(i.idPaketUmroh) }}</span>
                                    </template>
                                    <template v-else-if="a.name=='hargaPaket'">
                                        <span class="text-nowrap">@{{ i.hargaPaket ? rupiah(i.hargaPaket) : 'Ikut harga paket' }}</span>
                                    </template>
                                    <template v-else-if="a.name=='catatan'">
                                        <pre class="text-left text-wrap mb-0">@{{ i[a.name] }}</pre>
                                    </template>
                                    <template v-else-if="a.name=='status'">
                                        <span :class="'badge ' + (i[a.name] == 'Dibuka' ? 'badge-success' : (i[a.name] == 'Dibatalkan' ? 'badge-danger' : 'badge-secondary'))">@{{ i[a.name] }}</span>
                                    </template>
                                    <template v-else>
                                        <span class="text-nowrap">@{{ i[a.name] }}</span>
                                    </template>
                                </td>
                                <td class="text-center">
                                    <template v-if="!i.isArchived">
                                        <a @click="HapusData(index)" data-placement="top" title="Arsipkan jadwal agar tidak tersedia untuk transaksi baru"
                                            href="javascript:;" class="shadow btn btn-sm btn-warning mx-1">Arsipkan</a>
                                        <a @click="EditData(index)" href="javascript:;" data-toggle="tooltip" data-placement="top"
                                        title="update sebagian atau seluruh data"
                                            class="shadow btn text-white btn-sm btn-success mx-1">Edit</a>
                                    </template>
                                    <template v-else>
                                        <a @click="RestoreData(index)" data-placement="top" title="Pulihkan jadwal ke daftar operasional"
                                            href="javascript:;" class="shadow btn btn-sm btn-info mx-1">Pulihkan</a>
                                        <a v-if="isAdmin" @click="openForceDelete(index)" data-placement="top" title="Hapus permanen jika tidak ada tabungan"
                                            href="javascript:;" class="shadow btn btn-sm btn-danger mx-1">Hapus Permanen</a>
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="modal fade" id="forceDeleteModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" v-if="forceItem()">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Permanen Jadwal</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Jadwal ini akan dihapus permanen dan tidak dapat dipulihkan.</p>
                    <div class="alert alert-warning small">
                        Data tabungan, saldo, mutasi, tiket, pesan, dan audit tidak ikut dihapus oleh sistem.
                    </div>
                    <dl class="row mb-0 small">
                        <dt class="col-7">Tabungan anggota</dt>
                        <dd class="col-5 text-right">@{{ forceItem().jumlahTabungan }}</dd>
                        <dt class="col-7">Mutasi</dt>
                        <dd class="col-5 text-right">@{{ forceItem().jumlahMutasi }}</dd>
                        <dt class="col-7">Tiket</dt>
                        <dd class="col-5 text-right">@{{ forceItem().jumlahTiket }}</dd>
                        <dt class="col-7">Saldo terkait</dt>
                        <dd class="col-5 text-right">@{{ rupiah(forceItem().saldoTabungan) }}</dd>
                    </dl>
                    <div v-if="forceItem().jumlahTabungan > 0" class="alert alert-danger mt-3 mb-0 small">
                        Tidak dapat dihapus karena masih memiliki tabungan. Gunakan pengelolaan Tabungan Umroh untuk proses pembatalan.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" :disabled="forceItem().jumlahTabungan > 0" @click="ForceDelete">Hapus Permanen</button>
                </div>
            </div>
        </div>
        </div>
    </div>
@endsection
