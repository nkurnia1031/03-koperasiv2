<?php

namespace app;

use app\Model\SuratMasuk;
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


class SuratKeluarController extends Controller
{
    public function __construct()
    {
        $this->SetJudul("Agenda Surat Keluar");
        $this->allowedWhere = ['tanggal', 'dari', 'kepada', 'tanggalSurat', 'tanggalKirim'];
        $this->selectFilter = ['dari', 'kepada'];
        $this->fulltext = 'ket , maksudSurat';
        $this->mainModel = 'app\Model\SuratKeluar';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['idSuratKeluar'];
        $this->Link = 'AgendaSuratKeluar';
        $this->files = ['fileSurat'];
        $this->SortBy = 'tanggal';
        $this->selectWhere = [];
    }
    public function SetIndex($Request, $Session)
    {
        return $data = [
            'judul' => 'Buku ' . $this->GetJudul(),
            'induk' => 'Master',
            'path' => 'Pages.AgendaSuratKeluar.Index',
            'link' => 'AgendaSuratKeluar',
            'icon' => 'fas fa-fw fa-home',

        ];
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
