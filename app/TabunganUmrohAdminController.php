<?php

namespace app;

use Throwable;

class TabunganUmrohAdminController
{
    protected $judul;

    public function __construct()
    {
        $this->judul = "Tabungan Umroh Anggota";
    }

    public function Index($Request, $Session, $blade)
    {
        $data = [
            'judul' => $this->judul,
            'induk' => 'TabunganUmroh',
            'path' => 'Pages.TabunganUmrohAdmin.Index',
            'link' => 'TabunganUmrohAdmin',
            'icon' => 'fas fa-fw fa-piggy-bank',
        ];

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session
        ]);
    }

    public function IndexApi($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $db = DB::con();
            $request = [
                'q' => trim($Request->q ?? ''),
                'status' => $Request->status ?? '',
            ];

            $where = ["1=1"];
            $params = [];

            if ($request['q'] !== '') {
                $where[] = "(a.nama LIKE ? OR a.nomorPekerja LIKE ? OR p.namaPaket LIKE ? OR p.kodePaket LIKE ?)";
                $q = '%' . $request['q'] . '%';
                array_push($params, $q, $q, $q, $q);
            }

            if ($request['status'] !== '') {
                $where[] = "t.status = ?";
                $params[] = $request['status'];
            }

            $rows = $db->safeQuery("
                SELECT
                    t.*,
                    a.nama,
                    a.nomorPekerja,
                    a.unit,
                    p.kodePaket,
                    p.namaPaket,
                    p.namaPpiu,
                    p.hargaDasar,
                    p.uangMukaMinimal,
                    p.durasiHari,
                    p.hotelMakkah,
                    p.hotelMadinah,
                    p.maskapai,
                    j.tanggalBerangkat,
                    j.tanggalPulang,
                    j.deadlinePelunasan,
                    j.hargaPaket,
                    COALESCE(m.totalSetoran, 0) AS totalSetoran,
                    COALESCE(m.jumlahMutasi, 0) AS jumlahMutasi,
                    COALESCE(tk.tiketTerbuka, 0) AS tiketTerbuka
                FROM umroh_tabungan t
                INNER JOIN anggota a ON a.idAnggota = t.idAnggota
                INNER JOIN umroh_paket p ON p.idPaketUmroh = t.idPaketUmroh
                LEFT JOIN umroh_jadwal_keberangkatan j ON j.idJadwalUmroh = t.idJadwalUmroh
                LEFT JOIN (
                    SELECT
                        idTabunganUmroh,
                        SUM(CASE WHEN tipe = 'Penarikan' THEN -nominal ELSE nominal END) AS totalSetoran,
                        COUNT(idMutasiUmroh) AS jumlahMutasi
                    FROM umroh_tabungan_mutasi
                    GROUP BY idTabunganUmroh
                ) m ON m.idTabunganUmroh = t.idTabunganUmroh
                LEFT JOIN (
                    SELECT idTabunganUmroh, COUNT(*) AS tiketTerbuka
                    FROM umroh_tabungan_tiket
                    WHERE status NOT IN ('Ditolak', 'Selesai')
                    GROUP BY idTabunganUmroh
                ) tk ON tk.idTabunganUmroh = t.idTabunganUmroh
                WHERE " . implode(' AND ', $where) . "
                ORDER BY t.idTabunganUmroh DESC
            ", $params);

            $rows = $this->normalizeTabunganRows($rows);
            $paket = $db->safeQuery("SELECT idPaketUmroh, kodePaket, namaPaket, hargaDasar, uangMukaMinimal FROM umroh_paket WHERE status = 'Aktif' AND deleted_at IS NULL ORDER BY urutan ASC, namaPaket ASC", []);
            $jadwal = $db->safeQuery("
                SELECT j.*, p.namaPaket, p.kodePaket, COALESCE(NULLIF(j.hargaPaket, 0), p.hargaDasar) AS hargaFinal
                FROM umroh_jadwal_keberangkatan j
                INNER JOIN umroh_paket p ON p.idPaketUmroh = j.idPaketUmroh
                WHERE j.status = 'Dibuka'
                    AND j.tanggalBerangkat >= CURDATE()
                    AND j.deleted_at IS NULL
                    AND p.status = 'Aktif'
                    AND p.deleted_at IS NULL
                ORDER BY j.tanggalBerangkat ASC
            ", []);

            echo json_encode([
                'status' => true,
                'data' => [
                    'data' => $rows,
                    'stats' => $this->buildStats($rows),
                    'request' => $request,
                    'statusList' => ['Aktif', 'Lunas', 'Berangkat', 'Batal'],
                    'statusTiket' => $this->statusTiket(),
                    'jenisTiket' => $this->jenisTiket(),
                    'paket' => $this->normalizeRows($paket),
                    'jadwal' => $this->normalizeRows($jadwal),
                ]
            ]);
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Data tabungan umroh anggota belum bisa dimuat.',
                'error' => $th->getMessage(),
            ]);
        }
    }

    public function MutasiApi($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idTabunganUmroh = (int) ($Request->idTabunganUmroh ?? 0);
            if ($idTabunganUmroh <= 0) {
                $this->json(false, 'Tabungan tidak valid.');
                return;
            }

            $db = DB::con();
            $rows = $db->safeQuery("
                SELECT
                    m.*,
                    a.nama AS namaAdmin
                FROM umroh_tabungan_mutasi m
                LEFT JOIN anggota a ON a.idAnggota = m.createdBy
                WHERE m.idTabunganUmroh = ?
                ORDER BY m.tanggal DESC, m.idMutasiUmroh DESC
            ", [$idTabunganUmroh]);

            echo json_encode([
                'status' => true,
                'data' => $this->normalizeRows($rows)
            ]);
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Riwayat setoran belum bisa dimuat.',
                'error' => $th->getMessage(),
            ]);
        }
    }

    public function Setoran($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idTabunganUmroh = (int) ($Request->idTabunganUmroh ?? 0);
            $nominal = $this->toInt($Request->nominal ?? 0);
            $tanggal = $Request->tanggal ?? date('Y-m-d');
            $tipe = $Request->tipe ?? 'Setoran';

            if ($idTabunganUmroh <= 0 || $nominal <= 0) {
                $this->json(false, 'Tabungan dan nominal setoran wajib diisi.');
                return;
            }

            if (!in_array($tipe, ['Setoran', 'Koreksi', 'Penarikan'])) {
                $tipe = 'Setoran';
            }

            $db = DB::con();
            $cek = $this->firstRow($db->safeQuery("SELECT idTabunganUmroh, status FROM umroh_tabungan WHERE idTabunganUmroh = ?", [$idTabunganUmroh]));
            if (empty($cek)) {
                $this->json(false, 'Data tabungan tidak ditemukan.');
                return;
            }

            if ($cek->status === 'Batal') {
                $this->json(false, 'Setoran tidak dapat ditambahkan karena tabungan sudah batal.');
                return;
            }

            $db->insert('umroh_tabungan_mutasi', [
                'idTabunganUmroh' => $idTabunganUmroh,
                'tanggal' => $tanggal,
                'periodeBulan' => (int) ($Request->periodeBulan ?? date('n')),
                'periodeTahun' => (int) ($Request->periodeTahun ?? date('Y')),
                'tipe' => $tipe,
                'nominal' => $nominal,
                'keterangan' => $Request->keterangan ?? null,
                'createdBy' => $this->getAdminId($Session),
            ]);

            $this->syncStatusLunas($db, $idTabunganUmroh);

            $this->json(true, 'Setoran tabungan umroh berhasil disimpan.');
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Setoran belum bisa disimpan.',
                'error' => $th->getMessage(),
            ]);
        }
    }

    public function Status($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idTabunganUmroh = (int) ($Request->idTabunganUmroh ?? 0);
            $status = $Request->status ?? 'Aktif';
            $adminId = $this->getAdminId($Session);

            if ($idTabunganUmroh <= 0 || !in_array($status, ['Aktif', 'Lunas', 'Berangkat', 'Batal'])) {
                $this->json(false, 'Status tabungan tidak valid.');
                return;
            }

            $db = DB::con();

            if ($status === 'Batal') {
                $idTiketUmroh = $this->createCancellationTicketFromStatus($db, $Request, $idTabunganUmroh, $adminId);
                $this->json(true, 'Tiket pembatalan dibuat. Anggota perlu menyetujui rencana pembatalan sebelum admin mengeksekusi.', [
                    'idTiketUmroh' => $idTiketUmroh,
                ]);
                return;
            }

            $before = $this->getTabunganSnapshot($db, $idTabunganUmroh);
            $db->update('umroh_tabungan', [
                'status' => $status,
                'catatan' => $Request->catatan ?? null,
            ], ['idTabunganUmroh' => $idTabunganUmroh]);
            $after = $this->getTabunganSnapshot($db, $idTabunganUmroh);

            $this->insertPerubahan($db, $idTabunganUmroh, null, 'Status', $before, $after, $Request->catatan ?? null, $adminId, $this->auditMeta());

            $this->json(true, 'Status tabungan berhasil diperbarui.');
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Status tabungan belum bisa diperbarui.',
                'error' => $th->getMessage(),
            ]);
        }
    }

    public function TiketList($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idTabunganUmroh = (int) ($Request->idTabunganUmroh ?? 0);
            if ($idTabunganUmroh <= 0) {
                $this->json(false, 'Tabungan tidak valid.');
                return;
            }

            $db = DB::con();
            $rows = $this->getTickets($db, $idTabunganUmroh);
            $this->json(true, 'OK', ['tickets' => $this->normalizeRows($rows)]);
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Tiket belum bisa dimuat.',
                'error' => $th->getMessage(),
            ]);
        }
    }

    public function TiketDetail($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idTiketUmroh = (int) ($Request->idTiketUmroh ?? 0);
            if ($idTiketUmroh <= 0) {
                $this->json(false, 'Tiket tidak valid.');
                return;
            }

            $db = DB::con();
            $ticket = $this->getTicket($db, $idTiketUmroh);
            if (empty($ticket)) {
                $this->json(false, 'Tiket tidak ditemukan.');
                return;
            }

            $messages = $this->getTicketMessages($db, $idTiketUmroh);
            $audits = $this->getTicketAudits($db, $idTiketUmroh);
            $this->json(true, 'OK', [
                'ticket' => $this->normalizeNumeric($ticket),
                'messages' => $this->normalizeRows($messages),
                'audits' => $this->normalizeRows($audits),
            ]);
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Detail tiket belum bisa dimuat.',
                'error' => $th->getMessage(),
            ]);
        }
    }

    public function TiketPesan($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idTiketUmroh = (int) ($Request->idTiketUmroh ?? 0);
            $pesan = $this->sanitizeHtml($Request->pesan ?? '');
            if ($idTiketUmroh <= 0 || $this->isHtmlBlank($pesan)) {
                $this->json(false, 'Pesan wajib diisi.');
                return;
            }

            $db = DB::con();
            $ticket = $this->getTicket($db, $idTiketUmroh);
            if (empty($ticket) || in_array($ticket->status, ['Ditolak', 'Selesai'])) {
                $this->json(false, 'Tiket tidak ditemukan atau sudah ditutup.');
                return;
            }

            $adminId = $this->getAdminId($Session);
            $this->insertTicketMessage($db, $idTiketUmroh, 'Admin', $adminId, $pesan, $this->auditMeta());

            if (($Request->status ?? '') === 'Butuh Info Anggota') {
                $db->update('umroh_tabungan_tiket', [
                    'status' => 'Butuh Info Anggota',
                    'assignedTo' => $adminId,
                ], ['idTiketUmroh' => $idTiketUmroh]);
            }

            $this->json(true, 'Pesan admin berhasil dikirim.');
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Pesan admin belum bisa dikirim.',
                'error' => $th->getMessage(),
            ]);
        }
    }

    public function TiketProses($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idTiketUmroh = (int) ($Request->idTiketUmroh ?? 0);
            $aksi = $Request->aksi ?? 'status_only';
            $status = $Request->status ?? 'Diproses';
            $catatan = $this->sanitizeHtml($Request->catatan ?? '');
            $adminId = $this->getAdminId($Session);
            $audit = $this->auditMeta();

            if ($idTiketUmroh <= 0 || !in_array($status, $this->statusTiket())) {
                $this->json(false, 'Data proses tiket tidak valid.');
                return;
            }

            $db = DB::con();
            $ticket = $this->getTicket($db, $idTiketUmroh);
            if (empty($ticket)) {
                $this->json(false, 'Tiket tidak ditemukan.');
                return;
            }

            if (in_array($ticket->status, ['Ditolak', 'Selesai'])) {
                $this->json(false, 'Tiket sudah ditutup.');
                return;
            }

            $finalActions = ['refund_batal', 'batal_endap', 'ubah_rencana', 'penarikan'];
            if (in_array($aksi, $finalActions)) {
                $payload = $this->decodePayload($ticket->payload ?? null);
                $proposal = $this->buildProposal($Request, $ticket, $aksi, $catatan);

                if (!empty($ticket->adminApprovedAt) && !empty($ticket->anggotaApprovedAt)) {
                    $proposal = $payload['proposal'] ?? $proposal;
                    $before = $this->getTabunganSnapshot($db, $ticket->idTabunganUmroh);
                    $proposalObject = (object) $proposal;
                    $proposalCatatan = $proposal['catatan'] ?? $catatan;
                    $proposalAksi = $proposal['aksi'] ?? $aksi;

                    if ($proposalAksi === 'refund_batal') {
                        $this->processRefundBatal($db, $proposalObject, $ticket, $before, $proposalCatatan, $adminId, $audit);
                    } elseif ($proposalAksi === 'batal_endap') {
                        $this->processEndapBatal($db, $ticket, $before, $proposalCatatan, $adminId, $audit);
                    } elseif ($proposalAksi === 'ubah_rencana') {
                        $this->processUbahRencana($db, $proposalObject, $ticket, $before, $proposalCatatan, $adminId, $audit);
                    } elseif ($proposalAksi === 'penarikan') {
                        $this->processPenarikan($db, $proposalObject, $ticket, $before, $proposalCatatan, $adminId, $audit);
                    }

                    $db->update('umroh_tabungan_tiket', [
                        'status' => 'Selesai',
                        'assignedTo' => $adminId,
                        'resolvedBy' => $adminId,
                        'resolvedAt' => date('Y-m-d H:i:s'),
                    ], ['idTiketUmroh' => $idTiketUmroh]);

                    $this->insertTicketMessage($db, $idTiketUmroh, 'Admin', $adminId, $this->executionSummaryHtml($proposal, $proposalCatatan), $audit);
                    $this->insertTicketAudit($db, $idTiketUmroh, 'Admin', $adminId, 'Mengeksekusi Tiket', null, $ticket->status, 'Selesai', $proposalCatatan, $audit);
                    $this->json(true, 'Tiket sudah dieksekusi dan ditutup.');
                    return;
                }

                $payload['proposal'] = $proposal;
                $db->update('umroh_tabungan_tiket', [
                    'payload' => json_encode($payload),
                    'status' => 'Menunggu Persetujuan Anggota',
                    'prosesDana' => $proposal['prosesDana'] ?? 'Belum Diputuskan',
                    'assignedTo' => $adminId,
                    'adminApprovedBy' => $adminId,
                    'adminApprovedAt' => date('Y-m-d H:i:s'),
                    'adminApprovedIp' => $audit['ip'],
                    'adminApprovedDevice' => $audit['device'],
                    'adminApprovedLokasi' => $audit['lokasi'],
                    'anggotaApprovedBy' => null,
                    'anggotaApprovedAt' => null,
                    'anggotaApprovedIp' => null,
                    'anggotaApprovedDevice' => null,
                    'anggotaApprovedLokasi' => null,
                ], ['idTiketUmroh' => $idTiketUmroh]);

                $this->insertTicketMessage($db, $idTiketUmroh, 'Admin', $adminId, $this->proposalSummaryHtml($proposal, $catatan), $audit);
                $this->insertTicketAudit($db, $idTiketUmroh, 'Admin', $adminId, 'Menyetujui Proposal', 'Setuju', $ticket->status, 'Menunggu Persetujuan Anggota', $catatan, $audit);
                $this->json(true, 'Proposal proses tiket dikirim ke anggota untuk disetujui.');
                return;
            }

            $update = [
                'status' => $status,
                'assignedTo' => $adminId,
            ];

            if ($status === 'Ditolak') {
                $update['resolvedBy'] = $adminId;
                $update['resolvedAt'] = date('Y-m-d H:i:s');
            }

            $db->update('umroh_tabungan_tiket', $update, ['idTiketUmroh' => $idTiketUmroh]);

            $keputusan = null;
            $aksiAudit = 'Memperbarui Status Tiket';
            if ($status === 'Disetujui') {
                $keputusan = 'Setuju';
                $aksiAudit = 'Menyetujui Tiket';
            } elseif ($status === 'Ditolak') {
                $keputusan = 'Tolak';
                $aksiAudit = 'Menolak Tiket';
            }
            $this->insertTicketAudit($db, $idTiketUmroh, 'Admin', $adminId, $aksiAudit, $keputusan, $ticket->status, $status, $catatan, $audit);

            if (!$this->isHtmlBlank($catatan)) {
                $this->insertTicketMessage($db, $idTiketUmroh, 'Admin', $adminId, $catatan, $audit);
            }

            $this->json(true, 'Status tiket berhasil diperbarui.');
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Tiket belum bisa diproses.',
                'error' => $th->getMessage(),
            ]);
        }
    }

    protected function createCancellationTicketFromStatus($db, $Request, $idTabunganUmroh, $adminId)
    {
        $tabungan = $this->getTabunganSnapshot($db, $idTabunganUmroh);
        if (empty($tabungan)) {
            throw new \Exception('Data tabungan tidak ditemukan.');
        }

        $openCancellation = $this->firstRow($db->safeQuery("
            SELECT idTiketUmroh, status
            FROM umroh_tabungan_tiket
            WHERE idTabunganUmroh = ?
                AND jenis = 'Pembatalan'
                AND status NOT IN ('Ditolak', 'Selesai')
            ORDER BY idTiketUmroh DESC
            LIMIT 1
        ", [$idTabunganUmroh]));

        if (!empty($openCancellation)) {
            throw new \Exception('Masih ada tiket pembatalan #' . $openCancellation->idTiketUmroh . ' yang belum selesai.');
        }

        $audit = $this->auditMeta();
        $catatan = $this->sanitizeHtml($Request->catatan ?? '');
        $prosesDana = $Request->prosesDana ?? 'Dikembalikan';
        if (!in_array($prosesDana, ['Dikembalikan', 'Diendapkan'])) {
            $prosesDana = 'Dikembalikan';
        }

        $aksi = $prosesDana === 'Diendapkan' ? 'batal_endap' : 'refund_batal';
        $proposal = $this->buildProposal($Request, (object) [
            'idTabunganUmroh' => $tabungan->idTabunganUmroh,
            'idTiketUmroh' => null,
            'totalSetoran' => $tabungan->totalSetoran ?? 0,
            'idPaketUmroh' => $tabungan->idPaketUmroh,
            'idJadwalUmroh' => $tabungan->idJadwalUmroh,
            'jumlahOrang' => $tabungan->jumlahOrang,
            'targetDana' => $tabungan->targetDana,
            'setoranRencanaBulanan' => $tabungan->setoranRencanaBulanan,
        ], $aksi, $catatan);

        $detail = $catatan;
        if ($this->isHtmlBlank($detail)) {
            $detail = '<p>Admin mengajukan pembatalan tabungan umroh. Mohon anggota meninjau rencana dana dan memberikan persetujuan.</p>';
        }

        $db->insert('umroh_tabungan_tiket', [
            'idTabunganUmroh' => $tabungan->idTabunganUmroh,
            'idAnggota' => $tabungan->idAnggota,
            'jenis' => 'Pembatalan',
            'judul' => 'Pembatalan Tabungan Umroh',
            'detail' => $detail,
            'payload' => json_encode(['proposal' => $proposal]),
            'status' => 'Menunggu Persetujuan Anggota',
            'sumber' => 'Admin',
            'prosesDana' => $proposal['prosesDana'],
            'createdBy' => $adminId,
            'assignedTo' => $adminId,
            'adminApprovedBy' => $adminId,
            'adminApprovedAt' => date('Y-m-d H:i:s'),
            'adminApprovedIp' => $audit['ip'],
            'adminApprovedDevice' => $audit['device'],
            'adminApprovedLokasi' => $audit['lokasi'],
        ]);

        $idTiketUmroh = (int) $db->single('SELECT LAST_INSERT_ID()', []);
        $this->insertTicketMessage($db, $idTiketUmroh, 'Admin', $adminId, $this->proposalSummaryHtml($proposal, $detail), $audit);
        $this->insertTicketAudit($db, $idTiketUmroh, 'Admin', $adminId, 'Menyetujui Proposal', 'Setuju', null, 'Menunggu Persetujuan Anggota', $detail, $audit);

        return $idTiketUmroh;
    }

    protected function buildProposal($Request, $ticket, $aksi, $catatan)
    {
        $prosesDana = 'Belum Diputuskan';
        if ($aksi === 'refund_batal') {
            $prosesDana = 'Dikembalikan';
        } elseif ($aksi === 'batal_endap') {
            $prosesDana = 'Diendapkan';
        }

        return [
            'aksi' => $aksi,
            'prosesDana' => $prosesDana,
            'catatan' => $catatan,
            'idPaketUmroh' => (int) ($Request->idPaketUmroh ?? $ticket->idPaketUmroh ?? 0),
            'idJadwalUmroh' => (int) ($Request->idJadwalUmroh ?? $ticket->idJadwalUmroh ?? 0),
            'jumlahOrang' => max(1, (int) ($Request->jumlahOrang ?? $ticket->jumlahOrang ?? 1)),
            'targetDana' => $this->toInt($Request->targetDana ?? $ticket->targetDana ?? 0),
            'setoranRencanaBulanan' => $this->toInt($Request->setoranRencanaBulanan ?? $ticket->setoranRencanaBulanan ?? 0),
            'nominalRefund' => $this->toInt($Request->nominalRefund ?? $ticket->totalSetoran ?? 0),
            'tanggalRefund' => $Request->tanggalRefund ?? date('Y-m-d'),
            'metodeRefund' => trim($Request->metodeRefund ?? ''),
            'nominalPenarikan' => $this->toInt($Request->nominalPenarikan ?? 0),
            'tanggalPenarikan' => $Request->tanggalPenarikan ?? date('Y-m-d'),
            'dibuatPada' => date('Y-m-d H:i:s'),
        ];
    }

    protected function proposalSummaryHtml($proposal, $catatan)
    {
        $label = $this->proposalActionLabel($proposal['aksi'] ?? 'status_only');
        $dana = $proposal['prosesDana'] ?? 'Belum Diputuskan';
        $html = '<p><strong>Proposal proses tiket:</strong> ' . htmlspecialchars($label) . '</p>';
        if (($proposal['aksi'] ?? '') === 'refund_batal') {
            $html .= '<p>Dana tabungan: <strong>Dikembalikan</strong><br>Nominal refund: <strong>Rp. ' . number_format((int) ($proposal['nominalRefund'] ?? 0), 0, ',', '.') . '</strong><br>Metode: ' . htmlspecialchars($proposal['metodeRefund'] ?? '-') . '</p>';
        } elseif (($proposal['aksi'] ?? '') === 'batal_endap') {
            $html .= '<p>Dana tabungan: <strong>Diendapkan</strong>. Tidak ada mutasi penarikan saat pembatalan dieksekusi.</p>';
        } elseif (($proposal['aksi'] ?? '') === 'ubah_rencana') {
            $html .= '<p>Jumlah orang: <strong>' . (int) ($proposal['jumlahOrang'] ?? 1) . '</strong><br>Target dana baru: <strong>Rp. ' . number_format((int) ($proposal['targetDana'] ?? 0), 0, ',', '.') . '</strong><br>Setoran/bulan baru: <strong>Rp. ' . number_format((int) ($proposal['setoranRencanaBulanan'] ?? 0), 0, ',', '.') . '</strong></p>';
        } elseif (($proposal['aksi'] ?? '') === 'penarikan') {
            $html .= '<p>Nominal penarikan: <strong>Rp. ' . number_format((int) ($proposal['nominalPenarikan'] ?? 0), 0, ',', '.') . '</strong></p>';
        }
        if (!$this->isHtmlBlank($catatan)) {
            $html .= '<hr><div>' . $catatan . '</div>';
        }
        $html .= '<p><small>Proposal ini membutuhkan persetujuan anggota sebelum admin bisa mengeksekusi.</small></p>';
        return $html;
    }

    protected function executionSummaryHtml($proposal, $catatan)
    {
        $html = '<p><strong>Eksekusi tiket selesai:</strong> ' . htmlspecialchars($this->proposalActionLabel($proposal['aksi'] ?? 'status_only')) . '</p>';
        if (!$this->isHtmlBlank($catatan)) {
            $html .= '<div>' . $catatan . '</div>';
        }
        return $html;
    }

    protected function proposalActionLabel($aksi)
    {
        $map = [
            'refund_batal' => 'Batalkan dan refund dana',
            'batal_endap' => 'Batalkan dan dana diendapkan',
            'ubah_rencana' => 'Ubah rencana tabungan',
            'penarikan' => 'Penarikan dana',
            'status_only' => 'Update status tiket',
        ];
        return $map[$aksi] ?? $aksi;
    }

    protected function decodePayload($payload)
    {
        if (is_array($payload)) {
            return $payload;
        }
        $decoded = json_decode((string) $payload, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function insertTicketMessage($db, $idTiketUmroh, $role, $idPengirim, $pesan, $audit)
    {
        $db->insert('umroh_tabungan_tiket_pesan', [
            'idTiketUmroh' => $idTiketUmroh,
            'pengirimRole' => $role,
            'idPengirim' => $idPengirim,
            'pesan' => $pesan,
            'ip' => $audit['ip'] ?? null,
            'device' => $audit['device'] ?? null,
            'lokasi' => $audit['lokasi'] ?? null,
        ]);
    }

    protected function insertTicketAudit($db, $idTiketUmroh, $role, $idAktor, $aksi, $keputusan, $statusSebelum, $statusSesudah, $catatan, $audit)
    {
        $aktorNama = null;
        if ($idAktor) {
            $aktorNama = $db->single('SELECT nama FROM anggota WHERE idAnggota = ?', [$idAktor]);
        }

        $db->insert('umroh_tabungan_tiket_audit', [
            'idTiketUmroh' => $idTiketUmroh,
            'aktorRole' => $role,
            'aktorId' => $idAktor ?: null,
            'aktorNama' => $aktorNama ?: $role,
            'aksi' => $aksi,
            'keputusan' => $keputusan,
            'statusSebelum' => $statusSebelum,
            'statusSesudah' => $statusSesudah,
            'catatan' => trim(strip_tags((string) $catatan)) ?: null,
            'ip' => $audit['ip'] ?? null,
            'device' => $audit['device'] ?? null,
            'lokasi' => $audit['lokasi'] ?? null,
        ]);
    }

    protected function auditMeta()
    {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (strpos($ip, ',') !== false) {
            $ip = trim(explode(',', $ip)[0]);
        }
        $lokasi = $_SERVER['HTTP_CF_IPCITY'] ?? $_SERVER['HTTP_CF_REGION'] ?? $_SERVER['HTTP_CF_IPCOUNTRY'] ?? 'Unknown';
        if ($lokasi === 'Unknown') {
            try {
                $lokasi = Fungsi::getCityFromIp($ip);
            } catch (Throwable $th) {
                $lokasi = 'Unknown';
            }
        }
        return [
            'ip' => substr((string) $ip, 0, 80),
            'device' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'lokasi' => substr((string) $lokasi, 0, 180),
        ];
    }

    protected function processRefundBatal($db, $Request, $ticket, $before, $catatan, $adminId, $audit = [])
    {
        $refund = $this->toInt($Request->nominalRefund ?? 0);
        $tanggal = $Request->tanggalRefund ?? date('Y-m-d');
        $metode = trim($Request->metodeRefund ?? '');
        $keterangan = trim(strip_tags($catatan));
        if ($keterangan === '') {
            $keterangan = 'Refund pembatalan tiket #' . $ticket->idTiketUmroh;
        }
        if ($metode !== '') {
            $keterangan .= ' | Metode: ' . $metode;
        }

        if ($refund > 0) {
            $db->insert('umroh_tabungan_mutasi', [
                'idTabunganUmroh' => $ticket->idTabunganUmroh,
                'tanggal' => $tanggal,
                'periodeBulan' => (int) date('n', strtotime($tanggal)),
                'periodeTahun' => (int) date('Y', strtotime($tanggal)),
                'tipe' => 'Penarikan',
                'nominal' => $refund,
                'keterangan' => $keterangan,
                'createdBy' => $adminId,
            ]);
        }

        $db->update('umroh_tabungan', [
            'status' => 'Batal',
            'catatan' => trim(strip_tags($catatan)) ?: 'Dibatalkan melalui tiket #' . $ticket->idTiketUmroh,
        ], ['idTabunganUmroh' => $ticket->idTabunganUmroh]);

        $after = $this->getTabunganSnapshot($db, $ticket->idTabunganUmroh);
        $after->nominalRefund = $refund;
        $after->metodeRefund = $metode;
        $this->insertPerubahan($db, $ticket->idTabunganUmroh, $ticket->idTiketUmroh, 'Pembatalan', $before, $after, $catatan, $adminId, $audit);
    }

    protected function processEndapBatal($db, $ticket, $before, $catatan, $adminId, $audit = [])
    {
        $db->update('umroh_tabungan', [
            'status' => 'Batal',
            'catatan' => trim(strip_tags($catatan)) ?: 'Dibatalkan melalui tiket #' . $ticket->idTiketUmroh . ' dengan dana diendapkan.',
        ], ['idTabunganUmroh' => $ticket->idTabunganUmroh]);

        $after = $this->getTabunganSnapshot($db, $ticket->idTabunganUmroh);
        $after->prosesDana = 'Diendapkan';
        $this->insertPerubahan($db, $ticket->idTabunganUmroh, $ticket->idTiketUmroh, 'Pembatalan', $before, $after, $catatan, $adminId, $audit);
    }

    protected function processUbahRencana($db, $Request, $ticket, $before, $catatan, $adminId, $audit = [])
    {
        $idPaketUmroh = (int) ($Request->idPaketUmroh ?? $before->idPaketUmroh);
        $idJadwalUmroh = (int) ($Request->idJadwalUmroh ?? 0);
        $jumlahOrang = max(1, (int) ($Request->jumlahOrang ?? $before->jumlahOrang));
        $targetDana = $this->toInt($Request->targetDana ?? 0);
        $setoranRencanaBulanan = $this->toInt($Request->setoranRencanaBulanan ?? 0);

        if ($idPaketUmroh <= 0) {
            throw new \Exception('Paket tujuan wajib dipilih.');
        }

        if ($idJadwalUmroh <= 0) {
            $idJadwalUmroh = null;
        }

        if ($targetDana <= 0) {
            $targetDana = $this->calculateTargetDana($db, $idPaketUmroh, $idJadwalUmroh, $jumlahOrang);
        }

        if ($targetDana <= 0) {
            throw new \Exception('Target dana baru belum valid.');
        }

        $db->update('umroh_tabungan', [
            'idPaketUmroh' => $idPaketUmroh,
            'idJadwalUmroh' => $idJadwalUmroh,
            'jumlahOrang' => $jumlahOrang,
            'targetDana' => $targetDana,
            'setoranRencanaBulanan' => $setoranRencanaBulanan,
            'status' => 'Aktif',
            'catatan' => trim(strip_tags($catatan)) ?: 'Rencana diperbarui melalui tiket #' . $ticket->idTiketUmroh,
        ], ['idTabunganUmroh' => $ticket->idTabunganUmroh]);

        $after = $this->getTabunganSnapshot($db, $ticket->idTabunganUmroh);
        $jenis = in_array($ticket->jenis, ['Tambah Orang', 'Upgrade Paket', 'Ganti Jadwal']) ? $ticket->jenis : 'Lainnya';
        $this->insertPerubahan($db, $ticket->idTabunganUmroh, $ticket->idTiketUmroh, $jenis, $before, $after, $catatan, $adminId, $audit);
    }

    protected function processPenarikan($db, $Request, $ticket, $before, $catatan, $adminId, $audit = [])
    {
        $nominal = $this->toInt($Request->nominalPenarikan ?? 0);
        $tanggal = $Request->tanggalPenarikan ?? date('Y-m-d');
        if ($nominal <= 0) {
            throw new \Exception('Nominal penarikan wajib diisi.');
        }

        $db->insert('umroh_tabungan_mutasi', [
            'idTabunganUmroh' => $ticket->idTabunganUmroh,
            'tanggal' => $tanggal,
            'periodeBulan' => (int) date('n', strtotime($tanggal)),
            'periodeTahun' => (int) date('Y', strtotime($tanggal)),
            'tipe' => 'Penarikan',
            'nominal' => $nominal,
            'keterangan' => trim(strip_tags($catatan)) ?: 'Penarikan dana melalui tiket #' . $ticket->idTiketUmroh,
            'createdBy' => $adminId,
        ]);

        $after = $this->getTabunganSnapshot($db, $ticket->idTabunganUmroh);
        $after->nominalPenarikan = $nominal;
        $this->insertPerubahan($db, $ticket->idTabunganUmroh, $ticket->idTiketUmroh, 'Penarikan Dana', $before, $after, $catatan, $adminId, $audit);
        $this->syncStatusLunas($db, $ticket->idTabunganUmroh);
    }

    protected function syncStatusLunas($db, $idTabunganUmroh)
    {
        $summary = $this->firstRow($db->safeQuery("
            SELECT
                t.targetDana,
                t.status,
                COALESCE(SUM(CASE WHEN m.tipe = 'Penarikan' THEN -m.nominal ELSE m.nominal END), 0) AS totalSetoran
            FROM umroh_tabungan t
            LEFT JOIN umroh_tabungan_mutasi m ON m.idTabunganUmroh = t.idTabunganUmroh
            WHERE t.idTabunganUmroh = ?
            GROUP BY t.idTabunganUmroh
        ", [$idTabunganUmroh]));

        if (!empty($summary) && $summary->status === 'Aktif' && (int) $summary->targetDana > 0 && (int) $summary->totalSetoran >= (int) $summary->targetDana) {
            $db->update('umroh_tabungan', ['status' => 'Lunas'], ['idTabunganUmroh' => $idTabunganUmroh]);
        }
    }

    protected function getTickets($db, $idTabunganUmroh)
    {
        return $db->safeQuery("
            SELECT
                tk.*,
                a.nama,
                COALESCE(pm.jumlahPesan, 0) AS jumlahPesan,
                pm.pesanTerakhir
            FROM umroh_tabungan_tiket tk
            INNER JOIN anggota a ON a.idAnggota = tk.idAnggota
            LEFT JOIN (
                SELECT idTiketUmroh, COUNT(*) AS jumlahPesan, MAX(created_at) AS pesanTerakhir
                FROM umroh_tabungan_tiket_pesan
                GROUP BY idTiketUmroh
            ) pm ON pm.idTiketUmroh = tk.idTiketUmroh
            WHERE tk.idTabunganUmroh = ?
            ORDER BY FIELD(tk.status, 'Menunggu Review', 'Butuh Info Anggota', 'Menunggu Persetujuan Anggota', 'Menunggu Persetujuan Admin', 'Disetujui', 'Diproses', 'Ditolak', 'Selesai'), tk.updated_at DESC
        ", [$idTabunganUmroh]);
    }

    protected function getTicket($db, $idTiketUmroh)
    {
        return $this->firstRow($db->safeQuery("
            SELECT
                tk.*,
                a.nama,
                a.nomorPekerja,
                t.idPaketUmroh,
                t.idJadwalUmroh,
                t.jumlahOrang,
                t.targetDana,
                t.setoranRencanaBulanan,
                p.kodePaket,
                p.namaPaket,
                j.tanggalBerangkat,
                j.deadlinePelunasan,
                COALESCE(m.totalSetoran, 0) AS totalSetoran
            FROM umroh_tabungan_tiket tk
            INNER JOIN umroh_tabungan t ON t.idTabunganUmroh = tk.idTabunganUmroh
            INNER JOIN anggota a ON a.idAnggota = tk.idAnggota
            INNER JOIN umroh_paket p ON p.idPaketUmroh = t.idPaketUmroh
            LEFT JOIN umroh_jadwal_keberangkatan j ON j.idJadwalUmroh = t.idJadwalUmroh
            LEFT JOIN (
                SELECT idTabunganUmroh, SUM(CASE WHEN tipe = 'Penarikan' THEN -nominal ELSE nominal END) AS totalSetoran
                FROM umroh_tabungan_mutasi
                GROUP BY idTabunganUmroh
            ) m ON m.idTabunganUmroh = t.idTabunganUmroh
            WHERE tk.idTiketUmroh = ?
        ", [$idTiketUmroh]));
    }

    protected function getTicketMessages($db, $idTiketUmroh)
    {
        return $db->safeQuery("
            SELECT
                ps.*,
                a.nama AS namaPengirim
            FROM umroh_tabungan_tiket_pesan ps
            LEFT JOIN anggota a ON a.idAnggota = ps.idPengirim
            WHERE ps.idTiketUmroh = ?
            ORDER BY ps.created_at ASC, ps.idPesanTiketUmroh ASC
        ", [$idTiketUmroh]);
    }

    protected function getTicketAudits($db, $idTiketUmroh)
    {
        return $db->safeQuery("
            SELECT *
            FROM umroh_tabungan_tiket_audit
            WHERE idTiketUmroh = ?
            ORDER BY created_at ASC, idAuditTiketUmroh ASC
        ", [$idTiketUmroh]);
    }

    protected function getTabunganSnapshot($db, $idTabunganUmroh)
    {
        return $this->firstRow($db->safeQuery("
            SELECT
                t.*,
                p.kodePaket,
                p.namaPaket,
                j.tanggalBerangkat,
                j.deadlinePelunasan,
                COALESCE(m.totalSetoran, 0) AS totalSetoran
            FROM umroh_tabungan t
            INNER JOIN umroh_paket p ON p.idPaketUmroh = t.idPaketUmroh
            LEFT JOIN umroh_jadwal_keberangkatan j ON j.idJadwalUmroh = t.idJadwalUmroh
            LEFT JOIN (
                SELECT idTabunganUmroh, SUM(CASE WHEN tipe = 'Penarikan' THEN -nominal ELSE nominal END) AS totalSetoran
                FROM umroh_tabungan_mutasi
                GROUP BY idTabunganUmroh
            ) m ON m.idTabunganUmroh = t.idTabunganUmroh
            WHERE t.idTabunganUmroh = ?
        ", [$idTabunganUmroh]));
    }

    protected function calculateTargetDana($db, $idPaketUmroh, $idJadwalUmroh, $jumlahOrang)
    {
        if ($idJadwalUmroh) {
            $harga = (int) $db->single("
                SELECT COALESCE(NULLIF(j.hargaPaket, 0), p.hargaDasar, 0)
                FROM umroh_jadwal_keberangkatan j
                INNER JOIN umroh_paket p ON p.idPaketUmroh = j.idPaketUmroh
                WHERE j.idJadwalUmroh = ? AND p.idPaketUmroh = ?
            ", [$idJadwalUmroh, $idPaketUmroh]);
        } else {
            $harga = (int) $db->single("SELECT COALESCE(hargaDasar, 0) FROM umroh_paket WHERE idPaketUmroh = ?", [$idPaketUmroh]);
        }

        return $harga * max(1, (int) $jumlahOrang);
    }

    protected function insertPerubahan($db, $idTabunganUmroh, $idTiketUmroh, $jenis, $before, $after, $catatan, $adminId, $audit = [])
    {
        $db->insert('umroh_tabungan_perubahan', [
            'idTabunganUmroh' => $idTabunganUmroh,
            'idTiketUmroh' => $idTiketUmroh,
            'jenis' => $jenis,
            'dataSebelum' => json_encode($before),
            'dataSesudah' => json_encode($after),
            'catatan' => $catatan,
            'createdBy' => $adminId,
            'ip' => $audit['ip'] ?? null,
            'device' => $audit['device'] ?? null,
            'lokasi' => $audit['lokasi'] ?? null,
        ]);
    }

    protected function buildStats($rows)
    {
        $rows = collect($rows);

        return [
            'totalAnggota' => $rows->count(),
            'totalJamaah' => $rows->sum('jumlahOrang'),
            'aktif' => $rows->where('status', 'Aktif')->count(),
            'lunas' => $rows->where('status', 'Lunas')->count(),
            'targetDana' => $rows->sum('targetDana'),
            'totalSetoran' => $rows->sum('totalSetoran'),
            'tiketTerbuka' => $rows->sum('tiketTerbuka'),
        ];
    }

    protected function normalizeTabunganRows($rows)
    {
        return array_map(function ($row) {
            $row = $this->normalizeNumeric($row);
            $row->sisaTarget = max(0, (int) $row->targetDana - (int) $row->totalSetoran);
            $row->persenProgress = (int) $row->targetDana > 0
                ? min(100, round(((int) $row->totalSetoran / (int) $row->targetDana) * 100, 2))
                : 0;

            return $row;
        }, $rows);
    }

    protected function normalizeRows($rows)
    {
        return array_map(function ($row) {
            return $this->normalizeNumeric($row);
        }, $rows);
    }

    protected function normalizeNumeric($row)
    {
        foreach ([
            'idTabunganUmroh',
            'idMutasiUmroh',
            'idAnggota',
            'idPaketUmroh',
            'idJadwalUmroh',
            'idTiketUmroh',
            'idPesanTiketUmroh',
            'targetDana',
            'jumlahOrang',
            'uangMuka',
            'setoranRencanaBulanan',
            'hargaDasar',
            'hargaPaket',
            'hargaFinal',
            'uangMukaMinimal',
            'totalSetoran',
            'sisaTarget',
            'nominal',
            'periodeBulan',
            'periodeTahun',
            'jumlahMutasi',
            'durasiHari',
            'jumlahPesan',
            'tiketTerbuka',
        ] as $field) {
            if (isset($row->$field)) {
                $row->$field = (int) $row->$field;
            }
        }

        return $row;
    }

    protected function firstRow($rows)
    {
        return !empty($rows) ? $rows[0] : null;
    }

    protected function getAdminId($Session)
    {
        return (int) ($Session['admin']->idAnggota ?? 0);
    }

    protected function jenisTiket()
    {
        return ['Pembatalan', 'Tambah Orang', 'Upgrade Paket', 'Ganti Jadwal', 'Penarikan Dana', 'Lainnya'];
    }

    protected function statusTiket()
    {
        return ['Menunggu Review', 'Butuh Info Anggota', 'Menunggu Persetujuan Anggota', 'Menunggu Persetujuan Admin', 'Disetujui', 'Ditolak', 'Diproses', 'Selesai'];
    }

    protected function sanitizeHtml($value)
    {
        $value = (string) $value;
        $value = preg_replace('/<\s*(script|style)[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $value);
        $value = preg_replace('/\son\w+\s*=\s*(".*?"|\'.*?\'|[^\s>]+)/i', '', $value);
        $value = preg_replace('/(href|src)\s*=\s*("|\')\s*javascript:.*?\2/i', '$1="#"', $value);
        return trim($value);
    }

    protected function isHtmlBlank($value)
    {
        $text = trim(html_entity_decode(strip_tags((string) $value)));
        return $text === '';
    }

    protected function toInt($value)
    {
        return (int) preg_replace('/[^0-9]/', '', (string) $value);
    }

    protected function json($status, $message, $data = [])
    {
        echo json_encode([
            'status' => $status,
            'message' => $message,
            'data' => $data,
        ]);
    }
}
