@extends('Layout.html')

@section('js')
    <script>
        const { createApp } = Vue;

        app = createApp({
            data() {
                return {
                    rows: [],
                    loading: true,
                    error: '',
                    baseURL: 'SHU',
                };
            },
            mounted() {
                this.load();
            },
            methods: {
                formatRupiah(value) {
                    return new Intl.NumberFormat('id-ID', {
                        style: 'currency',
                        currency: 'IDR',
                        maximumFractionDigits: 0,
                    }).format(Number(value || 0));
                },
                load() {
                    this.loading = true;
                    this.error = '';
                    axiosInstance.get('/SHU-Api')
                        .then((response) => {
                            const payload = response.data || {};
                            if (!payload.status) {
                                throw new Error(payload.message || 'Data SHU belum dapat dimuat.');
                            }
                            this.rows = Array.isArray(payload.data?.data) ? payload.data.data : [];
                        })
                        .catch((error) => {
                            this.error = error.response?.data?.message || error.message || 'Data SHU belum dapat dimuat.';
                        })
                        .finally(() => {
                            this.loading = false;
                        });
                },
            },
        }).mount('#shuApp');
    </script>
@endsection

@section('isi')
    <div class="row cooperative-admin-page" id="shuApp">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-1 text-info">Data SHU</h5>
                        <small class="text-muted">Riwayat pembagian Sisa Hasil Usaha anggota.</small>
                    </div>
                    @if (($Session['admin']->level ?? '') !== 'Anggota')
                        <div class="btn-group btn-group-sm mt-2 mt-md-0" role="group" aria-label="Export data SHU">
                            <a class="btn btn-outline-info" href="SHU-Cetak"><i class="fas fa-print mr-1"></i>Cetak</a>
                            <a class="btn btn-outline-success" href="SHU-XLSX"><i class="fas fa-file-excel mr-1"></i>Excel</a>
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    <div v-if="loading" class="text-center py-5 text-muted">
                        <i class="fas fa-spinner fa-spin mr-2"></i>Memuat data SHU...
                    </div>
                    <div v-else-if="error" class="alert alert-danger" role="alert">@{{ error }}</div>
                    <div v-else-if="rows.length === 0" class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-2x mb-3 d-block"></i>
                        Belum ada data SHU.
                    </div>
                    <div v-else class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Tahun</th>
                                    <th>ID Anggota</th>
                                    <th class="text-right">Nilai SHU</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, index) in rows" :key="row.idShu">
                                    <td>@{{ index + 1 }}</td>
                                    <td>@{{ row.tahun }}</td>
                                    <td>@{{ row.idAnggota }}</td>
                                    <td class="text-right font-weight-bold">@{{ formatRupiah(row.shu) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
