<?php

namespace app\Model;

use  app\Crud;

class CatatanPengawas extends ModelNew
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
        $this->table = "catatan_pengawas";
        $this->primary = "idCatatanPengawas";

        parent::__construct();
        // dd($this->fields);
        foreach ($this->fields as $t => $k) {
            // $this->fields->$t->req = true;
        }
        $this->fields->tanggal->val = date('Y-m-d');
    }

    public function ProsesField($Request)
    {

        $fields = array_keys(get_object_vars($this->fields));
        $input = collect($Request->input)->only($fields)->filter(function ($item) {
            return $item != "";
        })->toArray();
        return $input;
    }
}
