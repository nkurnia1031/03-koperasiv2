<?php

namespace app\Model;

class JadwalUmroh extends ModelNew
{
    static $instance = null;
    public $data = null;
    protected $select = '*';
    protected $statement;
    protected $with = [];
    public $cekP = [];

    public function __construct()
    {
        $this->table = "umroh_jadwal_keberangkatan";
        $this->primary = "idJadwalUmroh";

        parent::__construct();

        foreach ($this->fields as $t => $k) {
            $this->fields->$t->req = true;
        }

        $this->fields->status->type = "select";
        $this->fields->status->isi = ['Dibuka', 'Penuh', 'Berangkat', 'Dibatalkan'];
        $this->fields->status->val = 'Dibuka';
        $this->fields->hargaPaket->type = "text";
        $this->fields->hargaPaket->req = false;
        $this->fields->kuota->req = false;
        $this->fields->catatan->req = false;
        $this->fields->kuota->val = 0;
        if (isset($this->fields->deleted_at)) {
            $this->fields->deleted_at->req = false;
        }
    }

    public function ProsesField($Request)
    {
        $fields = array_keys(get_object_vars($this->fields));
        $input = collect($Request->input)->only($fields)->filter(function ($item) {
            return $item != "";
        });

        return $input->toArray();
    }
}
