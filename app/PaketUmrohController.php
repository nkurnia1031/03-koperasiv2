<?php

namespace app;

class PaketUmrohController extends Controller
{
    protected $archiveScope = 'aktif';

    public function __construct()
    {
        $this->judul = "Paket Umroh";
        $this->allowedWhere = ['jenisPaket', 'status'];
        $this->selectFilter = ['jenisPaket', 'status'];
        $this->fulltext = '`kodePaket`, `namaPaket`, `namaPpiu`, `noIzinPpiu`, `fasilitas`, `deskripsi`';
        $this->mainModel = 'app\Model\PaketUmroh';
        $this->hapusHuruf = [];
        $this->formatUang = ['hargaDasar', 'uangMukaMinimal'];
        $this->except = ['idPaketUmroh'];
        $this->exceptForm = ['idPaketUmroh', 'deleted_at'];
        $this->exceptExcel = ['gambar', 'brosur', 'deleted_at'];
        $this->tambahan = [];

        $this->Link = 'PaketUmroh';
        $this->files = ['gambar', 'brosur'];
        $this->fileExtensions = [
            'gambar' => ['png', 'jpg', 'jpeg', 'gif', 'webp'],
            'brosur' => ['pdf'],
        ];
        $this->SortBy = 'urutan';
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
            'icon' => 'fas fa-fw fa-kaaba',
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
            $Request->status = ['Aktif'];
        } elseif ($scope === 'nonaktif') {
            $Request->status = ['Nonaktif'];
        } elseif ($scope === 'diarsipkan') {
            unset($Request->status);
        }

        return parent::IndexApi($Request, $Session, $blade);
    }

    public function Brosur($Request, $Session, $blade)
    {
        $id = (int) ($Request->key ?? 0);
        if ($id <= 0) {
            return $this->brochureError('Paket brosur tidak valid.', 400);
        }

        try {
            $db = DB::con();
            $paket = $this->firstRow($db->safeQuery(
                'SELECT namaPaket, brosur FROM umroh_paket WHERE idPaketUmroh = ?',
                [$id]
            ));

            if (empty($paket) || empty($paket->brosur)) {
                return $this->brochureError('Brosur paket belum tersedia.', 404);
            }

            $filename = basename((string) $paket->brosur);
            if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'pdf') {
                return $this->brochureError('File brosur paket tidak valid.', 415);
            }

            $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'upload' . DIRECTORY_SEPARATOR . $filename;
            if (!is_file($path) || !is_readable($path)) {
                return $this->brochureError('File brosur belum tersedia di penyimpanan.', 404);
            }

            $downloadName = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim((string) $paket->namaPaket));
            $downloadName = trim((string) $downloadName, '-_') ?: 'brosur-paket-umroh';
            $downloadName .= '.pdf';

            header('Content-Type: application/pdf');
            header('Content-Length: ' . (string) filesize($path));
            header('Content-Disposition: attachment; filename="' . $downloadName . '"');
            header('X-Content-Type-Options: nosniff');
            readfile($path);
            return null;
        } catch (\Throwable $th) {
            return $this->brochureError('Brosur paket belum dapat diunduh. Silakan coba lagi.', 500);
        }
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
        $impact = collect($this->getAllPackageImpact($x->getDB()))->keyBy('idPaketUmroh');

        $x->data = $x->data->map(function ($item) use ($impact) {
            foreach (['hargaDasar', 'uangMukaMinimal'] as $field) {
                if (isset($item->$field)) {
                    $item->$field = (int) $item->$field;
                }
            }

            $summary = $impact->get($item->idPaketUmroh);
            $item->isArchived = !empty($item->deleted_at);
            $item->jumlahJadwal = (int) ($summary->jumlahJadwal ?? 0);
            $item->jumlahTabungan = (int) ($summary->jumlahTabungan ?? 0);
            $item->jumlahMutasi = (int) ($summary->jumlahMutasi ?? 0);
            $item->saldoTabungan = (int) ($summary->saldoTabungan ?? 0);
            $item->canForceDelete = $item->jumlahJadwal === 0 && $item->jumlahTabungan === 0;

            return $item;
        });

        return $x;
    }

    public function afterUpdate($model, $Request, $id)
    {
        if (!empty($Request->cek['deleted_at'])) {
            throw new \Exception('Paket sedang diarsipkan. Pulihkan paket terlebih dahulu sebelum mengubah datanya.');
        }

        $model->upData($Request, [$model->primary => $id]);
    }

    public function hapus($model, $Request, $out)
    {
        $id = (int) ($Request->key ?? 0);
        if ($id <= 0) {
            throw new \Exception('Paket yang akan diarsipkan tidak valid.');
        }

        $db = $model->getDB();
        $paket = $this->firstRow($db->safeQuery(
            'SELECT idPaketUmroh, namaPaket, deleted_at FROM umroh_paket WHERE idPaketUmroh = ?',
            [$id]
        ));

        if (empty($paket)) {
            throw new \Exception('Paket Umroh tidak ditemukan atau sudah dihapus.');
        }

        if (!empty($paket->deleted_at)) {
            $out['msg'] = 'Paket Umroh sudah berada di arsip.';
        } else {
            $db->update('umroh_paket', [
                'status' => 'Nonaktif',
                'deleted_at' => date('Y-m-d H:i:s'),
            ], ['idPaketUmroh' => $id]);
            $out['msg'] = 'Paket Umroh berhasil diarsipkan. Jadwal, tabungan, mutasi, tiket, dan riwayat anggota tetap tersimpan.';
        }

        $out['impact'] = $this->getPackageImpact($db, $id);
        $out['filter'] = array_values($this->prepareFilter(collect($model->fields), $db, $model->getTable()));

        return $out;
    }

    public function Restore($Request, $Session, $blade)
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return $this->jsonResponse(false, 'Metode request untuk memulihkan paket tidak valid.');
        }

        try {
            $id = (int) ($Request->key ?? 0);
            $db = $this->packageDB();
            $paket = $this->firstRow($db->safeQuery(
                'SELECT idPaketUmroh, deleted_at FROM umroh_paket WHERE idPaketUmroh = ?',
                [$id]
            ));

            if ($id <= 0 || empty($paket)) {
                return $this->jsonResponse(false, 'Paket Umroh tidak ditemukan.');
            }

            if (empty($paket->deleted_at)) {
                return $this->jsonResponse(true, 'Paket Umroh sudah berada di daftar operasional.', [
                    'impact' => $this->getPackageImpact($db, $id),
                ]);
            }

            $db->update('umroh_paket', [
                'status' => 'Nonaktif',
                'deleted_at' => null,
            ], ['idPaketUmroh' => $id]);

            $this->writeActionLog('Memulihkan Paket Umroh', $Request, $Session, $id);

            return $this->jsonResponse(true, 'Paket Umroh berhasil dipulihkan sebagai Nonaktif. Aktifkan kembali setelah datanya diperiksa.', [
                'impact' => $this->getPackageImpact($db, $id),
            ]);
        } catch (\Throwable $th) {
            return $this->jsonResponse(false, 'Paket Umroh belum dapat dipulihkan. Silakan coba lagi.');
        }
    }

    public function ForceDelete($Request, $Session, $blade)
    {
        if (($Session['admin']->level ?? '') !== 'Admin') {
            return $this->jsonResponse(false, 'Hanya Admin yang dapat menghapus paket secara permanen.');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'DELETE') {
            return $this->jsonResponse(false, 'Metode request untuk hapus permanen tidak valid.');
        }

        $db = $this->packageDB();
        try {
            $id = (int) ($Request->key ?? 0);
            if ($id <= 0) {
                return $this->jsonResponse(false, 'Paket yang akan dihapus tidak valid.');
            }

            $db->beginTransaction();
            $paket = $this->firstRow($db->safeQuery(
                'SELECT idPaketUmroh, namaPaket, deleted_at FROM umroh_paket WHERE idPaketUmroh = ? FOR UPDATE',
                [$id]
            ));

            if (empty($paket)) {
                $db->rollBack();
                return $this->jsonResponse(false, 'Paket Umroh tidak ditemukan atau sudah dihapus.');
            }

            if (empty($paket->deleted_at)) {
                $db->rollBack();
                return $this->jsonResponse(false, 'Arsipkan paket terlebih dahulu sebelum menghapusnya secara permanen.');
            }

            $impact = $this->getPackageImpact($db, $id);
            if ($impact['jumlahJadwal'] > 0 || $impact['jumlahTabungan'] > 0) {
                $db->rollBack();
                return $this->jsonResponse(false, $this->dependencyMessage($impact), [
                    'impact' => $impact,
                ]);
            }

            $db->delete('umroh_paket', ['idPaketUmroh' => $id]);
            $db->commit();
            $this->writeActionLog('Menghapus Permanen Paket Umroh', $Request, $Session, $id);

            return $this->jsonResponse(true, 'Paket Umroh kosong berhasil dihapus secara permanen.', [
                'impact' => $impact,
            ]);
        } catch (\Throwable $th) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            return $this->jsonResponse(false, 'Paket tidak dapat dihapus permanen karena masih dilindungi relasi data. Arsipkan paket atau selesaikan data terkait terlebih dahulu.');
        }
    }

    protected function packageDB()
    {
        $model = new $this->mainModel;
        return $model->getDB();
    }

    protected function getAllPackageImpact($db)
    {
        return $db->safeQuery("
            SELECT
                p.idPaketUmroh,
                COALESCE(j.jumlahJadwal, 0) AS jumlahJadwal,
                COALESCE(t.jumlahTabungan, 0) AS jumlahTabungan,
                COALESCE(t.jumlahMutasi, 0) AS jumlahMutasi,
                COALESCE(t.saldoTabungan, 0) AS saldoTabungan
            FROM umroh_paket p
            LEFT JOIN (
                SELECT idPaketUmroh, COUNT(*) AS jumlahJadwal
                FROM umroh_jadwal_keberangkatan
                GROUP BY idPaketUmroh
            ) j ON j.idPaketUmroh = p.idPaketUmroh
            LEFT JOIN (
                SELECT
                    tab.idPaketUmroh,
                    COUNT(*) AS jumlahTabungan,
                    COALESCE(SUM(mut.jumlahMutasi), 0) AS jumlahMutasi,
                    COALESCE(SUM(mut.saldo), 0) AS saldoTabungan
                FROM umroh_tabungan tab
                LEFT JOIN (
                    SELECT
                        idTabunganUmroh,
                        COUNT(*) AS jumlahMutasi,
                        SUM(CASE WHEN tipe = 'Penarikan' THEN -nominal ELSE nominal END) AS saldo
                    FROM umroh_tabungan_mutasi
                    GROUP BY idTabunganUmroh
                ) mut ON mut.idTabunganUmroh = tab.idTabunganUmroh
                GROUP BY tab.idPaketUmroh
            ) t ON t.idPaketUmroh = p.idPaketUmroh
        ", []);
    }

    protected function getPackageImpact($db, $id)
    {
        $row = $this->firstRow($db->safeQuery("
            SELECT
                (SELECT COUNT(*) FROM umroh_jadwal_keberangkatan WHERE idPaketUmroh = ?) AS jumlahJadwal,
                (SELECT COUNT(*) FROM umroh_tabungan WHERE idPaketUmroh = ?) AS jumlahTabungan,
                (
                    SELECT COUNT(*)
                    FROM umroh_tabungan_mutasi m
                    INNER JOIN umroh_tabungan t ON t.idTabunganUmroh = m.idTabunganUmroh
                    WHERE t.idPaketUmroh = ?
                ) AS jumlahMutasi,
                (
                    SELECT COALESCE(SUM(CASE WHEN m.tipe = 'Penarikan' THEN -m.nominal ELSE m.nominal END), 0)
                    FROM umroh_tabungan_mutasi m
                    INNER JOIN umroh_tabungan t ON t.idTabunganUmroh = m.idTabunganUmroh
                    WHERE t.idPaketUmroh = ?
                ) AS saldoTabungan
        ", [$id, $id, $id, $id]));

        return [
            'jumlahJadwal' => (int) ($row->jumlahJadwal ?? 0),
            'jumlahTabungan' => (int) ($row->jumlahTabungan ?? 0),
            'jumlahMutasi' => (int) ($row->jumlahMutasi ?? 0),
            'saldoTabungan' => (int) ($row->saldoTabungan ?? 0),
        ];
    }

    protected function dependencyMessage($impact)
    {
        return 'Paket tidak dapat dihapus permanen karena masih memiliki '
            . $impact['jumlahJadwal'] . ' jadwal dan '
            . $impact['jumlahTabungan'] . ' tabungan anggota. '
            . 'Tabungan, saldo, mutasi, tiket, dan audit tidak boleh dihapus. Gunakan mekanisme pembatalan Tabungan Umroh bila diperlukan.';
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

    protected function brochureError($message, $statusCode = 404)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => false,
            'data' => ['msg' => $message],
        ]);

        return null;
    }

    protected function writeActionLog($action, $Request, $Session, $id)
    {
        try {
            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => 'umroh_paket',
                'aksi' => $action,
                'tambahan' => json_encode([
                    'idPaketUmroh' => $id,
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
