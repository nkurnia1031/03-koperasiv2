@extends('Layout.html')

@section('css')
    <style>
        [v-cloak] { display: none; }
        .sk-admin .table th { white-space: nowrap; }
        .sk-admin .history-value { white-space: pre-wrap; overflow-wrap: anywhere; }
        .sk-admin summary { cursor: pointer; }
        .sk-admin .form-note { max-width: 70rem; }
        .sk-admin .approval-roster td { vertical-align: middle; }
        .sk-admin .approval-document-actions { display: flex; flex-wrap: wrap; gap: .35rem; }
        .sk-admin .approval-preview-frame { display: block; width: 100%; height: 70vh; min-height: 24rem; border: 0; background: #eef0f3; }
        .sk-admin .approval-preview-modal .modal-content { overflow: hidden; }
        .sk-admin .approval-preview-modal .modal-body { min-height: 0; overflow: auto; }
        @media (max-width: 575.98px) {
            .sk-admin .campaign-actions { min-width: 12rem; }
            .sk-admin .form-actions .btn { width: 100%; }
            .sk-admin .approval-preview-modal .modal-dialog { width: auto; max-width: none; height: calc(100dvh - 16px); margin: 8px; }
            .sk-admin .approval-preview-modal .modal-content { display: flex; height: 100%; max-height: 100%; }
            .sk-admin .approval-preview-modal .modal-header,
            .sk-admin .approval-preview-modal .modal-footer { flex: 0 0 auto; }
            .sk-admin .approval-preview-modal .modal-body { display: flex; flex: 1 1 auto; padding: 4px; overflow: hidden; }
            .sk-admin .approval-preview-frame { height: 100%; min-height: 0; }
        }
    </style>
@endsection

@section('js')
    <script>
        const { createApp } = Vue;
        const suratKuasaDefaultLetterTitle = @json($defaultLetterTitle);
        const suratKuasaDefaultLetterBody = @json($defaultLetterBody);

        createApp({
            data() {
                return {
                    csrf: @json($csrf ?? ''),
                    campaigns: [],
                    meetingTypes: [],
                    typeNames: {},
                    loading: true,
                    saving: false,
                    errorMessage: '',
                    successMessage: '',
                    formMode: 'create',
                    editingId: null,
                    selectedType: '',
                    campaignForm: {
                        meeting_type_id: '',
                        campaign_year: new Date().getFullYear(),
                        letter_title: suratKuasaDefaultLetterTitle,
                        letter_body: suratKuasaDefaultLetterBody
                    },
                    historyCampaign: null,
                    historyEntries: [],
                    historyLoading: false,
                    approvalsCampaign: null,
                    approvals: [],
                    approvalsLoading: false,
                    approvalsError: '',
                    previewApproval: null,
                    previewUrl: '',
                    previewLoading: false,
                    previewReturnFocus: null,
                    revokingApprovalId: null,
                    revocationReason: '',
                    revocationError: '',
                    fieldLabels: {
                        meeting_name: 'Jenis rapat',
                        campaign_year: 'Tahun',
                        letter_title: 'Judul surat',
                        letter_body: 'Isi surat',
                        status: 'Status',
                        approval_no: 'Nomor surat',
                        member_name: 'Anggota',
                        revocation_reason: 'Alasan pencabutan'
                    }
                };
            },
            mounted() {
                $('#approval-preview-modal').on('shown.bs.modal', () => {
                    document.getElementById('approval-preview-close')?.focus();
                });
                $('#approval-preview-modal').on('hidden.bs.modal', () => {
                    this.previewApproval = null;
                    this.previewUrl = '';
                    this.previewLoading = false;
                    const returnFocus = this.previewReturnFocus;
                    this.previewReturnFocus = null;
                    if (returnFocus instanceof HTMLElement && returnFocus.isConnected) {
                        this.$nextTick(() => returnFocus.focus());
                    }
                });
                this.loadData();
            },
            methods: {
                async request(url, values = null) {
                    try {
                        if (values === null) {
                            const response = await axiosInstance.get('/' + url, { headers: { Accept: 'application/json' } });
                            return response.data;
                        }
                        const body = new FormData();
                        body.append('_hrd_csrf', this.csrf);
                        Object.entries(values).forEach(([key, value]) => {
                            if (value !== null && value !== undefined) body.append(key, String(value));
                        });
                        const response = await axiosInstance.post('/' + url, body, { headers: { Accept: 'application/json' } });
                        return response.data;
                    } catch (error) {
                        const message = error && error.response && error.response.data && error.response.data.message;
                        throw new Error(message || 'Permintaan belum dapat diproses. Periksa koneksi lalu coba lagi.');
                    }
                },
                showSuccess(message) {
                    this.errorMessage = '';
                    this.successMessage = message;
                },
                showError(message) {
                    this.successMessage = '';
                    this.errorMessage = message;
                },
                async loadData() {
                    this.loading = true;
                    this.errorMessage = '';
                    try {
                        const [campaignResult, typeResult] = await Promise.all([
                            this.request('SuratKuasaOnline-AdminCampaigns'),
                            this.request('SuratKuasaOnline-AdminMeetingTypes')
                        ]);
                        if (!campaignResult.status || !typeResult.status) {
                            throw new Error((campaignResult.message || typeResult.message || 'Data belum dapat dimuat.'));
                        }
                        this.campaigns = campaignResult.data.campaigns || [];
                        this.meetingTypes = typeResult.data.meeting_types || [];
                        this.typeNames = Object.fromEntries(this.meetingTypes.map(type => [type.id, type.name]));
                        await this.$nextTick();
                        this.initializeMeetingSelect();
                    } catch (error) {
                        this.showError(error.message);
                    } finally {
                        this.loading = false;
                    }
                },
                initializeMeetingSelect() {
                    const select = $('#skMeetingType');
                    if (!select.length || !$.fn.select2) return;
                    if (select.data('select2')) {
                        select.off('change.skCampaign').select2('destroy');
                    }
                    select.select2({
                        theme: 'bootstrap4',
                        width: '100%',
                        placeholder: 'Pilih rapat atau ketik jenis rapat baru',
                        allowClear: true,
                        tags: true,
                        createTag: params => {
                            const term = (params.term || '').trim();
                            if (!term) return null;
                            return { id: 'new:' + term, text: 'Tambah jenis rapat: ' + term, newOption: true };
                        },
                        templateResult: option => {
                            if (!option.newOption) return option.text;
                            return $('<span>').text(option.text);
                        }
                    });
                    select.val(this.campaignForm.meeting_type_id ? String(this.campaignForm.meeting_type_id) : '').trigger('change.select2');
                    select.on('change.skCampaign', () => this.onMeetingTypeChanged(select.val()));
                },
                async onMeetingTypeChanged(value) {
                    this.selectedType = value || '';
                    if (typeof value === 'string' && value.startsWith('new:')) {
                        const name = value.slice(4).trim();
                        if (!name || this.saving) return;
                        this.saving = true;
                        try {
                            const result = await this.request('SuratKuasaOnline-AdminMeetingTypes-Write', { action: 'create', name });
                            if (!result.status) throw new Error(result.message || 'Jenis rapat belum dapat disimpan.');
                            this.campaignForm.meeting_type_id = Number(result.data.meeting_type_id);
                            await this.loadData();
                            await this.$nextTick();
                            this.initializeMeetingSelect();
                            this.setMeetingTypeSelection(this.campaignForm.meeting_type_id);
                            this.showSuccess('Jenis rapat baru disimpan dan siap dipilih untuk campaign.');
                        } catch (error) {
                            this.showError(error.message);
                            this.selectedType = '';
                            this.setMeetingTypeSelection('');
                        } finally {
                            this.saving = false;
                        }
                        return;
                    }
                    this.campaignForm.meeting_type_id = value ? Number(value) : '';
                },
                setMeetingTypeSelection(value) {
                    const select = $('#skMeetingType');
                    if (select.length) select.val(value ? String(value) : '').trigger('change.select2');
                    this.selectedType = value ? String(value) : '';
                },
                async submitCampaign() {
                    const form = document.getElementById('campaignForm');
                    if (!form || !form.reportValidity() || this.saving) return;
                    this.saving = true;
                    this.errorMessage = '';
                    try {
                        const values = {
                            action: this.formMode,
                            meeting_type_id: this.campaignForm.meeting_type_id,
                            campaign_year: this.campaignForm.campaign_year,
                            letter_title: this.campaignForm.letter_title,
                            letter_body: this.campaignForm.letter_body
                        };
                        if (this.formMode === 'update') values.campaign_id = this.editingId;
                        const result = await this.request('SuratKuasaOnline-AdminCampaigns-Write', values);
                        if (!result.status) throw new Error(result.message || 'Campaign belum dapat disimpan.');
                        this.showSuccess(result.message);
                        this.resetCampaignForm();
                        await this.loadData();
                    } catch (error) {
                        this.showError(error.message);
                    } finally {
                        this.saving = false;
                    }
                },
                editCampaign(campaign) {
                    this.formMode = 'update';
                    this.editingId = Number(campaign.id);
                    this.campaignForm = {
                        meeting_type_id: Number(campaign.meeting_type_id),
                        campaign_year: Number(campaign.campaign_year),
                        letter_title: campaign.letter_title,
                        letter_body: campaign.letter_body
                    };
                    this.setMeetingTypeSelection(this.campaignForm.meeting_type_id);
                    this.successMessage = '';
                    document.getElementById('campaignForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
                },
                resetCampaignForm() {
                    this.formMode = 'create';
                    this.editingId = null;
                    this.campaignForm = {
                        meeting_type_id: '',
                        campaign_year: new Date().getFullYear(),
                        letter_title: suratKuasaDefaultLetterTitle,
                        letter_body: suratKuasaDefaultLetterBody
                    };
                    this.setMeetingTypeSelection('');
                },
                async archiveCampaign(campaign) {
                    const prompt = `Arsipkan ${campaign.meeting_name} tahun ${campaign.campaign_year}? Campaign tidak menerima persetujuan baru; cohort, nomor, audit, dan persetujuan tersimpan tetap dipertahankan.`;
                    if (!window.confirm(prompt)) return;
                    this.saving = true;
                    try {
                        const result = await this.request('SuratKuasaOnline-AdminCampaigns-Write', { action: 'archive', campaign_id: campaign.id });
                        if (!result.status) throw new Error(result.message || 'Campaign belum dapat diarsipkan.');
                        this.showSuccess(result.message);
                        await this.loadData();
                    } catch (error) {
                        this.showError(error.message);
                    } finally {
                        this.saving = false;
                    }
                },
                async deleteCampaign(campaign) {
                    const prompt = `Hapus campaign ${campaign.meeting_name} tahun ${campaign.campaign_year}? Tidak ada persetujuan tersimpan; data cohort dan audit campaign ini ikut dihapus.`;
                    if (!window.confirm(prompt)) return;
                    this.saving = true;
                    try {
                        const result = await this.request('SuratKuasaOnline-AdminCampaigns-Write', { action: 'delete', campaign_id: campaign.id });
                        if (!result.status) throw new Error(result.message || 'Campaign belum dapat dihapus.');
                        this.showSuccess(result.message);
                        await this.loadData();
                    } catch (error) {
                        this.showError(error.message);
                    } finally {
                        this.saving = false;
                    }
                },
                async openHistory(campaign) {
                    this.historyCampaign = campaign;
                    this.historyEntries = [];
                    this.historyLoading = true;
                    try {
                        const result = await this.request('SuratKuasaOnline-AdminAudit?campaign_id=' + encodeURIComponent(campaign.id));
                        if (!result.status) throw new Error(result.message || 'Riwayat belum dapat dimuat.');
                        this.historyEntries = (result.data.history || []).map(entry => {
                            let payload = {};
                            try { payload = JSON.parse(entry.changes_payload || '{}'); } catch (_) { payload = {}; }
                            return { ...entry, fields: payload.fields || {}, initial: payload.after || {} };
                        });
                    } catch (error) {
                        this.showError(error.message);
                    } finally {
                        this.historyLoading = false;
                    }
                },
                async openApprovals(campaign) {
                    this.approvalsCampaign = campaign;
                    this.approvals = [];
                    this.approvalsError = '';
                    this.approvalsLoading = true;
                    try {
                        const result = await this.request('SuratKuasaOnline-AdminApprovals?campaign_id=' + encodeURIComponent(campaign.id));
                        if (!result.status) throw new Error(result.message || 'Daftar anggota belum dapat dimuat.');
                        this.approvals = result.data.approvals || [];
                    } catch (error) {
                        this.approvalsError = error.message;
                    } finally {
                        this.approvalsLoading = false;
                    }
                    await this.$nextTick();
                    document.getElementById('campaign-approvals')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                },
                closeApprovals() {
                    this.approvalsCampaign = null;
                    this.approvals = [];
                    this.approvalsError = '';
                    this.cancelApprovalRevocation();
                },
                openApprovalPreview(approval) {
                    this.previewReturnFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
                    this.previewApproval = approval;
                    this.previewUrl = 'SuratKuasaOnline-AdminApprovalPrint?approval_id='
                        + encodeURIComponent(approval.approval_id) + '&mode=modal';
                    this.previewLoading = true;
                    this.$nextTick(() => $('#approval-preview-modal').modal('show'));
                },
                closeApprovalPreview() {
                    $('#approval-preview-modal').modal('hide');
                },
                printApprovalPreview() {
                    const frame = document.getElementById('approval-preview-frame');
                    if (!frame || !frame.contentWindow || !frame.contentDocument?.querySelector('[data-testid="approved-letter"]')) {
                        this.showError('Pratinjau surat belum siap dicetak. Tunggu sampai surat selesai dimuat.');
                        return;
                    }
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                },
                approvalPreviewLoaded() {
                    this.previewLoading = false;
                },
                beginApprovalRevocation(approval) {
                    this.revokingApprovalId = Number(approval.approval_id);
                    this.revocationReason = '';
                    this.revocationError = '';
                },
                cancelApprovalRevocation() {
                    this.revokingApprovalId = null;
                    this.revocationReason = '';
                    this.revocationError = '';
                },
                async submitApprovalRevocation(approval) {
                    const form = document.getElementById('approval-revoke-form-' + approval.approval_id);
                    if (!form || !form.reportValidity() || this.saving) return;
                    const campaign = this.approvalsCampaign;
                    if (!window.confirm(`Cabut persetujuan ${approval.approval_no} atas nama ${approval.member_name}? Anggota kembali menunggu. Bukti dan nomor lama tetap tersimpan; nomor dapat dipakai lagi dalam bulan dan tahun yang sama.`)) return;

                    this.saving = true;
                    this.revocationError = '';
                    try {
                        const result = await this.request('SuratKuasaOnline-AdminApprovalRevoke', {
                            campaign_id: campaign.id,
                            approval_id: approval.approval_id,
                            reason: this.revocationReason
                        });
                        if (!result.status) throw new Error(result.message || 'Persetujuan belum dapat dicabut.');
                        this.showSuccess(result.message);
                        this.cancelApprovalRevocation();
                        await this.loadData();
                        await this.openApprovals(campaign);
                        if (this.historyCampaign && Number(this.historyCampaign.id) === Number(campaign.id)) {
                            const historyCampaign = this.campaigns.find(item => Number(item.id) === Number(campaign.id)) || campaign;
                            await this.openHistory(historyCampaign);
                        }
                    } catch (error) {
                        this.revocationError = error.message;
                        this.showError(error.message);
                    } finally {
                        this.saving = false;
                    }
                },
                async saveMeetingType(type) {
                    if (this.saving) return;
                    this.saving = true;
                    try {
                        const result = await this.request('SuratKuasaOnline-AdminMeetingTypes-Write', {
                            action: 'update', meeting_type_id: type.id, name: this.typeNames[type.id]
                        });
                        if (!result.status) throw new Error(result.message || 'Jenis rapat belum dapat diperbarui.');
                        this.showSuccess(result.message);
                        await this.loadData();
                    } catch (error) {
                        this.showError(error.message);
                    } finally {
                        this.saving = false;
                    }
                },
                async archiveMeetingType(type) {
                    if (!window.confirm(`Arsipkan jenis rapat ${type.name}? Nama akan tetap tersedia untuk riwayat dan campaign lama.`)) return;
                    this.saving = true;
                    try {
                        const result = await this.request('SuratKuasaOnline-AdminMeetingTypes-Write', { action: 'archive', meeting_type_id: type.id });
                        if (!result.status) throw new Error(result.message || 'Jenis rapat belum dapat diarsipkan.');
                        this.showSuccess(result.message);
                        await this.loadData();
                    } catch (error) {
                        this.showError(error.message);
                    } finally {
                        this.saving = false;
                    }
                },
                async deleteMeetingType(type) {
                    if (!window.confirm(`Hapus jenis rapat ${type.name}? Aksi ini hanya tersedia jika belum ada campaign yang memakainya.`)) return;
                    this.saving = true;
                    try {
                        const result = await this.request('SuratKuasaOnline-AdminMeetingTypes-Write', { action: 'delete', meeting_type_id: type.id });
                        if (!result.status) throw new Error(result.message || 'Jenis rapat belum dapat dihapus.');
                        this.showSuccess(result.message);
                        await this.loadData();
                    } catch (error) {
                        this.showError(error.message);
                    } finally {
                        this.saving = false;
                    }
                },
                formatAuditValue(value) {
                    if (value === null || value === undefined || value === '') return '—';
                    return String(value);
                }
            }
        }).mount('#suratKuasaAdmin');
    </script>
@endsection

@section('modal')
@endsection

@section('isi')
<main id="suratKuasaAdmin" class="container-fluid sk-admin" v-cloak>
    <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between mb-3">
        <div>
            <h1 class="h4 text-gray-800 mb-1">Surat Kuasa Online</h1>
            <p class="text-muted mb-0">Kelola campaign menurut jenis rapat dan tahun, pantau persetujuan, serta tinjau riwayat perubahan.</p>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm mt-2 mt-md-0" @click="loadData" :disabled="loading || saving">Muat ulang</button>
    </div>

    <div v-if="errorMessage" class="alert alert-danger" role="alert" aria-live="assertive">@{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success" role="status" aria-live="polite">@{{ successMessage }}</div>

    <section class="card shadow-sm border-bottom-info mb-4" aria-labelledby="campaign-form-title">
        <div class="card-header py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center">
            <h2 id="campaign-form-title" class="h6 m-0 font-weight-bold text-info">@{{ formMode === 'create' ? 'Buat campaign surat kuasa' : 'Edit campaign surat kuasa' }}</h2>
            <span v-if="formMode === 'update'" class="small text-muted mt-2 mt-sm-0">Campaign #@{{ editingId }}</span>
        </div>
        <div class="card-body">
            <form id="campaignForm" @submit.prevent="submitCampaign">
                <input type="hidden" name="_hrd_csrf" value="{{ $csrf ?? '' }}">
                <div class="row">
                    <div class="col-12 col-lg-6 form-group">
                        <label for="skMeetingType">Jenis rapat <span class="text-danger" aria-hidden="true">*</span></label>
                        <select id="skMeetingType" class="form-control" required aria-describedby="meetingTypeHelp">
                            <option value=""></option>
                            <option v-for="type in meetingTypes" :key="type.id" :value="String(type.id)" :disabled="type.archived_at && Number(campaignForm.meeting_type_id) !== Number(type.id)">
                                @{{ type.name }}@{{ type.archived_at ? ' (diarsipkan)' : '' }}
                            </option>
                        </select>
                        <small id="meetingTypeHelp" class="form-text text-muted">Ketik nama baru lalu pilih saran “Tambah jenis rapat” untuk menyimpannya dan menggunakannya lagi nanti.</small>
                    </div>
                    <div class="col-12 col-sm-4 col-lg-2 form-group">
                        <label for="campaignYear">Tahun rapat <span class="text-danger" aria-hidden="true">*</span></label>
                        <input id="campaignYear" type="number" class="form-control" min="1000" max="9998" required v-model.number="campaignForm.campaign_year">
                    </div>
                    <div class="col-12 col-sm-8 col-lg-4 form-group">
                        <label for="letterTitle">Judul surat <span class="text-danger" aria-hidden="true">*</span></label>
                        <input id="letterTitle" type="text" class="form-control" maxlength="200" required v-model.trim="campaignForm.letter_title">
                    </div>
                    <div class="col-12 form-group">
                        <label for="letterBody">Isi surat <span class="text-danger" aria-hidden="true">*</span></label>
                        <textarea id="letterBody" class="form-control" rows="7" maxlength="100000" required v-model="campaignForm.letter_body"></textarea>
                        <small class="form-text text-muted form-note">Gunakan <code v-pre>@{{meeting_name}}</code> dan <code v-pre>@{{campaign_year}}</code> sebagai placeholder. Isi surat yang disetujui disimpan sebagai snapshot; edit berikutnya tidak membatalkan persetujuan lama, dan perubahan tercatat pada riwayat.</small>
                    </div>
                </div>
                <div class="d-flex flex-column flex-sm-row justify-content-end form-actions">
                    <button v-if="formMode === 'update'" type="button" class="btn btn-outline-secondary mr-sm-2 mb-2 mb-sm-0" @click="resetCampaignForm" :disabled="saving">Batal edit</button>
                    <button type="submit" class="btn btn-primary" :disabled="saving || loading" :aria-busy="saving ? 'true' : 'false'">
                        @{{ saving ? 'Menyimpan…' : (formMode === 'create' ? 'Buat campaign' : 'Simpan perubahan') }}
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="card shadow-sm border-bottom-info mb-4" aria-labelledby="campaign-list-title">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h2 id="campaign-list-title" class="h6 m-0 font-weight-bold text-info">Daftar campaign</h2>
            <span class="badge badge-light">@{{ campaigns.length }} campaign</span>
        </div>
        <p class="small text-muted px-3 pt-3 mb-0" role="note" data-testid="campaign-archive-note">
            <strong>Arsipkan</strong> menutup persetujuan baru tanpa menghapus cohort, nomor surat, persetujuan, atau riwayat. Campaign yang sudah memiliki persetujuan tidak dapat dihapus permanen.
        </p>
        <div v-if="loading" class="card-body text-muted" role="status" aria-live="polite">Memuat campaign…</div>
        <div v-else-if="campaigns.length === 0" class="card-body text-center text-muted py-5">
            <p class="mb-1">Belum ada campaign Surat Kuasa.</p>
            <p class="small mb-0">Pilih jenis rapat dan tahun untuk membuat campaign pertama.</p>
        </div>
        <div v-else class="table-responsive" role="region" aria-label="Daftar campaign surat kuasa; geser tabel secara horizontal bila diperlukan" tabindex="0">
            <table class="table table-striped table-hover mb-0" data-testid="campaign-table">
                <thead>
                    <tr>
                        <th scope="col">Rapat</th>
                        <th scope="col">Tahun</th>
                        <th scope="col">Progress</th>
                        <th scope="col">Status</th>
                        <th scope="col">Terakhir diubah</th>
                        <th scope="col" class="campaign-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="campaign in campaigns" :key="campaign.id" :data-campaign-id="campaign.id">
                        <td class="font-weight-bold">@{{ campaign.meeting_name }}</td>
                        <td>@{{ campaign.campaign_year }}</td>
                        <td>
                            <span class="font-weight-bold">@{{ campaign.approved_total }}/@{{ campaign.member_total }}</span> <span class="small text-muted">anggota</span>
                            <button type="button" class="btn btn-link btn-sm p-0 ml-1" data-testid="campaign-approvals-open"
                                @click="openApprovals(campaign)" :disabled="approvalsLoading"
                                :aria-label="'Lihat anggota yang menyetujui ' + campaign.meeting_name + ' ' + campaign.campaign_year">
                                Lihat anggota
                            </button>
                        </td>
                        <td><span class="badge" :class="campaign.status === 'open' ? 'badge-success' : 'badge-secondary'">@{{ campaign.status === 'open' ? 'Aktif' : 'Diarsipkan' }}</span></td>
                        <td class="text-nowrap">@{{ campaign.updated_at }}</td>
                        <td class="campaign-actions">
                            <div class="d-flex flex-wrap" style="gap:.35rem">
                                <button type="button" class="btn btn-sm btn-outline-primary" @click="editCampaign(campaign)" :disabled="saving" :aria-label="'Edit ' + campaign.meeting_name + ' ' + campaign.campaign_year">Edit</button>
                                <button type="button" class="btn btn-sm btn-outline-info" @click="openHistory(campaign)" :disabled="saving" :aria-label="'Riwayat ' + campaign.meeting_name + ' ' + campaign.campaign_year">Riwayat</button>
                                <button v-if="campaign.status === 'open'" type="button" class="btn btn-sm btn-outline-secondary" @click="archiveCampaign(campaign)" :disabled="saving" :aria-label="'Arsipkan ' + campaign.meeting_name + ' ' + campaign.campaign_year">Arsipkan</button>
                                <button v-if="Number(campaign.approval_history_total) === 0" type="button" class="btn btn-sm btn-outline-danger" @click="deleteCampaign(campaign)" :disabled="saving" :aria-label="'Hapus ' + campaign.meeting_name + ' ' + campaign.campaign_year">Hapus</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section v-if="approvalsCampaign" id="campaign-approvals" class="card shadow-sm border-left-info mb-4"
        :aria-label="'Anggota yang sudah menyetujui ' + approvalsCampaign.meeting_name + ' ' + approvalsCampaign.campaign_year"
        aria-live="polite" data-testid="campaign-approvals">
        <div class="card-header py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center">
            <h2 class="h6 m-0 font-weight-bold text-info">
                Anggota yang menyetujui @{{ approvalsCampaign.meeting_name }} · @{{ approvalsCampaign.campaign_year }}
            </h2>
            <button type="button" class="btn btn-sm btn-outline-secondary mt-2 mt-sm-0" @click="closeApprovals">Tutup daftar</button>
        </div>
        <div v-if="approvalsLoading" class="card-body text-muted" role="status" aria-live="polite">Memuat persetujuan…</div>
        <div v-else-if="approvalsError" class="card-body text-danger" role="alert">@{{ approvalsError }}</div>
        <div v-else-if="approvals.length === 0" class="card-body text-muted" role="status">Belum ada anggota yang menyetujui surat ini.</div>
        <div v-else class="table-responsive" role="region" aria-label="Daftar anggota yang menyetujui" tabindex="0">
            <table class="table table-striped table-hover mb-0 approval-roster">
                <thead>
                    <tr>
                        <th scope="col">No. surat</th>
                        <th scope="col">Nama anggota</th>
                        <th scope="col">No. anggota</th>
                        <th scope="col">Disetujui</th>
                        <th scope="col">Dokumen</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="approval in approvals" :key="approval.approval_id">
                        <td class="text-nowrap">@{{ approval.approval_no }}</td>
                        <td>@{{ approval.member_name || 'Nama tidak tersedia' }}</td>
                        <td>@{{ approval.member_number || '—' }}</td>
                        <td class="text-nowrap">@{{ approval.approved_at }}</td>
                        <td>
                            <div class="approval-document-actions">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    :data-testid="'approval-preview-open-' + approval.approval_id"
                                    @click="openApprovalPreview(approval)" :aria-label="'Cetak ' + approval.approval_no">
                                    Cetak
                                </button>
                                <a class="btn btn-sm btn-outline-success"
                                    :href="'SuratKuasaOnline-AdminApprovalPdf?approval_id=' + encodeURIComponent(approval.approval_id)"
                                    :data-testid="'approval-pdf-download-' + approval.approval_id"
                                    :aria-label="'Unduh PDF ' + approval.approval_no">
                                    Unduh PDF
                                </a>
                            </div>
                        </td>
                        <td class="approval-revoke-cell">
                            <button v-if="Number(revokingApprovalId) !== Number(approval.approval_id)" type="button" class="btn btn-sm btn-outline-danger"
                                :data-testid="'approval-revoke-open-' + approval.approval_id" @click="beginApprovalRevocation(approval)" :disabled="saving">
                                Cabut
                            </button>
                            <form v-if="Number(revokingApprovalId) === Number(approval.approval_id)" :id="'approval-revoke-form-' + approval.approval_id"
                                class="mt-2" :data-testid="'approval-revoke-form-' + approval.approval_id" @submit.prevent="submitApprovalRevocation(approval)">
                                <label class="small font-weight-bold mb-1" :for="'approval-revoke-reason-' + approval.approval_id">Alasan pencabutan <span class="text-danger">(wajib)</span></label>
                                <textarea :id="'approval-revoke-reason-' + approval.approval_id" class="form-control form-control-sm" rows="2" maxlength="1000" required
                                    v-model.trim="revocationReason" :disabled="saving" :aria-describedby="'approval-revoke-note-' + approval.approval_id"
                                    :aria-invalid="revocationError ? 'true' : 'false'" :data-testid="'approval-revoke-reason-' + approval.approval_id"></textarea>
                                <small :id="'approval-revoke-note-' + approval.approval_id" class="form-text text-muted">Anggota kembali menunggu. Snapshot, tanda tangan, nomor lama, dan jejak pencabutan tetap tersimpan. Nomor yang dilepas dapat digunakan lagi dalam bulan/tahun yang sama.</small>
                                <p v-if="revocationError" class="small text-danger mt-1 mb-1" role="alert">@{{ revocationError }}</p>
                                <div class="d-flex flex-wrap mt-2" style="gap:.35rem">
                                    <button type="submit" class="btn btn-sm btn-danger" :disabled="saving" :data-testid="'approval-revoke-submit-' + approval.approval_id">Konfirmasi cabut</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="cancelApprovalRevocation" :disabled="saving">Batal</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section v-if="historyCampaign" class="card shadow-sm border-left-info mb-4" aria-labelledby="campaign-history-title" aria-live="polite">
        <div class="card-header py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center">
            <h2 id="campaign-history-title" class="h6 m-0 font-weight-bold text-info">Riwayat @{{ historyCampaign.meeting_name }} · @{{ historyCampaign.campaign_year }}</h2>
            <button type="button" class="btn btn-sm btn-outline-secondary mt-2 mt-sm-0" @click="historyCampaign = null">Tutup riwayat</button>
        </div>
        <div v-if="historyLoading" class="card-body text-muted" role="status">Memuat riwayat…</div>
        <div v-else-if="historyEntries.length === 0" class="card-body text-muted">Belum ada perubahan tercatat.</div>
        <ol v-else class="list-group list-group-flush">
            <li v-for="entry in historyEntries" :key="entry.id" class="list-group-item py-3">
                <div class="d-flex flex-column flex-md-row justify-content-between mb-2">
                    <strong>@{{ entry.event_type === 'created' ? 'Campaign dibuat' : (entry.event_type === 'archived' ? 'Campaign diarsipkan' : (entry.event_type === 'approval_created' ? 'Persetujuan anggota diberikan' : (entry.event_type === 'approval_revoked' ? 'Persetujuan anggota dicabut' : 'Campaign diperbarui'))) }}</strong>
                    <span class="small text-muted">@{{ entry.created_at }} · @{{ entry.actor_name || ('Akun #' + entry.actor_id) }}</span>
                </div>
                <dl v-if="entry.event_type === 'approval_created'" class="row mb-0" :data-testid="'approval-history-event-' + entry.approval_id">
                    <dt class="col-12 col-md-3">ID event</dt><dd class="col-12 col-md-9">@{{ entry.event_id }}</dd>
                    <dt class="col-12 col-md-3">Nomor surat</dt><dd class="col-12 col-md-9">@{{ entry.fields.approval_no?.after || '—' }}</dd>
                    <dt class="col-12 col-md-3">Anggota</dt><dd class="col-12 col-md-9">@{{ entry.fields.member_name?.after || 'Nama tidak tersedia' }}</dd>
                    <dt class="col-12 col-md-3">Status saat ini</dt>
                    <dd class="col-12 col-md-9"><span class="badge" :class="entry.current_status === 'revoked' ? 'badge-secondary' : 'badge-success'" :data-testid="'approval-history-status-' + entry.approval_id">@{{ entry.current_status === 'revoked' ? 'Dicabut' : 'Aktif' }}</span></dd>
                </dl>
                <dl v-if="entry.event_type === 'updated'" class="row mb-0">
                    <template v-for="(change, field) in entry.fields" :key="field">
                        <dt class="col-12 col-md-3">@{{ fieldLabels[field] || field }}</dt>
                        <dd class="col-12 col-md-9 mb-2 history-value"><span class="text-muted">Sebelum:</span> @{{ formatAuditValue(change.before) }}<br><span class="text-muted">Sesudah:</span> @{{ formatAuditValue(change.after) }}</dd>
                    </template>
                </dl>
                <dl v-else-if="entry.event_type === 'approval_revoked'" class="row mb-0">
                    <dt class="col-12 col-md-3">Nomor surat</dt><dd class="col-12 col-md-9">@{{ entry.fields.approval_no?.before || '—' }} · @{{ entry.fields.member_name?.before || 'Nama tidak tersedia' }}</dd>
                    <dt class="col-12 col-md-3">Alasan pencabutan</dt><dd class="col-12 col-md-9 mb-0 history-value">@{{ entry.fields.revocation_reason?.after || 'Tidak ada alasan tercatat' }}</dd>
                </dl>
                <p v-else-if="entry.event_type === 'created'" class="small text-muted mb-0">Campaign dan cohort anggota dibuka.</p>
                <p v-else-if="entry.event_type === 'archived'" class="small text-muted mb-0">Campaign diarsipkan.</p>
                <p v-else-if="entry.event_type !== 'approval_created'" class="small text-muted mb-0">Detail perubahan tidak tersedia.</p>
            </li>
        </ol>
    </section>

    <details class="card shadow-sm mb-4 sk-type-manager">
        <summary class="card-header font-weight-bold text-gray-800">Kelola jenis rapat <span class="badge badge-light ml-1">@{{ meetingTypes.length }}</span></summary>
        <div v-if="meetingTypes.length === 0" class="card-body text-muted">Belum ada jenis rapat.</div>
        <div v-else class="table-responsive" role="region" aria-label="Jenis rapat dan jumlah campaign" tabindex="0">
            <table class="table table-sm table-striped mb-0">
                <thead><tr><th scope="col">Jenis rapat</th><th scope="col">Dipakai pada</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                    <tr v-for="type in meetingTypes" :key="type.id" :data-meeting-type-id="type.id">
                        <td>
                            <label class="sr-only" :for="'meetingTypeName' + type.id">Nama jenis rapat</label>
                            <input :id="'meetingTypeName' + type.id" type="text" class="form-control form-control-sm" maxlength="255" v-model.trim="typeNames[type.id]" :disabled="type.archived_at || Number(type.campaign_count) > 0 || saving">
                        </td>
                        <td>@{{ type.campaign_count }} campaign</td>
                        <td><span class="badge" :class="type.archived_at ? 'badge-secondary' : 'badge-success'">@{{ type.archived_at ? 'Diarsipkan' : 'Aktif' }}</span></td>
                        <td class="text-nowrap">
                            <template v-if="Number(type.campaign_count) === 0">
                                <button type="button" class="btn btn-sm btn-outline-primary mr-1" @click="saveMeetingType(type)" :disabled="saving">Simpan nama</button>
                                <button type="button" class="btn btn-sm btn-outline-danger" @click="deleteMeetingType(type)" :disabled="saving">Hapus</button>
                            </template>
                            <button v-if="!type.archived_at" type="button" class="btn btn-sm btn-outline-secondary" @click="archiveMeetingType(type)" :disabled="saving">Arsipkan</button>
                            <span v-if="!type.archived_at && Number(type.campaign_count) > 0" class="small text-muted ml-1">Sudah dipakai; nama hanya dapat diarsipkan.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </details>

    <div id="approval-preview-modal" class="modal fade approval-preview-modal" tabindex="-1" role="dialog"
        aria-labelledby="approval-preview-title" aria-modal="true" data-testid="approval-preview-modal">
        <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h2 id="approval-preview-title" class="modal-title h6 mb-1">Pratinjau surat kuasa</h2>
                        <p v-if="previewApproval" class="small text-muted mb-0">@{{ previewApproval.approval_no }} · @{{ previewApproval.member_name }}</p>
                    </div>
                    <button id="approval-preview-close" type="button" class="close" aria-label="Tutup pratinjau" @click="closeApprovalPreview">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div v-if="previewLoading" class="sr-only" role="status" aria-live="polite">Memuat pratinjau surat…</div>
                    <iframe v-if="previewUrl" id="approval-preview-frame" class="approval-preview-frame"
                        :src="previewUrl" title="Pratinjau surat kuasa yang disetujui" @load="approvalPreviewLoaded"></iframe>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <span class="small text-muted d-none d-sm-inline">Isi dan tanda tangan mengikuti snapshot persetujuan.</span>
                    <div class="d-flex" style="gap:.5rem">
                        <button type="button" class="btn btn-primary" data-testid="approval-preview-print" @click="printApprovalPreview" :disabled="previewLoading">Cetak surat</button>
                        <button type="button" class="btn btn-outline-secondary" data-testid="approval-preview-close" @click="closeApprovalPreview">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
