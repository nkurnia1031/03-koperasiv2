# 21A — Kalender Kerja dan Libur

## Hasil akhir dan acceptance

Admin dapat melihat kalender payroll per tahun, mengisi hari libur dari API/cache, menambah atau mengoreksi tanggal secara manual, dan melihat sumber serta jejak override. Payroll gagal tertutup bila kalender periode belum tersedia. Libur nasional weekday membayar 480 menit; cuti bersama tidak otomatis dianggap dibayar.

`depends_on`: `20F`, `20260810020000_hr_master_data`, `20260906010000_hr_payroll_hourly_calendar`. `owned_paths`: migration payroll hourly/calendar, `PayrollCalendarService`, route/controller kalender, view Calendar, test kalender, dan dokumen sumber. Forbidden: migration payroll lain, `.env` production, `Link.php` di luar registry, serta business logic attendance.

## Graphify dan konteks

```text
graphify query "hr_holidays payroll calendar override national holiday paid minutes"
graphify path "PayrollCalendarService" "hr_holidays"
```

Baca hanya schema `hr_holidays`, `PaidMinutesResolver`, `PayrollPolicyService`, controller payroll, manifest payroll, dan test terkait maksimal 8–12 file.

## Kontrak schema/API

`hr_holidays` menyimpan `holiday_date`, `day_type` (`national_holiday|company_workday`), `paid_minutes`, `source`, `source_reference`, `is_override`, `override_reason`, actor, active, dan soft delete. Endpoint: `GET HRD-Payroll-Calendar` HTML, `GET HRD-Payroll-Calendar-Api?year=YYYY` JSON, `POST HRD-Payroll-Calendar-Sync`, `POST HRD-Payroll-Calendar-Override`. Semua mutation memakai `hrd.payroll.policy.manage`, CSRF, transaksi, audit, dan envelope JSON.

Provider utama yang dipakai aplikasi adalah [API Hari Libur Indonesia](https://api-hari-libur.vercel.app/) dengan endpoint `https://api-hari-libur.vercel.app/api?year={year}`. Endpoint tahunan ini tidak memerlukan API key dan mengembalikan `date` serta `description`; item yang namanya mengandung Cuti Bersama diabaikan karena kebijakan payroll hanya membayar libur nasional weekday. Provider ini hanya untuk mengisi cache lokal, bukan sumber langsung saat payroll dihitung. Cache yang dimaksud adalah record pada tabel `hr_holidays`, bukan file JSON atau request provider yang dibaca ulang saat payroll.

Konfigurasi provider berada di `.env` aplikasi pada root project, bukan `development/.env.browser.example` yang hanya dipakai untuk pengujian browser. Jika variabel tidak diisi, service memakai provider utama di atas. Provider alternatif, termasuk [API Indonesia](https://docs.apiindonesia.id/en/docs/), dapat dipakai seperti berikut:

```dotenv
HR_HOLIDAY_API_URL='https://use.apiindonesia.id/api/v1/libur?tahun={year}'
HR_HOLIDAY_API_KEY='isi-di-.env-server-saja'
```

Service mengirim key alternatif melalui header `x-api-key`, bukan query string. Admin tetap memeriksa hasil terhadap sumber resmi [SKB 3 Menteri](https://jdih.kemenkoinfra.go.id/cfind/source/files/skb-libur-nasional-dan-cuti-bersama-tahun-2026.pdf) melalui Sekretariat Negara/Kemenko PMK. Jika API gagal, kalender lokal yang sudah tersimpan tetap dipakai. Jika API dan cache lokal sama-sama tidak tersedia, jangan menghitung payroll.

## Implementasi dan kegagalan

Validasi tahun/tanggal, batasi menit 0–1440, wajibkan nama dan alasan override, pertahankan override saat sync ulang, abaikan data collective leave, dan jangan membuat duplikat global per tanggal. Jangan tampilkan URL rahasia, stack trace, atau respons provider mentah. Gagal cURL, HTTP non-2xx, JSON rusak, atau tabel belum tersedia harus menghasilkan pesan ramah dan tidak mengubah data.

## Verifikasi dan handoff

Uji override nasional/company workday, tanggal invalid, sync sukses, provider gagal, cache tidak tersedia, idempotensi sync, audit actor, dan migration `up/down/up` pada disposable DB. Browser `agent-browser` harus memeriksa tabel, modal, POST 2xx/422, pesan, reload persistence, mobile 390×844, dan screenshot terpisah dari hasil action. Handoff menyebut `agy: not used`, query Graphify, serta risiko kalender resmi.
