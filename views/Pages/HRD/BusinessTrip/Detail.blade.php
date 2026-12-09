@php
    $detail = $detail ?? [];
    $trip = $detail['trip'] ?? null;
    $employee = $detail['employee'] ?? null;
    $routes = $detail['routes'] ?? [];
    $documents = $detail['documents'] ?? [];
    $comments = $detail['comments'] ?? [];
    $changes = $detail['changes'] ?? [];
    $approvalDecisions = $detail['approvalDecisions'] ?? [];
    $settlement = $detail['settlement'] ?? null;
    $settlementHistory = $detail['settlementHistory'] ?? [];
    $isManagement = (bool) ($isManagement ?? false);
    $detailError = $detailError ?? null;
    $tripStatus = (string) ($trip->status ?? '');
    $settlementStatus = (string) ($settlement->status ?? '');
    $statusLabels = [
        'draft' => 'Draf',
        'submitted' => 'Menunggu Persetujuan',
        'in_approval' => 'Menunggu Persetujuan',
        'pending_approval' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'ongoing' => 'Sedang Berlangsung',
        'awaiting_settlement' => 'Menunggu Klaim / Deklarasi',
        'settled' => 'Selesai',
        'completed' => 'Selesai',
        'returned' => 'Perlu Perbaikan',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];
    $settlementStatusLabels = [
        '' => 'Belum diajukan',
        'submitted' => 'Menunggu Verifikasi',
        'returned' => 'Perlu Perbaikan',
        'verified' => 'Terverifikasi',
        'approved' => 'Terverifikasi',
        'settled' => 'Selesai',
        'posted' => 'Selesai',
        'rejected' => 'Ditolak',
    ];
    $statusLabel = $statusLabels[$tripStatus] ?? ($tripStatus !== '' ? $tripStatus : 'Belum tersedia');
    $statusTone = in_array($tripStatus, ['approved', 'ongoing', 'settled', 'completed'], true) ? 'success' : (in_array($tripStatus, ['returned', 'rejected', 'cancelled'], true) ? 'danger' : (in_array($tripStatus, ['in_approval', 'pending_approval', 'submitted', 'awaiting_settlement'], true) ? 'warning' : 'info'));
    $dateLabel = static fn (mixed $value): string => $value ? date('d M Y', strtotime((string) $value)) : '-';
    $moneyLabel = static fn (mixed $value): string => 'Rp ' . number_format((float) ($value ?? 0), 0, ',', '.');
    $selected = static fn (mixed $actual, string $expected): string => (string) $actual === $expected ? ' selected' : '';
    $detailRoute = $isManagement ? 'HRD-BusinessTrip-Management-Detail' : 'HRD-BusinessTrip-Detail';
    $settlementRoute = $isManagement ? 'HRD-BusinessTrip-Management-Settlement' : 'HRD-BusinessTrip-Settlement-Detail';
    $backLabel = $isManagement ? 'Kembali ke management dinas' : 'Kembali ke perjalanan dinas';
    $backRoute = $isManagement ? 'HRD-BusinessTrip-Management' : 'HRD-BusinessTrip';
    $documentRoute = $isManagement ? 'HRD-BusinessTrip-Management-Document-Download' : 'HRD-BusinessTrip-Document-Download';
    $canEdit = $isManagement && in_array($tripStatus, ['draft', 'submitted', 'in_approval', 'returned'], true);
    $canSettlement = in_array($tripStatus, ['approved', 'ongoing', 'awaiting_settlement'], true) && in_array($settlementStatus, ['', 'returned'], true);
    $decisionFlow = '';
    if ($isManagement && !empty($trip->approval_request_id) && in_array($tripStatus, ['in_approval', 'submitted'], true)) {
        $decisionFlow = 'approval';
    } elseif ($isManagement && $settlementStatus === 'submitted') {
        $decisionFlow = 'settlement';
    }
    $nextAction = $isManagement && $decisionFlow === 'approval' ? 'Review approval perjalanan' : ($isManagement && $decisionFlow === 'settlement' ? 'Review settlement' : (!$isManagement && $canSettlement ? 'Lengkapi settlement' : 'Pantau status perjalanan'));
    $nextActionNote = $isManagement && $decisionFlow !== '' ? 'Buka bagian keputusan untuk mencatat alasan dan hasil review.' : (!$isManagement && $canSettlement ? 'Biaya aktual dan bukti dikirim dari halaman settlement.' : 'Perubahan status akan tampil di halaman ini.');
@endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page bt-detail-page" data-page="business-trip-detail" data-error="{{ $detailError ? '1' : '0' }}">
    @if($detailError)
        <div class="bt-page-header">
            <div>
                <a class="bt-back-link" href="{{ $backRoute }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ $backLabel }}</a>
                <h2>Detail perjalanan dinas</h2>
                <p class="text-muted mb-0">Data yang diminta belum dapat ditampilkan.</p>
            </div>
        </div>
        <div class="alert alert-warning" role="alert"><strong>{{ $detailError }}</strong><br><span>Periksa kembali tautan atau pilih data dari daftar management.</span></div>
    @else
        <header class="bt-page-header" id="btDetailHeader">
            <div>
                <a class="bt-back-link" href="{{ $backRoute }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ $backLabel }}</a>
                <div class="bt-header-meta">{{ $isManagement ? 'Management perjalanan dinas' : 'Perjalanan dinas saya' }}</div>
                <h2>{{ $trip->trip_name ?? $trip->purpose ?? 'Perjalanan dinas' }}</h2>
                <p class="bt-header-meta mb-0">{{ $trip->trip_number ?? '-' }} · {{ $dateLabel($trip->start_date ?? null) }} sampai {{ $dateLabel($trip->end_date ?? null) }}</p>
            </div>
            <aside class="bt-next-action" aria-label="Status dan langkah berikutnya">
                <span class="bt-next-action-label">Status saat ini</span>
                <strong><span class="bt-status bt-status-{{ $statusTone }}">{{ $statusLabel }}</span></strong>
                <small>{{ $nextActionNote }}</small>
                <div class="bt-actions">
                    @if($canSettlement)
                        <a class="btn btn-info btn-sm" href="{{ $settlementRoute }}?id={{ (int) $trip->id }}"><i class="fas fa-receipt mr-1" aria-hidden="true"></i>{{ $isManagement ? 'Buka settlement' : 'Isi settlement' }}</a>
                    @elseif($settlement)
                        <a class="btn btn-outline-info btn-sm" href="{{ $settlementRoute }}?id={{ (int) $trip->id }}"><i class="fas fa-receipt mr-1" aria-hidden="true"></i>Lihat settlement</a>
                    @endif
                    @if($decisionFlow !== '')
                        <a class="btn btn-outline-warning btn-sm" href="#decision"><i class="fas fa-check mr-1" aria-hidden="true"></i>{{ $decisionFlow === 'approval' ? 'Review approval' : 'Review settlement' }}</a>
                    @endif
                    @if($settlement)
                        <a class="btn btn-light btn-sm" href="{{ $isManagement ? 'HRD-BusinessTrip-Verification-PrintSettlement' : 'HRD-BusinessTrip-PrintSettlement' }}?id={{ (int) $trip->id }}" target="_blank" rel="noopener">Cetak</a>
                    @endif
                    <a class="btn btn-light border btn-sm" href="HRD-Guide-Detail?key=hrd-business-trip-reimburse"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan</a>
                </div>
            </aside>
        </header>

        <div id="businessTripDetailMessage" class="alert d-none bt-message" role="status"></div>

        <nav class="bt-section-nav" aria-label="Bagian detail perjalanan">
            <a href="#ringkasan">Ringkasan</a>
            <a href="#rute">Rute perjalanan</a>
            <a href="#approval">Approval</a>
            <a href="#dokumen">Dokumen</a>
            <a href="#komentar">Komentar</a>
            <a href="#audit">Audit</a>
        </nav>

        <section class="bt-summary-grid" id="ringkasan">
            <article class="bt-panel">
                <div class="bt-panel-header"><div><h3>Ringkasan dinas</h3><p>Informasi utama yang menjadi dasar pemeriksaan.</p></div><span class="bt-status bt-status-{{ $statusTone }}">{{ $statusLabel }}</span></div>
                <div class="bt-panel-body">
                    <dl class="bt-facts">
                        <div class="bt-fact"><dt>Nomor perjalanan</dt><dd>{{ $trip->trip_number ?? '-' }}</dd></div>
                        <div class="bt-fact"><dt>Periode</dt><dd>{{ $dateLabel($trip->start_date ?? null) }} sampai {{ $dateLabel($trip->end_date ?? null) }}</dd></div>
                        <div class="bt-fact"><dt>Asal</dt><dd>{{ $trip->origin ?? '-' }}</dd></div>
                        <div class="bt-fact"><dt>Tujuan</dt><dd>{{ $trip->destination ?? '-' }}</dd></div>
                        <div class="bt-fact"><dt>Moda transportasi</dt><dd>{{ $trip->transport_mode ?? '-' }}</dd></div>
                        <div class="bt-fact"><dt>Uang muka</dt><dd>{{ $moneyLabel($trip->advance_amount ?? 0) }}</dd></div>
                        <div class="bt-fact"><dt>Rencana hotel</dt><dd>{{ $trip->hotel_plan ?? '-' }}</dd></div>
                        <div class="bt-fact"><dt>Versi data</dt><dd>{{ (int) ($trip->version ?? 1) }}</dd></div>
                    </dl>
                    <div class="mt-3"><dt class="text-muted small">Tujuan atau tugas</dt><p class="mb-0">{{ $trip->purpose ?? '-' }}</p></div>
                </div>
            </article>
            <article class="bt-panel">
                <div class="bt-panel-header"><div><h3>{{ $isManagement ? 'Karyawan' : 'Pemohon' }}</h3><p>{{ $isManagement ? 'Identitas pemohon untuk pemeriksaan.' : 'Data pemohon pada pengajuan ini.' }}</p></div></div>
                <div class="bt-panel-body">
                    <dl class="bt-facts">
                        <div class="bt-fact"><dt>Nama</dt><dd>{{ $employee->nama ?? $trip->employee_name ?? '-' }}</dd></div>
                        <div class="bt-fact"><dt>Email</dt><dd>{{ $employee->email ?? $trip->employee_email ?? '-' }}</dd></div>
                        <div class="bt-fact"><dt>Status settlement</dt><dd>{{ $settlementStatusLabels[$settlementStatus] ?? ($settlementStatus !== '' ? $settlementStatus : 'Belum diajukan') }}</dd></div>
                        <div class="bt-fact"><dt>Dibuat</dt><dd>{{ $dateLabel($trip->created_at ?? null) }}</dd></div>
                    </dl>
                </div>
            </article>
        </section>

        <div class="bt-content-grid">
            <div>
                <section class="bt-panel mb-3" id="rute">
                    <div class="bt-panel-header"><div><h3>Rute perjalanan</h3><p>Urutan perjalanan yang diajukan dan menjadi acuan dinas.</p></div><span class="text-muted small">{{ count($routes) }} rute</span></div>
                    <div class="bt-panel-body bt-table-wrap">
                        @if($routes)
                            <table class="table table-hover table-sm w-100 bt-data-table" id="businessTripRoutesTable"><thead class="thead-light"><tr><th>Tanggal</th><th>Asal</th><th>Tujuan</th><th>Moda</th><th>Kelas</th><th>Pemesanan</th></tr></thead><tbody>
                            @foreach($routes as $route)
                                <tr><td class="text-nowrap">{{ $dateLabel($route->departure_date ?? null) }}</td><td>{{ $route->origin ?? '-' }}</td><td>{{ $route->destination ?? '-' }}</td><td>{{ $route->transport_mode ?? '-' }}</td><td>{{ $route->transport_class ?? '-' }}</td><td>{{ $route->booking_mode ?? '-' }}</td></tr>
                            @endforeach
                            </tbody></table>
                        @else
                            <div class="alert alert-light mb-0">Belum ada itinerary. Informasi rute akan muncul setelah karyawan melengkapinya.</div>
                        @endif
                    </div>
                </section>

                <section class="bt-panel mb-3" id="approval">
                    <div class="bt-panel-header"><div><h3>Riwayat approval</h3><p>Setiap keputusan menampilkan pelaku, waktu, dan catatan.</p></div></div>
                    <div class="bt-panel-body">
                        @if($approvalDecisions)
                            <ol class="bt-timeline">
                            @foreach($approvalDecisions as $decision)
                                <li>
                                    <strong>{{ $decision->action_label ?? $decision->approver_role_code ?? 'Approval' }}</strong>
                                    <small>{{ $decision->actor_name ?? 'Pengguna' }} · {{ $decision->decided_at ?? '-' }}</small>
                                    <p>{{ $decision->decision ?? '-' }}
                                        @if(!empty($decision->note))
                                            <br>{{ $decision->note }}
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                            </ol>
                        @else
                            <div class="alert alert-light mb-0">Belum ada keputusan approval.</div>
                        @endif
                    </div>
                </section>

                <section class="bt-panel mb-3" id="dokumen">
                    <div class="bt-panel-header"><div><h3>Dokumen perjalanan</h3><p>Surat tugas dan bukti yang tersimpan pada pengajuan.</p></div></div>
                    <div class="bt-panel-body">
                        @if($documents)
                            <ul class="bt-attachment-list">
                            @foreach($documents as $document)
                                <li><a href="{{ $documentRoute }}?id={{ (int) ($document->id ?? 0) }}" target="_blank" rel="noopener"><i class="fas fa-paperclip mr-1" aria-hidden="true"></i>{{ $document->original_name ?? $document->path ?? 'Dokumen' }}</a><small class="d-block text-muted">{{ $document->kind ?? 'Lampiran' }} · versi {{ (int) ($document->version ?? 1) }}</small></li>
                            @endforeach
                            </ul>
                        @else
                            <div class="alert alert-light mb-0">Belum ada dokumen terlampir.</div>
                        @endif
                    </div>
                </section>

                @if($canEdit)
                <section class="bt-panel mb-3" id="edit-data">
                    <div class="bt-panel-header"><div><h3>Perubahan data</h3><p>Gunakan bagian ini hanya bila data karyawan perlu dikoreksi. Setiap perubahan membutuhkan alasan.</p></div></div>
                    <div class="bt-panel-body">
                        <details class="bt-disclosure">
                            <summary>Edit informasi dinas</summary>
                            <form id="tripEditForm" class="mt-3">
                                <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="trip_id" value="{{ (int) $trip->id }}"><input type="hidden" name="version" value="{{ (int) ($trip->version ?? 1) }}">
                                <div class="form-row"><div class="form-group col-md-6"><label for="editTripName">Nama perjalanan</label><input id="editTripName" class="form-control" name="trip_name" required value="{{ $trip->trip_name ?? '' }}"></div><div class="form-group col-md-3"><label for="editTripStart">Mulai</label><input id="editTripStart" class="form-control" type="date" name="start_date" required value="{{ $trip->start_date ?? '' }}"></div><div class="form-group col-md-3"><label for="editTripEnd">Selesai</label><input id="editTripEnd" class="form-control" type="date" name="end_date" required value="{{ $trip->end_date ?? '' }}"></div></div>
                                <div class="form-group"><label for="editTripPurpose">Tujuan dinas</label><textarea id="editTripPurpose" class="form-control" name="purpose" rows="3" required>{{ $trip->purpose ?? '' }}</textarea></div>
                                <div class="form-row"><div class="form-group col-md-6"><label for="editTripOrigin">Asal</label><input id="editTripOrigin" class="form-control" name="origin" value="{{ $trip->origin ?? '' }}"></div><div class="form-group col-md-6"><label for="editTripDestination">Lokasi tujuan</label><input id="editTripDestination" class="form-control" name="destination" required value="{{ $trip->destination ?? '' }}"></div></div>
                                <div class="form-row"><div class="form-group col-md-4"><label for="editLand">Transportasi darat</label><input id="editLand" class="form-control" name="transport_land" value="{{ $trip->transport_land ?? '' }}"></div><div class="form-group col-md-4"><label for="editSea">Transportasi laut</label><input id="editSea" class="form-control" name="transport_sea" value="{{ $trip->transport_sea ?? '' }}"></div><div class="form-group col-md-4"><label for="editAir">Transportasi udara</label><input id="editAir" class="form-control" name="transport_air" value="{{ $trip->transport_air ?? '' }}"></div></div>
                                <div class="form-group"><label for="editHotel">Rencana hotel</label><input id="editHotel" class="form-control" name="hotel_plan" value="{{ $trip->hotel_plan ?? '' }}"></div>
                                <div class="form-group"><label for="editTripReason">Alasan perubahan <span class="text-danger">*</span></label><textarea id="editTripReason" class="form-control" name="reason" rows="2" required></textarea><small class="form-text">Alasan ini masuk ke audit perubahan.</small></div>
                                <div class="form-group"><label for="editTripDefense">Pembelaan atau catatan tambahan</label><textarea id="editTripDefense" class="form-control" name="defense" rows="2"></textarea></div>
                                <button class="btn btn-info btn-sm" type="submit">Simpan informasi dinas</button>
                            </form>
                        </details>
                        <details class="bt-disclosure">
                            <summary>Edit rute perjalanan</summary>
                            <form id="itineraryEditForm" class="mt-3">
                                <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="trip_id" value="{{ (int) $trip->id }}"><input type="hidden" name="version" value="{{ (int) ($trip->version ?? 1) }}">
                                <div class="bt-table-wrap"><table class="table table-sm w-100"><thead class="thead-light"><tr><th>Tanggal</th><th>Asal</th><th>Tujuan</th><th>Moda</th><th>Pemesanan</th><th></th></tr></thead><tbody id="editRouteRows">
                                @foreach($routes as $route)
                                    <tr>
                                        <td><input class="form-control form-control-sm edit-route-date" type="date" value="{{ $route->departure_date ?? '' }}" required></td>
                                        <td><input class="form-control form-control-sm edit-route-origin" value="{{ $route->origin ?? '' }}" required></td>
                                        <td><input class="form-control form-control-sm edit-route-destination" value="{{ $route->destination ?? '' }}" required></td>
                                        <td>
                                            <select class="form-control form-control-sm edit-route-mode">
                                                <option value="darat"{{ $selected($route->transport_mode ?? '', 'darat') }}>Darat</option>
                                                <option value="laut"{{ $selected($route->transport_mode ?? '', 'laut') }}>Laut</option>
                                                <option value="udara"{{ $selected($route->transport_mode ?? '', 'udara') }}>Udara</option>
                                                <option value="kereta_api"{{ $selected($route->transport_mode ?? '', 'kereta_api') }}>Kereta api</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select class="form-control form-control-sm edit-route-booking">
                                                <option value="self_reimburse"{{ $selected($route->booking_mode ?? '', 'self_reimburse') }}>Reimburse</option>
                                                <option value="office"{{ $selected($route->booking_mode ?? '', 'office') }}>Dipesan kantor</option>
                                                <option value="on_the_spot"{{ $selected($route->booking_mode ?? '', 'on_the_spot') }}>On the spot</option>
                                            </select>
                                        </td>
                                        <td><button class="btn btn-sm btn-outline-danger remove-edit-route" type="button" aria-label="Hapus rute">Hapus</button></td>
                                    </tr>
                                @endforeach
                                </tbody></table></div>
                                <button class="btn btn-outline-info btn-sm mb-3" id="addEditRoute" type="button"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah rute</button>
                                <div class="form-group"><label for="editRouteReason">Alasan perubahan rute <span class="text-danger">*</span></label><textarea id="editRouteReason" class="form-control" name="reason" rows="2" required></textarea></div>
                                <div class="form-group"><label for="editRouteDefense">Pembelaan atau catatan tambahan</label><textarea id="editRouteDefense" class="form-control" name="defense" rows="2"></textarea></div>
                                <button class="btn btn-info btn-sm" type="submit">Simpan rute</button>
                            </form>
                        </details>
                    </div>
                </section>
                @endif
            </div>

            <aside>
                @if($decisionFlow !== '')
                <section class="bt-decision-box mb-3" id="decision">
                    <h3>{{ $decisionFlow === 'approval' ? 'Keputusan approval' : 'Pemeriksaan settlement' }}</h3>
                    <p>{{ $decisionFlow === 'approval' ? 'Pastikan tujuan, periode, dan rute sesuai sebelum meneruskan pengajuan.' : 'Periksa ringkasan biaya di halaman settlement sebelum memvalidasi.' }}</p>
                    <form id="decisionForm">
                        <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="trip_id" value="{{ (int) $trip->id }}"><input type="hidden" name="approval_request" value="{{ $decisionFlow === 'approval' ? '1' : '' }}">
                        <div class="form-group"><label for="decisionStatus">Hasil review</label><select id="decisionStatus" class="form-control" name="status" required><option value="approved">{{ $decisionFlow === 'approval' ? 'Setujui perjalanan' : 'Validasi settlement' }}</option><option value="returned">Kembalikan untuk perbaikan</option></select></div>
                        <div class="form-group"><label for="decisionReason">Alasan atau catatan review <span class="text-danger">*</span></label><textarea id="decisionReason" class="form-control" name="reason" rows="3" required placeholder="Jelaskan dasar keputusan."></textarea></div>
                        <div class="form-group"><label for="decisionDefense">Pembelaan atau catatan tambahan</label><textarea id="decisionDefense" class="form-control" name="defense" rows="2"></textarea></div>
                        <button class="btn btn-info btn-sm" type="submit">Simpan keputusan</button>
                    </form>
                </section>
                @endif

                <section class="bt-panel mb-3" id="komentar">
                    <div class="bt-panel-header"><div><h3>Comment history</h3><p>Alasan, klarifikasi, dan pembelaan tercatat berurutan.</p></div></div>
                    <div class="bt-panel-body">
                        <div id="businessTripCommentEntries">
                        @if($comments)
                            <div class="bt-comment-list">
                            @foreach($comments as $comment)
                                <article class="bt-comment"><div class="bt-comment-head"><strong>{{ $comment->actor_name ?? 'Pengguna' }}</strong><small>{{ $comment->created_at ?? '-' }}</small></div><p>{{ $comment->body ?? '-' }}</p></article>
                            @endforeach
                            </div>
                        @else
                            <div class="alert alert-light">Belum ada komentar pada perjalanan ini.</div>
                        @endif
                        </div>
                        <form id="commentForm" class="mt-3">
                            <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="trip_id" value="{{ (int) $trip->id }}"><input type="hidden" name="type" value="{{ $isManagement ? 'review_note' : 'reply' }}">
                            <div class="form-group mb-2"><label for="commentBody">Tambah komentar</label><textarea id="commentBody" class="form-control" name="body" rows="3" required maxlength="4000" placeholder="Tulis alasan, klarifikasi, atau pembelaan."></textarea></div>
                            <button class="btn btn-outline-info btn-sm" type="submit">Tambahkan komentar</button>
                        </form>
                    </div>
                </section>

                <section class="bt-panel mb-3" id="audit">
                    <div class="bt-panel-header"><div><h3>Audit perubahan</h3><p>Riwayat perubahan data tetap dapat ditelusuri.</p></div></div>
                    <div class="bt-panel-body">
                        <div id="businessTripAuditEntries">
                        @if($changes)
                            <ul class="bt-audit-list">
                            @foreach($changes as $change)
                                <li><strong>{{ $change->action ?? 'Perubahan' }}</strong><small class="d-block text-muted">{{ $change->actor_name ?? 'Pengguna' }} · {{ $change->created_at ?? '-' }}</small><span class="small">{{ $change->reason ?? '-' }}</span></li>
                            @endforeach
                            </ul>
                        @else
                            <div class="alert alert-light mb-0">Belum ada perubahan yang dicatat.</div>
                        @endif
                        </div>
                    </div>
                </section>

                @if($settlementHistory)
                <section class="bt-panel mb-3">
                    <div class="bt-panel-header"><div><h3>Riwayat settlement</h3><p>Versi dan keputusan settlement sebelumnya.</p></div></div>
                    <div class="bt-panel-body"><ul class="bt-timeline">
                        @foreach($settlementHistory as $history)
                            <li><strong>{{ $history->action ?? 'Perubahan settlement' }}</strong><small>{{ $history->actor_name ?? 'Pengguna' }} · {{ $history->created_at ?? '-' }}</small><p>{{ $history->status_after ?? '-' }} · {{ $moneyLabel($history->total_expense ?? 0) }}</p></li>
                        @endforeach
                    </ul></div>
                </section>
                @endif
            </aside>
        </div>
    @endif
</div>
@endsection

@section('js')
<script>
(function () {
    const page = document.querySelector('[data-page="business-trip-detail"]');
    if (!page || page.dataset.error === '1') return;
    const csrf = @json($csrf);
    const message = document.getElementById('businessTripDetailMessage');
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    function show(type, text) { if (!message) return; message.className = 'alert alert-' + type + ' bt-message'; message.textContent = text; message.scrollIntoView({block: 'nearest'}); }
    function dataFrom(form) { const data = new FormData(form); if (!data.get('_hrd_csrf')) data.set('_hrd_csrf', csrf); return data; }
    async function send(url, options) { const response = await fetch(url, options); const payload = await response.json(); if (!response.ok || !payload.status) throw new Error(payload.message || 'Permintaan belum dapat diproses.'); return payload; }

    if (window.jQuery && $.fn.dataTable) {
        KjHrisUi.initDataTable('.bt-data-table', {responsive: true, pageLength: 10, order: [], language: {search: 'Cari:', lengthMenu: 'Tampilkan _MENU_', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data', zeroRecords: 'Data tidak ditemukan', paginate: {previous: 'Sebelumnya', next: 'Berikutnya'}}});
    }

    document.addEventListener('submit', async event => {
        const form = event.target.closest('#decisionForm');
        if (!form) return;
        event.preventDefault();
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        try { const result = await send('HRD-BusinessTrip-Verification-Verify', {method: 'POST', body: dataFrom(form), headers: {Accept: 'application/json'}}); try { await KjHrisUi.refreshFragments(['#btDetailHeader', '#ringkasan', '#approval', '#businessTripCommentEntries', '#businessTripAuditEntries']); show('success', result.message || 'Keputusan berhasil disimpan dan dicatat.'); } catch (error) { show('warning', 'Keputusan tersimpan. ' + error.message); } }
        catch (error) { show('danger', error.message); button.disabled = false; }
    });

    document.addEventListener('submit', async event => {
        const form = event.target.closest('#tripEditForm');
        if (!form) return;
        event.preventDefault();
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        try { const result = await send('HRD-BusinessTrip-Edit', {method: 'POST', body: dataFrom(form), headers: {Accept: 'application/json'}}); try { await KjHrisUi.refreshFragments(['#btDetailHeader', '#ringkasan', '#edit-data', '#businessTripAuditEntries']); show('success', result.message || 'Informasi dinas diperbarui.'); } catch (error) { show('warning', 'Informasi dinas tersimpan. ' + error.message); } }
        catch (error) { show('danger', error.message); button.disabled = false; }
    });

    document.addEventListener('click', event => {
        const remove = event.target.closest('.remove-edit-route');
        if (remove) { remove.closest('tr')?.remove(); return; }
        if (!event.target.closest('#addEditRoute')) return;
        const routeRows = document.getElementById('editRouteRows');
        if (!routeRows) return;
        const row = document.createElement('tr');
        row.innerHTML = '<td><input class="form-control form-control-sm edit-route-date" type="date" required></td><td><input class="form-control form-control-sm edit-route-origin" required></td><td><input class="form-control form-control-sm edit-route-destination" required></td><td><select class="form-control form-control-sm edit-route-mode"><option value="darat">Darat</option><option value="laut">Laut</option><option value="udara">Udara</option><option value="kereta_api">Kereta api</option></select></td><td><select class="form-control form-control-sm edit-route-booking"><option value="self_reimburse">Reimburse</option><option value="office">Dipesan kantor</option><option value="on_the_spot">On the spot</option></select></td><td><button class="btn btn-sm btn-outline-danger remove-edit-route" type="button">Hapus</button></td>';
        routeRows.appendChild(row);
    });
    document.addEventListener('submit', async event => {
        const form = event.target.closest('#itineraryEditForm');
        if (!form) return;
        event.preventDefault();
        const values = dataFrom(form);
        const routes = Array.from(form.querySelectorAll('#editRouteRows tr')).map(row => ({departure_date: row.querySelector('.edit-route-date')?.value, origin: row.querySelector('.edit-route-origin')?.value, destination: row.querySelector('.edit-route-destination')?.value, transport_mode: row.querySelector('.edit-route-mode')?.value, booking_mode: row.querySelector('.edit-route-booking')?.value, is_trip_destination: 1}));
        values.set('itineraries', JSON.stringify(routes));
        const button = form.querySelector('[type="submit"]'); button.disabled = true;
        try { const result = await send('HRD-BusinessTrip-Itinerary-Save', {method: 'POST', body: values, headers: {Accept: 'application/json'}}); try { await KjHrisUi.refreshFragments(['#rute', '#edit-data', '#businessTripAuditEntries']); show('success', result.message || 'Rute berhasil diperbarui.'); } catch (error) { show('warning', 'Rute tersimpan. ' + error.message); } }
        catch (error) { show('danger', error.message); button.disabled = false; }
    });

    document.addEventListener('submit', async event => {
        const form = event.target.closest('#commentForm');
        if (!form) return;
        event.preventDefault();
        const isManagement = @json($isManagement);
        const button = form.querySelector('[type="submit"]'); button.disabled = true;
        try { const result = await send(isManagement ? 'HRD-BusinessTrip-Comment' : 'HRD-BusinessTrip-Self-Comment', {method: 'POST', body: dataFrom(form), headers: {Accept: 'application/json'}}); form.reset(); try { await KjHrisUi.refreshFragment('#businessTripCommentEntries'); show('success', result.message || 'Komentar berhasil disimpan.'); } catch (error) { show('warning', 'Komentar tersimpan. ' + error.message); } button.disabled = false; }
        catch (error) { show('danger', error.message); button.disabled = false; }
    });
}());
</script>
@endsection
