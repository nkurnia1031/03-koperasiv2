<?php

namespace app;

class JadwalUmrohController extends Controller
{
    protected $archiveScope = 'aktif';

    public function __construct()
    {
        $this->judul = "Jadwal Keberangkatan Umroh";
        $this->allowedWhere = ['idPaketUmroh', 'tanggalBerangkat', 'status'];
        $this->selectFilter = ['idPaketUmroh', 'status'];
        $this->fulltext = '`catatan`';
        $this->mainModel = 'app\Model\JadwalUmroh';
        $this->hapusHuruf = [];
        $this->formatUang = ['hargaPaket'];
        $this->except = ['idJadwalUmroh'];
        $this->exceptForm = ['idJadwalUmroh', 'deleted_at'];
        $this->exceptExcel = ['deleted_at'];
        $this->tambahan = [];

        $this->Link = 'JadwalUmroh';
        $this->files = [];
        $this->SortBy = 'tanggalBerangkat';
        $this->SortWith = 'ASC';
        $this->selectWhere = [];
    }

    public function Index($Request, $Session, $blade)
    {
        $data = [
            'judul' => $this->judul,
            'induk' => 'TabunganUmroh',
            'path' => "Pages.$this->Link.Index",
            'link' => $this->Link,
            'icon' => 'fas fa-fw fa-calendar-alt',
        ];

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session
        ]);
    }

    public function IndexApi($Request, $Session, $blade)
    {
        header('Content-Type: application/json; charset=utf-8');

        if (is_array($Request)) {
            $Request = (object) $Request;
        } elseif (!is_object($Request)) {
            $Request = (object) [];
        }

        $scope = strtolower((string) ($Request->arsip ?? 'aktif'));
        if (!in_array($scope, ['aktif', 'nonaktif', 'diarsipkan', 'semua'], true)) {
            $scope = 'aktif';
        }

        $this->archiveScope = $scope;
        if ($scope === 'aktif') {
            $Request->status = ['Dibuka', 'Penuh', 'Berangkat'];
        } elseif ($scope === 'nonaktif') {
            $Request->status = ['Dibatalkan'];
        } elseif ($scope === 'diarsipkan') {
            unset($Request->status);
        }

        $this->tambahan['paket'] = $this->getDB()->safeQuery("SELECT idPaketUmroh, namaPaket, hargaDasar FROM umroh_paket WHERE status='Aktif' AND deleted_at IS NULL ORDER BY urutan ASC, namaPaket ASC", []);

        return parent::IndexApi($Request, $Session, $blade);
    }

    public function setModelBefore($x)
    {
        $statement = $x->getStatement();
        if ($this->archiveScope === 'diarsipkan') {
            $statement->with(' deleted_at IS NOT NULL');
        } elseif ($this->archiveScope !== 'semua') {
            $statement->with(' deleted_at IS NULL');
        }
        $x->setStatement($statement);

        return $x;
    }

    public function setModelAfter($x)
    {
        $paket = collect($this->getDB()->run("SELECT idPaketUmroh, namaPaket FROM umroh_paket"))->keyBy('idPaketUmroh');
        $impact = collect($this->getAllScheduleImpact($x->getDB()))->keyBy('idJadwalUmroh');
        $x->data = $x->data->map(function ($item) use ($paket) {
            if (isset($item->hargaPaket)) {
                $item->hargaPaket = (int) $item->hargaPaket;
            }
            $item->namaPaket = isset($paket[$item->idPaketUmroh]) ? $paket[$item->idPaketUmroh]->namaPaket : null;
            $item->isArchived = !empty($item->deleted_at);

            return $item;
        });

        $x->data = $x->data->map(function ($item) use ($impact) {
            $summary = $impact->get($item->idJadwalUmroh);
            $item->jumlahTabungan = (int) ($summary->jumlahTabungan ?? 0);
            $item->jumlahMutasi = (int) ($summary->jumlahMutasi ?? 0);
            $item->jumlahTiket = (int) ($summary->jumlahTiket ?? 0);
            $item->saldoTabungan = (int) ($summary->saldoTabungan ?? 0);
            $item->canForceDelete = $item->jumlahTabungan === 0;

            return $item;
        });

        return $x;
    }

    public function insert($model, $Request, $out)
    {
        $this->assertPackageAvailable($Request->input->idPaketUmroh ?? null);

        return parent::insert($model, $Request, $out);
    }

    public function afterUpdate($model, $Request, $id)
    {
        if (!empty($Request->cek['deleted_at'])) {
            throw new \Exception('Jadwal sedang diarsipkan. Pulihkan jadwal terlebih dahulu sebelum mengubah datanya.');
        }

        $this->assertPackageAvailable($Request->input->idPaketUmroh ?? null);
        $model->upData($Request, [$model->primary => $id]);
    }

    public function hapus($model, $Request, $out)
    {
        $id = (int) ($Request->key ?? 0);
        if ($id <= 0) {
            throw new \Exception('Jadwal yang akan diarsipkan tidak valid.');
        }

        $db = $model->getDB();
        $jadwal = $this->firstRow($db->safeQuery(
            'SELECT idJadwalUmroh, deleted_at FROM umroh_jadwal_keberangkatan WHERE idJadwalUmroh = ?',
            [$id]
        ));

        if (empty($jadwal)) {
            throw new \Exception('Jadwal keberangkatan tidak ditemukan atau sudah dihapus.');
        }

        if (!empty($jadwal->deleted_at)) {
            $out['msg'] = 'Jadwal keberangkatan sudah berada di arsip.';
        } else {
            $db->update('umroh_jadwal_keberangkatan', [
                'deleted_at' => date('Y-m-d H:i:s'),
            ], ['idJadwalUmroh' => $id]);
            $out['msg'] = 'Jadwal keberangkatan berhasil diarsipkan. Data tabungan dan riwayat tetap tersimpan.';
        }

        $out['impact'] = $this->getScheduleImpact($db, $id);
        $out['filter'] = array_values($this->prepareFilter(collect($model->fields), $db, $model->getTable()));

        return $out;
    }

    public function Restore($Request, $Session, $blade)
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return $this->jsonResponse(false, 'Metode request untuk memulihkan jadwal tidak valid.');
        }

        try {
            $id = (int) ($Request->key ?? 0);
            $db = $this->scheduleDB();
            $jadwal = $this->firstRow($db->safeQuery(
                'SELECT idJadwalUmroh, deleted_at FROM umroh_jadwal_keberangkatan WHERE idJadwalUmroh = ?',
                [$id]
            ));

            if ($id <= 0 || empty($jadwal)) {
                return $this->jsonResponse(false, 'Jadwal keberangkatan tidak ditemukan.');
            }

            if (empty($jadwal->deleted_at)) {
                return $this->jsonResponse(true, 'Jadwal sudah berada di daftar operasional.', [
                    'impact' => $this->getScheduleImpact($db, $id),
                ]);
            }

            $db->update('umroh_jadwal_keberangkatan', [
                'deleted_at' => null,
            ], ['idJadwalUmroh' => $id]);

            $this->writeActionLog('Memulihkan Jadwal Umroh', $Request, $Session, $id);

            return $this->jsonResponse(true, 'Jadwal keberangkatan berhasil dipulihkan tanpa mengubah status bisnisnya.', [
                'impact' => $this->getScheduleImpact($db, $id),
            ]);
        } catch (\Throwable $th) {
            return $this->jsonResponse(false, 'Jadwal keberangkatan belum dapat dipulihkan. Silakan coba lagi.');
        }
    }

    public function ForceDelete($Request, $Session, $blade)
    {
        if (($Session['admin']->level ?? '') !== 'Admin') {
            return $this->jsonResponse(false, 'Hanya Admin yang dapat menghapus jadwal secara permanen.');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'DELETE') {
            return $this->jsonResponse(false, 'Metode request untuk hapus permanen tidak valid.');
        }

        $db = $this->scheduleDB();
        try {
            $id = (int) ($Request->key ?? 0);
            if ($id <= 0) {
                return $this->jsonResponse(false, 'Jadwal yang akan dihapus tidak valid.');
            }

            $db->beginTransaction();
            $jadwal = $this->firstRow($db->safeQuery(
                'SELECT idJadwalUmroh, deleted_at FROM umroh_jadwal_keberangkatan WHERE idJadwalUmroh = ? FOR UPDATE',
                [$id]
            ));

            if (empty($jadwal)) {
                $db->rollBack();
                return $this->jsonResponse(false, 'Jadwal keberangkatan tidak ditemukan atau sudah dihapus.');
            }

            if (empty($jadwal->deleted_at)) {
                $db->rollBack();
                return $this->jsonResponse(false, 'Arsipkan jadwal terlebih dahulu sebelum menghapusnya secara permanen.');
            }

            $impact = $this->getScheduleImpact($db, $id);
            if ($impact['jumlahTabungan'] > 0) {
                $db->rollBack();
                return $this->jsonResponse(false, $this->dependencyMessage($impact), [
                    'impact' => $impact,
                ]);
            }

            $db->delete('umroh_jadwal_keberangkatan', ['idJadwalUmroh' => $id]);
            $db->commit();
            $this->writeActionLog('Menghapus Permanen Jadwal Umroh', $Request, $Session, $id);

            return $this->jsonResponse(true, 'Jadwal kosong berhasil dihapus secara permanen.', [
                'impact' => $impact,
            ]);
        } catch (\Throwable $th) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            return $this->jsonResponse(false, 'Jadwal tidak dapat dihapus permanen karena masih dilindungi relasi data. Gunakan pengelolaan Tabungan Umroh terlebih dahulu.');
        }
    }

    protected function assertPackageAvailable($idPaketUmroh)
    {
        $id = (int) $idPaketUmroh;
        if ($id <= 0) {
            throw new \Exception('Paket Umroh wajib dipilih.');
        }

        $package = $this->firstRow($this->scheduleDB()->safeQuery(
            "SELECT idPaketUmroh FROM umroh_paket WHERE idPaketUmroh = ? AND status = 'Aktif' AND deleted_at IS NULL",
            [$id]
        ));
        if (empty($package)) {
            throw new \Exception('Paket Umroh tidak tersedia untuk jadwal baru. Pilih paket Aktif yang belum diarsipkan.');
        }
    }

    protected function getAllScheduleImpact($db)
    {
        return $db->safeQuery("
            SELECT
                j.idJadwalUmroh,
                (SELECT COUNT(*) FROM umroh_tabungan t WHERE t.idJadwalUmroh = j.idJadwalUmroh) AS jumlahTabungan,
                (SELECT COUNT(*)
                 FROM umroh_tabungan_mutasi m
                 INNER JOIN umroh_tabungan t ON t.idTabunganUmroh = m.idTabunganUmroh
                 WHERE t.idJadwalUmroh = j.idJadwalUmroh) AS jumlahMutasi,
                (SELECT COUNT(*)
                 FROM umroh_tabungan_tiket tk
                 INNER JOIN umroh_tabungan t ON t.idTabunganUmroh = tk.idTabunganUmroh
                 WHERE t.idJadwalUmroh = j.idJadwalUmroh) AS jumlahTiket,
                (SELECT COALESCE(SUM(CASE WHEN m.tipe = 'Penarikan' THEN -m.nominal ELSE m.nominal END), 0)
                 FROM umroh_tabungan_mutasi m
                 INNER JOIN umroh_tabungan t ON t.idTabunganUmroh = m.idTabunganUmroh
                 WHERE t.idJadwalUmroh = j.idJadwalUmroh) AS saldoTabungan
            FROM umroh_jadwal_keberangkatan j
        ", []);
    }

    protected function getScheduleImpact($db, $id)
    {
        $row = $this->firstRow($db->safeQuery("
            SELECT
                (SELECT COUNT(*) FROM umroh_tabungan t WHERE t.idJadwalUmroh = j.idJadwalUmroh) AS jumlahTabungan,
                (SELECT COUNT(*)
                 FROM umroh_tabungan_mutasi m
                 INNER JOIN umroh_tabungan t ON t.idTabunganUmroh = m.idTabunganUmroh
                 WHERE t.idJadwalUmroh = j.idJadwalUmroh) AS jumlahMutasi,
                (SELECT COUNT(*)
                 FROM umroh_tabungan_tiket tk
                 INNER JOIN umroh_tabungan t ON t.idTabunganUmroh = tk.idTabunganUmroh
                 WHERE t.idJadwalUmroh = j.idJadwalUmroh) AS jumlahTiket,
                (SELECT COALESCE(SUM(CASE WHEN m.tipe = 'Penarikan' THEN -m.nominal ELSE m.nominal END), 0)
                 FROM umroh_tabungan_mutasi m
                 INNER JOIN umroh_tabungan t ON t.idTabunganUmroh = m.idTabunganUmroh
                 WHERE t.idJadwalUmroh = j.idJadwalUmroh) AS saldoTabungan
            FROM umroh_jadwal_keberangkatan j
            WHERE j.idJadwalUmroh = ?
        ", [$id]));

        return [
            'jumlahTabungan' => (int) ($row->jumlahTabungan ?? 0),
            'jumlahMutasi' => (int) ($row->jumlahMutasi ?? 0),
            'jumlahTiket' => (int) ($row->jumlahTiket ?? 0),
            'saldoTabungan' => (int) ($row->saldoTabungan ?? 0),
        ];
    }

    protected function dependencyMessage($impact)
    {
        return 'Jadwal tidak dapat dihapus permanen karena masih memiliki '
            . $impact['jumlahTabungan'] . ' tabungan anggota, '
            . $impact['jumlahMutasi'] . ' mutasi, dan '
            . $impact['jumlahTiket'] . ' tiket. '
            . 'Saldo, tabungan, tiket, pesan, dan audit tidak boleh dihapus. Gunakan mekanisme pembatalan Tabungan Umroh.';
    }

    protected function scheduleDB()
    {
        $model = new $this->mainModel;
        return $model->getDB();
    }

    protected function firstRow($rows)
    {
        if (is_array($rows)) {
            return $rows[0] ?? null;
        }

        return collect($rows)->first();
    }

    protected function jsonResponse($status, $message, $extra = [])
    {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => (bool) $status,
            'data' => array_merge(['msg' => $message], $extra),
        ]);

        return null;
    }

    protected function writeActionLog($action, $Request, $Session, $id)
    {
        try {
            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => 'umroh_jadwal_keberangkatan',
                'aksi' => $action,
                'tambahan' => json_encode([
                    'idJadwalUmroh' => $id,
                    'request' => $Request,
                    'device' => [
                        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri' => $_SERVER['REQUEST_URI'] ?? '-',
                    ],
                ]),
                'idAnggota ' => $Session['admin']->idAnggota ?? 0,
                'created_at ' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $th) {
            // Kegagalan pencatatan log tidak boleh membatalkan operasi utama.
        }
    }
}
