# TEMP-02 - Capture Guide HRIS ESS

Status: **done (16 Agustus 2026)**

Capture Cuti/Izin, Lembur, dan Perjalanan Dinas sudah memiliki asset final desktop/mobile,
manifest checksum, dan bukti visual dari `agent-browser`.

## Tujuan dan hasil wajib

Capture dan anotasi baked untuk guide ESS yang berstatus `ready` pada
`development/Rencana/temp/18B-CAPTURE-MANIFEST.md`: Cuti/Izin, Lembur, dan Perjalanan Dinas.
Absensi sudah memiliki pasangan PNG desktop/mobile yang tervalidasi dan tidak boleh ditimpa.
Notifikasi dan slip/riwayat pribadi hanya diaudit; bila route/view tidak tersedia, tandai
`BLOCKED` pada handoff tanpa membuat screenshot fiktif atau mengubah manifest pada task ini.

Setiap guide yang dikerjakan wajib menghasilkan minimal satu pasangan PNG desktop `1440x900` dan
mobile `390x844`, manifest checksum, alt text, serta handoff source/state.

## Depends on

`depends_on: [TEMP-01]`

## Graphify dan browser

```text
graphify query "HRIS ESS attendance leave overtime business trip notification guide route" --budget 2800
```

Session: `kjppt-temp-18b-hris-ess` melalui `agent-browser` dan state Admin/Karyawan sesuai route.

## Owned paths

- `assets/guides/<guide_id-ess>/`
- `development/Rencana/temp/handoff/TEMP-02.md`
- `development/Rencana/temp/state/TEMP-02.json`
- `development/test-results/temp/18b-hris-ess/` sebagai raw lokal, tidak untuk production

Annotation script hanya dibaca dan dijalankan, bukan diubah. Dilarang mengubah GuideCatalog,
controller, endpoint, business logic, permission, atau manifest guide lain.

## Batasan annotator dan keputusan

`development/scripts/guides/annotate_screenshots.py` saat ini memiliki koordinat dan label khusus Absensi.
Jangan menjalankannya untuk menempelkan anotasi Absensi ke Cuti, Lembur, atau Perjalanan Dinas.
Jalankan script canonical sebagai smoke check/kompatibilitas tanpa menimpa asset Absensi. Untuk
tiga guide dalam scope ini, gunakan helper sementara Python/Pillow di
`development/test-results/temp/18b-hris-ess/` dengan koordinat terpisah per viewport. Helper raw tidak boleh
di-upload atau dipublikasikan. Setiap hasil anotasi wajib diperiksa menggunakan `view_image` dan
memiliki desktop `1440x900` serta mobile `390x844`; target yang tidak terbukti harus `BLOCKED`.

## Acceptance dan verifikasi

- Wajib menjalankan capture browser dan smoke check `python development/scripts/guides/annotate_screenshots.py`;
  anotasi guide baru memakai helper Pillow task-local sesuai batasan di atas.
- File PNG baru harus benar-benar tercipta; verifikasi dengan `view_image`/agent-browser.
- Webcam/GPS/izin memakai ilustrasi berlabel contoh jika browser tidak dapat memberi izin.
- Jika route tidak tersedia, tandai guide tersebut `BLOCKED`; jangan membuat gambar fiktif.
- `18B-CAPTURE-MANIFEST.md` adalah sumber kebenaran route, selector, dan status guide.
