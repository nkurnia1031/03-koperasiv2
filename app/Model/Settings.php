<?php

namespace app\Model;

use  app\Crud;
use \ParagonIE\EasyDB\EasyStatement;

class Settings extends ModelNew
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
        $this->table = "settings";
        $this->primary = "idSettings";

        parent::__construct();
        // dd($this->fields);

    }
    public function SetVal($key, $val)
    {
        return  $this->DB->db->update($this->table, ['val' => $val], ['keyNya' => $key]);;
    }
    public function GetVal($key)
    {

        return  $this->DB->db->cell(
            "SELECT val FROM $this->table WHERE keyNya = ? limit 1",
            $key
        );;
    }
    public function GetAll()
    {
        $where = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        $this->setStatement($where);
        $this->all();
        $all = $this->data->mapWithKeys(function ($item, $key) {
            return [$item->keyNya => $item->val];
        })->toArray();;
        $this->data = $all;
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
