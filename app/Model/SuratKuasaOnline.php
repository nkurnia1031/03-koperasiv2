<?php

namespace app\Model;

use app\Crud;

class SuratKuasaOnline extends ModelNew
{
    static $instance = null;
    public $data = null;
    protected $select = '*';
    protected $statement;
    protected $with = [];
    public $cekP = [
        // 'noSurat' => ['key' => 'noSurat', 'label' => 'Nomor Surat'],
        // 'NIP' => ['key' => 'NIP', 'label' => 'NIP'],
    ];
    public function __construct()
    {
        $this->table = "surat_kuasa";
        $this->primary = "idAnggota";

        parent::__construct();
        // dd($this->fields);
        foreach ($this->fields as $t => $k) {
            $this->fields->$t->req = true;
        }
        // $this->fields->tanggal->val = date('Y-m-d');
        // $this->fields->ttdKetua->pnj = 6;
        // $this->fields->ttdNotulis->pnj = 6;

        // $this->fields->harga->type = "text";
        // $this->fields->harga2->type = "text";
    }

    public function ProsesField($Request)
    {
        $actor = $_SESSION['admin'] ?? null;
        $idAnggota = (int) ($actor->idAnggota ?? 0);
        if ($idAnggota <= 0) {
            throw new \InvalidArgumentException('Sesi anggota tidak valid. Silakan login kembali.');
        }

        $signature = $this->getMemberSignature($idAnggota);
        if ($signature === '') {
            throw new \InvalidArgumentException('Tanda tangan anggota wajib tersedia sebelum surat kuasa disimpan.');
        }

        $isUpdate = !empty($Request->update) || !empty($Request->key);
        if (!$isUpdate && $this->hasExistingLetter($idAnggota)) {
            throw new \InvalidArgumentException('Surat kuasa Anda sudah tersimpan. Buka halaman riwayat untuk mencetaknya.');
        }

        // Ambil tanda tangan dari profil server, bukan dari hidden input browser.
        $Request->input->ttd = $signature;
        $Request->input->idAnggota = $idAnggota;
        $Request->input->created_at = date('Y-m-d H:i:s');

        $fields = array_keys(get_object_vars($this->fields));
        $input = collect($Request->input)->only($fields)->filter(function ($item) {
            return $item != "";
        });
        // if ($_SESSION['admin']->level == 'Anggota') {
        //     $input = $input->except(['idPengurus', 'ttdPengurus', 'tanggapan ']);
        // }
        return $input->toArray();;
    }

    private function getMemberSignature(int $idAnggota): string
    {
        $signature = $this->getDB()->single(
            'SELECT tandaTangan FROM anggota WHERE idAnggota = ?',
            [$idAnggota]
        );

        return trim((string) $signature);
    }

    private function hasExistingLetter(int $idAnggota): bool
    {
        return (bool) $this->getDB()->single(
            'SELECT idAnggota FROM surat_kuasa WHERE idAnggota = ? LIMIT 1',
            [$idAnggota]
        );
    }
    static public function getIds()
    {
        $get = new self;
        $get->setSelect('idAnggota');
        $get->all();

        return $get->data->pluck('idAnggota')->toArray();
    }
}
