<?php

namespace app\Model;

use app\Crud;
use app\Fungsi;
use ParagonIE\EasyDB\EasyStatement;

class AnggotaNew extends ModelNew
{
    static $instance = null;
    public $data = null;
    protected $select = '*';
    protected $statement;
    protected $with = [];
    public $cekP = [
        'noAnggota' => ['key' => 'noAnggota', 'label' => 'Nomor Anggota'],
        'noKTP' => ['key' => 'noKTP', 'label' => 'No. KTP'],
        'email' => ['key' => 'email', 'label' => 'Email'],
        'npwp' => ['key' => 'npwp', 'label' => 'NPWP'],
        'nomorPekerja' => ['key' => 'nomorPekerja', 'label' => 'Nomor Pekerja'],
        // 'noHP' => ['key' => 'noHP', 'label' => 'No. HP'],
        // 'NIP' => ['key' => 'NIP', 'label' => 'NIP'],
    ];
    static public $unit = [
        'RU II Dumai',
        'RU II Sungai Pakning',
        'RU II Pangkalan Brandan',
    ];
    static public $directHire = [
        'PT Pertamina Persero',
        'PT KPI',
    ];

    public function __construct()
    {
        $this->table = "anggota";
        $this->primary = "idAnggota";

        parent::__construct();
        // dd($this->fields);
        foreach ($this->fields as $t => $k) {
            $this->fields->$t->red = "required";
        }
        $this->fields->kodePos->red = 'required data-inputmask="\'mask\': \'99999\'"';
        $this->fields->nomorPekerja->red = 'minlength="6" required ';
        $this->fields->noKTP->red = 'required data-inputmask="\'mask\': \'9999999999999999\'"';
        $this->fields->npwp->red = 'required data-inputmask="\'mask\': \'99.999.999.9-999.999\'"';
        $this->fields->email->type = 'email';
        $this->fields->level->req = true;
        $this->fields->password->type = 'password';
        if (isset($this->fields->tandaTangan)) {
            $this->fields->tandaTangan->type = 'hidden';
            $this->fields->tandaTangan->red = '';
        }
        $this->fields->saldoAwal->type = "text";
        $this->fields->simpananPokok->type = "text";
        $this->fields->modalPenyertaan->type = "text";
        $this->fields->saldoAwal->small = 'Saldo awal adalah saldo simpanan wajib + simpanan pokok sebelum pindah aplikasi';


        $this->fields->saldoAwal->red = 'required data-inputmask="\'alias\': \'currency\', \'groupSeparator\': \',\', \'digitsOptional\': false, \'prefix\': \'Rp. \', \'placeholder\': \'0\'"';
        $this->fields->simpananPokok->red = 'required data-inputmask="\'alias\': \'currency\',\'digits\': 2, \'prefix\': \'Rp. \'"';
        $this->fields->simpananPokok->small = 'tetap di isi walaupun sudah termasuk saldo awal, akan di hitung otomatis jika saldo awal lebih dari 0';

        $this->fields->modalPenyertaan->red = ' data-inputmask="\'alias\': \'currency\',\'digits\': 2, \'prefix\': \'Rp. \'"';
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
    public function WithRek()
    {
        $memberIds = $this->memberIds();
        $rekeningRows = collect();
        $verificationRows = collect();

        if ($memberIds !== []) {
            $rekeningWhere = $this->memberScope($memberIds);
            $rekeningRows = collect($this->getDB()->safeQuery(
                "SELECT * FROM `rekening` WHERE {$rekeningWhere}",
                $rekeningWhere->values()
            ));

            $verificationWhere = $this->memberScope($memberIds);
            $verificationRows = collect($this->getDB()->safeQuery(
                "SELECT * FROM `verifikasi` WHERE {$verificationWhere}",
                $verificationWhere->values()
            ));
        }

        $rekeningByMember = $rekeningRows->keyBy('idAnggota');
        $verificationByMember = $verificationRows->keyBy('idAnggota');

        $this->data = $this->data->map(function ($item) use ($rekeningByMember, $verificationByMember) {
            $item->lahir2 = [];
            $tgl = date_create($item->tanggalLahir);
            $item->lahir2['tgl'] = str_split($tgl->format('d'));
            $item->lahir2['bln'] = str_split($tgl->format('m'));
            $item->lahir2['thn'] = str_split($tgl->format('Y'));
            $item->rek = $rekeningByMember->get($item->idAnggota);
            $item->ver = $verificationByMember->get($item->idAnggota);

            return $item;
        });
    }
    public function WithTotal()
    {
        $memberIds = $this->memberIds();
        $totals = collect();
        $shu = collect();

        if ($memberIds !== []) {
            $totalWhere = $this->memberScope($memberIds);
            $totals = collect($this->getDB()->safeQuery(
                "SELECT idAnggota, SUM(jumlah) AS jumlah FROM `simpanan` WHERE {$totalWhere} GROUP BY idAnggota",
                $totalWhere->values()
            ));

            $shuWhere = $this->memberScope($memberIds);
            $shu = collect($this->getDB()->safeQuery(
                "SELECT * FROM `shu` WHERE {$shuWhere}",
                $shuWhere->values()
            ));
        }

        $totalsByMember = $totals->keyBy('idAnggota');
        $shuByMember = $shu->groupBy('idAnggota');
        $this->data = $this->data->map(function ($item) use ($totalsByMember, $shuByMember) {
            $total = $totalsByMember->get($item->idAnggota);
            $item->totalWajib = $total->jumlah ?? 0;
            $item->totalSim = $item->totalWajib + $item->saldoAwal + $item->modalPenyertaan;
            if (!($item->saldoAwal > 0)) {
                $item->totalSim = $item->totalSim + $item->simpananPokok;
            } else {
                $item->totalWajib = $item->totalWajib + $item->saldoAwal - $item->simpananPokok;
            }

            // $item->totalSim = $item->totalSim;
            $item->shu = $shuByMember->get($item->idAnggota, collect());
            $item->check = false;

            return $item;
        });
    }

    private function memberIds(): array
    {
        return $this->data
            ->pluck('idAnggota')
            ->filter(static fn ($id) => $id !== null && $id !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function memberScope(array $memberIds): EasyStatement
    {
        $statement = EasyStatement::open();
        $statement->in('idAnggota IN (?*)', $memberIds);

        return $statement;
    }
    public function WithSurat()
    {

        $surat = new SuratKuasaOnline;
        $surat->all();
        $surat = $surat->data;
        $this->data = $this->data->map(function ($item) use ($surat) {
            $item->tglSurat = null;
            $item->surat = $surat->where('idAnggota', $item->idAnggota)->first();
            if (!empty($item->surat)) {
                $item->tglSurat = date_create($item->surat->created_at);
                $bln = Fungsi::$bulan[$item->tglSurat->format('n')];
                $item->tglSurat = "{$item->tglSurat->format('d')} {$bln} {$item->tglSurat->format('Y')}";
                $item->ttd = $item->surat->ttd;
            }
            return $item;
        });
    }
    static public function getBelumVerif()
    {
        $db = new self;
        $db->setSelect('*');
        $db->setStatement($db->getStatement()->with("noAnggota IS NOT NULL and noAnggota <> '' and idAnggota not IN (SELECT idAnggota FROM verifikasi) and level!='admin'"));
        $db->all();

        return $db->data;
    }
}
