<?php

namespace app\Model;

use  app\Crud;

class AnjuranPejabatKoperasi extends ModelNew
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
        $this->table = "anjuran_pejabat_koperasi";
        $this->primary = "idAnjuranPejabatKoperasi";

        parent::__construct();
        // dd($this->fields);
        foreach ($this->fields as $t => $k) {
            // $this->fields->$t->req = true;
        }
        $this->fields->tanggal->val = date('Y-m-d');
        // $this->fields->harga->type = "text";
        // $this->fields->harga2->type = "text";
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
