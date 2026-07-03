<?php

namespace app\Model;



class Rekening extends ModelNew
{
    static $instance = null;
    public $cekP = [



        // 'noHP' => ['key' => 'noHP', 'label' => 'No. HP'],
        // 'NIP' => ['key' => 'NIP', 'label' => 'NIP'],
    ];
    public function __construct()
    {
        $this->table = "rekening";
        $this->primary = "idRekening";
        // $this->relasi = [
        //     'oleh' => ['idUser', 'oleh', 'users'],
        // ];

        parent::__construct();
        // dd($this->fields);
        // $this->fields->ket->red = 'required';
        // $this->fields->stok->red = 'required';
        // $this->fields->harga->type = 'text';
        // $this->fields->idBarang->small = 'Bisa barcode, kosongkan jika ingin digenerate otomatis';

        // $this->fields->harga->red = 'required data-inputmask="\'alias\': \'numeric\', \'groupSeparator\': \',\', \'digits\': 0, \'digitsOptional\': false, \'prefix\': \'Rp. \', \'placeholder\': \'0\'"';
        foreach ($this->fields as $t => $k) {
            $this->fields->$t->red = "required";
        }
    }

    public function ProsesField($Request)
    {

        $fields = array_keys(get_object_vars($this->fields));
        $input = collect($Request->input)->only($fields)->filter(function ($item) {
            return !empty($item);
        })->toArray();

        return $input;
    }
    public function all2()
    {

        $data = $this->all();
        // $data = $data->map(function ($item) {
        //     return $item;
        // });
        return $data;
    }
}
