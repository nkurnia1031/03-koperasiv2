<?php

namespace app;

use app\Model\CatatanPengawas;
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


class CatatanPengawasController extends Controller
{
    public function __construct()
    {
        $this->judul = "Catatan Pengawas";
        $this->allowedWhere = ['tanggal', 'namaAnggotaBP'];
        $this->selectFilter = ['namaAnggotaBP'];
        $this->fulltext = 'tanggapan , catatan';
        $this->mainModel = 'app\Model\CatatanPengawas';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['idCatatanPengawas'];
        $this->Link = 'CatatanPengawas';
        $this->files = [];
        $this->SortBy = 'tanggal';
        $this->selectWhere = [];
    }
    public function SetIndex($Request, $Session)
    {
        return $data = [
            'judul' => 'Buku ' . $this->judul,
            'induk' => 'Master',
            'path' => "Pages.$this->Link.Index",
            'link' => $this->Link,
            'icon' => 'fas fa-fw fa-home',

        ];
    }
}
