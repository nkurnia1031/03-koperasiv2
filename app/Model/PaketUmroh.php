<?php

namespace app\Model;

class PaketUmroh extends ModelNew
{
    static $instance = null;
    public $data = null;
    protected $select = '*';
    protected $statement;
    protected $with = [];
    public $cekP = [
        'kodePaket' => ['key' => 'kodePaket', 'label' => 'Kode Paket'],
    ];

    public function __construct()
    {
        $this->table = "umroh_paket";
        $this->primary = "idPaketUmroh";

        parent::__construct();

        foreach ($this->fields as $t => $k) {
            $this->fields->$t->req = true;
        }

        $this->fields->jenisPaket->type = "select";
        $this->fields->jenisPaket->isi = ['Reguler', 'Plus', 'Ramadhan', 'Custom'];
        $this->fields->jenisPaket->val = 'Reguler';
        $this->fields->status->type = "select";
        $this->fields->status->isi = ['Aktif', 'Nonaktif'];
        $this->fields->status->val = 'Aktif';
        $this->fields->hargaDasar->type = "text";
        $this->fields->uangMukaMinimal->type = "text";

        foreach (['noIzinPpiu', 'hotelMakkah', 'hotelMadinah', 'maskapai', 'fasilitas', 'deskripsi', 'gambar', 'brosur', 'urutan', 'deleted_at'] as $field) {
            if (isset($this->fields->$field)) {
                $this->fields->$field->req = false;
            }
        }
        $this->fields->durasiHari->val = 9;
        $this->fields->urutan->val = 0;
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
