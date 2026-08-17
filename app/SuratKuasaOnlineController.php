<?php

namespace app;

use app\Model\AnggotaNew;
use app\Model\Rekening;
use app\Model\SuratKuasaOnline;
use app\Cooperative\Data\CooperativeDataPolicy;

use app\Fungsi;
use app\DB;
use \ParagonIE\EasyDB\EasyStatement;
use Box\Spout\Common\Entity\Row;
use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;


class SuratKuasaOnlineController extends Controller
{
    public function __construct()
    {

        $this->judul = "Surat Kuasa Online";
        $this->allowedWhere = [];
        $this->selectFilter = [];
        $this->fulltext = '';
        $this->mainModel = 'app\Model\SuratKuasaOnline';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['idSuratKuasa'];
        $this->exceptExcel = ['ttd'];
        $this->tambahan = [
            // 'fieldsAnggota' => ['jabatan', 'alamat', 'ttd', 'nama', 'anjuran'],
            // 'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],

        ];


        $this->Link = 'SuratKuasaOnline';
        $this->files = ['img'];
        $this->SortBy = 'urutan';
        $this->selectWhere = [];
    }
    public function Index($Request, $Session, $blade)
    {
        $data = [
            'judul' => $this->judul,
            'induk' => '',
            'path' => "Pages.$this->Link.Index",
            'link' => $this->Link,
            'icon' => 'fas fa-fw fa-home',

        ];
        if ($Session['admin']->level != 'Admin') {
            $data['path'] = "Pages.$this->Link.Anggota";
            $data['anggota'] = new AnggotaNew;
            $data['anggota']->setStatement($data['anggota']->getStatement()->with('idAnggota = ?', $Session['admin']->idAnggota));
            $data['anggota']->all();
            $data['anggota']->WithSurat();
            $data['anggota'] = $data['anggota']->data->first();

            if (!empty($data['anggota']->tglSurat)) {
                $data['path'] = "Pages.$this->Link.AnggotaSudah";
            }
        }


        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session
        ]);
    }
    public function prepareFilter($fields, $db, $tb)
    {

        $allowedWhere = ['jk', 'kecamatan', 'kelurahan', 'level', 'kota'];

        $data['filter'] = $fields->only($allowedWhere)->toArray();
        $data['select'] = ['jk', 'kecamatan', 'kelurahan', 'level', 'kota'];
        $data['filter'] = serialize($data['filter']);
        $data['filter'] = unserialize($data['filter']);
        if ($_SESSION['admin']->level == 'Admin') {
            foreach ($data['select'] as $k) {
                if (isset($data['filter'][$k])) {

                    $data['filter'][$k]->type = 'select';
                    $data['filter'][$k]->isi = $db->run("SELECT DISTINCT $k FROM $tb WHERE noAnggota IS NOT NULL AND noAnggota <> '' AND level!='Admin' AND level!='Management' ORDER BY $k ASC");
                    // $data['filter'][$k]->isi = $db->run("SELECT DISTINCT $k FROM  $tb  ORDER BY $k ASC");
                    $data['filter'][$k]->isi = collect($data['filter'][$k]->isi)->pluck($k)->toArray();
                }
            }
        }

        return $data['filter'];
    }
    public function IndexApi($Request, $Session, $blade)
    {
        $data['request'] = [
            'q' => '',
            'SortBy' => 'noAnggota',
            'SortWith' => 'DESC',
            'limit' => '500',
            'verif' => true
        ];
        $data['data'] = new AnggotaNew;
        $data['data']->fields = collect($data['data']->fields)->except([$data['data']->primary, 'idAnggotaNew']);

        if (!empty($Request)) {
            $data['request'] = (array) $Request;
        }
        $allowedSortOrders = ['ASC', 'DESC'];
        if (!in_array($data['request']['SortWith'], $allowedSortOrders)) {
            $data['request']['SortWith'] = 'DESC';
        }

        $data['filter'] = $this->prepareFilter($data['data']->fields, $data['data']->getDB(), $data['data']->getTable());


        $where = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        $AfterWhere = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        if (!empty($data['request']['q'])) {
            $where->with(" MATCH(`nama`, `namaKartu`, `noKTP`, `alamat`, `noTelepon`, `email`, `namaAhliWaris`, `npwp`, `unit`, `nomorPekerja`) AGAINST (? IN BOOLEAN MODE)", $data['request']['q']);
        }
        foreach ($data['filter'] as $k) {
            if (!empty($data['request'][$k->name])) {
                switch ($k->type) {
                    case 'date':
                        $data['request'][$k->name] = explode(' - ', $data['request'][$k->name]);
                        $data['request'][$k->name][0] = date_create($data['request'][$k->name][0])->format('Y-m-d');
                        $data['request'][$k->name][1] = date_create($data['request'][$k->name][1])->format('Y-m-d');
                        $where->with($k->name . ' BETWEEN ? and ?', $data['request'][$k->name][0], $data['request'][$k->name][1]);
                        break;

                    default:
                        $where->in($k->name . ' IN (?*)', $data['request'][$k->name]);
                        break;
                }
            }
        }
        $where->with(" noAnggota IS NOT NULL and noAnggota <> '' and level!='Admin' and level!='Management' ");
        $AfterWhere->with("ORDER BY {$data['data']->getDB()->escapeIdentifier($data['request']['SortBy'])} {$data['request']['SortWith']} limit ?", $data['request']['limit']);
        $idNot = AnggotaNew::getBelumVerif()->pluck('idAnggota')->toArray();
        if (!empty($idNot)) {
            $where->in('idAnggota Not IN (?*)', $idNot);
        }

        $idSurat = SuratKuasaOnline::getIds();
        $where->in('idAnggota IN (?*)', $idSurat);

        $actor = $Session['admin'] ?? null;
        $actorLevel = is_object($actor) ? (string) ($actor->level ?? '') : '';
        if (!CooperativeDataPolicy::canViewAllProxyRecords($actorLevel)) {
            $actorId = is_object($actor) ? (int) ($actor->idAnggota ?? 0) : 0;
            $where->with('idAnggota = ?', $actorId);
        }


        $data['data']->setStatement($where);
        $data['data']->setStatementAfter($AfterWhere);
        $data['data']->all();
        $data['data']->WithSurat();


        $data['data']->data = $data['data']->data->values();

        // Password tidak pernah menjadi bagian dari payload administrasi surat.
        // `fields` saja tidak cukup karena ModelNew juga mengirim properti row.
        $data['data']->data = $data['data']->data->map(static function ($item) {
            if (is_array($item)) {
                unset($item['password']);
            } elseif (is_object($item)) {
                unset($item->password);
            }
            return $item;
        });



        $data['filter'] = array_values($data['filter']);
        $data['data']->fields = $data['data']->fields->except(['password']);
        $out = [
            'fields' => $data['data']->fields->values(),
            'data' => $data['data']->data,
            'filter' => $data['filter'],
            'primary' => $data['data']->primary,
            'request' => $data['request'],
        ];
        if ($GLOBALS['hal'] == 'SuratKuasaOnline-XLSX') {
            $this->exportXKSX($out);
            die();
        }
        if ($GLOBALS['hal'] == 'SuratKuasaOnline-Cetak') {
            $this->Cetak($out, $blade);
            die();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => true,
            'message' => 'Data Surat Kuasa berhasil dimuat.',
            'data' => $out,
            'errors' => [],
        ]);
    }
    public function HapusAll($Request, $Session, $blade)
    {
        header('Content-Type: application/json; charset=utf-8');
        $actor = $Session['admin'] ?? null;
        $actorLevel = is_object($actor) ? (string) ($actor->level ?? '') : '';
        if (!CooperativeDataPolicy::canDeleteAllProxyRecords($actorLevel)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => false,
                'message' => 'Penghapusan seluruh Surat Kuasa hanya dapat dilakukan oleh Admin.',
                'data' => null,
                'errors' => ['admin_required'],
            ]);
            return;
        }

        $status = true;
        try {
            DB::con()->run('delete from surat_kuasa');
            $pesan = "Data berhasil dihapus";
        } catch (\Throwable $th) {
            $status = false;
            http_response_code(500);
            $pesan = 'Data surat kuasa belum dapat dihapus. Silakan coba lagi atau hubungi administrator.';
        }
        echo json_encode([
            'status' => $status,
            'message' => $pesan,
            'data' => ['msg' => $pesan],
            'errors' => [],
        ]);
    }
}
