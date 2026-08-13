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
                        'SortBy': 'urutan',
                        'SortWith': 'ASC',
                        'limit': 100
                    },
                    proses: false,
                    prosesFilter: false,
                    form: false,
                    pluginRefreshTimer: null,
                    mode: 'table',
                    packageScope: 'aktif',
                    selectedPaket: null,
                    selectedDelete: null,
                    deleting: false,
                    idTable: '#idTable',
                    primary: "",
                    baseURL: "PaketUmroh",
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
                        return this.fields.all();
                    }

                    return this.fields;
                },
                paketAktif() {
                    if (this.data == '') {
                        return [];
                    }

                    return this.data.filter((item) => item.status == 'Aktif').all();
                },
                exportQuery() {
                    const query = this.lastQuery ? '?' + this.lastQuery : '';
                    return this.withArchiveScope(query).replace(/^\?/, '');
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

                        $('.summernote-field').each(function() {
                            const field = $(this).data('field');
                            if (!$(this).next('.note-editor').length) {
                                $(this).summernote({
                                    height: 220,
                                    callbacks: {
                                        onChange(contents) {
                                            app.setFieldValue(field, contents);
                                        }
                                    }
                                });
                            }
                            const data = app.getField(field);
                            if (data != null && $(this).summernote('code') != (data.val || '')) {
                                $(this).summernote('code', data.val || '');
                            }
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
                    $('.summernote-field').each(function() {
                        const code = $(this).summernote('code');
                        $(this).val(code);
                        app.setFieldValue($(this).data('field'), code);
                    });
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
                plainText(value) {
                    if (!value) {
                        return '';
                    }

                    const div = document.createElement('div');
                    div.innerHTML = value;
                    return (div.textContent || div.innerText || '').trim();
                },
                shortText(value, limit = 140) {
                    const text = this.plainText(value).replace(/\s+/g, ' ');
                    if (!text) {
                        return '-';
                    }
                    if (text.length <= limit) {
                        return text;
                    }

                    return text.substring(0, limit).trim() + '...';
                },
                gambarUrl(gambar) {
                    if (!gambar) {
                        return '';
                    }

                    return 'upload/' + gambar;
                },
                brosurUrl(paket) {
                    if (!paket || !paket[this.primary]) {
                        return '#';
                    }

                    return 'PaketUmroh-Brosur?key=' + paket[this.primary];
                },
                updateFileLabel(event, labelId) {
                    const file = event && event.target && event.target.files ? event.target.files[0] : null;
                    const label = document.getElementById(labelId);
                    if (label) {
                        label.textContent = file ? file.name : 'Pilih brosur PDF...';
                    }
                },
                hapusDatatable() {
                    if (app.datatable != null) {
                        app.datatable.destroy();
                        app.datatable = null;
                    }
                },
                inisiasiLagi() {
                    setTimeout(function() {
                        if (app.mode == 'table') {
                            app.datatable = AktifDataTable2(app.idTable);
                        }
                        inisiasiAwal();
                    }, 100);
                },
                setMode(mode) {
                    this.hapusDatatable();
                    this.mode = mode;
                    this.inisiasiLagi();
                },
                showDetail(paket) {
                    this.selectedPaket = paket;
                    $('#modalDetailPaket').modal('show');
                },
                inArray(needle, haystack) {
                    return inArray(needle, haystack);
                },
                fieldClass(data) {
                    if (data.name == 'deskripsi') {
                        return 'col-12';
                    }
                    if (data.name == 'fasilitas') {
                        return 'col-12 col-lg-8';
                    }

                    return 'col-12 col-lg-4';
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
                withArchiveScope(request = '') {
                    const separator = request.includes('?') ? (request.endsWith('?') || request.endsWith('&') ? '' : '&') : '?';
                    return request + separator + 'arsip=' + encodeURIComponent(this.packageScope);
                },
                changePackageScope(scope) {
                    this.packageScope = scope;
                    const query = this.lastQuery ? '?' + this.lastQuery : '';
                    this.GetData(query);
                },
                friendlyError(error, fallback) {
                    if (error && error.response && error.response.data && error.response.data.data) {
                        return error.response.data.data.msg || fallback;
                    }
                    return fallback;
                },
                ArsipkanData(index) {
                    const paket = app.data.get(index);
                    const pesan = 'Arsipkan paket "' + paket.namaPaket + '"?\n\nPaket tidak akan tersedia untuk transaksi baru. Jadwal, tabungan, saldo, mutasi, tiket, dan riwayat anggota tetap tersimpan.';
                    if (confirm(pesan)) {
                        this.hapusDatatable();

                        const key = paket[app.primary];
                        axiosInstance.delete(`/${this.baseURL}-CRUD?key=` + key, {})
                            .then(function(response) {
                                data = response.data;
                                app.proses = false;
                                if (data.status) {
                                    new Toast({
                                        message: data.data.msg,
                                        type: 'success'
                                    });
                                    app.GetData(app.lastQuery ? '?' + app.lastQuery : '');
                                } else {
                                    new Toast({
                                        message: data.data.msg,
                                        type: 'danger'
                                    });
                                }
                            }).catch(function(error) {
                                new Toast({
                                    message: app.friendlyError(error, 'Paket belum dapat diarsipkan. Silakan coba lagi.'),
                                    type: 'danger'
                                });
                                app.inisiasiLagi();
                            });
                    }
                },
                RestoreData(index) {
                    const paket = app.data.get(index);
                    if (!confirm('Pulihkan paket "' + paket.namaPaket + '" sebagai Nonaktif?')) {
                        return;
                    }

                    const formData = new FormData();
                    formData.append('key', paket[app.primary]);
                    axiosInstance.post(`/${this.baseURL}-Restore`, formData)
                        .then(function(response) {
                            data = response.data;
                            new Toast({
                                message: data.data.msg,
                                type: data.status ? 'success' : 'danger'
                            });
                            if (data.status) {
                                app.GetData(app.lastQuery ? '?' + app.lastQuery : '');
                            }
                        }).catch(function(error) {
                            new Toast({
                                message: app.friendlyError(error, 'Paket belum dapat dipulihkan. Silakan coba lagi.'),
                                type: 'danger'
                            });
                        });
                },
                OpenForceDelete(index) {
                    this.selectedDelete = app.data.get(index);
                    $('#modalForceDeletePaket').modal('show');
                },
                ForceDeleteData() {
                    if (!this.selectedDelete || !this.selectedDelete.canForceDelete || this.deleting) {
                        return;
                    }

                    this.deleting = true;
                    const key = this.selectedDelete[this.primary];
                    axiosInstance.delete(`/${this.baseURL}-ForceDelete?key=` + key, {})
                        .then(function(response) {
                            data = response.data;
                            app.deleting = false;
                            new Toast({
                                message: data.data.msg,
                                type: data.status ? 'success' : 'danger'
                            });
                            if (data.status) {
                                $('#modalForceDeletePaket').modal('hide');
                                app.selectedDelete = null;
                                app.GetData(app.lastQuery ? '?' + app.lastQuery : '');
                            } else if (data.data.impact && app.selectedDelete) {
                                Object.assign(app.selectedDelete, data.data.impact);
                                app.selectedDelete.canForceDelete = false;
                            }
                        }).catch(function(error) {
                            app.deleting = false;
                            new Toast({
                                message: app.friendlyError(error, 'Paket belum dapat dihapus permanen.'),
                                type: 'danger'
                            });
                        });
                },
                GetData(request = '') {
                    this.hapusDatatable();

                    axiosInstance.get(`/${this.baseURL}-Api` + this.withArchiveScope(request), {})
                        .then(function(response) {
                            data = response.data;
                            if (data.status) {
                                app.fields = collect(data.data.fields);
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
                                message: app.friendlyError(error, 'Data Paket Umroh belum dapat dimuat.'),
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
                            item.val = item.name == 'status' ? 'Aktif' : '';
                            return item;
                        });
                    }
                },
                onSubmit(event) {
                    this.hapusDatatable();
                    this.syncEnhancedInputs();
                    this.proses = true;
                    const form = document.querySelector('#form-input');
                    const formData = new FormData(form);
                    const deskripsi = this.getField('deskripsi');
                    if (deskripsi != null) {
                        formData.set('input[deskripsi]', deskripsi.val || '');
                    }
                    const fileInput = document.getElementById('gambar1');

                    if (fileInput != null && fileInput.files[0] != undefined) {
                        formData.append('input[gambar]', fileInput.files[0]);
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

        .umroh-mode .btn {
            min-width: 110px;
        }

        .umroh-scope .btn {
            min-width: 118px;
        }

        .umroh-card.is-archived {
            border: 1px dashed #f59e0b;
            background: #fffbeb;
        }

        .umroh-card.is-archived .umroh-card-img,
        .umroh-card.is-archived .umroh-card-placeholder {
            filter: grayscale(0.65);
            opacity: 0.72;
        }

        .umroh-impact-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .umroh-impact-item {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px;
            background: #f8fafc;
        }

        .umroh-impact-item small,
        .umroh-impact-item strong {
            display: block;
        }

        .umroh-impact-item strong {
            margin-top: 3px;
            font-size: 1.1rem;
        }

        .umroh-card {
            border-radius: 8px;
            overflow: hidden;
            height: 100%;
        }

        .umroh-card-img {
            width: 100%;
            aspect-ratio: 16 / 9;
            object-fit: cover;
            background: #f3f4f6;
        }

        .umroh-card-placeholder {
            aspect-ratio: 16 / 9;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6b7280;
            font-size: 42px;
        }

        .umroh-price {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0f766e;
        }

        .umroh-meta {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .umroh-meta-item {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 8px;
        }

        .umroh-meta-item small {
            display: block;
            color: #6b7280;
        }

        .umroh-travel {
            display: grid;
            grid-template-columns: 1fr;
            gap: 6px;
        }

        .umroh-travel small {
            color: #6b7280;
            display: block;
        }
        .umroh-facility-preview {
            min-height: 42px;
            overflow-wrap: anywhere;
        }

        .umroh-detail-hero {
            display: grid;
            grid-template-columns: minmax(220px, 320px) 1fr;
            gap: 18px;
            align-items: stretch;
        }

        .umroh-detail-media {
            min-height: 220px;
            border-radius: 8px;
            overflow: hidden;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6b7280;
            font-size: 46px;
        }

        .umroh-detail-media img {
            width: 100%;
            height: 100%;
            min-height: 220px;
            object-fit: cover;
        }

        .umroh-detail-summary {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
            background: #ffffff;
        }

        .umroh-detail-title {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: flex-start;
        }

        .umroh-detail-price-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 14px;
        }

        .umroh-detail-price {
            border: 1px solid #d1fae5;
            background: #f0fdfa;
            border-radius: 8px;
            padding: 12px;
        }

        .umroh-detail-price small,
        .umroh-detail-info small {
            display: block;
            color: #6b7280;
            margin-bottom: 2px;
        }

        .umroh-detail-price strong {
            color: #0f766e;
            font-size: 1.15rem;
        }

        .umroh-detail-info-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .umroh-detail-info {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px;
            background: #f8fafc;
            min-height: 72px;
        }

        .umroh-detail-richtext {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 14px;
            background: #ffffff;
            overflow-wrap: anywhere;
        }

        .umroh-detail-richtext img {
            max-width: 100%;
            height: auto;
        }

        .umroh-detail-facilities {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 14px;
            background: #f8fafc;
            white-space: pre-wrap;
        }

        @media (max-width: 768px) {
            .umroh-detail-hero,
            .umroh-detail-price-grid,
            .umroh-detail-info-grid,
            .umroh-impact-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endsection

@section('isi')
    <div class="row cooperative-admin-page" id="app">
        <Transition name="slide-fade" @after-enter="onAfterEnter">
            <div v-if="form" class="col-lg-12 mb-3 col-md-12" id="atas">
                <div class="card o-hidden border-bottom-info shadow">
                    <div class="card-header align-items-center justify-content-between d-flex py-3">
                        <h6 class="m-0 font-weight-bold text-info">@{{ edit ? 'Edit Paket' : 'Tambah Paket' }}</h6>
                    </div>
                    <form @submit.prevent="onSubmit" id="form-input" method="POST" enctype="multipart/form-data">
                        <div class="card-body">
                            <div class="row" v-if="fields!=''">
                                <div v-for="data in fields2" :class="fieldClass(data)">
                                    <div class="form-group">
                                        <label class="col-form-label">@{{ data.label }}</label>

                                        <template v-if="data.name=='deskripsi'">
                                            <textarea rows="4" :required="data.req" :maxlength="data.max"
                                                :name="'input[' + data.name + ']'" class="form-control summernote-field"
                                                :data-field="data.name" v-model="data.val" :id="data.name + '1'"
                                                :placeholder="data.label"></textarea>
                                        </template>

                                        <template v-else-if="data.name=='fasilitas'">
                                            <textarea rows="4" :required="data.req" :maxlength="data.max"
                                                :name="'input[' + data.name + ']'" class="form-control" v-model="data.val"
                                                :id="data.name + '1'" :placeholder="data.label"></textarea>
                                        </template>

                                        <template v-else-if="inArray(data.name,['gambar'])">
                                            <div class="custom-file mb-2">
                                                <input type="file"
                                                    :onchange="'previewImage2(\'' + data.name + '1\', null,\'' + data.name + '3\')'"
                                                    class="custom-file-input" accept=".jpg, .png, .gif, .jpeg, .webp"
                                                    :name="'input[' + data.name + ']'" :id="data.name + '1'">
                                                <label class="custom-file-label" :id="data.name + '3'">Choose file...</label>
                                            </div>
                                            <small v-if="edit && data.val" class="text-muted">Kosongkan bila gambar tidak
                                                diganti.</small>
                                        </template>

                                        <template v-else-if="data.name=='brosur'">
                                            <div class="custom-file mb-2">
                                                <input type="file" class="custom-file-input" accept=".pdf,application/pdf"
                                                    :name="'input[' + data.name + ']'" :id="data.name + '1'"
                                                    @change="updateFileLabel($event, data.name + '3')">
                                                <label class="custom-file-label" :id="data.name + '3'">Pilih brosur PDF...</label>
                                            </div>
                                            <small v-if="edit && data.val" class="text-muted">
                                                Brosur tersimpan. Kosongkan bila tidak ingin menggantinya.
                                            </small>
                                            <small v-else class="text-muted">Format PDF, maksimal mengikuti batas upload sistem.</small>
                                        </template>

                                        <template v-else-if="inArray(data.name,['hargaDasar','uangMukaMinimal'])">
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
                                        <option v-for="i2 in i.isi" :value="i2">@{{ i2 }}</option>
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

        <div class="col-12 mb-3">
            <div class="card border-left-info shadow-sm">
                <div class="card-body py-3 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between">
                    <div class="mb-2 mb-lg-0">
                        <div class="font-weight-bold text-info">Status ketersediaan paket</div>
                        <small class="text-muted">Paket yang diarsipkan tetap tersimpan untuk menjaga jadwal, tabungan, saldo, dan riwayat anggota.</small>
                    </div>
                    <div class="btn-group btn-group-sm umroh-scope flex-wrap" role="group" aria-label="Filter status paket">
                        <button type="button" @click="changePackageScope('aktif')"
                            :class="'btn ' + (packageScope == 'aktif' ? 'btn-success' : 'btn-outline-success')">
                            <i class="fas fa-check-circle mr-1"></i> Aktif
                        </button>
                        <button type="button" @click="changePackageScope('nonaktif')"
                            :class="'btn ' + (packageScope == 'nonaktif' ? 'btn-secondary' : 'btn-outline-secondary')">
                            <i class="fas fa-pause-circle mr-1"></i> Nonaktif
                        </button>
                        <button type="button" @click="changePackageScope('diarsipkan')"
                            :class="'btn ' + (packageScope == 'diarsipkan' ? 'btn-warning' : 'btn-outline-warning')">
                            <i class="fas fa-archive mr-1"></i> Diarsipkan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-12 col-md-12">
            <div class="card o-hidden border-bottom-info shadow">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <h6 class="m-0 font-weight-bold text-info">Data Paket</h6>
                    <span class="d-flex flex-wrap justify-content-end">
                        <span class="btn-group btn-group-sm mr-1 mb-1 umroh-mode" role="group">
                            <button type="button" @click="setMode('table')" :class="'btn ' + (mode == 'table' ? 'btn-info' : 'btn-outline-info')">
                                <i class="fa fa-table"></i> Table
                            </button>
                            <button type="button" @click="setMode('card')" :class="'btn ' + (mode == 'card' ? 'btn-info' : 'btn-outline-info')">
                                <i class="fa fa-th-large"></i> Card
                            </button>
                        </span>
                        <a href="#atas" @click="form=!form" class="btn mr-1 mb-1 btn-sm btn-info">
                            <i class="fa fa-plus"></i> Tambah Data
                        </a>
                        <a :href="baseURL + '-Cetak?' + exportQuery" target="_blank" class="btn mr-1 mb-1 btn-sm btn-dark">
                            <i class="fa fa-print"></i> Cetak
                        </a>
                        <a :href="baseURL + '-XLSX?' + exportQuery" target="_blank" class="btn mr-1 mb-1 btn-sm btn-success">
                            <i class="fa fa-file-excel"></i> Export XLSX
                        </a>
                    </span>
                </div>

                <div v-show="mode == 'table'" class="table-responsive">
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
                                    <template v-if="inArray(a.name,['gambar'])">
                                        <img v-if="i[a.name]" width="100" :src="gambarUrl(i[a.name])" alt="">
                                        <span v-else>-</span>
                                    </template>
                                    <template v-else-if="inArray(a.name,['hargaDasar','uangMukaMinimal'])">
                                        <span class="text-nowrap">@{{ rupiah(i[a.name]) }}</span>
                                    </template>
                                    <template v-else-if="a.name=='deskripsi'">
                                        <div class="text-left text-wrap" v-html="i[a.name] || '-'"></div>
                                    </template>
                                    <template v-else-if="a.name=='fasilitas'">
                                        <pre class="text-left text-wrap mb-0">@{{ i[a.name] }}</pre>
                                    </template>
                                    <template v-else-if="a.name=='brosur'">
                                        <a v-if="i[a.name]" :href="brosurUrl(i)" target="_blank" rel="noopener"
                                            class="btn btn-sm btn-outline-danger" title="Unduh brosur PDF">
                                            <i class="fas fa-file-pdf mr-1"></i> PDF
                                        </a>
                                        <span v-else class="text-muted">Belum tersedia</span>
                                    </template>
                                    <template v-else-if="inArray(a.name,['status'])">
                                        <span v-if="i.isArchived" class="badge badge-warning"><i class="fas fa-archive mr-1"></i> Diarsipkan</span>
                                        <span v-else :class="'badge ' + (i[a.name] == 'Aktif' ? 'badge-success' : 'badge-secondary')">@{{ i[a.name] }}</span>
                                    </template>
                                    <template v-else>
                                        <span class="text-nowrap">@{{ i[a.name] }}</span>
                                    </template>
                                </td>
                                <td class="text-center">
                                    <template v-if="i.isArchived">
                                        <button type="button" @click="RestoreData(index)" class="shadow btn btn-sm btn-outline-success mx-1"
                                            title="Pulihkan sebagai paket Nonaktif">
                                            <i class="fas fa-undo mr-1"></i> Pulihkan
                                        </button>
                                        @if ($Session['admin']->level == 'Admin')
                                            <button type="button" @click="OpenForceDelete(index)" class="shadow btn btn-sm btn-outline-danger mx-1"
                                                title="Periksa relasi sebelum hapus permanen">
                                                <i class="fas fa-trash-alt mr-1"></i> Hapus Permanen
                                            </button>
                                        @endif
                                    </template>
                                    <template v-else>
                                        <button type="button" @click="ArsipkanData(index)" class="shadow btn btn-sm btn-outline-warning mx-1"
                                            title="Arsipkan tanpa menghapus data terkait">
                                            <i class="fas fa-archive mr-1"></i> Arsipkan
                                        </button>
                                        <a @click="EditData(index)" href="javascript:;" data-toggle="tooltip" data-placement="top"
                                            title="update sebagian atau seluruh data"
                                            class="shadow btn text-white btn-sm btn-success mx-1">Edit</a>
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-show="mode == 'card'" class="card-body">
                    <div class="row">
                        <div v-for="(i,index) in data2" class="col-12 col-md-6 col-xl-4 mb-4">
                            <div :class="'card shadow-sm umroh-card ' + (i.isArchived ? 'is-archived' : '')">
                                <img v-if="i.gambar" :src="gambarUrl(i.gambar)" class="umroh-card-img" alt="">
                                <div v-else class="umroh-card-placeholder">
                                    <i class="fas fa-kaaba"></i>
                                </div>
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="font-weight-bold mb-0">@{{ i.namaPaket }}</h5>
                                        <span v-if="i.isArchived" class="badge badge-warning"><i class="fas fa-archive mr-1"></i> Diarsipkan</span>
                                        <span v-else :class="'badge ' + (i.status == 'Aktif' ? 'badge-success' : 'badge-secondary')">@{{ i.status }}</span>
                                    </div>
                                    <div class="text-muted mb-2">@{{ i.namaPpiu || '-' }}</div>
                                    <div class="umroh-price mb-3">@{{ rupiah(i.hargaDasar) }}</div>

                                    <div class="umroh-meta mb-3">
                                        <div class="umroh-meta-item">
                                            <small>Uang muka</small>
                                            <strong>@{{ rupiah(i.uangMukaMinimal) }}</strong>
                                        </div>
                                        <div class="umroh-meta-item">
                                            <small>Durasi</small>
                                            <strong>@{{ i.durasiHari || 0 }} hari</strong>
                                        </div>
                                        <div class="umroh-meta-item">
                                            <small>Jenis paket</small>
                                            <strong>@{{ i.jenisPaket || '-' }}</strong>
                                        </div>
                                        <div class="umroh-meta-item">
                                            <small>Urutan</small>
                                            <strong>@{{ i.urutan || 0 }}</strong>
                                        </div>
                                    </div>

                                    <div class="umroh-travel mb-3">
                                        <div>
                                            <small>Hotel Makkah</small>
                                            <strong>@{{ i.hotelMakkah || '-' }}</strong>
                                        </div>
                                        <div>
                                            <small>Hotel Madinah</small>
                                            <strong>@{{ i.hotelMadinah || '-' }}</strong>
                                        </div>
                                        <div>
                                            <small>Maskapai</small>
                                            <strong>@{{ i.maskapai || '-' }}</strong>
                                        </div>
                                    </div>

                                    <div class="mb-3 text-muted umroh-facility-preview">
                                        @{{ shortText(i.fasilitas) }}
                                    </div>
                                    <div class="mt-auto d-flex justify-content-end">
                                        <button type="button" @click="showDetail(i)" class="btn btn-sm btn-info text-white mr-2">Detail</button>
                                        <template v-if="i.isArchived">
                                            <button type="button" @click="RestoreData(index)" class="btn btn-sm btn-outline-success mr-2">Pulihkan</button>
                                            @if ($Session['admin']->level == 'Admin')
                                                <button type="button" @click="OpenForceDelete(index)" class="btn btn-sm btn-outline-danger">Hapus Permanen</button>
                                            @endif
                                        </template>
                                        <template v-else>
                                            <button type="button" @click="EditData(index)" class="btn btn-sm btn-success text-white mr-2">Edit</button>
                                            <button type="button" @click="ArsipkanData(index)" class="btn btn-sm btn-outline-warning">Arsipkan</button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-if="data2.length == 0" class="col-12">
                            <div class="text-center text-muted py-5">Belum ada paket umroh.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="modalDetailPaket" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
                <div class="modal-content" v-if="selectedPaket">
                    <div class="modal-header align-items-start">
                        <div>
                            <h5 class="modal-title font-weight-bold mb-1">@{{ selectedPaket.namaPaket }}</h5>
                            <div class="text-muted">@{{ selectedPaket.kodePaket || '-' }} - @{{ selectedPaket.jenisPaket || '-' }}</div>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="umroh-detail-hero mb-4">
                            <div class="umroh-detail-media">
                                <img v-if="selectedPaket.gambar" :src="gambarUrl(selectedPaket.gambar)" alt="">
                                <i v-else class="fas fa-kaaba"></i>
                            </div>
                            <div class="umroh-detail-summary">
                                <div class="umroh-detail-title">
                                    <div>
                                        <small class="text-muted d-block">PPIU / Provider</small>
                                        <h5 class="font-weight-bold mb-1">@{{ selectedPaket.namaPpiu || '-' }}</h5>
                                        <div class="text-muted">Izin: @{{ selectedPaket.noIzinPpiu || '-' }}</div>
                                    </div>
                                    <span :class="'badge ' + (selectedPaket.status == 'Aktif' ? 'badge-success' : 'badge-secondary')">
                                        @{{ selectedPaket.status || '-' }}
                                    </span>
                                </div>

                                <div class="umroh-detail-price-grid">
                                    <div class="umroh-detail-price">
                                        <small>Harga dasar</small>
                                        <strong>@{{ rupiah(selectedPaket.hargaDasar) }}</strong>
                                    </div>
                                    <div class="umroh-detail-price">
                                        <small>Uang muka minimal</small>
                                        <strong>@{{ rupiah(selectedPaket.uangMukaMinimal) }}</strong>
                                    </div>
                                </div>

                                <div class="umroh-detail-info-grid mt-3">
                                    <div class="umroh-detail-info">
                                        <small>Durasi</small>
                                        <strong>@{{ selectedPaket.durasiHari || 0 }} hari</strong>
                                    </div>
                                    <div class="umroh-detail-info">
                                        <small>Jenis Paket</small>
                                        <strong>@{{ selectedPaket.jenisPaket || '-' }}</strong>
                                    </div>
                                    <div class="umroh-detail-info">
                                        <small>Urutan Tampil</small>
                                        <strong>@{{ selectedPaket.urutan || 0 }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="umroh-detail-info-grid mb-4">
                            <div class="umroh-detail-info">
                                <small>Hotel Makkah</small>
                                <strong>@{{ selectedPaket.hotelMakkah || '-' }}</strong>
                            </div>
                            <div class="umroh-detail-info">
                                <small>Hotel Madinah</small>
                                <strong>@{{ selectedPaket.hotelMadinah || '-' }}</strong>
                            </div>
                            <div class="umroh-detail-info">
                                <small>Maskapai</small>
                                <strong>@{{ selectedPaket.maskapai || '-' }}</strong>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-lg-8 mb-3">
                                <h6 class="font-weight-bold text-info mb-2">Deskripsi Paket</h6>
                                <div class="umroh-detail-richtext" v-html="selectedPaket.deskripsi || '-'"></div>
                            </div>
                            <div class="col-lg-4 mb-3">
                                <h6 class="font-weight-bold text-info mb-2">Fasilitas</h6>
                                <pre class="umroh-detail-facilities mb-0">@{{ selectedPaket.fasilitas || '-' }}</pre>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a v-if="selectedPaket.brosur" :href="brosurUrl(selectedPaket)" target="_blank" rel="noopener"
                            class="btn btn-outline-danger btn-sm">
                            <i class="fas fa-file-pdf mr-1"></i> Download Brosur
                        </a>
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
        @if ($Session['admin']->level == 'Admin')
            <div class="modal fade" id="modalForceDeletePaket" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                    <div class="modal-content" v-if="selectedDelete">
                        <div class="modal-header border-bottom-0">
                            <div>
                                <h5 class="modal-title font-weight-bold text-danger">Hapus Paket Secara Permanen</h5>
                                <div class="text-muted">@{{ selectedDelete.namaPaket }} (@{{ selectedDelete.kodePaket }})</div>
                            </div>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body pt-0">
                            <div class="alert alert-danger">
                                <strong>Perhatian:</strong> penghapusan permanen tidak dapat dibatalkan. Sistem tidak akan pernah menghapus tabungan,
                                saldo, mutasi, tiket pembatalan, atau audit anggota melalui aksi ini.
                            </div>

                            <div class="umroh-impact-grid mb-3">
                                <div class="umroh-impact-item">
                                    <small class="text-muted">Jadwal terkait</small>
                                    <strong>@{{ selectedDelete.jumlahJadwal || 0 }}</strong>
                                </div>
                                <div class="umroh-impact-item">
                                    <small class="text-muted">Tabungan anggota</small>
                                    <strong>@{{ selectedDelete.jumlahTabungan || 0 }}</strong>
                                </div>
                                <div class="umroh-impact-item">
                                    <small class="text-muted">Saldo tercatat</small>
                                    <strong>@{{ rupiah(selectedDelete.saldoTabungan || 0) }}</strong>
                                </div>
                            </div>

                            <div v-if="!selectedDelete.canForceDelete" class="alert alert-warning mb-0">
                                Paket ini tidak dapat dihapus permanen karena masih memiliki data terkait. Selesaikan pembatalan melalui
                                <a href="TabunganUmrohAdmin" class="font-weight-bold">pengelolaan Tabungan Umroh</a>, atau biarkan paket tetap diarsipkan.
                            </div>
                            <div v-else class="alert alert-success mb-0">
                                Paket tidak memiliki jadwal maupun tabungan. Paket aman untuk dihapus permanen.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                            <button type="button" @click="ForceDeleteData" :disabled="!selectedDelete.canForceDelete || deleting"
                                class="btn btn-danger">
                                <span v-if="deleting"><i class="fas fa-spinner fa-spin mr-1"></i> Menghapus...</span>
                                <span v-else><i class="fas fa-trash-alt mr-1"></i> Hapus Permanen</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
