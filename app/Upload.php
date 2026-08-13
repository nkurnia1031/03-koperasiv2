<?php

namespace app;


use app\Fungsi;
use app\DB;
use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;



class Upload
{
    private const MAX_FILE_BYTES = 10485760;

    public function __construct() {}

    /**
     * Validate the upload envelope before a temporary file is moved.
     * This is intentionally static so the rule can be tested without a DB.
     */
    public static function validateSpreadsheetFile(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return 'File Excel belum dipilih atau gagal diunggah.';
        }

        $name = (string) ($file['name'] ?? '');
        $extension = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        if ($extension !== 'xlsx') {
            return 'Format file tidak valid. Gunakan file Excel .xlsx dari template resmi.';
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_FILE_BYTES) {
            return 'Ukuran file tidak valid atau melebihi batas 10 MB.';
        }

        $temporaryPath = (string) ($file['tmp_name'] ?? '');
        if ($temporaryPath === '' || !is_file($temporaryPath)) {
            return 'File sementara tidak tersedia. Silakan ulangi upload.';
        }

        return null;
    }

    private function redirectScript(string $message): string
    {
        $encoded = json_encode($message, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return '<script>alert(' . ($encoded ?: '"Permintaan belum dapat diproses."') . ');window.location.href="Upload-data";</script>';
    }

    public function Index($Request, $Session)
    {
        $data = [
            'judul' => 'Upload Data',
            'induk' => '',
            'path' => 'Pages.Anggota.Index',
            'link' => 'Upload-data',
            'icon' => 'fas fa-fw fa-upload',

        ];
        return $GLOBALS['blade']->run('Pages.Upload', [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,


        ]);
    }
    public function ProsesUpload($Request, $Session)
    {
        $file = $_FILES['file'] ?? [];
        $validationError = self::validateSpreadsheetFile(is_array($file) ? $file : []);
        if ($validationError !== null) {
            return $this->redirectScript($validationError);
        }

        if (!is_uploaded_file((string) $file['tmp_name'])) {
            return $this->redirectScript('File upload tidak berasal dari permintaan yang valid.');
        }

        $year = (int) ($_REQUEST['tahun'] ?? 0);
        if ($year < 2000 || $year > 2100) {
            return $this->redirectScript('Tahun import harus diisi antara 2000 dan 2100.');
        }

        $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'upload';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            return $this->redirectScript('Folder upload belum siap. Hubungi administrator.');
        }

        $workingFile = $uploadDirectory . DIRECTORY_SEPARATOR . 'import-' . bin2hex(random_bytes(12)) . '.xlsx';
        if (!move_uploaded_file((string) $file['tmp_name'], $workingFile)) {
            return $this->redirectScript('File tidak dapat disimpan untuk diproses.');
        }

        $reader = null;
        try {
            $reader = ReaderEntityFactory::createReaderFromFile($workingFile);

            $reader->open($workingFile);
            $data = [];

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {

                    $cells = $row->getCells();
                    $isi = [];
                    foreach ($cells as $k) {
                        $isi[] = $k->getValue();
                    }
                    $data[] = $isi;
                }
            }
            $reader->close();
            $reader = null;

            if ($data === [] || !isset($data[0]) || $data[0] === []) {
                return $this->redirectScript('File Excel tidak berisi header yang dapat diproses.');
            }

            $keys = array_map(static fn ($value): string => trim((string) $value), $data[0]);
            if (in_array('', $keys, true) || count($keys) !== count(array_unique($keys))) {
                return $this->redirectScript('Header Excel kosong atau duplikat. Periksa template sebelum mengulang.');
            }
            unset($data[0]);

            $keysCount = count($keys);
            $data = array_map(static function ($item) use ($keysCount, $keys) {
                while (count($item) < $keysCount) {
                    $item[] = null;
                }
                $item = array_slice($item, 0, $keysCount);

                return array_combine($keys, $item);
            }, $data);

            $this->ProsesSHU($data);
            $this->ProsesSaldoAwal($data);
            $this->ProsesModalPenyertaan($data);
        } catch (\Throwable $exception) {
            return $this->redirectScript('File Excel tidak dapat diproses. Pastikan menggunakan template resmi.');
        } finally {
            if ($reader !== null) {
                try {
                    $reader->close();
                } catch (\Throwable $ignored) {
                }
            }
            if (is_file($workingFile)) {
                unlink($workingFile);
            }
        }

        return $this->redirectScript('Import data berhasil diproses.');
    }
    public function ProsesSHU($data)
    {
        try {
            foreach ($data as $k) {
                if (isset($k['shu']) && is_numeric($k['shu'])) {

                    $idAnggota = DB::con()->cell(
                        "SELECT idAnggota FROM anggota WHERE nomorPekerja = ?",
                        $k['nopek']
                    );
                    if (!empty($idAnggota)) {
                        DB::con()->delete('shu', [
                            'idAnggota' => $idAnggota,
                            'tahun' => $_REQUEST['tahun'],
                        ]);
                        DB::con()->insert('shu', [
                            'idAnggota' => $idAnggota,
                            'tahun' => $_REQUEST['tahun'],
                            'shu' => $k['shu']
                        ]);
                    }
                }
            }
            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => 'SHU',
                'aksi' => "Import Data SHU Excel",
                'tambahan' => '',
                'idAnggota ' => $_SESSION['admin']->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);
        } catch (\Throwable $th) {
            DB::con()->insert('log', [
                'tipe' => 'Error',
                'entitas ' => 'SHU',
                'aksi' => 'Import Data SHU Excel',
                'tambahan'   => json_encode([
                    'request' => ['tahun' => $_REQUEST['tahun'] ?? null],
                    'message' => $th->getMessage(),
                    'device'  => [
                        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                    ]
                ]),
                'idAnggota ' => $_SESSION['admin']->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);

            echo "format tidak sesuai";
        }
    }
    public function ProsesSaldoAwal($data)
    {
        try {
            foreach ($data as $k) {
                if (isset($k['saldoAwal']) && is_numeric($k['saldoAwal'])) {

                    $idAnggota = DB::con()->cell(
                        "SELECT idAnggota FROM anggota WHERE nomorPekerja = ?",
                        $k['nopek']
                    );
                    if (!empty($idAnggota)) {

                        DB::con()->update('anggota', [
                            'saldoAwal' => $k['saldoAwal'],
                        ], [
                            'idAnggota' => $idAnggota,

                        ]);
                    }
                }
            }
            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => 'Saldo Awal Anggota',
                'aksi' => "Import Data Saldo Awal Anggota Excel",
                'tambahan' => '',
                'idAnggota ' => $_SESSION['admin']->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);
        } catch (\Throwable $th) {
            DB::con()->insert('log', [
                'tipe' => 'Error',
                'entitas ' => 'SHU',
                'aksi' => 'Import Data Saldo Awal Anggota Excel',
                'tambahan'   => json_encode([
                    'request' => ['tahun' => $_REQUEST['tahun'] ?? null],
                    'message' => $th->getMessage(),
                    'device'  => [
                        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                    ]
                ]),
                'idAnggota ' => $_SESSION['admin']->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);

            echo "format tidak sesuai";
        }
    }
    public function ProsesModalPenyertaan($data)
    {
        try {
            foreach ($data as $k) {
                if (isset($k['modalPenyertaan']) && is_numeric($k['modalPenyertaan'])) {

                    $idAnggota = DB::con()->cell(
                        "SELECT idAnggota FROM anggota WHERE nomorPekerja = ?",
                        $k['nopek']
                    );
                    if (!empty($idAnggota)) {

                        DB::con()->update('anggota', [
                            'modalPenyertaan' => $k['modalPenyertaan'],
                        ], [
                            'idAnggota' => $idAnggota,

                        ]);
                    }
                }
            }
            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => 'Modal Penyertaan Anggota',
                'aksi' => "Import Data Modal Penyertaan Anggota Excel",
                'tambahan' => '',
                'idAnggota ' => $_SESSION['admin']->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);
        } catch (\Throwable $th) {
            DB::con()->insert('log', [
                'tipe' => 'Error',
                'entitas ' => 'Modal Penyertaan Anggota',
                'aksi' => 'Import Data Modal Penyertaan Anggota Excel',
                'tambahan'   => json_encode([
                    'request' => ['tahun' => $_REQUEST['tahun'] ?? null],
                    'message' => $th->getMessage(),
                    'device'  => [
                        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                    ]
                ]),
                'idAnggota ' => $_SESSION['admin']->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);

            echo "format tidak sesuai";
        }
    }
}
