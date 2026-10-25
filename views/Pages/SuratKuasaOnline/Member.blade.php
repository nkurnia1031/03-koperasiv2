@extends('Layout.html')

@section('css')
    <style>
        [v-cloak] { display: none; }
        .sk-member .campaign-card { height: 100%; }
        .sk-member .campaign-name { overflow-wrap: anywhere; }
        .sk-member .pending-reminder { animation: sk-pulse 1.8s ease-in-out infinite; }
        .sk-member .letter-sheet {
            background: #fff;
            color: #111;
            font-family: "Times New Roman", Times, serif;
            font-size: 12pt;
            line-height: 1.55;
        }
        .sk-member .letter-sheet .letter-heading { text-align: center; margin: 1.5rem 0 0; }
        .sk-member .letter-sheet .letter-heading h2 {
            display: inline-block;
            border-bottom: 1px solid #111;
            font-size: 18pt;
            font-weight: 700;
            margin: 0;
            padding: 0 1.5rem .35rem;
        }
        .sk-member .letter-number { text-align: center; margin: .35rem 0 1.5rem; font-size: 11pt; }
        .sk-member .letter-body { white-space: pre-line; overflow-wrap: anywhere; }
        .sk-member .identity-table { width: 100%; margin: 1rem 0; }
        .sk-member .identity-table th { width: 25%; font-weight: 700; text-align: left; }
        .sk-member .signature-block { margin: 2rem 0 0 auto; max-width: 18rem; text-align: center; }
        .sk-member .signature-image { display: block; width: 13rem; height: 5rem; object-fit: contain; margin: .5rem auto; }
        .sk-member .history-value { white-space: pre-wrap; overflow-wrap: anywhere; }
        @keyframes sk-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.06); }
        }
        @media (prefers-reduced-motion: reduce) {
            .sk-member .pending-reminder { animation: none; }
        }
        @media print {
            body * { visibility: hidden !important; }
            .sk-member .letter-sheet,
            .sk-member .letter-sheet * { visibility: visible !important; }
            .sk-member .letter-sheet {
                position: absolute;
                inset: 0 auto auto 0;
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                border: 0 !important;
                box-shadow: none !important;
                font-size: 12pt;
                line-height: 1.5;
            }
            .sk-member .letter-sheet .letter-number { font-size: 12pt; }
            .sk-member .letter-sheet .sk-letterhead > .col-12,
            .sk-member .letter-sheet .sk-letterhead .tes2 {
                zoom: 1 !important;
            }
            .sk-member .letter-sheet .sk-letterhead .tes2 {
                margin-top: 0 !important;
                margin-bottom: .3rem !important;
                padding-bottom: .25rem !important;
            }
            .sk-member .letter-sheet .sk-letterhead .tes2 img { max-height: 95px; }
            .sk-member .letter-heading { margin-top: .5rem !important; }
            .sk-member .signature-block { break-inside: avoid; page-break-inside: avoid; }
            .sk-member .screen-only { display: none !important; }
        }
    </style>
@endsection

@section('js')
    <script>
        const { createApp } = Vue;

        createApp({
            data() {
                return {
                    csrf: @json($csrf ?? ''),
                    identity: {},
                    campaigns: [],
                    loading: true,
                    saving: false,
                    errorMessage: '',
                    successMessage: '',
                    selectedCampaign: null,
                    consentChecked: false,
                    historyEntries: [],
                    historyLoading: false,
                    historyVisible: false,
                    objectionNote: ''
                };
            },
            computed: {
                openPendingCount() {
                    return this.campaigns.filter(campaign =>
                        campaign.member_status === 'pending' && campaign.status === 'open'
                    ).length;
                },
                currentDocument() {
                    if (!this.selectedCampaign) return {};
                    if (this.selectedCampaign.member_status === 'approved' && this.selectedCampaign.document_snapshot) {
                        return this.selectedCampaign.document_snapshot;
                    }
                    return {
                        letter_title: this.selectedCampaign.letter_title,
                        meeting_name: this.selectedCampaign.meeting_name,
                        campaign_year: this.selectedCampaign.campaign_year,
                        letter_body: this.selectedCampaign.letter_body_preview,
                        approval_no: '',
                        approved_at: ''
                    };
                },
                currentMember() {
                    if (this.selectedCampaign && this.selectedCampaign.member_status === 'approved'
                        && this.selectedCampaign.member_snapshot) {
                        return this.selectedCampaign.member_snapshot;
                    }
                    return this.identity;
                },
                currentSignature() {
                    if (this.selectedCampaign && this.selectedCampaign.member_status === 'approved') {
                        return this.selectedCampaign.signature_snapshot || '';
                    }
                    return this.identity.tandaTangan || '';
                },
                bodySections() {
                    const body = String(this.currentDocument.letter_body || '');
                    const sections = body.split(/\n\s*\n/);
                    if (sections.length < 2) return { opening: body, closing: '' };
                    return { opening: sections.shift(), closing: sections.join('\n\n') };
                },
                isApproved() {
                    return Boolean(this.selectedCampaign && this.selectedCampaign.member_status === 'approved');
                },
                isArchived() {
                    return Boolean(this.selectedCampaign && this.selectedCampaign.status !== 'open');
                }
            },
            mounted() {
                this.loadCampaigns();
            },
            methods: {
                async request(url, values = null, method = 'POST') {
                    try {
                        if (values === null || method === 'GET') {
                            const response = await axiosInstance.get('/' + url, {
                                params: values || undefined,
                                headers: { Accept: 'application/json' }
                            });
                            return response.data;
                        }
                        const body = new FormData();
                        body.append('_hrd_csrf', this.csrf);
                        Object.entries(values).forEach(([key, value]) => {
                            if (value !== null && value !== undefined) body.append(key, String(value));
                        });
                        const response = await axiosInstance.post('/' + url, body, {
                            headers: { Accept: 'application/json' }
                        });
                        return response.data;
                    } catch (error) {
                        const message = error && error.response && error.response.data && error.response.data.message;
                        throw new Error(message || 'Permintaan belum dapat diproses. Muat ulang halaman lalu coba lagi.');
                    }
                },
                async loadCampaigns() {
                    this.loading = true;
                    this.errorMessage = '';
                    try {
                        const result = await this.request('SuratKuasaOnline-MemberCampaigns');
                        if (!result.status) throw new Error(result.message || 'Daftar surat belum dapat dimuat.');
                        const selectedId = this.selectedCampaign ? Number(this.selectedCampaign.id) : null;
                        this.campaigns = result.data.campaigns || [];
                        this.identity = result.data.identity || {};
                        if (selectedId !== null) {
                            this.selectedCampaign = this.campaigns.find(campaign => Number(campaign.id) === selectedId) || null;
                        }
                    } catch (error) {
                        this.errorMessage = error.message;
                    } finally {
                        this.loading = false;
                    }
                },
                async openCampaign(campaign) {
                    this.selectedCampaign = campaign;
                    this.consentChecked = false;
                    this.historyEntries = [];
                    this.historyVisible = false;
                    this.objectionNote = '';
                    await this.$nextTick();
                    const panel = document.getElementById('member-campaign-detail');
                    if (panel) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                },
                async approveSelected() {
                    if (!this.selectedCampaign || !this.consentChecked || this.saving || this.isArchived || this.isApproved) return;
                    this.saving = true;
                    this.errorMessage = '';
                    this.successMessage = '';
                    try {
                        const result = await this.request('SuratKuasaOnline-MemberApprove', {
                            campaign_id: this.selectedCampaign.id,
                            consent: '1'
                        });
                        if (!result.status) throw new Error(result.message || 'Persetujuan belum dapat disimpan.');
                        this.successMessage = result.message;
                        await this.loadCampaigns();
                        this.consentChecked = false;
                    } catch (error) {
                        this.errorMessage = error.message;
                    } finally {
                        this.saving = false;
                    }
                },
                async toggleHistory() {
                    if (!this.selectedCampaign) return;
                    if (this.historyVisible) {
                        this.historyVisible = false;
                        return;
                    }
                    this.historyLoading = true;
                    this.errorMessage = '';
                    try {
                        const result = await this.request('SuratKuasaOnline-MemberHistory', {
                            campaign_id: this.selectedCampaign.id
                        }, 'GET');
                        if (!result.status) throw new Error(result.message || 'Riwayat belum dapat dimuat.');
                        this.historyEntries = result.data.history || [];
                        this.objectionNote = result.data.objection_note || '';
                        this.historyVisible = true;
                    } catch (error) {
                        this.errorMessage = error.message;
                    } finally {
                        this.historyLoading = false;
                    }
                },
                historyFields(entry) {
                    if (!entry || !entry.changes_payload) return {};
                    try {
                        const payload = typeof entry.changes_payload === 'string'
                            ? JSON.parse(entry.changes_payload)
                            : entry.changes_payload;
                        return payload && payload.fields ? payload.fields : (payload || {});
                    } catch (error) {
                        return {};
                    }
                },
                fieldLabel(field) {
                    return ({
                        meeting_name: 'Jenis rapat',
                        campaign_year: 'Tahun',
                        letter_title: 'Judul surat',
                        letter_body: 'Isi surat',
                        status: 'Status'
                    })[field] || field;
                },
                formatValue(value) {
                    if (value === null || value === undefined || value === '') return '—';
                    return typeof value === 'object' ? JSON.stringify(value) : String(value);
                },
                statusLabel(campaign) {
                    if (campaign.member_status === 'approved') {
                        return campaign.status === 'open' ? 'Sudah disetujui' : 'Sudah disetujui · diarsipkan';
                    }
                    if (campaign.status !== 'open') return 'Diarsipkan · belum disetujui';
                    return 'Belum disetujui';
                },
                actionLabel(campaign) {
                    if (campaign.member_status === 'approved') return 'Lihat & cetak';
                    return campaign.status === 'open' ? 'Tinjau surat' : 'Lihat arsip';
                },
                signatureCanDisplay(value) {
                    return /^(https?:\/\/|\/|data:image\/|upload\/|assets\/)/i.test(String(value || ''));
                },
                printLetter() {
                    if (this.isApproved) window.print();
                }
            }
        }).mount('#surat-kuasa-member');
    </script>
@endsection

@section('isi')
    <main id="surat-kuasa-member" class="container-fluid sk-member" v-cloak>
        <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div>
                <h1 class="h3 mb-1">Surat Kuasa Online</h1>
                <p class="text-muted mb-0">Halo, @{{ identity.nama || 'Anggota' }}. Tinjau surat sesuai rapat dan tahunnya.</p>
            </div>
            <div class="mt-3 mt-md-0 d-flex align-items-center">
                <span v-if="openPendingCount > 0" class="badge badge-warning pending-reminder mr-2" role="status">
                    @{{ openPendingCount }} surat menunggu persetujuan
                </span>
                <button type="button" class="btn btn-outline-secondary btn-sm" @click="loadCampaigns" :disabled="loading">
                    Muat ulang
                </button>
            </div>
        </header>

        <div v-if="errorMessage" class="alert alert-danger" role="alert">@{{ errorMessage }}</div>
        <div v-if="successMessage" class="alert alert-success" role="status" aria-live="polite">@{{ successMessage }}</div>

        <section aria-labelledby="campaign-list-title">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 id="campaign-list-title" class="h5 mb-0">Daftar rapat dan tahun</h2>
                <span class="small text-muted">@{{ campaigns.length }} surat</span>
            </div>
            <div v-if="loading" class="text-muted py-4" role="status">Memuat daftar surat…</div>
            <div v-else-if="campaigns.length === 0" class="alert alert-light border" role="status">
                Belum ada surat kuasa yang ditujukan kepada akun Anda.
            </div>
            <div v-else class="row">
                <div v-for="campaign in campaigns" :key="campaign.id" class="col-12 col-lg-6 col-xl-4 mb-3"
                    :data-campaign-id="campaign.id">
                    <article class="card campaign-card shadow-sm">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge" :class="campaign.status !== 'open' ? 'badge-secondary' : (campaign.member_status === 'approved' ? 'badge-success' : 'badge-warning')">
                                    @{{ statusLabel(campaign) }}
                                </span>
                                <span class="small text-muted">Tahun @{{ campaign.campaign_year }}</span>
                            </div>
                            <h3 class="h6 campaign-name flex-grow-1">@{{ campaign.meeting_name }}</h3>
                            <p v-if="campaign.approval_no" class="small text-muted mb-3">
                                Nomor: <strong>@{{ campaign.approval_no }}</strong>
                            </p>
                            <button type="button" class="btn btn-primary btn-sm align-self-start"
                                :aria-label="actionLabel(campaign) + ' ' + campaign.meeting_name + ' ' + campaign.campaign_year"
                                @click="openCampaign(campaign)">
                                @{{ actionLabel(campaign) }}
                            </button>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="selectedCampaign" id="member-campaign-detail" class="card shadow-sm mt-4"
            aria-labelledby="member-detail-title" aria-live="polite">
            <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-sm-center">
                <div>
                    <h2 id="member-detail-title" class="h5 mb-1">@{{ currentDocument.meeting_name }} · @{{ currentDocument.campaign_year }}</h2>
                    <span class="small text-muted">@{{ statusLabel(selectedCampaign) }}</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary mt-2 mt-sm-0 screen-only"
                    @click="selectedCampaign = null; historyVisible = false">Tutup pratinjau</button>
            </div>
            <div class="card-body">
                <div class="letter-sheet border rounded p-3 p-md-4 mx-auto" id="member-letter-preview">
                    <div class="mb-4 sk-letterhead">
                        @include('Komponen.Kop')
                    </div>
                    <div class="letter-heading">
                        <h2>@{{ currentDocument.letter_title || 'SURAT KUASA' }}</h2>
                    </div>
                    <p v-if="isApproved" class="letter-number" data-testid="approved-letter-number">
                        Nomor: <strong>@{{ currentDocument.approval_no || selectedCampaign.approval_no }}</strong>
                    </p>
                    <p v-else class="letter-number">Nomor akan tercatat saat persetujuan diberikan</p>

                    <p class="letter-body" data-testid="letter-opening">@{{ bodySections.opening }}</p>
                    <table class="identity-table">
                        <tbody>
                            <tr><th>Nama</th><td>:</td><td>@{{ currentMember.nama }}</td></tr>
                            <tr><th>No. Anggota</th><td>:</td><td>@{{ currentMember.noAnggota }}</td></tr>
                            <tr><th>No. Pekerja</th><td>:</td><td>@{{ currentMember.nomorPekerja }}</td></tr>
                            <tr><th>Bagian/fungsi</th><td>:</td><td>@{{ currentMember.bagian }}</td></tr>
                            <tr><th>Alamat</th><td>:</td><td>@{{ currentMember.alamat }}</td></tr>
                        </tbody>
                    </table>
                    <p v-if="bodySections.closing" class="letter-body" data-testid="letter-closing">@{{ bodySections.closing }}</p>
                    <div class="signature-block">
                        <div>Dumai, @{{ currentDocument.approved_at || 'tanggal persetujuan' }}</div>
                        <img v-if="signatureCanDisplay(currentSignature)" class="signature-image" :src="currentSignature" alt="Tanda tangan anggota">
                        <div class="border-bottom border-dark mb-1">@{{ currentMember.nama }}</div>
                    </div>
                </div>

                <div v-if="!isApproved && !isArchived" class="alert alert-light border mt-4 screen-only">
                    <label for="member-consent" class="d-flex align-items-start mb-3">
                        <input id="member-consent" class="mt-1 mr-2" type="checkbox" v-model="consentChecked">
                        <span>Saya telah membaca pratinjau surat di atas dan menyetujui isi surat kuasa untuk rapat dan tahun tersebut.</span>
                    </label>
                    <button id="member-submit-consent" type="button" class="btn btn-success"
                        :disabled="!consentChecked || saving" @click="approveSelected">
                        <span v-if="saving">Menyimpan persetujuan…</span>
                        <span v-else>Setujui surat kuasa</span>
                    </button>
                </div>
                <div v-else-if="!isApproved && isArchived" class="alert alert-secondary mt-4 screen-only" role="status">
                    Campaign ini telah diarsipkan. Pratinjau tetap dapat dibaca, tetapi persetujuan baru tidak diterima.
                </div>
                <div v-else class="d-flex flex-column flex-sm-row align-items-sm-center mt-4 screen-only">
                    <button type="button" class="btn btn-primary mr-sm-2 mb-2 mb-sm-0" @click="printLetter">
                        Cetak surat yang disetujui
                    </button>
                    <span class="small text-muted">Dokumen, data anggota, dan tanda tangan di atas adalah snapshot saat persetujuan.</span>
                </div>

                <div class="mt-4 screen-only">
                    <button type="button" class="btn btn-outline-secondary btn-sm" @click="toggleHistory" :disabled="historyLoading">
                        @{{ historyVisible ? 'Tutup riwayat perubahan' : 'Lihat riwayat perubahan' }}
                    </button>
                    <div v-if="historyLoading" class="small text-muted mt-3" role="status">Memuat riwayat…</div>
                    <section v-if="historyVisible" class="border rounded mt-3 p-3" aria-label="Riwayat perubahan surat">
                        <p class="mb-3">@{{ objectionNote }}</p>
                        <p v-if="historyEntries.length === 0" class="text-muted mb-0">Belum ada perubahan tercatat.</p>
                        <ol v-else class="list-unstyled mb-0">
                            <li v-for="entry in historyEntries" :key="entry.id" class="border-top py-3">
                                <div class="d-flex flex-column flex-md-row justify-content-between mb-2">
                                    <strong>@{{ entry.event_type === 'created' ? 'Campaign dibuat' : (entry.event_type === 'archived' ? 'Campaign diarsipkan' : 'Campaign diperbarui') }}</strong>
                                    <span class="small text-muted">@{{ entry.created_at }} · @{{ entry.actor_name || ('Akun #' + entry.actor_id) }}</span>
                                </div>
                                <dl v-if="entry.event_type === 'updated'" class="mb-0">
                                    <template v-for="(change, field) in historyFields(entry)" :key="field">
                                        <dt>@{{ fieldLabel(field) }}</dt>
                                        <dd class="history-value mb-2">
                                            <span>Sebelum: @{{ formatValue(change.before) }}</span><br>
                                            <span>Sesudah: @{{ formatValue(change.after) }}</span>
                                        </dd>
                                    </template>
                                </dl>
                            </li>
                        </ol>
                        <p class="small text-muted mt-3 mb-0">Persetujuan Anda sebelumnya tetap berlaku setelah perubahan campaign.</p>
                    </section>
                </div>
            </div>
        </section>
    </main>
@endsection
