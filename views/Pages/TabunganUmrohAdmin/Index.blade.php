@extends('Layout.html')

@section('js')
    <script>
        const {
            createApp
        } = Vue

        app = createApp({
            data() {
                return {
                    data: [],
                    mutasi: [],
                    tickets: [],
                    selectedTicket: null,
                    ticketMessages: [],
                    ticketAudits: [],
                    paket: [],
                    jadwal: [],
                    stats: {
                        totalAnggota: 0,
                        totalJamaah: 0,
                        aktif: 0,
                        lunas: 0,
                        targetDana: 0,
                        totalSetoran: 0,
                        tiketTerbuka: 0
                    },
                    request: {
                        q: '',
                        status: ''
                    },
                    statusList: ['Aktif', 'Lunas', 'Berangkat', 'Batal'],
                    selected: null,
                    loading: true,
                    proses: false,
                    formSetoran: {
                        tanggal: moment().format('YYYY-MM-DD'),
                        periodeBulan: parseInt(moment().format('M')),
                        periodeTahun: parseInt(moment().format('YYYY')),
                        tipe: 'Setoran',
                        nominal: '',
                        keterangan: ''
                    },
                    formStatus: {
                        status: 'Aktif',
                        catatan: '',
                        prosesDana: 'Dikembalikan',
                        nominalRefund: '',
                        tanggalRefund: moment().format('YYYY-MM-DD'),
                        metodeRefund: ''
                    },
                    formAdminPesan: {
                        pesan: ''
                    },
                    formProses: {
                        aksi: 'status_only',
                        status: 'Diproses',
                        catatan: '',
                        idPaketUmroh: '',
                        idJadwalUmroh: '',
                        jumlahOrang: 1,
                        targetDana: '',
                        setoranRencanaBulanan: '',
                        nominalRefund: '',
                        tanggalRefund: moment().format('YYYY-MM-DD'),
                        metodeRefund: '',
                        nominalPenarikan: '',
                        tanggalPenarikan: moment().format('YYYY-MM-DD')
                    }
                }
            },
            computed: {
                selectedProgressStyle() {
                    const persen = this.selected ? parseFloat(this.selected.persenProgress || 0) : 0;
                    return {
                        width: Math.min(100, Math.max(0, persen)) + '%'
                    };
                }
            },
            watch: {
                'formProses.idPaketUmroh'() {
                    this.syncRencanaProses();
                },
                'formProses.idJadwalUmroh'() {
                    this.syncRencanaProses();
                },
                'formProses.jumlahOrang'() {
                    this.syncRencanaProses();
                },
                'formSetoran.tipe'() {
                    this.syncDefaultSetoran();
                }
            },
            mounted() {
                this.GetData();
            },
            methods: {
                GetData() {
                    this.loading = true;
                    const params = new URLSearchParams(this.request).toString();
                    axiosInstance.get('TabunganUmrohAdmin-Api?' + params)
                        .then((res) => {
                            if (res.data.status) {
                                this.data = res.data.data.data || [];
                                this.stats = res.data.data.stats || this.stats;
                                this.statusList = res.data.data.statusList || this.statusList;
                                this.paket = res.data.data.paket || [];
                                this.jadwal = res.data.data.jadwal || [];
                                if (this.selected) {
                                    const fresh = this.data.find((item) => item.idTabunganUmroh == this.selected.idTabunganUmroh);
                                    if (fresh) {
                                        this.selected = fresh;
                                    }
                                }
                            } else {
                                this.toast(res.data.message || 'Data belum bisa dimuat.', 'danger');
                            }
                        })
                        .catch((err) => {
                            this.toast('Data tabungan anggota belum bisa dimuat.', 'danger');
                            console.log(err);
                        })
                        .finally(() => {
                            this.loading = false;
                        });
                },
                loadMutasi() {
                    if (!this.selected) {
                        return;
                    }

                    axiosInstance.get('TabunganUmrohAdmin-Mutasi?idTabunganUmroh=' + this.selected.idTabunganUmroh)
                        .then((res) => {
                            if (res.data.status) {
                                this.mutasi = res.data.data || [];
                            } else {
                                this.toast(res.data.message || 'Riwayat belum bisa dimuat.', 'danger');
                            }
                        })
                        .catch((err) => {
                            this.toast('Riwayat setoran belum bisa dimuat.', 'danger');
                            console.log(err);
                        });
                },
                openDetail(item) {
                    this.selected = item;
                    this.formStatus.status = item.status;
                    this.formStatus.catatan = item.catatan || '';
                    this.formStatus.prosesDana = 'Dikembalikan';
                    this.formStatus.nominalRefund = Math.max(0, item.totalSetoran || 0);
                    this.formStatus.tanggalRefund = moment().format('YYYY-MM-DD');
                    this.formStatus.metodeRefund = '';
                    this.selectedTicket = null;
                    this.ticketMessages = [];
                    this.ticketAudits = [];
                    this.resetFormSetoran();
                    this.loadMutasi();
                    this.loadTiket();
                    $('#modalTabunganUmroh').modal('show');
                },
                resetFormSetoran() {
                    this.formSetoran = {
                        tanggal: moment().format('YYYY-MM-DD'),
                        periodeBulan: parseInt(moment().format('M')),
                        periodeTahun: parseInt(moment().format('YYYY')),
                        tipe: 'Setoran',
                        nominal: this.defaultNominalSetoran(),
                        keterangan: ''
                    };
                },
                defaultNominalSetoran() {
                    if (!this.selected) {
                        return '';
                    }

                    const rencana = this.onlyNumber(this.selected.setoranRencanaBulanan || 0);
                    const sisa = Math.max(0, this.onlyNumber(this.selected.sisaTarget || 0));
                    if (this.formSetoran && this.formSetoran.tipe == 'Penarikan') {
                        return Math.max(0, this.onlyNumber(this.selected.totalSetoran || 0));
                    }
                    if (sisa > 0 && rencana > 0) {
                        return Math.min(rencana, sisa);
                    }
                    return rencana || sisa || '';
                },
                syncDefaultSetoran() {
                    if (!this.formSetoran.nominal || this.onlyNumber(this.formSetoran.nominal) <= 0) {
                        this.formSetoran.nominal = this.defaultNominalSetoran();
                    }
                },
                submitSetoran() {
                    if (!this.selected) {
                        return;
                    }

                    const nominal = this.onlyNumber(this.formSetoran.nominal);
                    if (nominal <= 0) {
                        this.toast('Nominal setoran wajib diisi.', 'warning');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('idTabunganUmroh', this.selected.idTabunganUmroh);
                    formData.append('tanggal', this.formSetoran.tanggal);
                    formData.append('periodeBulan', this.formSetoran.periodeBulan);
                    formData.append('periodeTahun', this.formSetoran.periodeTahun);
                    formData.append('tipe', this.formSetoran.tipe);
                    formData.append('nominal', nominal);
                    formData.append('keterangan', this.formSetoran.keterangan);

                    this.proses = true;
                    axiosInstance.post('TabunganUmrohAdmin-Setoran', formData)
                        .then((res) => {
                            if (res.data.status) {
                                this.toast(res.data.message, 'success');
                                this.GetData();
                                this.loadTiket();
                                this.loadMutasi();
                                setTimeout(() => this.resetFormSetoran(), 250);
                            } else {
                                this.toast(res.data.message || 'Setoran belum bisa disimpan.', 'danger');
                            }
                        })
                        .catch((err) => {
                            this.toast('Setoran belum bisa disimpan.', 'danger');
                            console.log(err);
                        })
                        .finally(() => {
                            this.proses = false;
                        });
                },
                updateStatus() {
                    if (!this.selected) {
                        return;
                    }

                    if (this.formStatus.status == 'Batal' && this.hasOpenCancellationTicket()) {
                        this.toast('Masih ada tiket pembatalan yang belum selesai. Selesaikan tiket tersebut terlebih dahulu.', 'warning');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('idTabunganUmroh', this.selected.idTabunganUmroh);
                    formData.append('status', this.formStatus.status);
                    formData.append('catatan', this.formStatus.catatan);
                    formData.append('prosesDana', this.formStatus.prosesDana || 'Dikembalikan');
                    formData.append('nominalRefund', this.onlyNumber(this.formStatus.nominalRefund || 0));
                    formData.append('tanggalRefund', this.formStatus.tanggalRefund || moment().format('YYYY-MM-DD'));
                    formData.append('metodeRefund', this.formStatus.metodeRefund || '');

                    this.proses = true;
                    axiosInstance.post('TabunganUmrohAdmin-Status', formData)
                        .then((res) => {
                            if (res.data.status) {
                                this.toast(res.data.message, 'success');
                                if (this.formStatus.status == 'Batal') {
                                    $('#modalTabunganUmroh').modal('hide');
                                    this.closeTicketProcess();
                                    this.selected = null;
                                    this.mutasi = [];
                                    this.tickets = [];
                                }
                                this.GetData();
                            } else {
                                this.toast(res.data.message || 'Status belum bisa disimpan.', 'danger');
                            }
                        })
                        .catch((err) => {
                            this.toast('Status belum bisa disimpan.', 'danger');
                            console.log(err);
                        })
                        .finally(() => {
                            this.proses = false;
                        });
                },

                loadTiket() {
                    if (!this.selected) {
                        return;
                    }

                    axiosInstance.get('TabunganUmrohAdmin-Tiket?idTabunganUmroh=' + this.selected.idTabunganUmroh)
                        .then((res) => {
                            if (res.data.status) {
                                this.tickets = res.data.data.tickets || [];
                                if (this.hasOpenCancellationTicket() && this.formStatus.status == 'Batal' && this.selected && this.selected.status != 'Batal') {
                                    this.formStatus.status = this.selected.status;
                                }
                                if (this.selectedTicket) {
                                    const freshTicket = this.tickets.find((item) => item.idTiketUmroh == this.selectedTicket.idTiketUmroh);
                                    if (freshTicket) {
                                        this.selectedTicket = freshTicket;
                                    }
                                }
                            } else {
                                this.toast(res.data.message || 'Tiket belum bisa dimuat.', 'danger');
                            }
                        })
                        .catch((err) => {
                            this.toast('Tiket belum bisa dimuat.', 'danger');
                            console.log(err);
                        });
                },
                openTicketDetail(ticket) {
                    this.selectedTicket = ticket;
                    this.ticketMessages = [];
                    this.ticketAudits = [];
                    this.formAdminPesan.pesan = '';
                    this.formProses = {
                        aksi: ticket.jenis == 'Pembatalan' ? 'refund_batal' : 'status_only',
                        status: ticket.status == 'Menunggu Review' ? 'Diproses' : ticket.status,
                        catatan: '',
                        idPaketUmroh: this.selected.idPaketUmroh || '',
                        idJadwalUmroh: this.selected.idJadwalUmroh || '',
                        jumlahOrang: this.selected.jumlahOrang || 1,
                        targetDana: '',
                        setoranRencanaBulanan: '',
                        nominalRefund: Math.max(0, this.selected.totalSetoran || 0),
                        tanggalRefund: moment().format('YYYY-MM-DD'),
                        metodeRefund: '',
                        nominalPenarikan: '',
                        tanggalPenarikan: moment().format('YYYY-MM-DD')
                    };
                    this.syncRencanaProses();
                    this.applyProposalToForm();
                    this.loadTicketDetail(ticket.idTiketUmroh);
                },
                loadTicketDetail(idTiketUmroh) {
                    axiosInstance.get('TabunganUmrohAdmin-Tiket-Detail?idTiketUmroh=' + idTiketUmroh)
                        .then((res) => {
                            if (res.data.status) {
                                this.selectedTicket = res.data.data.ticket;
                                this.ticketMessages = res.data.data.messages || [];
                                this.ticketAudits = res.data.data.audits || [];
                                this.applyProposalToForm();
                                this.$nextTick(() => {
                                    setTimeout(() => {
                                        this.initSummernote('#adminTicketReply', (code) => this.formAdminPesan.pesan = code, 130);
                                        this.setSummernote('#adminTicketReply', '');
                                        this.initSummernote('#adminTicketCatatan', (code) => this.formProses.catatan = code, 150);
                                        this.setSummernote('#adminTicketCatatan', '');
                                    }, 250);
                                });
                            } else {
                                this.toast(res.data.message || 'Detail tiket belum bisa dimuat.', 'danger');
                            }
                        })
                        .catch((err) => {
                            this.toast('Detail tiket belum bisa dimuat.', 'danger');
                            console.log(err);
                        });
                },
                submitAdminTicketMessage() {
                    if (!this.selectedTicket) {
                        return;
                    }

                    this.formAdminPesan.pesan = this.getSummernote('#adminTicketReply');
                    if (!this.formAdminPesan.pesan || this.plainText(this.formAdminPesan.pesan) == '') {
                        this.toast('Pesan admin wajib diisi.', 'warning');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('idTiketUmroh', this.selectedTicket.idTiketUmroh);
                    formData.append('pesan', this.formAdminPesan.pesan);

                    this.proses = true;
                    axiosInstance.post('TabunganUmrohAdmin-Tiket-Pesan', formData)
                        .then((res) => {
                            if (res.data.status) {
                                this.toast(res.data.message, 'success');
                                this.loadTicketDetail(this.selectedTicket.idTiketUmroh);
                                this.loadTiket();
                            } else {
                                this.toast(res.data.message || 'Pesan belum bisa dikirim.', 'danger');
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
                prosesTicket() {
                    if (!this.selectedTicket) {
                        return;
                    }

                    this.formProses.catatan = this.getSummernote('#adminTicketCatatan');
                    const formData = new FormData();
                    formData.append('idTiketUmroh', this.selectedTicket.idTiketUmroh);
                    Object.keys(this.formProses).forEach((key) => {
                        formData.append(key, this.formProses[key] || '');
                    });

                    this.proses = true;
                    axiosInstance.post('TabunganUmrohAdmin-Tiket-Proses', formData)
                        .then((res) => {
                            if (res.data.status) {
                                this.toast(res.data.message, 'success');
                                this.closeTicketProcess();
                                this.loadTiket();
                                this.GetData();
                                this.loadMutasi();
                                setTimeout(() => this.resetFormSetoran(), 250);
                            } else {
                                this.toast(res.data.message || 'Tiket belum bisa diproses.', 'danger');
                            }
                        })
                        .catch((err) => {
                            this.toast('Tiket belum bisa diproses.', 'danger');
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
                plainText(value) {
                    if (!value) {
                        return '';
                    }
                    const div = document.createElement('div');
                    div.innerHTML = value;
                    return (div.textContent || div.innerText || '').trim();
                },

                hasOpenCancellationTicket() {
                    return this.tickets.some((item) => item.jenis == 'Pembatalan' && !['Ditolak', 'Selesai'].includes(item.status));
                },
                openCancellationTicket() {
                    return this.tickets.find((item) => item.jenis == 'Pembatalan' && !['Ditolak', 'Selesai'].includes(item.status)) || null;
                },
                statusOptions() {
                    if (!this.selected || this.selected.status == 'Batal' || !this.hasOpenCancellationTicket()) {
                        return this.statusList;
                    }
                    return this.statusList.filter((item) => item != 'Batal');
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
                applyProposalToForm() {
                    const proposal = this.ticketProposal();
                    if (!proposal || !proposal.aksi) {
                        return;
                    }
                    Object.keys(proposal).forEach((key) => {
                        if (this.formProses.hasOwnProperty(key)) {
                            this.formProses[key] = proposal[key] || this.formProses[key];
                        }
                    });
                    this.formProses.aksi = proposal.aksi;
                    if (this.selectedTicket && this.selectedTicket.status == 'Disetujui') {
                        this.formProses.status = 'Disetujui';
                    }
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
                prosesTicketLabel() {
                    if (this.selectedTicket && this.selectedTicket.status == 'Disetujui') {
                        return 'Eksekusi Tiket Disetujui';
                    }
                    if (['refund_batal', 'batal_endap', 'ubah_rencana', 'penarikan'].includes(this.formProses.aksi)) {
                        return 'Kirim Proposal ke Anggota';
                    }
                    return 'Update Tiket';
                },
                closeTicketProcess() {
                    this.selectedTicket = null;
                    this.ticketMessages = [];
                    this.ticketAudits = [];
                    this.formAdminPesan.pesan = '';
                    this.formProses.catatan = '';
                    this.setSummernote('#adminTicketReply', '');
                    this.setSummernote('#adminTicketCatatan', '');
                },
                selectedPaketProses() {
                    return this.paket.find((item) => String(item.idPaketUmroh) == String(this.formProses.idPaketUmroh)) || null;
                },
                selectedJadwalProses() {
                    return this.jadwal.find((item) => String(item.idJadwalUmroh) == String(this.formProses.idJadwalUmroh)) || null;
                },
                targetDanaRencana() {
                    const jumlahOrang = Math.max(1, this.onlyNumber(this.formProses.jumlahOrang || 1));
                    const jadwal = this.selectedJadwalProses();
                    const paket = this.selectedPaketProses();
                    let harga = 0;
                    if (jadwal) {
                        harga = this.onlyNumber(jadwal.hargaFinal || jadwal.hargaPaket || 0);
                    }
                    if (!harga && paket) {
                        harga = this.onlyNumber(paket.hargaDasar || 0);
                    }
                    return harga * jumlahOrang;
                },
                bulanRencana() {
                    const jadwal = this.selectedJadwalProses();
                    if (jadwal && jadwal.deadlinePelunasan) {
                        const start = moment().startOf('day');
                        const end = moment(jadwal.deadlinePelunasan).startOf('day');
                        return Math.max(1, Math.ceil(Math.max(1, end.diff(start, 'days')) / 30));
                    }
                    return 24;
                },
                syncRencanaProses() {
                    if (!this.formProses || this.formProses.aksi != 'ubah_rencana') {
                        return;
                    }

                    const targetDana = this.targetDanaRencana();
                    if (targetDana > 0) {
                        this.formProses.targetDana = targetDana;
                        const totalSetoran = this.selected ? this.onlyNumber(this.selected.totalSetoran || 0) : 0;
                        const sisa = Math.max(0, targetDana - totalSetoran);
                        this.formProses.setoranRencanaBulanan = Math.ceil(sisa / this.bulanRencana());
                    }
                },
                jadwalPilihan() {
                    if (!this.formProses.idPaketUmroh) {
                        return this.jadwal;
                    }
                    return this.jadwal.filter((item) => String(item.idPaketUmroh) == String(this.formProses.idPaketUmroh));
                },
                onlyNumber(value) {
                    return parseInt(String(value || '').replace(/[^0-9]/g, '') || 0);
                },
                formatNominalInput() {
                    this.formSetoran.nominal = this.onlyNumber(this.formSetoran.nominal);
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
                },
                toast(message, type = 'info') {
                    new Toast({
                        message: message,
                        type: type
                    });
                }
            }
        }).mount('#app')
    </script>
@endsection

@section('css')
    <link rel="stylesheet" href="assets/mine/kjppt-cooperative-admin.css">
    <style>
        .umroh-admin-stat {
            background: #ffffff;
            border: 1px solid #e5e9f2;
            border-radius: 8px;
            padding: 1rem;
            box-shadow: 0 8px 20px rgba(31, 45, 61, .06);
            min-height: 100%;
        }

        .umroh-admin-stat small {
            color: #6b7485;
            display: block;
            margin-bottom: .35rem;
        }

        .umroh-admin-stat strong {
            color: #172033;
            font-size: 1.15rem;
        }

        .umroh-panel {
            background: #ffffff;
            border: 1px solid #e5e9f2;
            border-radius: 8px;
            box-shadow: 0 8px 20px rgba(31, 45, 61, .06);
        }

        .umroh-progress {
            height: 12px;
            background: #edf0f5;
            border-radius: 999px;
            overflow: hidden;
        }

        .umroh-progress span {
            display: block;
            height: 100%;
            background: linear-gradient(90deg, #19a974, #3aa7ff);
        }

        .umroh-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .75rem;
        }

        .umroh-detail-box {
            background: #f7f9fc;
            border: 1px solid #edf0f5;
            border-radius: 8px;
            padding: .8rem;
        }

        .umroh-detail-box small {
            color: #6b7485;
            display: block;
            margin-bottom: .2rem;
        }


        .umroh-ticket-card {
            border: 1px solid #e5e9f2;
            border-radius: 8px;
            padding: .75rem;
            background: #fff;
            cursor: pointer;
        }

        .umroh-ticket-card.active {
            border-color: #3aa7ff;
            background: #f4fbff;
        }

        .umroh-message {
            border: 1px solid #edf0f5;
            border-radius: 8px;
            padding: .75rem;
            margin-bottom: .65rem;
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

        @media (max-width: 768px) {
            .umroh-detail-grid {
                grid-template-columns: 1fr;
            }

            .umroh-audit-meta {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endsection

@section('isi')
    <div id="app" class="cooperative-admin-page">
        <div class="row mb-3">
            <div class="col-lg-2 col-md-6 mb-3">
                <div class="umroh-admin-stat">
                    <small>Total Anggota</small>
                    <strong>@{{ stats.totalAnggota }}</strong>
                </div>
            </div>
            <div class="col-lg-2 col-md-6 mb-3">
                <div class="umroh-admin-stat">
                    <small>Total Jamaah</small>
                    <strong>@{{ stats.totalJamaah }}</strong>
                </div>
            </div>
            <div class="col-lg-2 col-md-6 mb-3">
                <div class="umroh-admin-stat">
                    <small>Tabungan Aktif</small>
                    <strong>@{{ stats.aktif }}</strong>
                </div>
            </div>
            <div class="col-lg-2 col-md-6 mb-3">
                <div class="umroh-admin-stat">
                    <small>Total Setoran</small>
                    <strong>@{{ rupiah(stats.totalSetoran) }}</strong>
                </div>
            </div>
            <div class="col-lg-2 col-md-6 mb-3">
                <div class="umroh-admin-stat">
                    <small>Total Target</small>
                    <strong>@{{ rupiah(stats.targetDana) }}</strong>
                </div>
            </div>
            <div class="col-lg-2 col-md-6 mb-3">
                <div class="umroh-admin-stat">
                    <small>Tiket Terbuka</small>
                    <strong>@{{ stats.tiketTerbuka }}</strong>
                </div>
            </div>
        </div>

        <div class="umroh-panel mb-4">
            <div class="p-3 border-bottom">
                <form class="row align-items-end" v-on:submit.prevent="GetData">
                    <div class="form-group col-lg-5 col-md-6 mb-2">
                        <label class="small text-muted mb-1">Pencarian</label>
                        <input type="text" class="form-control" v-model="request.q" placeholder="Nama anggota, no pekerja, paket">
                    </div>
                    <div class="form-group col-lg-3 col-md-6 mb-2">
                        <label class="small text-muted mb-1">Status</label>
                        <select class="form-control" v-model="request.status">
                            <option value="">Semua Status</option>
                            <option v-for="item in statusList" :value="item">@{{ item }}</option>
                        </select>
                    </div>
                    <div class="form-group col-lg-4 mb-2 text-lg-right">
                        <button type="submit" class="btn btn-info">
                            <i class="fas fa-search mr-1"></i> Tampilkan
                        </button>
                    </div>
                </form>
            </div>

            <div class="p-3">
                <div v-if="loading" class="text-center py-4 text-muted">
                    <div class="spinner-border text-info mb-3" role="status"></div>
                    <div>Memuat data tabungan anggota...</div>
                </div>

                <div v-else-if="data.length == 0" class="text-center py-4 text-muted">
                    Belum ada anggota yang memilih paket tabungan umroh.
                </div>

                <div v-else class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Anggota</th>
                                <th>Paket</th>
                                <th>Orang</th>
                                <th>Jadwal</th>
                                <th class="text-right">Target</th>
                                <th class="text-right">Setoran</th>
                                <th>Progress</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in data" :key="item.idTabunganUmroh">
                                <td>
                                    <strong>@{{ item.nama }}</strong>
                                    <span v-if="item.tiketTerbuka > 0" class="badge badge-warning ml-1">@{{ item.tiketTerbuka }} tiket</span>
                                    <div class="small text-muted">@{{ item.nomorPekerja || '-' }} / @{{ item.unit || '-' }}</div>
                                </td>
                                <td>
                                    <strong>@{{ item.namaPaket }}</strong>
                                    <div class="small text-muted">@{{ item.kodePaket }}</div>
                                </td>
                                <td><strong>@{{ item.jumlahOrang || 1 }}</strong></td>
                                <td>
                                    <span>@{{ tanggal(item.tanggalBerangkat) }}</span>
                                    <div class="small text-muted">Deadline: @{{ tanggal(item.deadlinePelunasan) }}</div>
                                </td>
                                <td class="text-right">@{{ rupiah(item.targetDana) }}</td>
                                <td class="text-right font-weight-bold">@{{ rupiah(item.totalSetoran) }}</td>
                                <td style="min-width: 160px">
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span>@{{ item.persenProgress }}%</span>
                                        <span>@{{ rupiah(item.sisaTarget) }}</span>
                                    </div>
                                    <div class="umroh-progress">
                                        <span :style="{width: item.persenProgress + '%'}"></span>
                                    </div>
                                </td>
                                <td><span :class="'badge ' + badgeStatus(item.status)">@{{ item.status }}</span></td>
                                <td class="text-right">
                                    <button type="button" class="btn btn-sm btn-info" v-on:click="openDetail(item)">
                                        <i class="fas fa-eye mr-1"></i> Detail
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalTabunganUmroh" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content" v-if="selected">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title font-weight-bold">@{{ selected.nama }}</h5>
                            <div class="text-muted small">@{{ selected.namaPaket }} - @{{ selected.kodePaket }}</div>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-lg-7 mb-3">
                                <div class="umroh-detail-grid mb-3">
                                    <div class="umroh-detail-box">
                                        <small>Total Setoran</small>
                                        <strong>@{{ rupiah(selected.totalSetoran) }}</strong>
                                    </div>
                                    <div class="umroh-detail-box">
                                        <small>Sisa Target</small>
                                        <strong>@{{ rupiah(selected.sisaTarget) }}</strong>
                                    </div>
                                    <div class="umroh-detail-box">
                                        <small>Target Dana</small>
                                        <strong>@{{ rupiah(selected.targetDana) }}</strong>
                                    </div>
                                    <div class="umroh-detail-box">
                                        <small>Jumlah Orang</small>
                                        <strong>@{{ selected.jumlahOrang || 1 }} orang</strong>
                                    </div>
                                    <div class="umroh-detail-box">
                                        <small>Rencana Setoran/Bulan</small>
                                        <strong>@{{ rupiah(selected.setoranRencanaBulanan) }}</strong>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <strong>Progress</strong>
                                    <strong>@{{ selected.persenProgress }}%</strong>
                                </div>
                                <div class="umroh-progress mb-3">
                                    <span :style="selectedProgressStyle"></span>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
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
                                            <tr v-if="mutasi.length == 0">
                                                <td colspan="5" class="text-center text-muted py-3">Belum ada setoran.</td>
                                            </tr>
                                            <tr v-for="item in mutasi" :key="item.idMutasiUmroh">
                                                <td>@{{ tanggal(item.tanggal) }}</td>
                                                <td>@{{ item.periodeBulan }}/@{{ item.periodeTahun }}</td>
                                                <td>@{{ item.tipe }}</td>
                                                <td class="text-right font-weight-bold">@{{ rupiah(item.nominal) }}</td>
                                                <td>@{{ item.keterangan || '-' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="mt-4">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="font-weight-bold mb-0">Tiket Request</h6>
                                        <span class="badge badge-light">@{{ tickets.length }} Tiket</span>
                                    </div>
                                    <div v-if="tickets.length == 0" class="text-muted text-center py-3 border rounded">Belum ada tiket.</div>
                                    <div v-else>
                                        <div v-for="item in tickets" :key="item.idTiketUmroh" :class="'umroh-ticket-card mb-2 ' + (selectedTicket && selectedTicket.idTiketUmroh == item.idTiketUmroh ? 'active' : '')" v-on:click="openTicketDetail(item)">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <strong>@{{ item.judul }}</strong>
                                                <span :class="'badge ' + badgeTicket(item.status)">@{{ item.status }}</span>
                                            </div>
                                            <div class="small text-muted">@{{ item.jenis }} - @{{ tanggal(item.created_at) }} - @{{ item.jumlahPesan }} pesan</div>
                                        </div>
                                    </div>
                                </div>

                                <div v-if="selectedTicket" class="mt-4">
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

                                    <h6 class="font-weight-bold mb-3">Diskusi Tiket</h6>
                                    <div class="umroh-message" v-for="item in ticketMessages" :key="item.idPesanTiketUmroh" :class="item.pengirimRole == 'Admin' ? 'admin' : ''">
                                        <div class="d-flex justify-content-between mb-2">
                                            <strong>@{{ item.pengirimRole }} - @{{ item.namaPengirim || '-' }}</strong>
                                            <small class="text-muted">@{{ tanggal(item.created_at) }}</small>
                                        </div>
                                        <div class="umroh-message-body" v-html="item.pesan"></div>
                                    </div>
                                    <div v-if="!['Ditolak','Selesai'].includes(selectedTicket.status)">
                                        <label class="small text-muted mb-1">Balasan Admin</label>
                                        <textarea id="adminTicketReply" class="form-control"></textarea>
                                        <button type="button" class="btn btn-info btn-sm mt-2" :disabled="proses" v-on:click="submitAdminTicketMessage">Kirim Balasan</button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-5 mb-3">
                                <div v-if="selected && selected.status != 'Batal'" class="umroh-panel p-3 mb-3 shadow-none">
                                    <h6 class="font-weight-bold mb-3">Input Setoran</h6>
                                    <form v-on:submit.prevent="submitSetoran">
                                        <div class="form-row">
                                            <div class="form-group col-md-6">
                                                <label class="small text-muted mb-1">Tanggal</label>
                                                <input type="date" class="form-control" v-model="formSetoran.tanggal" required>
                                            </div>
                                            <div class="form-group col-md-6">
                                                <label class="small text-muted mb-1">Tipe</label>
                                                <select class="form-control" v-model="formSetoran.tipe">
                                                    <option>Setoran</option>
                                                    <option>Koreksi</option>
                                                    <option>Penarikan</option>
                                                </select>
                                            </div>
                                            <div class="form-group col-md-6">
                                                <label class="small text-muted mb-1">Bulan</label>
                                                <input type="number" min="1" max="12" class="form-control" v-model.number="formSetoran.periodeBulan">
                                            </div>
                                            <div class="form-group col-md-6">
                                                <label class="small text-muted mb-1">Tahun</label>
                                                <input type="number" min="2026" class="form-control" v-model.number="formSetoran.periodeTahun">
                                            </div>
                                            <div class="form-group col-12">
                                                <label class="small text-muted mb-1">Nominal</label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control" v-model="formSetoran.nominal"
                                                        v-on:input="formatNominalInput" placeholder="Contoh: 1500000" required>
                                                    <div class="input-group-append">
                                                        <button class="btn btn-outline-info" type="button" v-on:click="formSetoran.nominal = defaultNominalSetoran()">Auto</button>
                                                    </div>
                                                </div>
                                                <small class="text-muted">Default mengikuti rencana setoran atau sisa target terkecil.</small>
                                            </div>
                                            <div class="form-group col-12">
                                                <label class="small text-muted mb-1">Keterangan</label>
                                                <textarea class="form-control" rows="2" v-model="formSetoran.keterangan"></textarea>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-success btn-block" :disabled="proses">
                                            <i class="fas fa-save mr-1"></i> Simpan Setoran
                                        </button>
                                    </form>
                                </div>



                                <div v-if="selectedTicket && !['Ditolak','Selesai'].includes(selectedTicket.status)" class="umroh-panel p-3 mt-3 shadow-none">
                                    <h6 class="font-weight-bold mb-3">Proses Tiket</h6>
                                    <div class="form-group">
                                        <label class="small text-muted mb-1">Aksi Final</label>
                                        <select class="form-control" v-model="formProses.aksi" v-on:change="syncRencanaProses">
                                            <option value="status_only">Update Status Tiket Saja</option>
                                            <option value="ubah_rencana">Ubah Rencana / Tambah Orang</option>
                                            <option value="refund_batal">Batalkan + Refund</option>
                                            <option value="batal_endap">Batalkan + Endapkan Dana</option>
                                            <option value="penarikan">Penarikan Dana</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="small text-muted mb-1">Status Tiket</label>
                                        <select class="form-control" v-model="formProses.status">
                                            <option>Menunggu Review</option>
                                            <option>Butuh Info Anggota</option>
                                            <option>Menunggu Persetujuan Anggota</option>
                                            <option>Menunggu Persetujuan Admin</option>
                                            <option>Disetujui</option>
                                            <option>Ditolak</option>
                                            <option>Diproses</option>
                                            <option>Selesai</option>
                                        </select>
                                    </div>
                                    <div v-if="formProses.aksi == 'ubah_rencana'" class="form-row">
                                        <div class="form-group col-12">
                                            <label class="small text-muted mb-1">Paket Baru</label>
                                            <select class="form-control" v-model="formProses.idPaketUmroh" v-on:change="syncRencanaProses">
                                                <option v-for="item in paket" :value="item.idPaketUmroh">@{{ item.namaPaket }} - @{{ rupiah(item.hargaDasar) }}</option>
                                            </select>
                                        </div>
                                        <div class="form-group col-12">
                                            <label class="small text-muted mb-1">Jadwal Baru</label>
                                            <select class="form-control" v-model="formProses.idJadwalUmroh" v-on:change="syncRencanaProses">
                                                <option value="">Tanpa jadwal</option>
                                                <option v-for="item in jadwalPilihan()" :value="item.idJadwalUmroh">@{{ tanggal(item.tanggalBerangkat) }} - @{{ rupiah(item.hargaFinal) }}</option>
                                            </select>
                                        </div>
                                        <div class="form-group col-md-6"><label class="small text-muted mb-1">Jumlah Orang</label><input type="number" min="1" class="form-control" v-model.number="formProses.jumlahOrang" v-on:input="syncRencanaProses" v-on:change="syncRencanaProses"></div>
                                        <div class="form-group col-md-6"><label class="small text-muted mb-1">Setoran/Bulan</label><div class="input-group"><input type="text" class="form-control" v-model="formProses.setoranRencanaBulanan"><div class="input-group-append"><button class="btn btn-outline-info" type="button" v-on:click="syncRencanaProses">Auto</button></div></div></div>
                                        <div class="form-group col-12"><label class="small text-muted mb-1">Target Dana Baru</label><div class="input-group"><input type="text" class="form-control" v-model="formProses.targetDana"><div class="input-group-append"><button class="btn btn-outline-info" type="button" v-on:click="syncRencanaProses">Auto</button></div></div><small class="text-muted">Otomatis dari paket/jadwal x jumlah orang, masih bisa diubah manual.</small></div>
                                    </div>
                                    <div v-if="formProses.aksi == 'batal_endap'" class="alert alert-warning small">
                                        Dana akan tetap tercatat di tabungan anggota dan tidak dibuat mutasi penarikan saat pembatalan dieksekusi.
                                    </div>
                                    <div v-if="formProses.aksi == 'refund_batal'" class="form-row">
                                        <div class="form-group col-md-6"><label class="small text-muted mb-1">Tanggal Refund</label><input type="date" class="form-control" v-model="formProses.tanggalRefund"></div>
                                        <div class="form-group col-md-6"><label class="small text-muted mb-1">Nominal Refund</label><input type="text" class="form-control" v-model="formProses.nominalRefund"></div>
                                        <div class="form-group col-12"><label class="small text-muted mb-1">Metode Refund</label><input type="text" class="form-control" v-model="formProses.metodeRefund"></div>
                                    </div>
                                    <div v-if="formProses.aksi == 'penarikan'" class="form-row">
                                        <div class="form-group col-md-6"><label class="small text-muted mb-1">Tanggal Penarikan</label><input type="date" class="form-control" v-model="formProses.tanggalPenarikan"></div>
                                        <div class="form-group col-md-6"><label class="small text-muted mb-1">Nominal Penarikan</label><input type="text" class="form-control" v-model="formProses.nominalPenarikan"></div>
                                    </div>
                                    <div class="form-group">
                                        <label class="small text-muted mb-1">Catatan Proses</label>
                                        <textarea id="adminTicketCatatan" class="form-control"></textarea>
                                    </div>
                                    <button type="button" class="btn btn-warning btn-block" :disabled="proses" v-on:click="prosesTicket">
                                        <i class="fas fa-check-circle mr-1"></i> @{{ prosesTicketLabel() }}
                                    </button>
                                </div>

                                <div class="umroh-panel p-3 shadow-none">
                                    <h6 class="font-weight-bold mb-3">Status Tabungan</h6>
                                    <form v-on:submit.prevent="updateStatus">
                                        <div class="form-group">
                                            <label class="small text-muted mb-1">Status</label>
                                            <select class="form-control" v-model="formStatus.status">
                                                <option v-for="item in statusOptions()" :value="item">@{{ item }}</option>
                                            </select>
                                        </div>
                                        <div v-if="hasOpenCancellationTicket()" class="alert alert-info small">
                                            Tiket pembatalan @{{ openCancellationTicket() ? '#' + openCancellationTicket().idTiketUmroh : '' }} masih @{{ openCancellationTicket() ? openCancellationTicket().status : 'terbuka' }}. Pembatalan baru tidak bisa dibuat sebelum tiket ini selesai atau ditolak.
                                        </div>
                                        <div v-if="formStatus.status == 'Batal'" class="alert alert-warning small">
                                            Pembatalan akan dibuat sebagai tiket untuk disetujui anggota. Status tabungan baru berubah setelah tiket dieksekusi admin.
                                        </div>
                                        <div v-if="formStatus.status == 'Batal'" class="form-row">
                                            <div class="form-group col-12">
                                                <label class="small text-muted mb-1">Nasib Dana</label>
                                                <select class="form-control" v-model="formStatus.prosesDana">
                                                    <option>Dikembalikan</option>
                                                    <option>Diendapkan</option>
                                                </select>
                                            </div>
                                            <div v-if="formStatus.prosesDana == 'Dikembalikan'" class="form-group col-md-6">
                                                <label class="small text-muted mb-1">Tanggal Refund</label>
                                                <input type="date" class="form-control" v-model="formStatus.tanggalRefund">
                                            </div>
                                            <div v-if="formStatus.prosesDana == 'Dikembalikan'" class="form-group col-md-6">
                                                <label class="small text-muted mb-1">Nominal Refund</label>
                                                <input type="text" class="form-control" v-model="formStatus.nominalRefund" :placeholder="rupiah(selected.totalSetoran)">
                                            </div>
                                            <div v-if="formStatus.prosesDana == 'Dikembalikan'" class="form-group col-12">
                                                <label class="small text-muted mb-1">Metode Refund</label>
                                                <input type="text" class="form-control" v-model="formStatus.metodeRefund" placeholder="Transfer / tunai / keterangan bank">
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label class="small text-muted mb-1">Catatan</label>
                                            <textarea class="form-control" rows="2" v-model="formStatus.catatan"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-info btn-block" :disabled="proses">
                                            <i class="fas fa-sync-alt mr-1"></i> @{{ formStatus.status == 'Batal' ? 'Buat Tiket Pembatalan' : 'Update Status' }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
