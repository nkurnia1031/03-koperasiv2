<?php

/**
 *
 */

namespace app;

use ClanCats\Hydrahon\Query\Expression as Ex;
use \DateInterval;
use \DateTime;

class Fungsi
{

    // public static $roles = ['Umum', 'Bagian', 'Kepala'];
    public static $jk = ['Laki-laki', 'Perempuan'];

    public static $type = [
        'varchar' => 'text',
        'text' => 'text',
        'json' => 'text',
        'longtext' => 'text',
        'char' => 'text',

        'int' => 'number',
        'smallint' => 'number',

        'bigint' => 'number',
        'float' => 'number',
        'decimal' => 'number',
        'tinyint' => 'number',
        'date' => 'date',
        'time' => 'time',
        'year' => 'number',
        'enum' => 'text',
        'timestamp' => 'timestamp',
        'datetime' => 'datetime-local',

    ];

    public static $hari = [
        1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu', 'Minggu',

    ];
    public static $huruf = [
        1 => 'A', 'B', 'C', 'D', "E", 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z',

    ];

    public static $bulan = array(
        '1' => 'Januari',
        '2' => 'Februari',
        '3' => 'Maret',
        '4' => 'April',
        '5' => 'Mei',
        '6' => 'Juni',
        '7' => 'Juli',
        '8' => 'Agustus',
        '9' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember',
    );

    public static $agama = ['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
    public static $statusTinggal = ['Milik sendiri', 'Rumah Dinas', 'Milik Orang Tua', 'Kontrak', 'Lainnya'];
    public static $pendidikan = ['SMA/MA/SMK/MAK', 'Sarjana', 'Magister', 'Doktor'];
    public static $statusPerkawinan = ['Belum Menikah', 'Menikah', 'Duda/Janda'];
    public static $hubunganAhliWaris = ['Istri / Suami', 'Anak', 'Orang Tua', 'Lainnya'];


    public static function hapusKosong($input, $array)
    {
        $x = collect($input)->filter(function ($value, $key) {
            return $value != "";
        });
        if ($array) {
            $x = $x->toArray();
        }

        return $x;
    }
    public static function cekUnik($table, $a, $input, $link)
    {
        if (array_key_exists($a['key'], $input)) {

            $cek = collect(Crud::table($table)->select()->where($a['key'], $input[$a['key']])->get());
            if ($cek->isNotEmpty()) {
                $GLOBALS['msg']->error("<strong>Gagal</strong>: $a[label] sudah terdaftar, silahkan menggunakan $a[label] yang lain");
                echo "<script>location.href='$link'</script>";
                die();
            }
        }
    }

    public static function hariini()
    {
        return date('d') . " " . Fungsi::$bulan[date('n')] . " " . date('Y');
    }
    public static function id($tb, $primary)
    {
        $jum = ['idBarang' => ['B-', 4], 'idNamaBarang' => ['N-', 3], 'idPenjualan' => ['P-', 10], 'idKategori' => ['K-', 2], 'idUser' => ['U-', 3]];
        $id = Crud::table($tb)->select(new Ex("max($primary) as id"))->get()[0]->id;
        $id = self::HapusHuruf($id) + 1;
        $id = $jum[$primary][0] . str_pad($id, $jum[$primary][1], '0', STR_PAD_LEFT);
        return $id;
    }

    public static function operator($retrieved, $operator = null, $value = null)
    {
        if (func_num_args() === 1) {
            $value = true;

            $operator = '=';
        }

        if (func_num_args() === 2) {
            $value = $operator;

            $operator = '=';
        }
        switch ($operator) {
            default:
            case '=':
            case '==':
                return $retrieved == $value;
            case '!=':
            case '<>':
                return $retrieved != $value;
            case '<':
                return $retrieved < $value;
            case '>':
                return $retrieved > $value;
            case '<=':
                return $retrieved <= $value;
            case '>=':
                return $retrieved >= $value;
            case '===':
                return $retrieved === $value;
            case '!==':
                return $retrieved !== $value;
        }
    }
    public static function HapusHuruf($string)
    {
        return preg_replace('/[^0-9]/', '', $string);
    }
    public static function truemod($num, $mod)
    {
        return ($mod + ($num % $mod)) % $mod;
    }
    public static function upload($file, $key, $ekstensi2 = array('png', 'jpg', 'jpeg', 'pdf'), $size = 1044070, $path = 'upload/')
    {
        $nama = $file['name'][$key];
        $x = explode('.', $nama);
        $ekstensi = strtolower(end($x));
        $nama = uniqid() . "." . $ekstensi;
        $result = [
            'nama' => $nama,
            'status' => false,
            'error' => "Sukses",
        ];
        $result = json_decode(json_encode($result));
        $ukuran = $file['size'][$key];
        $file_tmp = $file['tmp_name'][$key];
        //  if (in_array($ekstensi, $ekstensi2) === true) {
        if (in_array($ekstensi, $ekstensi2)) {

            if ($ukuran < $size * 5) {
                move_uploaded_file($file_tmp, $path . $nama);
                $result->status = true;
            } else {
                $result->error = 'UKURAN FILE TERLALU BESAR';
            }
        } else {
            $result->error = 'EKSTENSI FILE YANG DI UPLOAD TIDAK DI PERBOLEHKAN';
        }
        return $result;
    }
    public static function fields($tb, $Crud)
    {

        return $Crud->idupin()->getFields($tb)->toArray();
    }
    public static function auto($tb, $Crud)
    {

        return $Crud->idupin()->auto($tb);
    }
    public static function randomArray($n, $target = 100)
    {
        $awalT = $target;
        $awalN = $n;
        while ($n) {
            if (1 < $n--) {

                $addend = rand(1, $target - ($n));
                $target -= $addend;
                $addends[] = $addend;
            } else {
                $addends[] = $target;
            }

            // if (in_array(0, $addends)) {
            //     $addends[] = [];
            //     $n = $awalN;
            //     $target = $awalT;

            // }
        }
        $addends = array_map(function ($item) use ($awalT) {
            return $item / $awalT;
        }, $addends);
        return $addends;
    }
    public static function addMonths($months, DateTime $dateObject)
    {
        $next = new DateTime($dateObject->format('Y-m-d'));
        $next->modify('last day of +' . $months . ' month');

        if ($dateObject->format('d') > $next->format('d')) {
            return $dateObject->diff($next);
        } else {
            return new DateInterval('P' . $months . 'M');
        }
    }

    public static function endCycle($d1, $months)
    {
        $date = new DateTime($d1);

        // call second function to add the months
        $newDate = $date->add(Fungsi::addMonths($months, $date));

        // goes back 1 day from date, remove if you want same day of month
        // $newDate->sub(new DateInterval('P1D'));

        //formats final date to Y-m-d form
        $dateReturned = $newDate->format('Y-m-d');

        return $dateReturned;
    }
}
