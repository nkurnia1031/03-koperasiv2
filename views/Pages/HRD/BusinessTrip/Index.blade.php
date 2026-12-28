@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $trip = $trip ?? [];
    $employee = $trip['employee'] ?? null;
    $trips = $trip['trips'] ?? [];
    $estimateDefaults = $trip['estimate_defaults'] ?? [];
    $employeeTier = (string) ($trip['employee_tier'] ?? 'employee');
    $tierLabel = match ($employeeTier) {
        'pengurus_pengawas' => 'Pengurus / Pengawas',
        'manager' => 'Manager',
        default => 'Karyawan',
    };
    $activeTab = strtolower(trim((string) ($_GET['tab'] ?? 'all'))) === 'reimburse' ? 'reimburse' : 'all';
    $readyClaimCount = 0;
    foreach ($trips as $row) {
        if (in_array((string) ($row->status ?? ''), ['approved', 'ongoing', 'awaiting_settlement'], true)
            && in_array((string) ($row->settlement_status ?? ''), ['', 'returned'], true)) {
            $readyClaimCount++;
        }
    }
    $tripStatusLabel = static function (string $status): array {
        return match ($status) {
            'draft' => ['badge-secondary', 'Draf'],
            'submitted', 'in_approval', 'pending_approval' => ['badge-info', 'Menunggu Persetujuan'],
            'approved' => ['badge-success', 'Disetujui'],
            'ongoing' => ['badge-primary', 'Sedang Berlangsung'],
            'awaiting_settlement' => ['badge-warning', 'Menunggu Klaim / Deklarasi'],
            'completed', 'settled' => ['badge-success', 'Selesai'],
            'returned' => ['badge-warning', 'Perlu Perbaikan'],
            'rejected' => ['badge-danger', 'Ditolak'],
            'cancelled' => ['badge-secondary', 'Dibatalkan'],
            default => ['badge-light', $status !== '' ? $status : '-'],
        };
    };
    $settlementStatusLabel = static function (?string $status): array {
        return match ((string) ($status ?? '')) {
            '' => ['badge-light text-muted', 'Belum diisi'],
            'submitted' => ['badge-info', 'Menunggu Verifikasi'],
            'returned' => ['badge-warning', 'Perlu Perbaikan'],
            'verified', 'approved' => ['badge-success', 'Terverifikasi'],
            'rejected' => ['badge-danger', 'Ditolak'],
            default => ['badge-light', (string) $status],
        };
    };
@endphp
@extends('Layout.html')

@section('css')
<style>
    .kj-trip-stepper { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.65rem; margin-bottom:1.15rem; }
    .kj-trip-step { background:#fff; border:1px solid #d9e2e1; border-radius:.6rem; padding:.7rem .85rem; }
    .kj-trip-step-num { display:inline-flex; align-items:center; justify-content:center; width:1.45rem; height:1.45rem; border-radius:999px; background:#eaf7f8; color:#135058; font-size:.75rem; font-weight:700; margin-right:.4rem; }
    .kj-trip-step strong { font-size:.82rem; color:#1f2933; }
    .kj-trip-step small { display:block; color:#66737f; font-size:.74rem; margin-top:.2rem; }
    .kj-trip-estimate-box { border:1px solid #b8dfe2; border-radius:.6rem; background:#f7fcfc; padding:.9rem 1rem; margin:1rem 0; }
    .kj-trip-estimate-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.85rem; }
    .kj-trip-estimate-card { background:#fff; border:1px solid #d9e2e1; border-radius:.5rem; padding:.75rem .85rem; }
    .kj-trip-estimate-card h6 { font-size:.82rem; font-weight:700; margin-bottom:.45rem; }
    .kj-trip-estimate-list { list-style:none; padding:0; margin:0; font-size:.8rem; }
    .kj-trip-estimate-list li { display:flex; justify-content:space-between; gap:.5rem; padding:.25rem 0; border-top:1px solid #edf1f1; }
    .kj-trip-estimate-list li:first-child { border-top:0; }
    .kj-trip-estimate-subtotal { display:flex; justify-content:space-between; align-items:center; border-top:2px solid #d9e2e1; margin-top:.45rem; padding-top:.45rem; font-weight:700; font-size:.86rem; }
    @media (max-width:991.98px) { .kj-trip-stepper { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:767.98px) { .kj-trip-stepper, .kj-trip-estimate-grid { grid-template-columns:1fr; } }
</style>
@endsection

@section('isi')
<div class="kj-page hrd-employee-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <span class="text-uppercase text-info small font-weight-bold">Employee Self Service</span>
            <h2 class="mb-1">Perjalanan Dinas &amp; Reimburse</h2>
            <p class="text-muted mb-0">Ajukan perjalanan dinas, lihat estimasi biaya sesuai SK, lalu isi klaim/deklarasi reimbursement setelah disetujui.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-2" style="gap:.5rem;">
            <a href="HRD-Guide-Detail?key=hrd-business-trip-reimburse" class="btn btn-light border"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Dinas &amp; Reimburse</a>
            @if($employee)
                <button class="btn btn-info" data-toggle="modal" data-target="#tripModal"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Ajukan perjalanan</button>
            @endif
        </div>
    </div>

    <div class="kj-trip-stepper" aria-label="Alur perjalanan dinas dan reimburse">
        <div class="kj-trip-step"><span class="kj-trip-step-num">1</span><strong>Ajukan Dinas</strong><small>Isi jadwal &amp; lihat estimasi reimburse SK.</small></div>
        <div class="kj-trip-step"><span class="kj-trip-step-num">2</span><strong>Persetujuan</strong><small>Admin, Bendahara, lalu Ketua memutus dinas.</small></div>
        <div class="kj-trip-step"><span class="kj-trip-step-num">3</span><strong>Klaim / Deklarasi</strong><small>Isi biaya riil &amp; struk di tab Klaim Reimburse.</small></div>
        <div class="kj-trip-step"><span class="kj-trip-step-num">4</span><strong>Verifikasi &amp; Bayar</strong><small>Admin input hotel, Bendahara verifikasi &amp; bayar manual.</small></div>
    </div>

    <div id="tripMessage" class="alert d-none" role="status"></div>
    @if(!$employee)
        <div class="alert alert-warning"><strong>Profil karyawan aktif belum tersedia.</strong><br><span>Hubungi admin HRD untuk melengkapi status dan profil kerja sebelum mengajukan perjalanan dinas.</span></div>
    @else
        <ul class="nav nav-tabs mb-3" id="businessTripTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $activeTab === 'all' ? 'active' : '' }}" id="tabAllTrips" data-toggle="tab" href="#paneAllTrips" role="tab" aria-controls="paneAllTrips" aria-selected="{{ $activeTab === 'all' ? 'true' : 'false' }}">
                    <i class="fas fa-route mr-1" aria-hidden="true"></i>Semua Perjalanan Dinas <span class="badge badge-light ml-1">{{ count($trips) }}</span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $activeTab === 'reimburse' ? 'active' : '' }}" id="tabReimburseTrips" data-toggle="tab" href="#paneReimburseTrips" role="tab" aria-controls="paneReimburseTrips" aria-selected="{{ $activeTab === 'reimburse' ? 'true' : 'false' }}">
                    <i class="fas fa-receipt mr-1" aria-hidden="true"></i>Klaim Reimburse Dinas
                    @if($readyClaimCount > 0)
                        <span class="badge badge-info ml-1">{{ $readyClaimCount }} siap klaim</span>
                    @endif
                </a>
            </li>
        </ul>

        <div class="tab-content" id="businessTripTabContent">
            <div class="tab-pane fade {{ $activeTab === 'all' ? 'show active' : '' }}" id="paneAllTrips" role="tabpanel" aria-labelledby="tabAllTrips">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <div>
                            <strong class="d-block">Riwayat perjalanan dinas</strong>
                            <small class="text-muted">Buka detail dinas atau ajukan klaim/deklarasi biaya setelah dinas disetujui.</small>
                        </div>
                        <span class="badge badge-light">{{ count($trips) }} pengajuan</span>
                    </div>
                    <div class="table-responsive" role="region" aria-label="Riwayat perjalanan dinas" tabindex="0">
                        <table id="employeeBusinessTripTable" class="table table-hover table-sm mb-0 w-100">
                            <thead class="thead-light">
                                <tr><th>Nomor</th><th>Nama perjalanan</th><th>Periode</th><th>Tujuan</th><th>Status</th><th>Klaim / Deklarasi</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                            @forelse($trips as $item)
                                @php
                                    [$statusClass, $statusText] = $tripStatusLabel((string) ($item->status ?? ''));
                                    [$settleClass, $settleText] = $settlementStatusLabel($item->settlement_status ?? null);
                                    $canClaim = in_array((string) ($item->status ?? ''), ['approved', 'ongoing', 'awaiting_settlement'], true)
                                        && in_array((string) ($item->settlement_status ?? ''), ['', 'returned'], true);
                                @endphp
                                <tr>
                                    <td>{{ $item->trip_number }}</td>
                                    <td>{{ $item->trip_name ?? '-' }}</td>
                                    <td class="text-nowrap">{{ date('d M Y', strtotime($item->start_date)) }}<br><small class="text-muted">sampai {{ date('d M Y', strtotime($item->end_date)) }}</small></td>
                                    <td>{{ $item->destination }}</td>
                                    <td><span class="badge {{ $statusClass }}">{{ $statusText }}</span></td>
                                    <td>
                                        <span class="badge {{ $settleClass }}">{{ $settleText }}</span>
                                        @if($item->payable_to_employee !== null)
                                            <small class="d-block text-muted">Hak terima: Rp {{ number_format((float)$item->payable_to_employee,0,',','.') }}</small>
                                        @elseif($item->total_expense !== null)
                                            <small class="d-block text-muted">Rp {{ number_format((float)$item->total_expense,0,',','.') }}</small>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        <a href="HRD-BusinessTrip-Detail?id={{ (int)$item->id }}" class="btn btn-sm btn-outline-info">Detail dinas</a>
                                        @if($canClaim)
                                            <a href="HRD-BusinessTrip-Settlement-Detail?id={{ (int)$item->id }}" class="btn btn-sm btn-info ml-1">{{ ($item->settlement_status ?? '') === 'returned' ? 'Perbaiki Klaim / Deklarasi' : 'Isi Klaim / Deklarasi' }}</a>
                                        @elseif(!empty($item->settlement_status))
                                            <a href="HRD-BusinessTrip-Settlement-Detail?id={{ (int)$item->id }}" class="btn btn-sm btn-outline-info ml-1">Lihat Klaim / Deklarasi</a>
                                        @endif
                                        @if(in_array($item->status, ['draft','submitted','in_approval'], true))
                                            <button type="button" class="btn btn-sm btn-outline-danger ml-1 cancel-trip" data-id="{{ (int)$item->id }}">Batalkan</button>
                                        @endif
                                        @if(!empty($item->settlement_status))
                                            <a href="HRD-BusinessTrip-PrintSettlement?id={{ (int)$item->id }}" class="btn btn-sm btn-outline-secondary ml-1" target="_blank" rel="noopener">Cetak</a>
                                        @endif
                                        <a href="HRD-BusinessTrip-PrintSppd?id={{ (int)$item->id }}" class="btn btn-sm btn-outline-secondary ml-1" target="_blank" rel="noopener">SPPD</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada perjalanan dinas.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade {{ $activeTab === 'reimburse' ? 'show active' : '' }}" id="paneReimburseTrips" role="tabpanel" aria-labelledby="tabReimburseTrips">
                <div class="alert alert-info small mb-3">
                    <strong>Cara Klaim Reimburse (Deklarasi Dinas):</strong>
                    Setelah perjalanan dinas berstatus <strong>Disetujui / Sedang Berlangsung / Menunggu Klaim</strong>, klik tombol <strong>Isi Klaim / Deklarasi</strong> di bawah untuk menginput biaya riil dan mengunggah bukti struk. Biaya hotel yang dipesankan kantor diinput oleh Admin dan tidak mengurangi hak reimburse Anda. Pembayaran reimburse dilakukan manual oleh Bendahara (terpisah dari slip payroll).
                </div>
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <div>
                            <strong class="d-block">Daftar Klaim Reimburse Dinas</strong>
                            <small class="text-muted">Pantau kesiapan klaim, nominal hak terima karyawan, dan status pembayaran manual.</small>
                        </div>
                        <a href="HRD-Guide-Detail?key=hrd-business-trip-reimburse" class="btn btn-sm btn-outline-secondary">Lihat Panduan</a>
                    </div>
                    <div class="table-responsive" role="region" aria-label="Daftar klaim reimburse dinas" tabindex="0">
                        <table id="employeeReimburseTable" class="table table-hover table-sm mb-0 w-100">
                            <thead class="thead-light">
                                <tr>
                                    <th>Nomor &amp; Tujuan</th>
                                    <th>Periode</th>
                                    <th>Status Klaim</th>
                                    <th>Hak Terima (Reimburse)</th>
                                    <th>Pembayaran Manual</th>
                                    <th>Aksi Klaim</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($trips as $item)
                                @php
                                    $statusCode = (string) ($item->status ?? '');
                                    $settleCode = (string) ($item->settlement_status ?? '');
                                    [$settleClass, $settleText] = $settlementStatusLabel($settleCode);
                                    $canClaim = in_array($statusCode, ['approved', 'ongoing', 'awaiting_settlement'], true)
                                        && in_array($settleCode, ['', 'returned'], true);
                                    $waitingApproval = in_array($statusCode, ['draft', 'submitted', 'in_approval', 'pending_approval'], true);
                                    $isPaid = ((string) ($item->reimbursement_payment_status ?? 'unpaid')) === 'paid';
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $item->trip_number }}</strong>
                                        <small class="d-block text-muted">{{ $item->trip_name ?? '-' }} &middot; {{ $item->destination }}</small>
                                    </td>
                                    <td class="text-nowrap">{{ date('d M Y', strtotime($item->start_date)) }}<br><small class="text-muted">s/d {{ date('d M Y', strtotime($item->end_date)) }}</small></td>
                                    <td><span class="badge {{ $settleClass }}">{{ $settleText }}</span></td>
                                    <td class="text-nowrap">
                                        @if($item->payable_to_employee !== null)
                                            <strong>Rp {{ number_format((float)$item->payable_to_employee, 0, ',', '.') }}</strong>
                                        @elseif($item->total_expense !== null)
                                            <span>Rp {{ number_format((float)$item->total_expense, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-muted small">Belum diajukan</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($isPaid)
                                            <span class="badge badge-success">Sudah dibayar</span>
                                            @if(!empty($item->reimbursement_paid_date))
                                                <small class="d-block text-muted">{{ date('d M Y', strtotime((string)$item->reimbursement_paid_date)) }}</small>
                                            @endif
                                        @elseif($settleCode !== '')
                                            <span class="badge badge-light border text-muted">Belum dibayar</span>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        @if($canClaim)
                                            <a href="HRD-BusinessTrip-Settlement-Detail?id={{ (int)$item->id }}" class="btn btn-sm btn-info">{{ $settleCode === 'returned' ? 'Perbaiki Klaim / Deklarasi' : 'Isi Klaim / Deklarasi' }}</a>
                                        @elseif($settleCode !== '')
                                            <a href="HRD-BusinessTrip-Settlement-Detail?id={{ (int)$item->id }}" class="btn btn-sm btn-outline-info">Lihat Klaim / Deklarasi</a>
                                            <a href="HRD-BusinessTrip-PrintSettlement?id={{ (int)$item->id }}" class="btn btn-sm btn-outline-secondary ml-1" target="_blank" rel="noopener">Cetak</a>
                                        @elseif($waitingApproval)
                                            <span class="text-muted small">Menunggu persetujuan dinas selesai sebelum klaim dapat diisi.</span>
                                        @else
                                            <span class="text-muted small">Tidak dapat diklaim ({{ $statusCode }}).</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan perjalanan dinas. Buat pengajuan terlebih dahulu untuk memulai alur klaim reimburse.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@if($employee)
<div class="modal fade" id="tripModal" tabindex="-1" aria-labelledby="tripModalTitle" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-scrollable"><form class="modal-content" id="tripForm" enctype="multipart/form-data"><div class="modal-header"><h5 class="modal-title" id="tripModalTitle">Ajukan perjalanan dinas</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body">
    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
    <div class="alert alert-info small"><strong>Catatan:</strong> sistem mencatat pengajuan, itinerary, approval, dokumen, dan klaim/deklarasi. Pemesanan hotel atau tiket kantor tetap mengikuti kebijakan kantor dan nilainya diinput oleh Admin.</div>
    <div class="form-row"><div class="form-group col-md-6"><label for="tripName">Nama perjalanan <span class="text-danger">*</span></label><input id="tripName" class="form-control" name="trip_name" required placeholder="Contoh: Kunjungan koordinasi proyek PKU"></div><div class="form-group col-md-3"><label for="tripStart">Tanggal mulai <span class="text-danger">*</span></label><input id="tripStart" class="form-control" type="date" name="start_date" required></div><div class="form-group col-md-3"><label for="tripEnd">Tanggal selesai <span class="text-danger">*</span></label><input id="tripEnd" class="form-control" type="date" name="end_date" required></div></div>

    <div class="kj-trip-estimate-box" id="tripEstimatePanel" aria-live="polite">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <div>
                <strong class="text-info d-block"><i class="fas fa-calculator mr-1" aria-hidden="true"></i>Estimasi Biaya &amp; Reimbursement (Sesuai SK)</strong>
                <small class="text-muted" id="tripEstimateMeta">Kategori: {{ $tierLabel }} &middot; Isi tanggal mulai &amp; selesai untuk menghitung durasi hari/malam.</small>
            </div>
            <span class="badge badge-info mt-1" id="tripEstimateDurationBadge">1 hari / 0 malam</span>
        </div>
        <div class="kj-trip-estimate-grid">
            <div class="kj-trip-estimate-card">
                <h6 class="text-success"><i class="fas fa-wallet mr-1" aria-hidden="true"></i>Estimasi Diterima Karyawan (Reimburse)</h6>
                <ul class="kj-trip-estimate-list" id="tripEstimateReimburseList">
                    <li class="text-muted">Memuat standar biaya...</li>
                </ul>
                <div class="kj-trip-estimate-subtotal text-success">
                    <span>Subtotal Estimasi Reimburse</span>
                    <span id="tripEstimateReimburseTotal">Rp 0</span>
                </div>
            </div>
            <div class="kj-trip-estimate-card">
                <h6 class="text-secondary"><i class="fas fa-hotel mr-1" aria-hidden="true"></i>Dipesan &amp; Diinput Admin (Bukan Reimburse)</h6>
                <ul class="kj-trip-estimate-list" id="tripEstimateOfficeList">
                    <li class="text-muted">Memuat standar biaya...</li>
                </ul>
                <div class="kj-trip-estimate-subtotal text-secondary">
                    <span>Pagu Estimasi Kantor</span>
                    <span id="tripEstimateOfficeTotal">Rp 0</span>
                </div>
                <small class="text-muted d-block mt-1">Hotel dipesankan oleh kantor dan nilai aktualnya diinput oleh Admin.</small>
            </div>
        </div>
        <small class="text-muted d-block mt-2">Estimasi dihitung dari Standar Biaya Dinas (SK) aktif. Nominal final yang diterima mengikuti klaim/deklarasi terverifikasi.</small>
    </div>

    <div class="form-group"><label for="tripPurpose">Tujuan dinas <span class="text-danger">*</span></label><textarea id="tripPurpose" class="form-control" name="purpose" rows="2" required placeholder="Tuliskan tugas atau tujuan perjalanan secara singkat."></textarea></div>
    <div class="form-row"><div class="form-group col-md-6"><label for="tripOrigin">Asal utama</label><input id="tripOrigin" class="form-control" name="origin" value="KJPPT" placeholder="Kota atau kantor asal"></div><div class="form-group col-md-6"><label for="tripDestination">Lokasi tujuan utama <span class="text-danger">*</span></label><input id="tripDestination" class="form-control" name="destination" required placeholder="Contoh: Pekanbaru (PKU)"></div></div>
    <div class="form-row"><div class="form-group col-md-4"><label for="transportLand">Transportasi darat</label><input id="transportLand" class="form-control" name="transport_land" placeholder="Mobil, travel, taksi"></div><div class="form-group col-md-4"><label for="transportSea">Transportasi laut</label><input id="transportSea" class="form-control" name="transport_sea" placeholder="Kapal, ferry"></div><div class="form-group col-md-4"><label for="transportAir">Transportasi udara</label><input id="transportAir" class="form-control" name="transport_air" placeholder="Pesawat"></div></div>
    <div class="form-group"><label for="hotelPlan">Rencana hotel</label><input id="hotelPlan" class="form-control" name="hotel_plan" placeholder="Nama hotel atau rencana penginapan (dipesankan Admin)"></div>
    <div class="d-flex justify-content-between align-items-center mb-2"><div><h6 class="mb-0">Itinerary</h6><small class="text-muted">Tanggal itinerary harus berada di dalam periode dinas.</small></div><button type="button" class="btn btn-sm btn-outline-info" id="addItinerary"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah rute</button></div>
    <div class="table-responsive border rounded"><table id="itineraryTable" class="table table-sm mb-0 w-100"><thead class="thead-light"><tr><th>Tanggal</th><th>Asal</th><th>Tujuan</th><th>Moda</th><th>Kelas</th><th>Pemesanan</th><th></th></tr></thead><tbody id="itineraryRows"></tbody></table></div>
    <div class="form-group mt-3 mb-0"><label for="assignmentDocuments">Dokumen perintah dinas</label><input id="assignmentDocuments" class="form-control-file" type="file" name="assignment_documents[]" multiple accept=".pdf,.jpg,.jpeg,.png"><small class="form-text text-muted">PDF, JPG, atau PNG. Maksimal 5 MB per file.</small></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-info" type="submit">Kirim untuk approval</button></div></form></div></div>
@endif
@endsection

@section('js')
<script>
(function () {
    const csrf = @json($csrf);
    const estimateDefaults = @json($estimateDefaults);
    const tierLabel = @json($tierLabel);
    const message = document.getElementById('tripMessage');
    function show(type, text) { if (!message) return; message.className = 'alert alert-' + type; message.textContent = text; message.scrollIntoView({block: 'nearest'}); }
    async function send(url, options) { const response = await fetch(url, options); const payload = await response.json(); if (!response.ok || !payload.status) throw new Error(payload.message || 'Permintaan belum dapat diproses.'); return payload; }
    function formData(values) { const data = new FormData(); data.set('_hrd_csrf', csrf); Object.entries(values).forEach(([key, value]) => data.set(key, value ?? '')); return data; }
    function rupiah(value) { return 'Rp ' + Math.round(Number(value || 0)).toLocaleString('id-ID'); }
    function unitSuffix(unit, qty) {
        if (unit === 'day') return qty + ' hari';
        if (unit === 'night') return qty + ' malam';
        if (unit === 'trip') return 'PP / perjalanan';
        return '1 klaim';
    }

    function computeDuration() {
        const startVal = document.getElementById('tripStart')?.value || '';
        const endVal = document.getElementById('tripEnd')?.value || '';
        if (!startVal || !endVal) {
            return { days: 1, nights: 0, hasDates: false };
        }
        const start = new Date(startVal + 'T00:00:00');
        const end = new Date(endVal + 'T00:00:00');
        if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end < start) {
            return { days: 1, nights: 0, hasDates: false };
        }
        const diffDays = Math.round((end.getTime() - start.getTime()) / 86400000) + 1;
        return { days: Math.max(1, diffDays), nights: Math.max(0, diffDays - 1), hasDates: true };
    }

    function renderEstimate() {
        const reimburseList = document.getElementById('tripEstimateReimburseList');
        const officeList = document.getElementById('tripEstimateOfficeList');
        const reimburseTotalEl = document.getElementById('tripEstimateReimburseTotal');
        const officeTotalEl = document.getElementById('tripEstimateOfficeTotal');
        const durationBadge = document.getElementById('tripEstimateDurationBadge');
        const metaEl = document.getElementById('tripEstimateMeta');
        if (!reimburseList || !officeList) return;

        const { days, nights, hasDates } = computeDuration();
        if (durationBadge) durationBadge.textContent = days + ' hari / ' + nights + ' malam';
        if (metaEl) {
            metaEl.textContent = 'Kategori: ' + tierLabel + (hasDates
                ? ' · Dihitung otomatis sesuai periode dinas.'
                : ' · Simulasi awal 1 hari (isi tanggal mulai & selesai untuk menyesuaikan).');
        }

        const reimburseRows = [];
        const officeRows = [];
        let reimburseTotal = 0;
        let officeTotal = 0;

        (Array.isArray(estimateDefaults) ? estimateDefaults : []).forEach((item) => {
            const unit = String(item.unit || 'trip').toLowerCase();
            const qty = unit === 'day' ? days : (unit === 'night' ? nights : 1);
            const subtotal = Number(item.amount_idr || 0) * qty;
            const row = { label: String(item.label || item.code || '-'), detail: unitSuffix(unit, qty) + ' × ' + rupiah(item.amount_idr), subtotal };
            if (String(item.booking_mode || '') === 'office') {
                officeRows.push(row);
                officeTotal += subtotal;
            } else {
                reimburseRows.push(row);
                reimburseTotal += subtotal;
            }
        });

        reimburseList.replaceChildren();
        if (!reimburseRows.length) {
            const li = document.createElement('li');
            li.className = 'text-muted';
            li.textContent = 'Belum ada standar biaya reimburse aktif.';
            reimburseList.appendChild(li);
        } else {
            reimburseRows.forEach((row) => {
                const li = document.createElement('li');
                const left = document.createElement('span');
                left.innerHTML = '<strong></strong> <small class="text-muted d-block"></small>';
                left.querySelector('strong').textContent = row.label;
                left.querySelector('small').textContent = row.detail;
                const right = document.createElement('span');
                right.className = 'text-nowrap font-weight-semibold';
                right.textContent = rupiah(row.subtotal);
                li.append(left, right);
                reimburseList.appendChild(li);
            });
        }

        officeList.replaceChildren();
        if (!officeRows.length) {
            const li = document.createElement('li');
            li.className = 'text-muted';
            li.textContent = 'Tidak ada komponen dipesan kantor pada standar biaya.';
            officeList.appendChild(li);
        } else {
            officeRows.forEach((row) => {
                const li = document.createElement('li');
                const left = document.createElement('span');
                left.innerHTML = '<strong></strong> <small class="text-muted d-block"></small>';
                left.querySelector('strong').textContent = row.label;
                left.querySelector('small').textContent = row.detail;
                const right = document.createElement('span');
                right.className = 'text-nowrap';
                right.textContent = rupiah(row.subtotal);
                li.append(left, right);
                officeList.appendChild(li);
            });
        }

        if (reimburseTotalEl) reimburseTotalEl.textContent = rupiah(reimburseTotal);
        if (officeTotalEl) officeTotalEl.textContent = rupiah(officeTotal);
    }

    document.getElementById('tripStart')?.addEventListener('change', renderEstimate);
    document.getElementById('tripEnd')?.addEventListener('change', renderEstimate);
    if (window.jQuery) {
        $('#tripModal').on('shown.bs.modal', renderEstimate);
    }
    renderEstimate();

    if (window.jQuery && $.fn.dataTable) KjHrisUi.initDataTable('#employeeBusinessTripTable', {responsive: true, pageLength: 25, order: [], language: {search: 'Cari:', lengthMenu: 'Tampilkan _MENU_', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data', zeroRecords: 'Data tidak ditemukan', paginate: {previous: 'Sebelumnya', next: 'Berikutnya'}}});

    const itineraryRows = document.getElementById('itineraryRows');
    function routeRow(route = {}) { const row = document.createElement('tr'); row.innerHTML = '<td><input class="form-control form-control-sm itinerary-date" type="date" value="' + String(route.departure_date || '') + '" required></td><td><input class="form-control form-control-sm itinerary-origin" value="' + String(route.origin || '') + '" required></td><td><input class="form-control form-control-sm itinerary-destination" value="' + String(route.destination || '') + '" required></td><td><select class="form-control form-control-sm itinerary-mode"><option value="darat">Darat</option><option value="laut">Laut</option><option value="udara">Udara</option><option value="kereta_api">Kereta api</option></select></td><td><input class="form-control form-control-sm itinerary-class" placeholder="Ekonomi"></td><td><select class="form-control form-control-sm itinerary-booking"><option value="self_reimburse">Reimburse</option><option value="office">Dipesan kantor</option><option value="on_the_spot">On the spot</option></select></td><td><button type="button" class="btn btn-sm btn-outline-danger remove-route">Hapus</button></td>'; row.querySelector('.itinerary-mode').value = route.transport_mode || 'darat'; row.querySelector('.itinerary-booking').value = route.booking_mode || 'self_reimburse'; row.querySelector('.itinerary-class').value = route.transport_class || ''; row.querySelector('.remove-route').addEventListener('click', () => { row.remove(); if (!itineraryRows.children.length) routeRow(); }); itineraryRows.appendChild(row); }
    if (itineraryRows) { routeRow(); document.getElementById('addItinerary')?.addEventListener('click', () => routeRow()); }
    document.getElementById('tripForm')?.addEventListener('submit', async event => { event.preventDefault(); const form = event.target; const button = form.querySelector('[type="submit"]'); button.disabled = true; try { const values = new FormData(form); const routes = Array.from(itineraryRows.querySelectorAll('tr')).map(row => ({departure_date: row.querySelector('.itinerary-date').value, origin: row.querySelector('.itinerary-origin').value, destination: row.querySelector('.itinerary-destination').value, transport_mode: row.querySelector('.itinerary-mode').value, transport_class: row.querySelector('.itinerary-class').value, booking_mode: row.querySelector('.itinerary-booking').value, is_trip_destination: 1})); values.set('itineraries', JSON.stringify(routes)); await send('HRD-BusinessTrip-Submit', {method: 'POST', body: values, headers: {Accept: 'application/json'}}); $('#tripModal').modal('hide'); form.reset(); renderEstimate(); itineraryRows.replaceChildren(); routeRow(); show('success', 'Perjalanan dinas berhasil dikirim untuk approval.'); await KjHrisUi.refreshTable('#employeeBusinessTripTable'); } catch (error) { show('danger', error.message); } finally { button.disabled = false; } });
    document.getElementById('employeeBusinessTripTable')?.addEventListener('click', async event => {
        const button = event.target.closest('.cancel-trip');
        if (!button || button.disabled || !confirm('Batalkan perjalanan dinas ini?')) return;
        button.disabled = true;
        try {
            await send('HRD-BusinessTrip-Cancel', {method: 'POST', body: formData({id: button.dataset.id}), headers: {Accept: 'application/json'}});
            show('success', 'Perjalanan dinas dibatalkan.');
            await KjHrisUi.refreshTable('#employeeBusinessTripTable');
        } catch (error) { show('danger', error.message); }
        finally { button.disabled = false; }
    });
}());
</script>
@endsection
