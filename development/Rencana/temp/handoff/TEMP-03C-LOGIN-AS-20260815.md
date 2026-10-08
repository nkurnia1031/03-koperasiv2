# Handoff TEMP-03C-LOGIN-AS-20260815

status: DONE
model/mode: direct-codex-agent-browser-pillow / direct execution

Guide `hrd-login-as` sekarang memiliki tiga langkah dengan pasangan screenshot desktop/mobile yang dianotasi langsung menggunakan Pillow: memilih Login as, memeriksa banner Mode uji coba, dan kembali ke Admin. Screenshot mobile langkah pertama diambil setelah tabel digeser horizontal hingga kolom Aksi terlihat. Email demo pada screenshot desktop disamarkan; tidak ada password, token, atau data produksi pada asset publik.

Browser scope: `kjppt-temp-18b-hris-admin-login-as`. Alur yang diuji: Admin membuka `HRD-Karyawan` → Login as pada akun demo → banner mode uji coba tampil → Kembali ke Admin → daftar Admin tampil kembali. Tidak ada perubahan password, akun, database, atau source aplikasi.

Artefak utama:

- `assets/guides/hrd-login-as/manifest.json`
- `assets/guides/hrd-login-as/01-cari-karyawan-tabel.desktop.png`
- `assets/guides/hrd-login-as/01-cari-karyawan-tabel.mobile.png`
- `assets/guides/hrd-login-as/02-banner-mode-uji-coba.desktop.png`
- `assets/guides/hrd-login-as/02-banner-mode-uji-coba.mobile.png`
- `assets/guides/hrd-login-as/03-kembali-ke-admin.desktop.png`
- `assets/guides/hrd-login-as/03-kembali-ke-admin.mobile.png`
- `development/test-results/temp/18b-hris-admin/login-as/annotate_login_as.py`

Verifikasi: `agent-browser` desktop/mobile PASS, browser errors PASS, Pillow helper compile PASS, canonical annotation smoke PASS, manifest dimensions/checksum PASS, visual review PASS, dan `vendor/bin/phpunit development/tests/HRD/Guide --testdox` PASS (6 tests, 361 assertions). `agy: not used - temporary direct-execution policy`.

Risiko/handoff: Login as hanya boleh dipakai Admin untuk demo. Banner harus selalu terlihat selama impersonation dan sesi Admin disimpan sementara; agent integrasi berikutnya tidak boleh mengubah perilaku source hanya untuk memasang asset. Lanjutkan `TEMP-04A-UMRAH-20260815` setelah integrasi TEMP-03 dicatat.
