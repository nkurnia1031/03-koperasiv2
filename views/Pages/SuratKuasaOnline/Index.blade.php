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
                    acara: '',
                    key: '',
                    index: '',
                    method: 'post',
                    edit: false,
                    tanggapan: false,
                    data: '',
                    fields: '',
                    filter: '',
                    lastQuery: '',
                    ttdNotulis: null,
                    ttdKetua: null,
                    ttdNotulis2: '',
                    ttdKetua2: '',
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
                    terpilih: [],
                    baseURL: "SuratKuasaOnline",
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
                        return r.chunk(6).all();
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

                        if (app.ttdNotulis != null) {
                            app.ttdNotulis.clear();
                        }
                        if (app.ttdKetua != null) {
                            app.ttdKetua.clear();
                        }

                        app.datatable = AktifDataTable2(app.idTable);

                        inisiasiAwal();
                    }, 100);
                },
                inArray(needle, haystack) {
                    return inArray(needle, haystack);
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
                                    message: 'Surat kuasa belum dapat dihapus. Silakan coba lagi.',
                                    type: 'danger'
                                });
                            });

                    }
                },
                HapusDataAll() {
                    if (confirm("Hapus semua surat kuasa yang sedang tampil? Dokumen yang dihapus tidak dapat dipulihkan.")) {
                        this.hapusDatatable();

                        axiosInstance.delete(`/${this.baseURL}-HapusAll`, {})
                            .then(function(response) {
                                data = response.data;
                                app.proses = false;
                                if (data.status) {
                                    app.onFilter()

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

                            }).catch(function(error) {
                                new Toast({
                                    message: 'Data surat kuasa belum dapat dihapus. Silakan coba lagi.',
                                    type: 'danger'
                                });
                            });

                    }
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
                CetakData(index) {
                    this.index = index;
                    const data = app.data.get(index);
                    this.terpilih = data;
                    this.key = data[this.primary];

                    this.form = true;

                    setTimeout(function() {
                        var target = $('#datetime');
                        if (target.length) {
                            $('html, body').stop().animate({
                                scrollTop: target.offset().top
                            }, 300);
                        }
                    }, 100);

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

        .table-surat {
            color: black !important
        }

        .table-surat th {

            padding: 0.1rem !important;
        }
    </style>
@endsection
@section('modal')
@section('modal')
    <div class="modal fade" id="staticBackdrop" data-backdrop="static" data-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-body">
                    <div id="example1" class="w-100" style="height: 75vh; "></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@endsection
@section('isi')
<div class="row cooperative-member-page" id="app">
    <Transition name="slide-fade" @after-enter="onAfterEnter">
        <div v-if="form" class="col-lg-12 mb-3 col-md-12" id="atas">
            <div class="card o-hidden  border-bottom-info shadow  ">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <span>
                        <h6 class="m-0 font-weight-bold text-info">Preview Cetak</h6>
                    </span>
                    <span>
                        <a href="javascript:;" onclick="$('#print-surat').print()" class="btn btn-sm mb-1 btn-dark"><i
                                class="fa fa-print"></i> Cetak</a>
                    </span>
                </div>
                <div class="card-body " id="print-surat" style="padding-left: 10%;padding-right: 10%;">
                    <div style="padding-left: 4%;padding-right: 4%;">
                        @include('Komponen.Kop')
                    </div>
                    <div style="color: black;font-size: large;">
                        <div class="w-100 text-center mb-5">
                            <b><u style='font-size: 22pt;font-family: "Times New Roman", Times, serif;'>SURAT
                                    KUASA</u></b>
                        </div>
                        <p>Dalam rangka pelaksanaan Rapat Anggota Tahunan (RAT) Koperasi Jasa Pekerja Putri Tujuh tahun
                            buku {{ date('Y') - 1 }}, sebagai pemenuhan persyaratan keanggotaan atas kehadiran yang
                            ditetapkan pada
                            Tata Tertib Rapat Anggota Tahunan, Saya yang bertanda tangan dibawah ini: </p>
                        <div class="px-3">
                            <table class="table  text-nowrap table-surat table-borderless">
                                <tr>
                                    <th style=" width: 25%;">Nama</th>
                                    <th style=" width: 3%;">:</th>
                                    <th>@{{ terpilih.nama }}</th>
                                </tr>
                                <tr>
                                    <th>No Anggota</th>
                                    <th>:</th>
                                    <th>@{{ terpilih.noAnggota }}</th>
                                </tr>
                                <tr>
                                    <th>Nopeg</th>
                                    <th>:</th>
                                    <th>@{{ terpilih.nomorPekerja }}</th>
                                </tr>
                                <tr>
                                    <th>Bagian/fungsi</th>
                                    <th>:</th>
                                    <th>@{{ terpilih.bagian }}</th>
                                </tr>
                                <tr>
                                    <th>Alamat</th>
                                    <th>:</th>
                                    <th>@{{ terpilih.alamat }}</th>
                                </tr>
                            </table>
                        </div>
                        <p>Melalui surat kuasa ini menyatakan <b><u>MENYETUJUI</u></b> segala Keputusan Rapat Anggota
                            Tahunan (RAT) Tahun Buku {{ date('Y') - 1 }} Koperasi Jasa Pekerja Putri Tujuh.</p>
                        <div class="row mt-4 justify-content-between " id="ttdNYa">
                            <div class="col-4">

                            </div>
                            <div class="col-4 mt-5">
                                <table align="center" style="">
                                    <tr>
                                        <td class=" text-nowrap"> <b style="color:black;"> Dumai,
                                                @{{ terpilih.tglSurat }}</b></td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <div class="w-100 d-flex  flex-column ">
                                                <img :src="terpilih.ttd" class="w-75" alt=""
                                                    srcset="">

                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="color: black;">
                                            <p class="m-0 p-0">
                                                <b>
                                                    <u>@{{ terpilih.nama }}</u>
                                                </b>
                                            </p>
                                            <p class="m-0 p-0 text-center">
                                            </p>
                                            <p class="m-0 p-0 text-center">
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>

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
                        <h6 class="m-0 font-weight-bold text-info">Surat kuasa anggota</h6>
                </span>
                <span class="d-flex flex-wrap justify-content-end">

                    <a :href="baseURL + '-Cetak?' + lastQuery" target="_blank"
                        class="btn mr-1 mb-1 btn-sm btn-dark"><i class="fa fa-print"></i> Cetak Semua</a>
                    @if (in_array($Session['admin']->level, ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara I', 'Bendahara II', 'Admin']))
                        <a href="javascript:;" @click="HapusDataAll" class="btn mr-1 mb-1 btn-sm btn-danger"
                            title="Hapus seluruh surat kuasa yang tersimpan"><i class="fa fa-trash"></i> Hapus semua surat</a>
                        <a :href="baseURL + '-XLSX?' + lastQuery" target="_blank"
                            class="btn mr-1 mb-1 btn-sm btn-success"><i class="fa fa-file-excel"></i> Export XLSX</a>
                    @endif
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
                        <tr v-if="!data2 || data2.length === 0">
                            <td :colspan="(fields ? fields.length : 0) + 2" class="text-center text-muted py-4">
                                Belum ada surat kuasa yang sesuai dengan filter.
                            </td>
                        </tr>
                        <tr v-for="(i,index) in data2">
                            <td class="text-center">@{{ index + 1 }}</td>
                            <td class="text-center text-wrap" v-for="a in fields">
                                <template v-if="inArray(a.name,['undanganHadir','keputusan','anggotaHadir'])">
                                    <pre class="text-left text-nowrap">@{{ i[a.name] }}</pre>
                                </template>
                                <template v-else-if="inArray(a.name,['img'])">
                                    <a v-if="i.img" href="#staticBackdrop" @click="setPDF('upload/'+i.img)"
                                        class="btn btn-sm btn-primary" data-toggle="modal"><i
                                            class="fa fa-search"></i>
                                        Lihat</a>
                                    <span v-else>-</span>
                                </template>
                                <template v-else-if="inArray(a.name,['foto'])">
                                    <img :src="'upload/' + i[a.name]" width="200" class="img-thumbnail"
                                        alt="" srcset="">
                                </template>
                                <template v-else-if="inArray(a.name,['ttdKetua','ttdNotulis'])">
                                    <img width="100" :src="i[a.name]" alt="" srcset="">
                                </template>
                                <template v-else-if="inArray(a.name,['pengawasHadir'])">
                                    <span v-for="i2 in i[a.name]" class="badge badge-dark mb-2 mx-1 text-white"
                                        style="zoom: 120%">@{{ i2 }}</span>
                                </template>
                                <template v-else>
                                    <span class="text-nowrap"> @{{ i[a.name] }}</span>
                                </template>

                            </td>
                            <td>

                                @if (in_array($Session['admin']->level, ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara I', 'Bendahara II', 'Admin']))
                                    <a @click="CetakData(index)" href="javascript:;"
                                        class="shadow btn text-white btn-sm btn-dark mb-1 mx-1"> <i
                                            class="fa fa-print"></i> Cetak</a>
                                    <a @click="HapusData(index)" data-toggle="tooltip" data-placement="top"
                                        title="Data Akan dihapus selamanya" href="javascript:;"
                                        class="shadow  btn btn-sm btn-danger mx-1">Hapus</a>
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
