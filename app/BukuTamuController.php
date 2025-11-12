<?php

namespace app;

use app\Model\BukuTamu;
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


class BukuTamuController extends Controller
{
    public function __construct()
    {
        $this->judul = "Tamu";
        $this->allowedWhere = ['tanggal', 'nama', 'bertemuDengan'];
        $this->selectFilter = ['nama', 'bertemuDengan'];
        $this->fulltext = '`nama`, `alamat`, `instansi`, `bertemuDengan`, `keperluan`';
        $this->mainModel = 'app\Model\BukuTamu';
        $this->hapusHuruf = [];
        $this->formatUang = ['harga', 'harga2'];
        $this->except = ['idBukuTamu'];
        $this->Link = 'BukuTamu';
        $this->files = [];
        $this->SortBy = 'tanggal';
        $this->selectWhere = [];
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
