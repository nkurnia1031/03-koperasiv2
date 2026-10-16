<?php

namespace app;

use app\Access\AccessPermissionGate;
use app\Model\shu;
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


class SHUController extends Controller
{
    private ?object $actor = null;

    public function __construct()
    {
        $this->judul = "SHU";
        $this->allowedWhere = ['idAnggota'];
        $this->selectFilter = [];
        $this->fulltext = '';
        $this->mainModel = 'app\Model\shu';
        $this->hapusHuruf = [];
        $this->formatUang = ['shu'];
        $this->except = ['idShu'];
        $this->Link = 'SHU';
        $this->files = [];
        $this->SortBy = 'tahun';
        $this->selectWhere = [];
    }
    public function SetIndex($Request, $Session)
    {
        return $data = [
            'judul' => 'Data ' . $this->judul,
            'induk' => 'Master',
            'path' => "Pages.$this->Link.Index",
            'link' => $this->Link,
            'icon' => 'fas fa-fw fa-home',

        ];
    }

    public function IndexApi($Request, $Session, $blade)
    {
        $this->actor = $Session['admin'] ?? null;
        return parent::IndexApi($Request, $Session, $blade);
    }

    public function setModelBefore($model)
    {
        $actor = $this->actor ?? null;
        $actorId = is_object($actor) ? (int) ($actor->idAnggota ?? 0) : 0;
        if (!(new AccessPermissionGate(DB::con()))->allows($actorId, 'coop.shu.view.all')) {
            $model->setStatement(EasyStatement::open()->with('idAnggota = ?', (int) ($actor->idAnggota ?? 0)));
        }

        return $model;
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
