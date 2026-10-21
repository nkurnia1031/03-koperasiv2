<?php

namespace app;

use Throwable;

class TabunganUmrohController
{
    protected $judul;

    public function __construct()
    {
        $this->judul = "Tabungan Umroh";
    }

    public function Index($Request, $Session, $blade)
    {
        $data = [
            'judul' => $this->judul,
            'induk' => 'TabunganUmroh',
            'path' => 'Pages.TabunganUmroh.Index',
            'link' => 'TabunganUmroh',
            'icon' => 'fas fa-fw fa-kaaba',
        ];

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session
        ]);
    }

    public function Progress($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Progress Tabungan Umroh',
            'induk' => 'TabunganUmroh',
            'path' => 'Pages.TabunganUmroh.Index',
            'link' => 'TabunganUmroh',
            'icon' => 'fas fa-fw fa-route',
            'mode' => 'progress',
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
            $idAnggota = $this->getIdAnggota($Session);
            if ($idAnggota <= 0) {
                $this->json(false, 'Sesi anggota tidak valid.');
                return;
            }

            $db = DB::con();
            $currentDate = DB::driver() === 'sqlite' ? "date('now', 'localtime')" : 'CURDATE()';

            $paket = $db->run("
                SELECT
                    idPaketUmroh, kodePaket, namaPaket, namaPpiu, noIzinPpiu,
                    jenisPaket, hargaDasar, uangMukaMinimal, durasiHari,
                    hotelMakkah, hotelMadinah, maskapai, fasilitas, deskripsi,
                    gambar, brosur, status, urutan
                FROM umroh_paket
                WHERE status = 'Aktif' AND deleted_at IS NULL
                ORDER BY urutan ASC, namaPaket ASC
            ");

            $jadwal = $db->run("
                SELECT
                    j.*,
                    p.namaPaket,
                    p.kodePaket,
                    COALESCE(NULLIF(j.hargaPaket, 0), p.hargaDasar) AS hargaFinal
                FROM umroh_jadwal_keberangkatan j
                INNER JOIN umroh_paket p ON p.idPaketUmroh = j.idPaketUmroh
                WHERE j.status = 'Dibuka'
                    AND j.tanggalBerangkat >= {$currentDate}
                    AND j.deleted_at IS NULL
                    AND p.status = 'Aktif'
                    AND p.deleted_at IS NULL
                ORDER BY j.tanggalBerangkat ASC
            ");

            $tabungan = $this->getTabunganAktif($db, $idAnggota);
            if (empty($tabungan)) {
                $tabungan = $this->getTabunganAktif($db, $idAnggota, false);
            }
            $mutasi = [];
            $tickets = [];
            $totalSetoran = 0;

            if (!empty($tabungan)) {
                $mutasi = $db->safeQuery("
                    SELECT *
                    FROM umroh_tabungan_mutasi
                    WHERE idTabunganUmroh = ?
                    ORDER BY tanggal DESC, idMutasiUmroh DESC
                ", [$tabungan->idTabunganUmroh]);

                $totalSetoran = (int) $db->single("
                    SELECT COALESCE(SUM(CASE WHEN tipe = 'Penarikan' THEN -nominal ELSE nominal END), 0)
                    FROM umroh_tabungan_mutasi
                    WHERE idTabunganUmroh = ?
                ", [$tabungan->idTabunganUmroh]);

                $tickets = $this->getTickets($db, $tabungan->idTabunganUmroh, $idAnggota);
            }

            echo json_encode([
                'status' => true,
                'data' => [
                    'paket' => $this->normalizeRows($paket),
                    'jadwal' => $this->normalizeRows($jadwal),
                    'tabungan' => $this->normalizeTabungan($tabungan, $totalSetoran),
                    'mutasi' => $this->normalizeRows($mutasi),
                    'tickets' => $this->normalizeRows($tickets),
                    'jenisTiket' => $this->jenisTiket(),
                    'statusTiket' => $this->statusTiket(),
                ]
            ]);
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Data Tabungan Umroh belum siap. Pastikan SQL import Tabungan Umroh sudah dijalankan.',
            ]);
        }
    }

    public function Komit($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idAnggota = $this->getIdAnggota($Session);
            if ($idAnggota <= 0) {
                $this->json(false, 'Sesi anggota tidak valid.');
                return;
            }

            $db = DB::con();
            $db->beginTransaction();
            $forUpdate = DB::driver() === 'sqlite' ? '' : ' FOR UPDATE';

            $existing = $this->firstRow($db->safeQuery(
                "SELECT idTabunganUmroh FROM umroh_tabungan WHERE idAnggota = ? AND status = 'Aktif'{$forUpdate}",
                [$idAnggota]
            ));
            if (!empty($existing)) {
                return $this->rejectCommit($db, 'Anda masih memiliki tabungan umroh aktif.');
            }

            $idPaketUmroh = (int) ($Request->idPaketUmroh ?? 0);
            $idJadwalUmroh = (int) ($Request->idJadwalUmroh ?? 0);
            $targetDana = $this->toInt($Request->targetDana ?? 0);
            $jumlahOrang = max(1, (int) ($Request->jumlahOrang ?? 1));
            $uangMuka = $this->toInt($Request->uangMuka ?? 0);
            $setoranRencanaBulanan = $this->toInt($Request->setoranRencanaBulanan ?? 0);
            $tenorBulan = max(1, min(60, (int) ($Request->tenorBulan ?? 1)));

            if ($idPaketUmroh <= 0 || $setoranRencanaBulanan <= 0) {
                return $this->rejectCommit($db, 'Pilih paket dan pastikan hasil simulasi tabungan sudah valid.');
            }

            $paket = $this->firstRow($db->safeQuery("
                SELECT idPaketUmroh, hargaDasar, uangMukaMinimal
                FROM umroh_paket
                WHERE idPaketUmroh = ? AND status = 'Aktif' AND deleted_at IS NULL
            ", [$idPaketUmroh]));

            if (empty($paket)) {
                return $this->rejectCommit($db, 'Paket umroh tidak tersedia. Silakan pilih paket yang masih aktif.');
            }

            if ($idJadwalUmroh <= 0) {
                $idJadwalUmroh = null;
            }

            $jadwal = null;
            if ($idJadwalUmroh !== null) {
                $currentDate = DB::driver() === 'sqlite' ? "date('now', 'localtime')" : 'CURDATE()';
                $jadwal = $this->firstRow($db->safeQuery("
                    SELECT idJadwalUmroh, hargaPaket, deadlinePelunasan
                    FROM umroh_jadwal_keberangkatan
                    WHERE idJadwalUmroh = ?
                        AND idPaketUmroh = ?
                        AND status = 'Dibuka'
                        AND tanggalBerangkat >= {$currentDate}
                        AND (deadlinePelunasan IS NULL OR deadlinePelunasan >= {$currentDate})
                        AND deleted_at IS NULL
                ", [$idJadwalUmroh, $idPaketUmroh]));

                if (empty($jadwal)) {
                    return $this->rejectCommit($db, 'Jadwal tidak tersedia untuk paket ini. Pilih jadwal yang masih dibuka.');
                }
            }

            $hargaPerOrang = (int) (($jadwal && (int) $jadwal->hargaPaket > 0)
                ? $jadwal->hargaPaket
                : $paket->hargaDasar);
            $targetDanaExpected = $hargaPerOrang * $jumlahOrang;
            $uangMukaMinimal = (int) $paket->uangMukaMinimal * $jumlahOrang;

            if ($targetDana !== $targetDanaExpected) {
                return $this->rejectCommit($db, 'Harga paket berubah. Muat ulang simulasi sebelum menyimpan rencana.');
            }
            if ($uangMuka < $uangMukaMinimal) {
                return $this->rejectCommit($db, 'Uang muka minimal untuk jumlah jamaah ini adalah Rp. ' . number_format($uangMukaMinimal, 0, ',', '.') . '.');
            }
            if ($uangMuka > $targetDanaExpected) {
                return $this->rejectCommit($db, 'Uang muka tidak boleh lebih besar dari target biaya paket.');
            }

            if ($jadwal && $jadwal->deadlinePelunasan) {
                $today = new \DateTimeImmutable('today');
                $deadline = new \DateTimeImmutable((string) $jadwal->deadlinePelunasan);
                $days = max(1, (int) $today->diff($deadline)->format('%r%a'));
                $tenorBulan = max(1, (int) ceil($days / 30));
            }

            $setoranExpected = (int) ceil(max(0, $targetDanaExpected - $uangMuka) / $tenorBulan);
            if ($setoranRencanaBulanan !== $setoranExpected) {
                return $this->rejectCommit($db, 'Estimasi setoran berubah. Muat ulang simulasi sebelum menyimpan rencana.');
            }

            $db->insert('umroh_tabungan', [
                'idAnggota' => $idAnggota,
                'idPaketUmroh' => $idPaketUmroh,
                'idJadwalUmroh' => $idJadwalUmroh,
                'jumlahOrang' => $jumlahOrang,
                'targetDana' => $targetDana,
                'uangMuka' => $uangMuka,
                'setoranRencanaBulanan' => $setoranRencanaBulanan,
                'tanggalMulai' => date('Y-m-d'),
                'status' => 'Aktif',
                'catatan' => 'Komitmen dibuat dari dashboard anggota.'
            ]);

            $db->commit();
            $this->json(true, 'Paket tabungan umroh berhasil dipilih.');
        } catch (Throwable $th) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            echo json_encode([
                'status' => false,
                'message' => 'Komitmen tabungan umroh belum bisa disimpan.',
            ]);
        }
    }

    public function TiketStore($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idAnggota = $this->getIdAnggota($Session);
            if ($idAnggota <= 0) {
                $this->json(false, 'Sesi anggota tidak valid.');
                return;
            }

            $db = DB::con();
            $tabungan = $this->getTabunganAktif($db, $idAnggota);
            if (empty($tabungan)) {
                $this->json(false, 'Tabungan aktif belum ditemukan.');
                return;
            }

            $jenis = $Request->jenis ?? 'Lainnya';
            if (!in_array($jenis, $this->jenisTiket())) {
                $jenis = 'Lainnya';
            }

            $judul = trim($Request->judul ?? '');
            $detail = $this->sanitizeHtml($Request->detail ?? '');
            if ($judul === '') {
                $judul = $jenis . ' Tabungan Umroh';
            }

            if ($this->isHtmlBlank($detail)) {
                $this->json(false, 'Detail request wajib diisi.');
                return;
            }

            $payload = [
                'jumlahOrang' => max(1, (int) ($Request->jumlahOrang ?? $tabungan->jumlahOrang ?? 1)),
                'idPaketUmroh' => (int) ($Request->idPaketUmroh ?? 0),
                'idJadwalUmroh' => (int) ($Request->idJadwalUmroh ?? 0),
                'nominal' => $this->toInt($Request->nominal ?? 0),
                'metodeRefund' => trim($Request->metodeRefund ?? ''),
                'rekeningRefund' => trim($Request->rekeningRefund ?? ''),
            ];

            $db->insert('umroh_tabungan_tiket', [
                'idTabunganUmroh' => $tabungan->idTabunganUmroh,
                'idAnggota' => $idAnggota,
                'jenis' => $jenis,
                'judul' => $judul,
                'detail' => $detail,
                'payload' => json_encode($payload),
                'status' => 'Menunggu Review',
                'sumber' => 'Anggota',
                'prosesDana' => 'Belum Diputuskan',
                'createdBy' => $idAnggota,
            ]);

            $idTiketUmroh = (int) $db->single('SELECT LAST_INSERT_ID()', []);
            $audit = $this->auditMeta();
            $this->insertTicketMessage($db, $idTiketUmroh, 'Anggota', $idAnggota, $detail, $audit);
            $this->insertTicketAudit($db, $idTiketUmroh, 'Anggota', $idAnggota, 'Membuat Tiket', null, null, 'Menunggu Review', $detail, $audit);

            $this->json(true, 'Tiket request berhasil dikirim ke admin.', ['idTiketUmroh' => $idTiketUmroh]);
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Tiket request belum bisa dikirim.',
            ]);
        }
    }

    public function TiketDetail($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idAnggota = $this->getIdAnggota($Session);
            $idTiketUmroh = (int) ($Request->idTiketUmroh ?? 0);
            if ($idAnggota <= 0 || $idTiketUmroh <= 0) {
                $this->json(false, 'Tiket tidak valid.');
                return;
            }

            $db = DB::con();
            $ticket = $this->firstRow($db->safeQuery("
                SELECT
                    tk.*,
                    t.targetDana,
                    COALESCE(m.totalSetoran, 0) AS totalSetoran,
                    p.namaPaket,
                    p.kodePaket
                FROM umroh_tabungan_tiket tk
                INNER JOIN umroh_tabungan t ON t.idTabunganUmroh = tk.idTabunganUmroh
                INNER JOIN umroh_paket p ON p.idPaketUmroh = t.idPaketUmroh
                LEFT JOIN (
                    SELECT idTabunganUmroh, SUM(CASE WHEN tipe = 'Penarikan' THEN -nominal ELSE nominal END) AS totalSetoran
                    FROM umroh_tabungan_mutasi
                    GROUP BY idTabunganUmroh
                ) m ON m.idTabunganUmroh = t.idTabunganUmroh
                WHERE tk.idTiketUmroh = ? AND tk.idAnggota = ?
            ", [$idTiketUmroh, $idAnggota]));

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
            ]);
        }
    }

    public function TiketPesan($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idAnggota = $this->getIdAnggota($Session);
            $idTiketUmroh = (int) ($Request->idTiketUmroh ?? 0);
            $pesan = $this->sanitizeHtml($Request->pesan ?? '');

            if ($idAnggota <= 0 || $idTiketUmroh <= 0 || $this->isHtmlBlank($pesan)) {
                $this->json(false, 'Pesan tiket wajib diisi.');
                return;
            }

            $db = DB::con();
            $ticket = $this->firstRow($db->safeQuery("
                SELECT idTiketUmroh, status
                FROM umroh_tabungan_tiket
                WHERE idTiketUmroh = ? AND idAnggota = ?
            ", [$idTiketUmroh, $idAnggota]));

            if (empty($ticket)) {
                $this->json(false, 'Tiket tidak ditemukan.');
                return;
            }

            if (in_array($ticket->status, ['Ditolak', 'Selesai'])) {
                $this->json(false, 'Tiket sudah ditutup.');
                return;
            }

            $this->insertTicketMessage($db, $idTiketUmroh, 'Anggota', $idAnggota, $pesan, $this->auditMeta());

            if ($ticket->status === 'Butuh Info Anggota') {
                $db->update('umroh_tabungan_tiket', ['status' => 'Menunggu Review'], ['idTiketUmroh' => $idTiketUmroh]);
            }

            $this->json(true, 'Pesan berhasil dikirim.');
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Pesan tiket belum bisa dikirim.',
            ]);
        }
    }

    public function TiketApproval($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        try {
            $idAnggota = $this->getIdAnggota($Session);
            $idTiketUmroh = (int) ($Request->idTiketUmroh ?? 0);
            $keputusan = $Request->keputusan ?? 'approve';
            $catatan = $this->sanitizeHtml($Request->catatan ?? '');
            $audit = $this->auditMeta();

            if ($idAnggota <= 0 || $idTiketUmroh <= 0 || !in_array($keputusan, ['approve', 'tolak'])) {
                $this->json(false, 'Keputusan tiket tidak valid.');
                return;
            }

            $db = DB::con();
            $ticket = $this->firstRow($db->safeQuery("
                SELECT idTiketUmroh, idAnggota, status
                FROM umroh_tabungan_tiket
                WHERE idTiketUmroh = ? AND idAnggota = ?
            ", [$idTiketUmroh, $idAnggota]));

            if (empty($ticket)) {
                $this->json(false, 'Tiket tidak ditemukan.');
                return;
            }

            if ($ticket->status !== 'Menunggu Persetujuan Anggota') {
                $this->json(false, 'Tiket ini belum menunggu persetujuan anggota.');
                return;
            }

            if ($keputusan === 'approve') {
                $db->update('umroh_tabungan_tiket', [
                    'status' => 'Disetujui',
                    'anggotaApprovedBy' => $idAnggota,
                    'anggotaApprovedAt' => date('Y-m-d H:i:s'),
                    'anggotaApprovedIp' => $audit['ip'],
                    'anggotaApprovedDevice' => $audit['device'],
                    'anggotaApprovedLokasi' => $audit['lokasi'],
                ], ['idTiketUmroh' => $idTiketUmroh]);

                $pesan = '<p><strong>Anggota menyetujui proposal proses tiket.</strong></p>';
                if (!$this->isHtmlBlank($catatan)) {
                    $pesan .= '<div>' . $catatan . '</div>';
                }
                $this->insertTicketMessage($db, $idTiketUmroh, 'Anggota', $idAnggota, $pesan, $audit);
                $this->insertTicketAudit($db, $idTiketUmroh, 'Anggota', $idAnggota, 'Menyetujui Proposal', 'Setuju', $ticket->status, 'Disetujui', $catatan, $audit);
                $this->json(true, 'Persetujuan anggota tersimpan. Admin dapat mengeksekusi tiket.');
                return;
            }

            $db->update('umroh_tabungan_tiket', [
                'status' => 'Ditolak',
                'anggotaApprovedBy' => $idAnggota,
                'anggotaApprovedAt' => date('Y-m-d H:i:s'),
                'anggotaApprovedIp' => $audit['ip'],
                'anggotaApprovedDevice' => $audit['device'],
                'anggotaApprovedLokasi' => $audit['lokasi'],
                'resolvedAt' => date('Y-m-d H:i:s'),
            ], ['idTiketUmroh' => $idTiketUmroh]);

            $pesan = '<p><strong>Anggota menolak proposal proses tiket.</strong></p>';
            if (!$this->isHtmlBlank($catatan)) {
                $pesan .= '<div>' . $catatan . '</div>';
            }
            $this->insertTicketMessage($db, $idTiketUmroh, 'Anggota', $idAnggota, $pesan, $audit);
            $this->insertTicketAudit($db, $idTiketUmroh, 'Anggota', $idAnggota, 'Menolak Proposal', 'Tolak', $ticket->status, 'Ditolak', $catatan, $audit);
            $this->json(true, 'Penolakan anggota tersimpan dan tiket ditutup.');
        } catch (Throwable $th) {
            echo json_encode([
                'status' => false,
                'message' => 'Keputusan tiket belum bisa disimpan.',
            ]);
        }
    }

    protected function getIdAnggota($Session)
    {
        return (int) ($Session['admin']->idAnggota ?? 0);
    }

    protected function getTabunganAktif($db, $idAnggota, $onlyActive = true)
    {
        $statusSql = $onlyActive ? "AND t.status = 'Aktif'" : '';

        return $this->firstRow($db->safeQuery("
            SELECT
                t.*,
                p.kodePaket,
                p.namaPaket,
                p.namaPpiu,
                p.noIzinPpiu,
                p.jenisPaket,
                p.hargaDasar,
                p.uangMukaMinimal,
                p.durasiHari,
                p.hotelMakkah,
                p.hotelMadinah,
                p.maskapai,
                j.tanggalBerangkat,
                j.tanggalPulang,
                j.deadlinePelunasan,
                j.hargaPaket AS hargaJadwal,
                COALESCE(NULLIF(j.hargaPaket, 0), p.hargaDasar, t.targetDana) AS hargaFinal
            FROM umroh_tabungan t
            INNER JOIN umroh_paket p ON p.idPaketUmroh = t.idPaketUmroh
            LEFT JOIN umroh_jadwal_keberangkatan j ON j.idJadwalUmroh = t.idJadwalUmroh
            WHERE t.idAnggota = ?
                {$statusSql}
            ORDER BY t.idTabunganUmroh DESC
            LIMIT 1
        ", [$idAnggota]));
    }

    protected function getTickets($db, $idTabunganUmroh, $idAnggota)
    {
        return $db->safeQuery("
            SELECT
                tk.*,
                COALESCE(pm.jumlahPesan, 0) AS jumlahPesan,
                pm.pesanTerakhir
            FROM umroh_tabungan_tiket tk
            LEFT JOIN (
                SELECT idTiketUmroh, COUNT(*) AS jumlahPesan, MAX(created_at) AS pesanTerakhir
                FROM umroh_tabungan_tiket_pesan
                GROUP BY idTiketUmroh
            ) pm ON pm.idTiketUmroh = tk.idTiketUmroh
            WHERE tk.idTabunganUmroh = ? AND tk.idAnggota = ?
            ORDER BY CASE tk.status
                WHEN 'Menunggu Review' THEN 1
                WHEN 'Butuh Info Anggota' THEN 2
                WHEN 'Menunggu Persetujuan Anggota' THEN 3
                WHEN 'Menunggu Persetujuan Admin' THEN 4
                WHEN 'Disetujui' THEN 5
                WHEN 'Diproses' THEN 6
                WHEN 'Ditolak' THEN 7
                WHEN 'Selesai' THEN 8
                ELSE 0
            END, tk.updated_at DESC
        ", [$idTabunganUmroh, $idAnggota]);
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

    protected function firstRow($rows)
    {
        return !empty($rows) ? $rows[0] : null;
    }

    protected function normalizeRows($rows)
    {
        return array_map(function ($row) {
            return $this->normalizeNumeric($row);
        }, $rows);
    }

    protected function normalizeTabungan($tabungan, $totalSetoran)
    {
        if (empty($tabungan)) {
            return null;
        }

        $tabungan = $this->normalizeNumeric($tabungan);
        $tabungan->totalSetoran = (int) $totalSetoran;
        $tabungan->sisaTarget = max(0, (int) $tabungan->targetDana - (int) $totalSetoran);
        $tabungan->persenProgress = (int) $tabungan->targetDana > 0
            ? min(100, round(((int) $totalSetoran / (int) $tabungan->targetDana) * 100, 2))
            : 0;

        return $tabungan;
    }

    protected function normalizeNumeric($row)
    {
        foreach ([
            'idPaketUmroh',
            'idJadwalUmroh',
            'idTabunganUmroh',
            'idMutasiUmroh',
            'idTiketUmroh',
            'idPesanTiketUmroh',
            'hargaDasar',
            'uangMukaMinimal',
            'hargaPaket',
            'hargaJadwal',
            'hargaFinal',
            'targetDana',
            'jumlahOrang',
            'uangMuka',
            'setoranRencanaBulanan',
            'nominal',
            'kuota',
            'durasiHari',
            'jumlahPesan',
            'totalSetoran',
        ] as $field) {
            if (isset($row->$field)) {
                $row->$field = (int) $row->$field;
            }
        }

        return $row;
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

    protected function rejectCommit($db, $message)
    {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $this->json(false, $message);
        return null;
    }
}
