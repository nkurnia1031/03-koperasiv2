@extends('Layout.html')

@section('js')
    <script>
        const {
            createApp
        } = Vue

        app = createApp({
            data() {
                return {
                    paket: [],
                    jadwal: [],
                    tabungan: null,
                    mutasi: [],
                    tickets: [],
                    jenisTiket: ['Pembatalan', 'Tambah Orang', 'Upgrade Paket', 'Ganti Jadwal', 'Penarikan Dana', 'Lainnya'],
                    selectedTicket: null,
                    ticketMessages: [],
                    ticketAudits: [],
                    formTicket: {
                        jenis: 'Tambah Orang',
                        judul: '',
                        detail: '',
                        jumlahOrang: 1,
                        idPaketUmroh: '',
                        idJadwalUmroh: '',
                        nominal: '',
                        metodeRefund: '',
                        rekeningRefund: ''
                    },
                    formPesan: {
                        pesan: ''
                    },
                    formApproval: {
                        catatan: ''
                    },
                    selectedPackageId: '',
                    selectedScheduleId: '',
                    selectedDetail: null,
                    tenorBulan: 24,
                    uangMukaManual: 0,
                    jumlahOrang: 1,
                    proses: false,
                    loading: true,
                    message: '',
                    simulationMessage: '',
                    pageMode: '{{ $data['mode'] ?? 'simulasi' }}'
                }
            },
            computed: {
                hasCurrentSavings() {
                    return this.tabungan && ['Aktif', 'Lunas'].includes(this.tabungan.status);
                },
                canRequestSavingsChange() {
                    return this.tabungan && this.tabungan.status == 'Aktif';
                },
                selectedPackage() {
                    return this.paket.find((item) => String(item.idPaketUmroh) == String(this.selectedPackageId)) || null;
                },
                jadwalPaket() {
                    if (!this.selectedPackage) {
                        return [];
                    }

                    return this.jadwal.filter((item) => String(item.idPaketUmroh) == String(this.selectedPackage.idPaketUmroh));
                },
                selectedSchedule() {
                    return this.jadwalPaket.find((item) => String(item.idJadwalUmroh) == String(this.selectedScheduleId)) || null;
                },
                hargaSimulasi() {
                    if (this.selectedSchedule) {
                        return parseInt(this.selectedSchedule.hargaFinal || this.selectedSchedule.hargaPaket || 0);
                    }

                    if (this.selectedPackage) {
                        return parseInt(this.selectedPackage.hargaDasar || 0);
                    }

                    return 0;
                },
                uangMukaMinimal() {
                    return parseInt((this.selectedPackage && this.selectedPackage.uangMukaMinimal) || 0);
                },
                jumlahOrangValid() {
                    return Math.max(1, parseInt(this.jumlahOrang || 1));
                },
                targetDanaSimulasi() {
                    return this.hargaSimulasi * this.jumlahOrangValid;
                },
                uangMukaMinimalTotal() {
                    return this.uangMukaMinimal * this.jumlahOrangValid;
                },
                uangMuka() {
                    const manual = parseInt(this.uangMukaManual || 0) || 0;
                    return Math.max(0, manual);
                },
                uangMukaValid() {
                    return this.uangMuka >= this.uangMukaMinimalTotal;
                },
                bulanSimulasi() {
                    if (this.selectedSchedule && this.selectedSchedule.deadlinePelunasan) {
                        const start = moment().startOf('day');
                        const end = moment(this.selectedSchedule.deadlinePelunasan).startOf('day');
                        const days = Math.max(1, end.diff(start, 'days'));
                        return Math.max(1, Math.ceil(days / 30));
                    }

                    return Math.max(1, parseInt(this.tenorBulan || 1));
                },
                sisaDanaSimulasi() {
                    return Math.max(0, this.targetDanaSimulasi - this.uangMuka);
                },
                setoranBulanan() {
                    return Math.ceil(this.sisaDanaSimulasi / this.bulanSimulasi);
                },
                canCommitSimulation() {
                    return !!this.selectedPackage && this.targetDanaSimulasi > 0 && this.setoranBulanan > 0 && this.uangMukaValid;
                },
                simulationStep() {
                    if (!this.selectedPackage) {
                        return 1;
                    }
                    if (this.jadwalPaket.length > 0 && !this.selectedSchedule) {
                        return 2;
                    }
                    if (!this.uangMukaValid) {
                        return 3;
                    }
                    return 4;
                },
                progressStyle() {
                    const persen = this.tabungan ? parseFloat(this.tabungan.persenProgress || 0) : 0;
                    return {
                        width: Math.min(100, Math.max(0, persen)) + '%'
                    };
                }
            },
            mounted() {
                this.GetData();
            },
            methods: {
                GetData() {
                    this.loading = true;
                    axiosInstance.get('TabunganUmroh-Api')
                        .then((res) => {
                            if (res.data.status) {
                                this.paket = res.data.data.paket || [];
                                this.jadwal = res.data.data.jadwal || [];
                                this.tabungan = res.data.data.tabungan || null;
                                this.mutasi = res.data.data.mutasi || [];
                                this.tickets = res.data.data.tickets || [];
                                this.jenisTiket = res.data.data.jenisTiket || this.jenisTiket;
                                this.message = '';

                                if (!this.selectedPackageId && this.paket.length === 1) {
                                    this.pilihPaket(this.paket[0], false);
                                }
                            } else {
                                this.message = res.data.message || 'Data belum tersedia.';
                            }
                        })
                        .catch((err) => {
                            this.message = 'Data Tabungan Umroh belum bisa dimuat.';
                            console.log(err);
                        })
                        .finally(() => {
                            this.loading = false;
                        });
                },
                pilihPaket(paket, focus = true) {
                    if (!paket) {
                        return;
                    }

                    this.selectedPackageId = paket.idPaketUmroh;
                    this.uangMukaManual = parseInt(paket.uangMukaMinimal || 0) * this.jumlahOrangValid;
                    this.selectedScheduleId = '';

                    if (focus) {
                        this.simulationMessage = 'Paket terpilih. Lengkapi data simulasi di panel ini.';
                        this.focusSimulator();
                    }
                },
                pilihJadwal() {
                    if (!this.selectedPackage) {
                        return;
                    }

                    if (!this.jadwalPaket.find((item) => String(item.idJadwalUmroh) == String(this.selectedScheduleId))) {
                        this.selectedScheduleId = '';
                    }

                    this.simulationMessage = this.selectedSchedule
                        ? 'Jadwal terpilih. Estimasi menyesuaikan deadline pelunasan.'
                        : 'Jadwal belum dipilih. Anda dapat memakai tenor menabung manual.';
                },
                komitPaket() {
                    if (!this.selectedPackage || this.setoranBulanan <= 0) {
                        this.toast('Pilih paket dan pastikan simulasi tabungan sudah valid.', 'warning');
                        return;
                    }

                    if (!this.uangMukaValid) {
                        this.toast('Uang muka belum memenuhi minimum ' + this.rupiah(this.uangMukaMinimalTotal) + '.', 'warning');
                        return;
                    }

                    if (!confirm('Pilih paket ini dan simpan sebagai rencana Tabungan Umroh?')) {
                        return;
                    }

                    const formData = new FormData();
                    formData.append('idPaketUmroh', this.selectedPackage.idPaketUmroh);
                    formData.append('idJadwalUmroh', this.selectedScheduleId || '');
                    formData.append('targetDana', this.targetDanaSimulasi);
                    formData.append('jumlahOrang', this.jumlahOrangValid);
                    formData.append('uangMuka', this.uangMuka);
                    formData.append('setoranRencanaBulanan', this.setoranBulanan);
                    formData.append('tenorBulan', this.bulanSimulasi);

                    this.proses = true;
                    axiosInstance.post('TabunganUmroh-Komit', formData)
                        .then((res) => {
                            if (res.data.status) {
                                this.toast(res.data.message, 'success');
                                window.location.href = 'TabunganUmroh-Progres';
                            } else {
                                this.toast(res.data.message || 'Data belum bisa disimpan.', 'warning');
                            }
                        })
                        .catch((err) => {
                            this.toast('Komitmen tabungan belum bisa disimpan.', 'danger');
                            console.log(err);
                        })
                        .finally(() => {
                            this.proses = false;
                        });
                },

                openTicketModal(jenis = 'Tambah Orang') {
                    if (!this.tabungan) {
                        this.toast('Tabungan aktif belum tersedia.', 'warning');
                        return;
                    }

                    this.formTicket = {
                        jenis: jenis,
                        judul: jenis + ' Tabungan Umroh',
                        detail: '',
                        jumlahOrang: this.tabungan.jumlahOrang || 1,
                        idPaketUmroh: this.tabungan.idPaketUmroh || '',
                        idJadwalUmroh: this.tabungan.idJadwalUmroh || '',
                        nominal: '',
                        metodeRefund: '',
                        rekeningRefund: ''
                    };

                    $('#modalTiketUmroh').modal('show');
                    this.$nextTick(() => {
                        setTimeout(() => {
                            this.initSummernote('#memberTicketDetail', (code) => this.formTicket.detail = code, 180);
                            this.setSummernote('#memberTicketDetail', '');
                        }, 250);
                    });
                },
                submitTicket() {
                    this.formTicket.detail = this.getSummernote('#memberTicketDetail');
                    if (!this.formTicket.detail || this.plainText(this.formTicket.detail) == '') {
                        this.toast('Detail request wajib diisi.', 'warning');
                        return;
                    }

                    const formData = new FormData();
                    Object.keys(this.formTicket).forEach((key) => {
                        formData.append(key, this.formTicket[key] || '');
                    });

                    this.proses = true;
                    axiosInstance.post('TabunganUmroh-Tiket', formData)
                        .then((res) => {
                            if (res.data.status) {
                                this.toast(res.data.message, 'success');
                                $('#modalTiketUmroh').modal('hide');
                                this.GetData();
                            } else {
                                this.toast(res.data.message || 'Tiket belum bisa dikirim.', 'warning');
                            }
                        })
                        .catch((err) => {
                            this.toast('Tiket belum bisa dikirim.', 'danger');
                            console.log(err);
                        })
                        .finally(() => {
                            this.proses = false;
                        });
                },
                openTicketDetail(ticket) {
                    this.selectedTicket = ticket;
                    this.ticketMessages = [];
                    this.ticketAudits = [];
                    $('#modalDetailTiketUmroh').modal('show');
                    this.loadTicketDetail(ticket.idTiketUmroh);
                },
                loadTicketDetail(idTiketUmroh) {
                    axiosInstance.get('TabunganUmroh-Tiket-Detail?idTiketUmroh=' + idTiketUmroh)
                        .then((res) => {
                            if (res.data.status) {
                                this.selectedTicket = res.data.data.ticket;
                                this.ticketMessages = res.data.data.messages || [];
                                this.ticketAudits = res.data.data.audits || [];
                                this.formPesan.pesan = '';
                                this.$nextTick(() => {
                                    setTimeout(() => {
                                        this.initSummernote('#memberTicketReply', (code) => this.formPesan.pesan = code, 130);
                                        this.setSummernote('#memberTicketReply', '');
                                    }, 250);
                                });
                            } else {
                                this.toast(res.data.message || 'Detail tiket belum bisa dimuat.', 'warning');
                            }
                        })
                        .catch((err) => {
                            this.toast('Detail tiket belum bisa dimuat.', 'danger');
                            console.log(err);
                        });
                },
                ticketPayload(ticket = this.selectedTicket) {
                    if (!ticket || !ticket.payload) {
                        return {};
                    }
                    if (typeof ticket.payload === 'object') {
                        return ticket.payload;
                    }
                    try {
                        return JSON.parse(ticket.payload || '{}') || {};
                    } catch (e) {
                        return {};
                    }
                },
                ticketProposal() {
                    const payload = this.ticketPayload();
                    return payload.proposal || {};
                },
                canApproveTicket() {
                    return this.selectedTicket && this.selectedTicket.status == 'Menunggu Persetujuan Anggota';
                },
                proposalActionLabel(aksi) {
                    const map = {
                        refund_batal: 'Batalkan dan refund dana',
                        batal_endap: 'Batalkan dan dana diendapkan',
                        ubah_rencana: 'Ubah rencana tabungan',
                        penarikan: 'Penarikan dana'
                    };
                    return map[aksi] || aksi || '-';
                },
                auditBadge(item) {
                    if (item.keputusan == 'Setuju') {
                        return 'badge-success';
                    }
                    if (item.keputusan == 'Tolak') {
                        return 'badge-danger';
                    }
                    return 'badge-secondary';
                },
                submitTicketApproval(keputusan) {
                    if (!this.selectedTicket) {
                        return;
                    }
                    if (keputusan == 'tolak' && !confirm('Tolak proposal tiket ini?')) {
                        return;
                    }

                    const formData = new FormData();
                    formData.append('idTiketUmroh', this.selectedTicket.idTiketUmroh);
                    formData.append('keputusan', keputusan);
                    formData.append('catatan', this.formApproval.catatan || '');

                    this.proses = true;
                    axiosInstance.post('TabunganUmroh-Tiket-Approval', formData)
                        .then((res) => {
                            if (res.data.status) {
                                this.toast(res.data.message, 'success');
                                this.loadTicketDetail(this.selectedTicket.idTiketUmroh);
                                this.GetData();
                                this.formApproval.catatan = '';
                            } else {
                                this.toast(res.data.message || 'Keputusan tiket belum bisa disimpan.', 'warning');
                            }
                        })
                        .catch((err) => {
                            this.toast('Keputusan tiket belum bisa disimpan.', 'danger');
                            console.log(err);
                        })
                        .finally(() => {
                            this.proses = false;
                        });
                },
                submitTicketMessage() {
                    if (!this.selectedTicket) {
                        return;
                    }

                    this.formPesan.pesan = this.getSummernote('#memberTicketReply');
                    if (!this.formPesan.pesan || this.plainText(this.formPesan.pesan) == '') {
                        this.toast('Pesan wajib diisi.', 'warning');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('idTiketUmroh', this.selectedTicket.idTiketUmroh);
                    formData.append('pesan', this.formPesan.pesan);

                    this.proses = true;
                    axiosInstance.post('TabunganUmroh-Tiket-Pesan', formData)
                        .then((res) => {
                            if (res.data.status) {
                                this.toast(res.data.message, 'success');
                                this.loadTicketDetail(this.selectedTicket.idTiketUmroh);
                                this.GetData();
                            } else {
                                this.toast(res.data.message || 'Pesan belum bisa dikirim.', 'warning');
                            }
                        })
                        .catch((err) => {
                            this.toast('Pesan belum bisa dikirim.', 'danger');
                            console.log(err);
                        })
                        .finally(() => {
                            this.proses = false;
                        });
                },
                initSummernote(selector, onChange, height = 150) {
                    const el = $(selector);
                    if (!el.length) {
                        return;
                    }

                    if (!el.next('.note-editor').length) {
                        el.summernote({
                            height: height,
                            toolbar: [
                                ['style', ['bold', 'italic', 'underline', 'clear']],
                                ['para', ['ul', 'ol', 'paragraph']],
                                ['insert', ['link']],
                                ['view', ['codeview']]
                            ],
                            callbacks: {
                                onChange: function(contents) {
                                    onChange(contents);
                                }
                            }
                        });
                    }
                },
                setSummernote(selector, value) {
                    const el = $(selector);
                    if (el.length && el.next('.note-editor').length) {
                        el.summernote('code', value || '');
                    }
                },
                getSummernote(selector) {
                    const el = $(selector);
                    if (el.length && el.next('.note-editor').length) {
                        return el.summernote('code');
                    }
                    return el.val() || '';
                },
                syncJumlahOrang() {
                    this.jumlahOrang = this.jumlahOrangValid;
                    if (this.uangMukaManual < this.uangMukaMinimalTotal) {
                        this.uangMukaManual = this.uangMukaMinimalTotal;
                    }
                },
                toast(message, type = 'info') {
                    new Toast({
                        message: message,
                        type: type
                    });
                },
                rupiah(number) {
                    if (number == null || number === '') {
                        return '-';
                    }

                    return 'Rp. ' + uang(parseInt(number || 0));
                },
                tanggal(date) {
                    if (!date) {
                        return '-';
                    }

                    return moment(date).format('DD MMMM YYYY');
                },
                tanggalJam(date) {
                    if (!date) {
                        return '-';
                    }

                    return moment(date).format('DD MMM YYYY HH:mm:ss');
                },
                plainText(value) {
                    if (!value) {
                        return '';
                    }

                    const div = document.createElement('div');
                    div.innerHTML = value;
                    return (div.textContent || div.innerText || '').trim();
                },
                shortText(value, limit = 120) {
                    const text = this.plainText(value).replace(/\s+/g, ' ');
                    if (!text) {
                        return 'Fasilitas akan mengikuti paket dan jadwal keberangkatan yang dipilih.';
                    }

                    if (text.length <= limit) {
                        return text;
                    }

                    return text.substring(0, limit).trim() + '...';
                },
                showDetail(paket) {
                    this.selectedDetail = paket;
                    $('#modalDetailPaketAnggota').modal('show');
                },
                jadwalUntukPaket(paket) {
                    if (!paket) {
                        return [];
                    }

                    return this.jadwal.filter((item) => String(item.idPaketUmroh) == String(paket.idPaketUmroh));
                },
                gambarUrl(gambar) {
                    if (!gambar) {
                        return '';
                    }

                    return 'upload/' + gambar;
                },
                brosurUrl(paket) {
                    if (!paket || !paket.idPaketUmroh || !paket.brosur) {
                        return '#';
                    }

                    return 'PaketUmroh-Brosur?key=' + paket.idPaketUmroh;
                },
                focusSimulator() {
                    this.$nextTick(() => {
                        const simulator = document.getElementById('umroh-simulator');
                        if (simulator) {
                            simulator.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    });
                },
                badgeTicket(status) {
                    if (status == 'Menunggu Review' || status == 'Butuh Info Anggota' || status == 'Menunggu Persetujuan Anggota' || status == 'Menunggu Persetujuan Admin') {
                        return 'badge-warning';
                    }
                    if (status == 'Disetujui' || status == 'Diproses') {
                        return 'badge-info';
                    }
                    if (status == 'Selesai') {
                        return 'badge-success';
                    }
                    if (status == 'Ditolak') {
                        return 'badge-danger';
                    }
                    return 'badge-secondary';
                },
                badgeStatus(status) {
                    if (status == 'Aktif') {
                        return 'badge-info';
                    }
                    if (status == 'Lunas' || status == 'Berangkat') {
                        return 'badge-success';
                    }
                    if (status == 'Batal') {
                        return 'badge-danger';
                    }
                    return 'badge-secondary';
                }
            }
        }).mount('#app')
    </script>
@endsection

@section('css')
    <style>
        .umroh-member-page {
            color: #25324b;
        }

        .umroh-shell {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(340px, 0.9fr);
            gap: 1rem;
            align-items: start;
        }

        .umroh-section {
            background: #ffffff;
            border: 1px solid #e5e9f2;
            border-radius: 8px;
            box-shadow: 0 8px 22px rgba(31, 45, 61, 0.06);
        }

        .umroh-section-header {
            padding: 1rem 1.1rem;
            border-bottom: 1px solid #edf0f5;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
        }

        .umroh-section-body {
            padding: 1.1rem;
        }

        .umroh-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: .9rem;
        }

        .umroh-package-card {
            border: 1px solid #e5e9f2;
            border-radius: 8px;
            overflow: hidden;
            background: #ffffff;
            transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
            min-height: 100%;
        }

        .umroh-package-card.active {
            border-color: #19a974;
            box-shadow: 0 10px 26px rgba(25, 169, 116, .14);
            transform: translateY(-1px);
        }

        .umroh-selected-label {
            color: #117a52;
            font-size: .78rem;
            font-weight: 600;
        }

        .umroh-package-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
        }

        .umroh-package-actions .btn {
            flex: 1 1 auto;
            min-width: 92px;
        }

        .umroh-package-media {
            height: 128px;
            background: linear-gradient(135deg, #eef7f3, #f6f8fb);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .umroh-package-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .umroh-package-media i {
            font-size: 2.5rem;
            color: #19a974;
        }

        .umroh-package-body {
            padding: .95rem;
        }

        .umroh-package-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .55rem;
            margin: .8rem 0;
        }

        .umroh-mini-stat {
            background: #f7f9fc;
            border-radius: 7px;
            padding: .6rem;
        }

        .umroh-mini-stat small {
            display: block;
            color: #6b7485;
            margin-bottom: .15rem;
        }

        .umroh-mini-stat strong {
            display: block;
            font-size: .9rem;
            color: #25324b;
        }

        .umroh-simulator {
            position: sticky;
            top: 1rem;
        }

        .umroh-simulation-alert {
            border-left: 4px solid #19a974;
        }

        .umroh-step-list {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
        }

        .umroh-step-list span {
            color: #7b8494;
            font-size: .74rem;
            padding: .3rem .45rem;
            border-radius: 999px;
            background: #f3f5f8;
        }

        .umroh-step-list span.active {
            color: #117a52;
            background: #eaf8f2;
            font-weight: 600;
        }

        .umroh-step-list span.current {
            box-shadow: 0 0 0 2px rgba(25, 169, 116, .18);
        }

        .umroh-step-list b {
            display: inline-flex;
            width: 18px;
            height: 18px;
            align-items: center;
            justify-content: center;
            margin-right: .2rem;
            border-radius: 50%;
            background: #dfe6ef;
            color: #4b5563;
        }

        .umroh-step-list .active b {
            background: #19a974;
            color: #fff;
        }

        .umroh-live-summary {
            padding: .85rem 1rem;
            border: 1px solid #b8ead6;
            border-radius: 8px;
            background: linear-gradient(135deg, #eaf8f2, #f4fbff);
        }

        .umroh-live-summary small,
        .umroh-live-summary strong,
        .umroh-live-summary span {
            display: block;
        }

        .umroh-mini-stat:nth-child(1) strong,
        .umroh-mini-stat:nth-child(2) strong {
            white-space: nowrap;
            font-size: .92rem;
        }

        .umroh-live-summary small {
            color: #527066;
        }

        .umroh-live-summary strong {
            margin: .1rem 0;
            color: #117a52;
            font-size: 1.35rem;
        }

        .umroh-live-summary span {
            color: #6b7485;
            font-size: .78rem;
        }

        .umroh-detail-hero {
            display: grid;
            grid-template-columns: minmax(220px, .8fr) minmax(0, 1.2fr);
            gap: 1rem;
        }

        .umroh-detail-media {
            min-height: 230px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: linear-gradient(135deg, #eef7f3, #f6f8fb);
            color: #19a974;
            font-size: 3rem;
        }

        .umroh-detail-media img {
            width: 100%;
            height: 100%;
            min-height: 230px;
            object-fit: cover;
        }

        .umroh-detail-summary,
        .umroh-detail-richtext,
        .umroh-detail-facilities {
            border: 1px solid #e5e9f2;
            border-radius: 8px;
            padding: 1rem;
            background: #fff;
        }

        .umroh-detail-price-grid,
        .umroh-detail-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .65rem;
        }

        .umroh-detail-price,
        .umroh-detail-info {
            padding: .7rem;
            border: 1px solid #dff3e9;
            border-radius: 7px;
            background: #f7fbf9;
        }

        .umroh-detail-price small,
        .umroh-detail-info small {
            display: block;
            color: #6b7485;
            margin-bottom: .1rem;
        }

        .umroh-detail-price strong {
            color: #117a52;
        }

        .umroh-detail-richtext,
        .umroh-detail-facilities {
            min-height: 100px;
            overflow-wrap: anywhere;
        }

        .umroh-detail-richtext img {
            max-width: 100%;
            height: auto;
        }

        .umroh-result-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .7rem;
        }

        .umroh-result {
            background: #f7f9fc;
            border: 1px solid #edf0f5;
            border-radius: 8px;
            padding: .85rem;
        }

        .umroh-result strong {
            display: block;
            font-size: 1.05rem;
            color: #162033;
        }

        .umroh-result.highlight {
            grid-column: 1 / -1;
            background: #eaf8f2;
            border-color: #b8ead6;
        }

        .umroh-result.highlight strong {
            font-size: 1.45rem;
            color: #117a52;
        }

        .umroh-progress-hero {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(260px, .6fr);
            gap: 1rem;
        }

        .umroh-progress-bar {
            height: 16px;
            background: #edf0f5;
            border-radius: 999px;
            overflow: hidden;
        }

        .umroh-progress-bar span {
            display: block;
            height: 100%;
            background: linear-gradient(90deg, #19a974, #3aa7ff);
        }

        .umroh-history-table th,
        .umroh-history-table td {
            vertical-align: middle;
        }


        .umroh-ticket-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: .75rem;
        }

        .umroh-ticket-card {
            border: 1px solid #e5e9f2;
            border-radius: 8px;
            padding: .85rem;
            background: #fff;
            cursor: pointer;
        }

        .umroh-message {
            border: 1px solid #edf0f5;
            border-radius: 8px;
            padding: .8rem;
            margin-bottom: .7rem;
            background: #fff;
        }

        .umroh-message.admin {
            background: #f4fbff;
            border-color: #cfefff;
        }

        .umroh-message-body img {
            max-width: 100%;
            height: auto;
        }

        .umroh-audit-list {
            border-left: 2px solid #dfe6ef;
            margin-left: .45rem;
            padding-left: 1.1rem;
        }

        .umroh-audit-item {
            position: relative;
            border: 1px solid #e5e9f2;
            border-radius: 8px;
            padding: .8rem;
            margin-bottom: .75rem;
            background: #f9fafc;
        }

        .umroh-audit-item::before {
            content: '';
            position: absolute;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #28a745;
            border: 2px solid #fff;
            left: -1.45rem;
            top: 1rem;
            box-shadow: 0 0 0 2px #dfe6ef;
        }

        .umroh-audit-meta {
            display: grid;
            grid-template-columns: minmax(130px, .7fr) minmax(130px, .8fr) minmax(0, 1.8fr);
            gap: .55rem;
            margin-top: .65rem;
            font-size: .75rem;
            color: #6b7485;
        }

        .umroh-audit-meta strong {
            display: block;
            color: #3f4858;
            margin-bottom: .1rem;
        }

        .umroh-audit-device {
            overflow-wrap: anywhere;
        }

        @media (max-width: 992px) {
            .umroh-shell,
            .umroh-progress-hero,
            .umroh-detail-hero {
                grid-template-columns: 1fr;
            }

            .umroh-simulator {
                position: static;
            }

            .umroh-audit-meta {
                grid-template-columns: 1fr;
            }

            .umroh-simulator {
                scroll-margin-top: 1rem;
            }
        }

        @media (max-width: 576px) {
            .umroh-detail-price-grid,
            .umroh-detail-info-grid {
                grid-template-columns: 1fr;
            }

            .umroh-package-actions .btn {
                flex-basis: 100%;
            }
        }
    </style>
@endsection

@section('isi')
    <div id="app" class="umroh-member-page">
        <div v-if="message" class="alert alert-warning">
            @{{ message }}
        </div>

        <div v-if="loading" class="text-center py-5">
            <div class="spinner-border text-info mb-3" role="status"></div>
            <div class="text-muted">Memuat Tabungan Umroh...</div>
        </div>

        <template v-else>
            <div v-if="pageMode == 'progress' && !tabungan" class="alert alert-info">
                Belum ada paket Tabungan Umroh aktif. Silakan mulai dari simulasi paket terlebih dahulu.
                <a href="TabunganUmroh" class="btn btn-sm btn-success ml-2">Mulai Simulasi</a>
            </div>

            <div v-if="tabungan" class="umroh-section mb-4">
                <div class="umroh-section-header">
                    <div>
                        <h5 class="font-weight-bold mb-1">Progress Tabungan Umroh</h5>
                        <div class="text-muted small">@{{ tabungan.namaPaket }} - mulai @{{ tanggal(tabungan.tanggalMulai) }}</div>
                    </div>
                    <div class="text-right">
                        <span :class="'badge px-3 py-2 mb-2 ' + badgeStatus(tabungan.status)">@{{ tabungan.status }}</span>
                        <div>
                            <button v-if="canRequestSavingsChange" type="button" class="btn btn-sm btn-outline-info" v-on:click="openTicketModal('Tambah Orang')">
                                <i class="fas fa-ticket-alt mr-1"></i> Ajukan Request
                            </button>
                        </div>
                    </div>
                </div>
                <div class="umroh-section-body">
                    <div class="umroh-progress-hero">
                        <div>
                            <div class="d-flex justify-content-between align-items-end mb-2">
                                <div>
                                    <small class="text-muted d-block">Total tabungan terkumpul</small>
                                    <h3 class="font-weight-bold mb-0">@{{ rupiah(tabungan.totalSetoran) }}</h3>
                                </div>
                                <strong>@{{ tabungan.persenProgress }}%</strong>
                            </div>
                            <div class="umroh-progress-bar mb-3">
                                <span :style="progressStyle"></span>
                            </div>
                            <div class="umroh-result-grid">
                                <div class="umroh-result">
                                    <small class="text-muted">Target dana</small>
                                    <strong>@{{ rupiah(tabungan.targetDana) }}</strong>
                                </div>
                                <div class="umroh-result">
                                    <small class="text-muted">Jumlah orang</small>
                                    <strong>@{{ tabungan.jumlahOrang || 1 }} orang</strong>
                                </div>
                                <div class="umroh-result">
                                    <small class="text-muted">Sisa target</small>
                                    <strong>@{{ rupiah(tabungan.sisaTarget) }}</strong>
                                </div>
                                <div class="umroh-result">
                                    <small class="text-muted">Rencana setoran/bulan</small>
                                    <strong>@{{ rupiah(tabungan.setoranRencanaBulanan) }}</strong>
                                </div>
                                <div class="umroh-result">
                                    <small class="text-muted">Uang muka</small>
                                    <strong>@{{ rupiah(tabungan.uangMuka) }}</strong>
                                </div>
                            </div>
                        </div>
                        <div class="umroh-section border-0 shadow-none bg-light">
                            <div class="umroh-section-body">
                                <h6 class="font-weight-bold mb-3">Rencana Keberangkatan</h6>
                                <div class="mb-2">
                                    <small class="text-muted d-block">PPIU</small>
                                    <strong>@{{ tabungan.namaPpiu || '-' }}</strong>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted d-block">Tanggal berangkat</small>
                                    <strong>@{{ tanggal(tabungan.tanggalBerangkat) }}</strong>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted d-block">Deadline pelunasan</small>
                                    <strong>@{{ tanggal(tabungan.deadlinePelunasan) }}</strong>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Hotel / Maskapai</small>
                                    <strong>@{{ tabungan.hotelMakkah || '-' }} / @{{ tabungan.maskapai || '-' }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="pageMode != 'progress'" class="umroh-shell">
                <div class="umroh-section">
                    <div class="umroh-section-header">
                        <div>
                            <h5 class="font-weight-bold mb-1">Paket Tersedia</h5>
                            <div class="text-muted small">Pilih salah satu paket untuk melihat simulasi setoran.</div>
                        </div>
                        <span class="badge badge-info px-3 py-2">@{{ paket.length }} Paket</span>
                    </div>
                    <div class="umroh-section-body">
                        <div v-if="paket.length == 0" class="text-center text-muted py-4">
                            Belum ada paket umroh aktif.
                        </div>

                        <div v-else class="umroh-card-grid">
                            <div v-for="item in paket" :key="item.idPaketUmroh"
                                :class="'umroh-package-card ' + (selectedPackageId == item.idPaketUmroh ? 'active' : '')">
                                <div class="umroh-package-media">
                                    <img v-if="item.gambar" :src="gambarUrl(item.gambar)" :alt="'Cover ' + item.namaPaket">
                                    <i v-else class="fas fa-kaaba"></i>
                                </div>
                                <div class="umroh-package-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <small class="text-muted">@{{ item.kodePaket }} - @{{ item.jenisPaket }}</small>
                                            <h6 class="font-weight-bold mb-0">@{{ item.namaPaket }}</h6>
                                        </div>
                                        <span class="badge badge-light">@{{ item.durasiHari }} hari</span>
                                    </div>
                                    <div class="text-muted small mb-2">@{{ shortText(item.fasilitas) }}</div>
                                    <div class="umroh-package-meta">
                                        <div class="umroh-mini-stat">
                                            <small>Harga mulai</small>
                                            <strong>@{{ rupiah(item.hargaDasar) }}</strong>
                                        </div>
                                        <div class="umroh-mini-stat">
                                            <small>Uang muka</small>
                                            <strong>@{{ rupiah(item.uangMukaMinimal) }}</strong>
                                        </div>
                                        <div class="umroh-mini-stat">
                                            <small>Hotel</small>
                                            <strong>@{{ item.hotelMakkah || item.hotelMadinah || '-' }}</strong>
                                        </div>
                                        <div class="umroh-mini-stat">
                                            <small>Maskapai</small>
                                            <strong>@{{ item.maskapai || '-' }}</strong>
                                        </div>
                                    </div>
                                    <div v-if="selectedPackageId == item.idPaketUmroh" class="umroh-selected-label mb-2">
                                        <i class="fas fa-check-circle mr-1"></i> Paket terpilih untuk simulasi
                                    </div>
                                    <div class="umroh-package-actions">
                                        <button type="button" class="btn btn-sm btn-outline-info" @click="showDetail(item)">
                                            <i class="fas fa-info-circle mr-1"></i> Detail
                                        </button>
                                        <a v-if="item.brosur" :href="brosurUrl(item)" class="btn btn-sm btn-outline-danger"
                                            title="Unduh brosur PDF">
                                            <i class="fas fa-file-pdf mr-1"></i> Brosur
                                        </a>
                                        <button v-else type="button" disabled class="btn btn-sm btn-outline-secondary"
                                            title="Brosur belum tersedia">
                                            <i class="fas fa-file-pdf mr-1"></i> Brosur belum tersedia
                                        </button>
                                        <button type="button" class="btn btn-sm btn-success" @click="pilihPaket(item)">
                                            <i class="fas fa-calculator mr-1"></i> Simulasikan
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="umroh-simulator" class="umroh-section umroh-simulator">
                    <div class="umroh-section-header">
                        <div>
                            <h5 class="font-weight-bold mb-1">Simulasi Tabungan</h5>
                            <div class="text-muted small">Hitung kebutuhan setoran bulanan sebelum memilih paket.</div>
                        </div>
                        <i class="fas fa-calculator text-success"></i>
                    </div>
                    <div class="umroh-section-body">
                        <div v-if="simulationMessage" class="alert alert-success umroh-simulation-alert">
                            <i class="fas fa-check-circle mr-1"></i> @{{ simulationMessage }}
                        </div>
                        <div v-if="!selectedPackage" class="text-muted text-center py-4">
                            <i class="fas fa-hand-pointer text-info mr-1"></i>
                            Pilih tombol <strong>Simulasikan</strong> pada salah satu paket untuk mulai.
                        </div>

                        <template v-else>
                            <div class="umroh-step-list mb-3" aria-label="Tahapan simulasi">
                                <span :class="{active: simulationStep >= 1, current: simulationStep == 1}"><b>1</b> Paket</span>
                                <span :class="{active: simulationStep >= 2, current: simulationStep == 2}"><b>2</b> Jadwal</span>
                                <span :class="{active: simulationStep >= 3, current: simulationStep == 3}"><b>3</b> Data jamaah</span>
                                <span :class="{active: simulationStep >= 4, current: simulationStep == 4}"><b>4</b> Hasil</span>
                            </div>
                            <div class="form-group">
                                <label class="small text-muted mb-1">Paket</label>
                                <select class="form-control" v-model="selectedPackageId" @change="pilihPaket(selectedPackage)">
                                    <option v-for="item in paket" :value="item.idPaketUmroh">
                                        @{{ item.namaPaket }} - @{{ rupiah(item.hargaDasar) }}
                                    </option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="small text-muted mb-1">Jadwal Keberangkatan</label>
                                <select class="form-control" v-model="selectedScheduleId" @change="pilihJadwal">
                                    <option value="">Belum pilih jadwal</option>
                                    <option v-for="item in jadwalPaket" :value="item.idJadwalUmroh">
                                        @{{ tanggal(item.tanggalBerangkat) }} - @{{ rupiah(item.hargaFinal) }}
                                    </option>
                                </select>
                                <small v-if="jadwalPaket.length == 0" class="text-warning d-block mt-1">
                                    Belum ada jadwal keberangkatan. Gunakan tenor menabung manual.
                                </small>
                                <small v-if="selectedSchedule" class="text-muted">
                                    Deadline pelunasan: @{{ tanggal(selectedSchedule.deadlinePelunasan) }}
                                </small>
                            </div>

                            <div class="form-group">
                                <label class="small text-muted mb-1">Jumlah Orang</label>
                                <input type="number" min="1" max="20" class="form-control" v-model.number="jumlahOrang" v-on:input="syncJumlahOrang" v-on:change="syncJumlahOrang">
                                <small class="text-muted">Target dan uang muka dihitung untuk total jamaah.</small>
                            </div>
                            <div class="form-group">
                                <label class="small text-muted mb-1">Uang muka</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                    <input type="number" :min="uangMukaMinimalTotal" :max="targetDanaSimulasi"
                                        class="form-control" v-model.number="uangMukaManual" aria-describedby="uangMukaHelp">
                                </div>
                                <small id="uangMukaHelp" class="text-muted">Minimal total: @{{ rupiah(uangMukaMinimalTotal) }}</small>
                                <small v-if="!uangMukaValid" class="text-danger d-block mt-1">
                                    Uang muka masih kurang @{{ rupiah(Math.max(0, uangMukaMinimalTotal - uangMuka)) }}.
                                </small>
                            </div>

                            <div class="umroh-live-summary mb-3">
                                <small>Estimasi setoran per bulan</small>
                                <strong>@{{ rupiah(setoranBulanan) }}</strong>
                                <span>untuk @{{ jumlahOrangValid }} orang selama sekitar @{{ bulanSimulasi }} bulan</span>
                                <em class="d-block small mt-2 text-muted">Ini adalah perkiraan untuk membantu perencanaan, bukan tagihan atau kontrak pembayaran.</em>
                            </div>

                            <div v-if="!selectedSchedule" class="form-group">
                                <label class="small text-muted mb-1">Rencana menabung</label>
                                <div class="d-flex align-items-center">
                                    <input type="range" min="1" max="60" class="custom-range mr-3" v-model.number="tenorBulan">
                                    <input type="number" min="1" max="60" class="form-control" style="max-width: 90px"
                                        v-model.number="tenorBulan">
                                </div>
                                <small class="text-muted">Jika jadwal dipilih, durasi mengikuti deadline pelunasan.</small>
                            </div>

                            <div class="umroh-result-grid mb-3">
                                <div class="umroh-result">
                                    <small class="text-muted">Target biaya</small>
                                    <strong>@{{ rupiah(targetDanaSimulasi) }}</strong>
                                </div>
                                <div class="umroh-result">
                                    <small class="text-muted">Jumlah jamaah</small>
                                    <strong>@{{ jumlahOrangValid }} orang</strong>
                                </div>
                                <div class="umroh-result">
                                    <small class="text-muted">Durasi menabung</small>
                                    <strong>@{{ bulanSimulasi }} bulan</strong>
                                </div>
                                <div class="umroh-result">
                                    <small class="text-muted">Sisa setelah uang muka</small>
                                    <strong>@{{ rupiah(sisaDanaSimulasi) }}</strong>
                                </div>
                                <div class="umroh-result">
                                    <small class="text-muted">Uang muka simulasi</small>
                                    <strong>@{{ rupiah(uangMuka) }}</strong>
                                </div>
                                <div class="umroh-result highlight">
                                    <small class="text-muted">Estimasi setoran per bulan</small>
                                    <strong>@{{ rupiah(setoranBulanan) }}</strong>
                                </div>
                            </div>

                            <button v-if="!hasCurrentSavings" type="button" class="btn btn-success btn-block" :disabled="proses || !canCommitSimulation"
                                @click="komitPaket">
                                <i class="fas fa-check mr-1"></i>
                                <span v-if="!proses">Pilih Paket Ini</span>
                                <span v-else>Menyimpan...</span>
                            </button>
                            <div v-else class="alert alert-info mb-0">
                                Anda masih memiliki tabungan berjalan. Simulasi tetap bisa digunakan untuk membandingkan paket.
                                <a href="TabunganUmroh-Progres" class="btn btn-sm btn-info ml-2">Lihat Progress</a>
                            </div>
                        </template>
                    </div>
                </div>
            </div>


            <div v-if="tabungan" class="umroh-section mt-4">
                <div class="umroh-section-header">
                    <div>
                        <h5 class="font-weight-bold mb-1">Request & Diskusi</h5>
                        <div class="text-muted small">@{{ canRequestSavingsChange ? 'Ajukan perubahan, pembatalan, atau penarikan dana langsung dari aplikasi.' : 'Riwayat tiket tetap tersedia sebagai arsip tabungan.' }}</div>
                    </div>
                    <div v-if="canRequestSavingsChange" class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-danger" v-on:click="openTicketModal('Pembatalan')">Pembatalan</button>
                        <button type="button" class="btn btn-sm btn-outline-info" v-on:click="openTicketModal('Tambah Orang')">Tambah Orang</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" v-on:click="openTicketModal('Upgrade Paket')">Upgrade</button>
                    </div>
                </div>
                <div class="umroh-section-body">
                    <div v-if="tickets.length == 0" class="text-center text-muted py-4">Belum ada tiket request.</div>
                    <div v-else class="umroh-ticket-list">
                        <div class="umroh-ticket-card" v-for="item in tickets" :key="item.idTiketUmroh" v-on:click="openTicketDetail(item)">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <strong>@{{ item.judul }}</strong>
                                <span :class="'badge ' + badgeTicket(item.status)">@{{ item.status }}</span>
                            </div>
                            <div class="small text-muted mb-2">@{{ item.jenis }} - @{{ tanggal(item.created_at) }}</div>
                            <div class="small">@{{ item.jumlahPesan }} pesan</div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="tabungan" class="umroh-section mt-4">
                <div class="umroh-section-header">
                    <div>
                        <h5 class="font-weight-bold mb-1">History Setoran</h5>
                        <div class="text-muted small">Setoran diinput oleh admin dan tampil otomatis di sini.</div>
                    </div>
                    <span class="badge badge-light px-3 py-2">@{{ mutasi.length }} Transaksi</span>
                </div>
                <div class="umroh-section-body">
                    <div v-if="mutasi.length == 0" class="text-center text-muted py-4">
                        Belum ada setoran yang diinput admin.
                    </div>
                    <div v-else class="table-responsive">
                        <table class="table table-sm table-hover umroh-history-table mb-0">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Periode</th>
                                    <th>Tipe</th>
                                    <th class="text-right">Nominal</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in mutasi" :key="item.idMutasiUmroh">
                                    <td>@{{ tanggal(item.tanggal) }}</td>
                                    <td>@{{ item.periodeBulan || '-' }}/@{{ item.periodeTahun || '-' }}</td>
                                    <td>
                                        <span :class="'badge ' + (item.tipe == 'Penarikan' ? 'badge-warning' : 'badge-success')">
                                            @{{ item.tipe }}
                                        </span>
                                    </td>
                                    <td class="text-right font-weight-bold">@{{ rupiah(item.nominal) }}</td>
                                    <td>@{{ item.keterangan || '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </template>

        <div class="modal fade" id="modalDetailPaketAnggota" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
                <div class="modal-content" v-if="selectedDetail">
                    <div class="modal-header align-items-start">
                        <div>
                            <h5 class="modal-title font-weight-bold mb-1">@{{ selectedDetail.namaPaket }}</h5>
                            <div class="text-muted">@{{ selectedDetail.kodePaket || '-' }} · @{{ selectedDetail.jenisPaket || '-' }}</div>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="umroh-detail-hero mb-4">
                            <div class="umroh-detail-media">
                                <img v-if="selectedDetail.gambar" :src="gambarUrl(selectedDetail.gambar)" alt="Cover paket">
                                <i v-else class="fas fa-kaaba"></i>
                            </div>
                            <div class="umroh-detail-summary">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <small class="text-muted d-block">PPIU / Provider</small>
                                        <h5 class="font-weight-bold mb-1">@{{ selectedDetail.namaPpiu || '-' }}</h5>
                                        <div class="text-muted">Izin: @{{ selectedDetail.noIzinPpiu || '-' }}</div>
                                    </div>
                                    <span class="badge badge-success">Tersedia</span>
                                </div>
                                <div class="umroh-detail-price-grid">
                                    <div class="umroh-detail-price">
                                        <small>Harga dasar</small>
                                        <strong>@{{ rupiah(selectedDetail.hargaDasar) }}</strong>
                                    </div>
                                    <div class="umroh-detail-price">
                                        <small>Uang muka minimal</small>
                                        <strong>@{{ rupiah(selectedDetail.uangMukaMinimal) }}</strong>
                                    </div>
                                </div>
                                <div class="umroh-detail-info-grid mt-3">
                                    <div class="umroh-detail-info">
                                        <small>Durasi</small>
                                        <strong>@{{ selectedDetail.durasiHari || 0 }} hari</strong>
                                    </div>
                                    <div class="umroh-detail-info">
                                        <small>Hotel Makkah</small>
                                        <strong>@{{ selectedDetail.hotelMakkah || '-' }}</strong>
                                    </div>
                                    <div class="umroh-detail-info">
                                        <small>Hotel Madinah</small>
                                        <strong>@{{ selectedDetail.hotelMadinah || '-' }}</strong>
                                    </div>
                                    <div class="umroh-detail-info">
                                        <small>Maskapai</small>
                                        <strong>@{{ selectedDetail.maskapai || '-' }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-lg-7 mb-3">
                                <h6 class="font-weight-bold text-info mb-2">Tentang Paket</h6>
                                <div class="umroh-detail-richtext" v-html="selectedDetail.deskripsi || '<span class=\'text-muted\'>Deskripsi belum tersedia.</span>'"></div>
                            </div>
                            <div class="col-lg-5 mb-3">
                                <h6 class="font-weight-bold text-info mb-2">Fasilitas</h6>
                                <pre class="umroh-detail-facilities mb-0">@{{ selectedDetail.fasilitas || 'Fasilitas belum tersedia.' }}</pre>
                            </div>
                        </div>

                        <div>
                            <h6 class="font-weight-bold text-info mb-2">Jadwal Keberangkatan Tersedia</h6>
                            <div v-if="jadwalUntukPaket(selectedDetail).length == 0" class="alert alert-light border">
                                Belum ada jadwal keberangkatan yang tersedia untuk paket ini.
                            </div>
                            <div v-else class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Tanggal Berangkat</th>
                                            <th>Pelunasan</th>
                                            <th>Harga</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="jadwal in jadwalUntukPaket(selectedDetail)" :key="jadwal.idJadwalUmroh">
                                            <td>@{{ tanggal(jadwal.tanggalBerangkat) }}</td>
                                            <td>@{{ tanggal(jadwal.deadlinePelunasan) }}</td>
                                            <td>@{{ rupiah(jadwal.hargaFinal) }}</td>
                                            <td><span class="badge badge-success">@{{ jadwal.status }}</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a v-if="selectedDetail.brosur" :href="brosurUrl(selectedDetail)" class="btn btn-danger btn-sm">
                            <i class="fas fa-download mr-1"></i> Download Brosur PDF
                        </a>
                        <button v-else type="button" disabled class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-file-pdf mr-1"></i> Brosur belum tersedia
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalTiketUmroh" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title font-weight-bold">Ajukan Request Tabungan Umroh</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="small text-muted mb-1">Jenis Request</label>
                                <select class="form-control" v-model="formTicket.jenis">
                                    <option v-for="item in jenisTiket" :value="item">@{{ item }}</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="small text-muted mb-1">Judul</label>
                                <input type="text" class="form-control" v-model="formTicket.judul">
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small text-muted mb-1">Jumlah Orang</label>
                                <input type="number" min="1" class="form-control" v-model.number="formTicket.jumlahOrang">
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small text-muted mb-1">Nominal Refund/Penarikan</label>
                                <input type="text" class="form-control" v-model="formTicket.nominal">
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small text-muted mb-1">Metode Refund</label>
                                <input type="text" class="form-control" v-model="formTicket.metodeRefund" placeholder="Transfer / tunai">
                            </div>
                            <div class="form-group col-12">
                                <label class="small text-muted mb-1">Rekening / Catatan Tujuan Dana</label>
                                <input type="text" class="form-control" v-model="formTicket.rekeningRefund">
                            </div>
                            <div class="form-group col-12">
                                <label class="small text-muted mb-1">Detail Request</label>
                                <textarea id="memberTicketDetail" class="form-control"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-info" :disabled="proses" v-on:click="submitTicket">Kirim Request</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalDetailTiketUmroh" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content" v-if="selectedTicket">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title font-weight-bold">@{{ selectedTicket.judul }}</h5>
                            <div class="text-muted small">@{{ selectedTicket.jenis }} - <span :class="'badge ' + badgeTicket(selectedTicket.status)">@{{ selectedTicket.status }}</span></div>
                        </div>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div v-if="canApproveTicket()" class="alert alert-warning">
                            <div class="font-weight-bold mb-2">Proposal membutuhkan persetujuan Anda</div>
                            <div class="small mb-2">Aksi: <strong>@{{ proposalActionLabel(ticketProposal().aksi) }}</strong></div>
                            <div v-if="ticketProposal().prosesDana" class="small mb-2">Dana: <strong>@{{ ticketProposal().prosesDana }}</strong></div>
                            <div v-if="ticketProposal().nominalRefund" class="small mb-2">Nominal refund: <strong>@{{ rupiah(ticketProposal().nominalRefund) }}</strong></div>
                            <div v-if="ticketProposal().nominalPenarikan" class="small mb-2">Nominal penarikan: <strong>@{{ rupiah(ticketProposal().nominalPenarikan) }}</strong></div>
                            <div v-if="ticketProposal().targetDana" class="small mb-2">Target dana baru: <strong>@{{ rupiah(ticketProposal().targetDana) }}</strong></div>
                            <textarea class="form-control mt-2" rows="2" v-model="formApproval.catatan" placeholder="Catatan persetujuan atau alasan penolakan"></textarea>
                            <div class="d-flex justify-content-end mt-2">
                                <button type="button" class="btn btn-outline-danger btn-sm mr-2" :disabled="proses" v-on:click="submitTicketApproval('tolak')">Tolak</button>
                                <button type="button" class="btn btn-success btn-sm" :disabled="proses" v-on:click="submitTicketApproval('approve')">Setujui Proposal</button>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="font-weight-bold mb-0">Log Persetujuan dan Proses</h6>
                            <span class="badge badge-light">@{{ ticketAudits.length }} aktivitas</span>
                        </div>
                        <div v-if="ticketAudits.length == 0" class="text-muted small border rounded p-3 mb-3">
                            Belum ada keputusan yang tercatat pada tiket ini.
                        </div>
                        <div v-else class="umroh-audit-list mb-4">
                            <div class="umroh-audit-item" v-for="item in ticketAudits" :key="item.idAuditTiketUmroh">
                                <div class="d-flex justify-content-between align-items-start flex-wrap">
                                    <div>
                                        <strong>@{{ item.aksi }}</strong>
                                        <div class="small text-muted">@{{ item.aktorRole }} - @{{ item.aktorNama || '-' }}</div>
                                    </div>
                                    <span :class="'badge ' + auditBadge(item)">@{{ item.keputusan || 'Proses' }}</span>
                                </div>
                                <div v-if="item.statusSebelum || item.statusSesudah" class="small mt-2">
                                    Status: <strong>@{{ item.statusSebelum || 'Awal' }}</strong> &rarr; <strong>@{{ item.statusSesudah || '-' }}</strong>
                                </div>
                                <div v-if="item.catatan" class="small mt-2">@{{ item.catatan }}</div>
                                <div class="umroh-audit-meta">
                                    <div><strong>Tanggal</strong>@{{ tanggalJam(item.created_at) }}</div>
                                    <div><strong>IP / Kota</strong>@{{ item.ip || '-' }} / @{{ item.lokasi || 'Unknown' }}</div>
                                    <div class="umroh-audit-device"><strong>Device</strong>@{{ item.device || 'Unknown' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="umroh-message" v-for="item in ticketMessages" :key="item.idPesanTiketUmroh" :class="item.pengirimRole == 'Admin' ? 'admin' : ''">
                            <div class="d-flex justify-content-between mb-2">
                                <strong>@{{ item.pengirimRole }} - @{{ item.namaPengirim || '-' }}</strong>
                                <small class="text-muted">@{{ tanggal(item.created_at) }}</small>
                            </div>
                            <div class="umroh-message-body" v-html="item.pesan"></div>
                        </div>
                        <div v-if="!['Ditolak','Selesai'].includes(selectedTicket.status)">
                            <label class="small text-muted mb-1">Balas Diskusi</label>
                            <textarea id="memberTicketReply" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                        <button v-if="!['Ditolak','Selesai'].includes(selectedTicket.status)" type="button" class="btn btn-info" :disabled="proses" v-on:click="submitTicketMessage">Kirim Pesan</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
