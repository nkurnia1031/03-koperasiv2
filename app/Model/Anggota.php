<?php

namespace app\Model;

use app\Model\Rekening;
use app\Model\Verifikasi;
use app\Crud as Crud;

class Anggota extends Model
{
    static $instance = null;
    public $cekP = [
        // 'noAnggota' => ['key' => 'noAnggota', 'label' => 'Nomor Anggota'],
        // 'noKTP' => ['key' => 'noKTP', 'label' => 'No. KTP'],
        // 'email' => ['key' => 'email', 'label' => 'Email'],
        // 'npwp' => ['key' => 'npwp', 'label' => 'NPWP'],
        // 'nomorPekerja' => ['key' => 'nomorPekerja', 'label' => 'Nomor Pekerja'],
        // 'noHP' => ['key' => 'noHP', 'label' => 'No. HP'],
        // 'NIP' => ['key' => 'NIP', 'label' => 'NIP'],
    ];
    public function __construct()
    {
        $this->table = "anggota";
        $this->primary = "idAnggota";
        // $this->relasi = [
        //     'oleh' => ['idUser', 'oleh', 'users'],
        // ];

        parent::__construct();
        // dd($this->fields);
        // $this->fields->ket->red = 'required';
        // $this->fields->stok->red = 'required';
        // $this->fields->harga->type = 'text';
        // $this->fields->idBarang->small = 'Bisa barcode, kosongkan jika ingin digenerate otomatis';


        foreach ($this->fields as $t => $k) {
            $this->fields->$t->red = "required";
        }
        $this->fields->kodePos->red = 'required data-inputmask="\'mask\': \'99999\'"';
        $this->fields->nomorPekerja->red = 'minlength="6" required  "';
        $this->fields->noKTP->red = 'required data-inputmask="\'mask\': \'9999999999999999\'"';
        $this->fields->npwp->red = 'required data-inputmask="\'mask\': \'99.999.999.9-999.999\'"';
        $this->fields->email->type = 'email';
        $this->fields->password->type = 'password';
        if (isset($this->fields->tandaTangan)) {
            $this->fields->tandaTangan->type = 'hidden';
            $this->fields->tandaTangan->red = '';
        }
        $this->fields->saldoAwal->type = "text";
        $this->fields->simpananPokok->type = "text";
        $this->fields->modalPenyertaan->type = "text";
        $this->fields->saldoAwal->red = 'required data-inputmask="\'alias\': \'currency\', \'groupSeparator\': \',\', \'digitsOptional\': false, \'prefix\': \'Rp. \', \'placeholder\': \'0\'"';
        $this->fields->saldoAwal->small = 'Saldo awal adalah saldo simpanan wajib + simpanan pokok';
        $this->fields->simpananPokok->red = 'required data-inputmask="\'alias\': \'currency\',\'digits\': 2, \'prefix\': \'Rp. \'"';
        $this->fields->modalPenyertaan->red = 'required data-inputmask="\'alias\': \'currency\',\'digits\': 2, \'prefix\': \'Rp. \'"';
    }

    public function ProsesField($Request)
    {

        $fields = array_keys(get_object_vars($this->fields));
        $input = collect($Request->input)->only($fields)->filter(function ($item) {
            return $item != "";
        })->toArray();

        return $input;
    }
    public function all($new = null)
    {
        if (isset($new)) {
            $data = collect($new->get());
        } else {
            $data = collect($this->table()->select()->where('level', '!=', 'Management')->where('level', '!=', 'Admin')->get());
        }
        if (isset($this->relasi)) {
            $relasi = $this->relasi;
            $data = $data->map(function ($item) use ($relasi) {
                foreach ($relasi as $v => $k) {
                    $r = $k[1];
                    $item->$v = collect(Crud::table($k[2])->select()->where($k[0], $item->$r)->get());
                }
                return $item;
            });
        }

        return $data;
    }
    public function all2()
    {
        $Rekening = new Rekening;
        $Rekening->all();
        $Verifikasi = new Verifikasi;
        $Verifikasi = $Verifikasi->all();
        $data = $this->all();
        $data = $data->map(function ($item) use ($Rekening, $Verifikasi) {
            $item->lahir2 = [];
            $tgl = date_create($item->tanggalLahir);
            $item->lahir2['tgl'] = str_split($tgl->format('d'));
            $item->lahir2['bln'] = str_split($tgl->format('m'));
            $item->lahir2['thn'] = str_split($tgl->format('Y'));
            $item->rek = $Rekening->data->where('idAnggota', $item->idAnggota)->first();
            $item->ver = $Verifikasi->where('idAnggota', $item->idAnggota)->first();

            return $item;
        });
        return $data;
    }
}
