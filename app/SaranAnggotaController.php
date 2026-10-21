<?php

namespace app;

use app\Access\AccessPermissionGate;
use app\Cooperative\Feedback\SuggestionFieldPolicy;
use app\HRD\Contracts\HrAuthorizationException;


class SaranAnggotaController extends Controller
{
    public function __construct()
    {
        $this->judul = "Saran - Saran Anggota";
        $this->allowedWhere = ['tanggal'];
        $this->selectFilter = [];
        $this->fulltext = '`saran`, `tanggapan`';
        $this->mainModel = 'app\Model\SaranAnggota';
        $this->hapusHuruf = [];
        $this->formatUang = ['harga', 'harga2'];
        $this->except = ['idSaranAnggota'];
        $this->exceptExcel = ['ttdAnggota', 'ttdPengurus'];
        $this->tambahan = [
            'fieldsAnggota' => ['saran', 'ttdAnggota'],
            'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],
        ];


        $this->Link = 'SaranAnggota';
        $this->files = [];
        $this->SortBy = 'tanggal';
        $this->selectWhere = [];
    }
    public function setModelBefore($x)
    {
        $x->Addwith('anggota', "nama", ["idAnggota", 'idAnggota'], "app\Model\AnggotaNew");
        $x->Addwith('pengurus', "nama", ["idPengurus", 'idAnggota'], "app\Model\AnggotaNew");
        return $x;
    }
    public function setModelAfter($x)
    {
        $x->data = $x->data->map(function ($item) {
            if ($_SESSION['admin']->idAnggota == $item->idAnggota) {
                $item->sama = true;
            } else {
                $item->sama = false;
            }
            if ($item->pengurus->isNotEmpty()) {
                $item->idPengurus = $item->pengurus[0]->nama;
            } else {
                $item->idPengurus = "";
            }
            if ($item->anggota->isNotEmpty()) {
                $item->idAnggota = $item->anggota[0]->nama;
            } else {
                $item->idAnggota = "";
            }

            return $item;
        });
        return $x;
    }

    public function update($model, $Request, $out)
    {
        $this->assertSuggestionOwnedOrManaged($Request->key ?? null);
        return parent::update($model, $Request, $out);
    }

    public function hapus($model, $Request, $out)
    {
        $this->assertSuggestionOwnedOrManaged($Request->key ?? null);
        return parent::hapus($model, $Request, $out);
    }

    private function assertSuggestionOwnedOrManaged(mixed $suggestionId): void
    {
        $actorId = (int) ($_SESSION['admin']->idAnggota ?? 0);
        $suggestionId = filter_var($suggestionId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($actorId < 1 || !is_int($suggestionId)) {
            throw new HrAuthorizationException('Saran tidak ditemukan atau Anda tidak memiliki izin.');
        }

        $connection = DB::con();
        $rows = $connection->run(
            'SELECT idAnggota FROM saran_anggota WHERE idSaranAnggota = ? LIMIT 1',
            $suggestionId
        );
        $ownerId = (int) (($rows[0]->idAnggota ?? $rows[0]['idAnggota'] ?? 0));
        if (!SuggestionFieldPolicy::canModifySuggestion(
            new AccessPermissionGate($connection),
            $actorId,
            $ownerId > 0 ? $ownerId : null
        )) {
            throw new HrAuthorizationException('Saran tidak ditemukan atau Anda tidak memiliki izin.');
        }
    }
}
/*
$period = new DatePeriod(
new DateTime('2010-10-01'),
new DateInterval('P1D'),
new DateTime('2010-10-05')
);
foreach ($period as $key => $value) {
$tgl = $value->format('Y-m-d');
$x = [
'tgl' => $tgl,
'tgl' => $tgl,
];
}
 */
