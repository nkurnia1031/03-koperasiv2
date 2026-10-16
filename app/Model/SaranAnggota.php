<?php

namespace app\Model;

use app\Access\AccessPermissionGate;
use app\Cooperative\Feedback\SuggestionFieldPolicy;
use app\DB;
use app\Crud;

class SaranAnggota extends ModelNew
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
        $this->table = "saran_anggota";
        $this->primary = "idSaranAnggota";

        parent::__construct();
        // dd($this->fields);
        foreach ($this->fields as $t => $k) {
            $this->fields->$t->req = true;
        }
        $this->fields->tanggal->val = date('Y-m-d');
        // $this->fields->harga->type = "text";
        // $this->fields->harga2->type = "text";
    }

    public function ProsesField($Request)
    {
        if (!isset($Request->update)) {
            $Request->input->idAnggota = $_SESSION['admin']->idAnggota;
            $Request->input->tanggal = date('Y-m-d');
        } else {
            $Request->input->idPengurus = $_SESSION['admin']->idAnggota;
        }


        $fields = array_keys(get_object_vars($this->fields));
        $input = collect($Request->input)->only($fields)->filter(function ($item) {
            return $item != "";
        });
        $admin = $_SESSION['admin'] ?? null;
        $actorId = is_object($admin) && isset($admin->idAnggota) ? (int) $admin->idAnggota : null;
        $input = collect(SuggestionFieldPolicy::withoutUnauthorizedResponseFields(
            new AccessPermissionGate(DB::con()),
            $actorId,
            $input->toArray()
        ));
        return $input->toArray();;
    }
}
