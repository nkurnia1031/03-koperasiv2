# Handoff — Panduan Interaktif HRIS, Tautan Cepat, & Video v4 (VO Gadis + Gen-Z Kinetic Captions)

Tanggal: 2026-12-09
Branch: `main` (`ccb8f5e`)
PR Terkait: `#106` (`13a7668`), `#107` (`ca1d75c`), `#108` (`cea848c`), `#109` (`ccb8f5e`)

```text
task: HRD guide links, status UI polish, & 3 HyperFrames guide videos v4 (VO Gadis + Gen-Z captions + dynamic motion)
status: DONE
scope: 18 HRD Blade views, 3 HyperFrames v4 video projects + audio assets, 3 published MP4s, BladeOne cache fix
files_changed: [views/Pages/HRD/*, development/videos/panduan-{perjalanan-dinas,lembur,payroll}/*, assets/guides/*/*.mp4, index.php, .gitignore, cache/.gitkeep]
diff_stat: PR #108 (27 files, +1259/-878) + PR #109 (42 files, +1140/-294) merged to main (ccb8f5e)
tests: GitHub Actions Quality Gates 100% PASS on PR #109 (run 48247721722 / 48247713922: Payroll unit contracts, HRIS E2E, Payroll E2E); HyperFrames check 0 errors x3; ffprobe H.264 1920x1080 30fps + AAC 48kHz stereo x3; BladeOne + php -l 18/18 OK
graphify: unavailable in VM (graphify CLI / graphify-out not installed)
browser: verified via HyperFrames contact-sheet snapshots & GitHub Actions Playwright E2E
risiko: minimal; payroll production gate tetap fail-closed (#48/#54); tidak ada perubahan skema/kontrak bisnis
keputusan: semua panduan memakai VO Gadis (id-ID-GadisNeural) + burned-in Gen-Z kinetic captions + role-gate stickers + camera zoom/pan
next: opsional v5 (skenario tolak/return, bulk lembur, Kalender Payroll, refactor helper status Blade) bila diminta user
agy: not used — temporary direct-execution policy
```

---

## 1. Ringkasan Pekerjaan yang Sudah Selesai di `main`

1. **Perbaikan UI Aktual & Tautan Cepat `Panduan` (`PR #108`, `cea848c`):**
   - Memetakan status mentah Perjalanan Dinas & Settlement ke Bahasa Indonesia (termasuk `verified` → `Terverifikasi`, `submitted` settlement → `Menunggu Verifikasi`, `settled`/`completed` → `Selesai`, `returned` → `Perlu Perbaikan`).
   - Menambahkan `data-search` pada kolom Status & Settlement di `views/Pages/HRD/BusinessTrip/Verification.blade.php` agar filter DataTables (`#tripStatusFilter` & `#settlementFilter`) tetap berfungsi dengan value enum.
   - Menyelaraskan tampilan `Hak terima: Rp ...` (`payable_to_employee`) pada tab `Semua Perjalanan Dinas` di `views/Pages/HRD/BusinessTrip/Index.blade.php`.
   - Memasang tombol/tautan cepat `Panduan` (`HRD-Guide-Detail?key=...` / `HRD-Guide`) pada 18 halaman HRD:
     - `Workspace/Dashboard.blade.php` (`hrd-dashboard`)
     - `Identity/Index.blade.php` (`hrd-employee-create`)
     - `Attendance/Index.blade.php` & `Attendance/Management.blade.php` (`hrd-attendance`)
     - `Leave/Index.blade.php` & `Leave/Management.blade.php` (`hrd-leave`)
     - `Overtime/Index.blade.php` & `Overtime/Recap.blade.php` (`hrd-overtime`)
     - `Workflow/Inbox.blade.php` (`HRD-Guide`)
     - `BusinessTrip/{Detail,Settlement,Verification,Reimbursements}.blade.php` (`hrd-business-trip-reimburse`, bersama `Index.blade.php`)
     - `Payroll/{Components/Index,TaxRules/Index,MySlips,MySlip}.blade.php` (`hrd-payroll-workflow`; halaman Payroll lain sudah menampilkannya via `Payroll/Partials/WorkflowStepper.blade.php`)
   - **Perbaikan CI/Runtime (`index.php` + `.gitignore` + `cache/.gitkeep`):** auto-create folder `cache/` saat direktori belum ada pada checkout bersih agar `BladeOne` tidak gagal render `/Login`.

2. **3 Video Panduan Interaktif v4 (`PR #109`, `ccb8f5e`):**
   - Ketiga video mencerminkan UI aktual 1:1 (logo Koperasi resmi, form modal, tabel, badge, & halaman penuh) dan dilengkapi:
     - **Voiceover (VO) Bahasa Indonesia (`id-ID-GadisNeural`, rate `+8%`, `-16 LUFS` AAC stereo 48kHz)** yang menegaskan aturan role-gate penting.
     - **Burned-in Gen-Z / Gen-Alpha Kinetic Captions** (`#genzCapWrap` + highlight kata aktif `#fde047` + badge role).
     - **Stiker Role-Gate (`#gateSticker`)** & **Banner Ganti Akun (`#roleFlash`)** + **Gerak Kamera Dinamis (`camFocus`)** dan **`clickEl()`** (klik kursor tepat di tengah tombol target).

| ID Katalog (`GuideCatalog.php`) | Source HyperFrames | Output MP4 | Durasi & Ukuran | Poin Role-Gate Utama |
| --- | --- | --- | --- | --- |
| `hrd-business-trip-reimburse` | `development/videos/panduan-perjalanan-dinas/index.html` | `assets/guides/hrd-business-trip-reimburse/panduan-dinas-reimburse.mp4` | `136.0s` / 15 MB | Estimasi SK; hotel diinput Admin & tidak memotong hak terima; wajib 3 tahap approval; **menu Pembayaran Reimbursement hanya di login Bendahara / Admin HRD**; Lunas terpisah dari payroll. |
| `hrd-overtime` | `development/videos/panduan-lembur/index.html` | `assets/guides/hrd-overtime/panduan-lembur.mp4` | `90.0s` / 8.8 MB | Wajib pilih 1 dari 3 justifikasi; **3 tahap berurutan no skip-skip** (`1. Manager SDM → 2. Bendahara I/II → 3. Ketua/Admin`); **Manajemen Lembur, PDF SPKL, & Excel khusus Admin / Bendahara**. |
| `hrd-payroll-workflow` | `development/videos/panduan-payroll/index.html` | `assets/guides/hrd-payroll-workflow/panduan-payroll.mp4` | `109.0s` / 11 MB | Tanggal bayar tgl 25 bulan berikutnya; Adjustment tidak ubah master & wajib Hitung ulang; net minus blokir finalisasi; 2 tahap approval; **Gate 7 bukti & Finalisasi khusus Admin**; **Transfer CSV/XLSX khusus Bendahara/Admin** (hanya status `Belum dibayar`). |

---

## 2. Arsitektur Video & Cara Modifikasi / Render Ulang

1. **Struktur tiap proyek video (`development/videos/<nama>/`):**
   - `index.html`: komposisi HyperFrames (`1920x1080`, 30fps, GSAP timeline, `#cameraStage` untuk zoom/pan, `<audio id="voMaster" src="audio/vo-master.mp3" data-start="0">` di dalam `#root`, serta `#genzCapWrap`, `#gateSticker`, `#roleFlash` di luar `#cameraStage` dengan `data-layout-allow-overlap`).
   - `audio/`: klip per-beat (`b1.mp3`, dst.), `manifest.json`, `timeline.json` (timestamp `start`/`end` tiap beat yang dipakai `mountGenzCaptions(VO_BEATS)`), dan `vo-master.mp3`.
   - `assets/logo.png`: salinan logo resmi Koperasi.
2. **Aturan penting HyperFrames saat mengedit:**
   - **StaticGuard CSS:** jangan pakai `transform: translateX(-50%)` atau `transform: rotate(...)` di CSS pada elemen yang dianimasikan GSAP; gunakan `left: 0; right: 0; margin: 0 auto; width: max-content;` untuk centering horizontal.
   - **Audio discovery:** elemen `<audio>` wajib memiliki `id` (mis. `id="voMaster"`).
   - **Modal occlusion:** modal yang menutupi teks tabel saat terbuka wajib memiliki `data-layout-allow-overlap data-layout-allow-occlusion`.
   - **Scene visibility:** `<section id="s1..sN" class="scene">` dikendalikan penuh oleh GSAP `opacity` (tanpa `data-start`/`data-duration` pada `<section>`).
   - **Render lock:** HyperFrames mengunci render per user (`/home/antigravity/.cache/hyperframes/locks/render.lock`). Jalankan `hyperframes render` **satu per satu secara berurutan** (jangan digabung dalam 1 command karena durasi render 1080p ~3.3 detik per detik video).
3. **Alur regenerate VO & render:**
   - Generate ulang audio per beat dengan `edge-tts` (`id-ID-GadisNeural`, `rate="+8%"`), mix ke `audio/vo-master.mp3` via `ffmpeg` (`adelay` + `amix` + `loudnorm=I=-16:TP=-1.5:LRA=11`), perbarui `VO_BEATS` & timestamp GSAP di `index.html`.
   - Validasi dengan `npx -y hyperframes check --json` (wajib 0 error pada `lint`, `layout`, `contrast`, `runtime`, dan `audio`) + `npx -y hyperframes snapshot --at ...` untuk inspeksi visual `contact-sheet.jpg`.
   - Render ke `assets/guides/<guide-id>/<file>.mp4` dengan `npx -y hyperframes render --fps 30 --quality standard --output <path>`.
4. **Batasan `GuideCatalogTest`:**
   - Jangan pernah menaruh kata `slip` di `title` atau `summary` entry mana pun pada `app/HRD/Modules/Guide/GuideCatalog.php` karena `GuideCatalogTest` mensyaratkan `GuideCatalog::search('slip') === []`.

---

## 3. Ruang Penyempurnaan Opsional (Jika Diminta Berikutnya)

- **Video v5 (skenario tambahan yang diringkas di v4):**
  - Video Dinas: alur tombol `Cetak SPPD` / `Cetak Settlement` dan loop `Perbaiki Klaim` bila status `returned`.
  - Video Lembur: kartu `Validasi pengajuan lembur` (aksi massal `Pilih semua` + `Setujui`/`Tolak`) dan alur penolakan/pengembalian.
  - Video Payroll: halaman `Kalender Payroll`, layar daftar kartu `Slip Gaji Saya` sebelum masuk detail, dialog `Catat bukti` pada Release Gate, dan kembali ke Hub Payroll untuk klik `Finalisasi`.
- **Refactor UI (non-blocking dari `/code-review` PR #108):** mengekstrak helper shared untuk map label status Perjalanan Dinas/Settlement agar tidak terduplikasi di `BusinessTrip/{Index,Detail,Verification}.blade.php`.
