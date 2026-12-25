# Tolong Aku (System Ticketing Helpdesk IT) - AI Development Instructions

Dokumen ini adalah acuan utama bagi AI assistant (Copilot, Claude, dsb.) saat mengembangkan proyek **Tolong Aku**. Sumber kebenaran fungsional adalah [PRD System Ticketing IT.md](../PRD%20System%20Ticketing%20IT.md). Jika ada konflik antara dokumen ini dan PRD, **PRD yang menang**, lalu perbarui dokumen ini.

Gunakan **bahasa Indonesia** untuk teks antarmuka, pesan validasi, komentar, dan dokumentasi. Nama class, method, kolom database, dan route tetap berbahasa Inggris.

---

# Laravel Boost Guidelines

Panduan ini mengikuti pola Laravel Boost. Jika `laravel/boost` sudah terpasang (`composer require laravel/boost --dev` lalu `php artisan boost:install`), gunakan tool-nya (`search-docs`, `tinker`, `database-query`, dsb.) sebelum menebak API Laravel.

## Foundational Context

### Ringkasan Produk

| Item | Keterangan |
| ---- | ---------- |
| Nama Produk | Tolong Aku |
| Versi | 1.0 |
| Tujuan | Digitalisasi pelaporan kendala teknis (hardware, jaringan, aplikasi), pelacakan progres perbaikan, dan evaluasi kinerja tim IT |
| Jenis | Aplikasi helpdesk / ticketing, sekaligus **showcase portofolio** (RBAC, database relasional ternormalisasi 3NF, status transaksi, UI operasional yang bersih) |

### Tech Stack

- **PHP** ^8.3 dan **Laravel** ^13 (lihat `composer.json`)
- **MySQL** sebagai database target (PRD). `.env.example` masih `sqlite`, jadi pastikan `.env` lokal memakai `DB_CONNECTION=mysql` (Laragon).
- **Tailwind CSS** v4 (`@tailwindcss/vite`) dan **Vite** (`@vite(['resources/css/app.css', 'resources/js/app.js'])`)
- **DataTables** (jQuery, via CDN) untuk tabel interaktif
- **Chart.js** (via CDN) untuk grafik dashboard
- **barryvdh/laravel-dompdf** untuk export laporan PDF
- **Font Awesome 6** (via CDN) untuk ikon
- **PHPUnit** ^12 untuk testing, **Laravel Pint** untuk format kode

### Peran Pengguna (RBAC)

Tiga role, disimpan di tabel `roles`. Gunakan konstanta/enum, jangan string liar.

| Role | Kunci | Hak Akses Utama |
| ---- | ----- | --------------- |
| User (Karyawan/Pelapor) | `user` | Membuat tiket; melihat daftar dan detail **tiket miliknya sendiri**; berkomentar di tiket miliknya. **Tidak boleh** mengubah status. |
| IT Support (Teknisi) | `it_support` | Melihat tiket yang ditugaskan kepadanya atau berstatus Open; **mengambil alih** tiket; mengubah status (In Progress, Pending, Resolved); menulis catatan teknis/solusi. |
| Administrator | `admin` | Semua hak teknisi; **menugaskan** tiket ke teknisi tertentu; mengelola master data (User, Kategori, Departemen); dashboard analitik lengkap; export laporan PDF. |

### Siklus Hidup Tiket

Status: `Open`, `In Progress`, `Pending`, `Resolved`, `Closed`.

- **Open**: baru dibuat user, belum ditangani siapa pun.
- **In Progress**: sudah diambil atau ditugaskan ke teknisi dan sedang dikerjakan.
- **Pending**: tertunda (menunggu komponen, vendor pihak ketiga, atau konfirmasi user).
- **Resolved**: teknisi sudah menyelesaikan dan mengonfirmasi ke user. Mengisi `resolved_at`.
- **Closed**: ditutup teknisi setelah tuntas, **atau otomatis oleh sistem** jika `Resolved` lebih dari 48 jam (2x24 jam) tanpa keluhan. **Read-only**: tidak boleh ada perubahan status, komentar, atau edit.

Aturan otoritas:

1. Semua perubahan status hanya oleh **IT Support** dan **Admin**. User hanya memantau dan berkomentar.
2. Alur `Resolved -> Pending` diperbolehkan jika user melapor masih ada kendala dan penanganan tertahan komponen/vendor. Setelah itu lanjut ke `In Progress`.
3. Setiap perubahan status **wajib** tercatat di `ticket_logs`.
4. Jangan menulis transisi status yang tersebar di controller. Pusatkan di satu tempat (Enum/Service/Policy) agar mudah diuji.

### Kebutuhan Fungsional (ringkasan FR)

| Kode | Ringkasan |
| ---- | --------- |
| FR-01 | Login/logout berbasis **email + password** (Bcrypt) |
| FR-02 | **Demo login satu klik** (Admin, IT Support, User) di halaman login |
| FR-14 | **Reset password via email**: token sekali pakai di `password_reset_tokens`, kedaluwarsa 60 menit, respons seragam untuk email tidak terdaftar |
| FR-03 | Form tiket: judul (wajib, maks. 200 karakter), kategori, prioritas (+ panduan per level), deskripsi, lampiran JPG/PNG maks. 2 MB |
| FR-04 | Kode tiket otomatis `TKT-YYYYMMDD-XXXX` (unik; XXXX urutan harian, zero-padded) |
| FR-05 | Tabel interaktif: pencarian kata kunci, filter status, prioritas, kategori, dan **rentang tanggal** |
| FR-06 | Diskusi dua arah di detail tiket, bisa melampirkan foto tambahan |
| FR-07 | Log aktivitas otomatis. Contoh: `17 Nov 2025 10:12 - status diubah Open menjadi In Progress oleh teknisi (Budi)` |
| FR-08 | Kartu KPI: Total Tiket, Perlu Ditangani (Open), Sedang Dikerjakan (In Progress), Selesai |
| FR-09 | Grafik batang distribusi per kategori + grafik tren laporan masuk (30 hari terakhir / per bulan) |
| FR-10 | Admin export rekap laporan per periode tanggal ke **PDF** |
| FR-11 | **Auto-close** via Laravel Task Scheduler tiap 1 jam: `Resolved` dan `resolved_at` lewat 48 jam menjadi `Closed`, dicatat di `ticket_logs` dengan teks `Ditutup otomatis oleh sistem (melewati batas konfirmasi 48 jam)` |
| FR-12 | Durasi tiket (dibuat sampai selesai, atau real-time bila belum selesai) + target SLA per prioritas |
| FR-13 | Alert sukses/gagal pada setiap aksi + **lonceng notifikasi di sidebar** dengan jumlah belum dibaca |

**Target SLA** (batas maksimal penyelesaian): Urgent 4 jam, High 8 jam, Medium 24 jam, Low 48 jam.

**Pemicu notifikasi (FR-13):** (1) admin menugaskan tiket ke teknisi, (2) ada komentar baru di tiket terkait, (3) teknisi mengubah status tiket milik user.

### Skema Database (3NF)

**Nama tabel dan kolom mengikuti PRD Bagian 6 apa adanya** (huruf kecil, snake_case). Karena nama PK dan beberapa tabel tidak mengikuti konvensi default Laravel, **wajib** mendeklarasikan `$table` dan `$primaryKey` di setiap model (mis. `protected $table = 'priority'; protected $primaryKey = 'id_priority';`) dan memakainya pada relasi (`belongsTo(Role::class, 'role_id', 'id_role')`).

| Tabel | Kolom (tipe) |
| ----- | ------------ |
| `users` | id_user (bigint PK), name (varchar 100), email (varchar 100), password (varchar 255), remember_token (varchar 100, nullable), role_id (int FK), department_id (int FK), created_at (timestamp) |
| `categories` | id_categories (int PK), categories (varchar 100), description (text) |
| `tickets` | id_ticket (bigint PK), ticket_code (varchar 100), user_id (bigint FK), assigned_id (bigint FK, nullable), category_id (int FK), subject (varchar 200), description (text), priority_id (int FK), status_id (int FK), attachment (varchar 100), resolved_at (timestamp), created_at, updated_at |
| `roles` | id_role (int PK), role (varchar 100) |
| `priority` | id_priority (int PK), priority (varchar 100) |
| `status` | id_status (int PK), status (varchar 100) |
| `departments` | id_department (int PK), department (varchar 150) |
| `ticket_logs` | id_ticket_log (bigint PK), ticket_id (bigint FK), user_id (bigint FK), action (varchar), created_at (timestamp) |
| `ticket_comments` | id_ticket_comment (bigint PK), ticket_id (bigint FK), user_id (bigint FK), message (text), attachment (varchar), created_at (timestamp) |
| `notifications` | id_notification (bigint PK), user_id (bigint FK, penerima), ticket_id (bigint FK), type (varchar 50: `assigned` / `new_comment` / `status_changed`), message (varchar 255), read_at (timestamp, nullable), created_at (timestamp) |

Catatan:

- Penulisan `Tickett_code` pada PRD dianggap typo dan ditulis `ticket_code`. Nama lain tetap persis PRD.
- `tickets.assigned_id` dan `tickets.user_id` sama-sama FK ke `users.id_user`.
- `ticket_logs.user_id` nullable (aksi sistem), `categories.description` nullable. `password_reset_tokens` (PRD tabel 11) memakai skema standar Laravel dengan key `email`. Tabel `sessions`, `cache`, `jobs` adalah infrastruktur framework, bukan skema PRD.
- Konstanta nilai master ada di model: `Role::ADMIN|IT_SUPPORT|USER`, `Status::OPEN|IN_PROGRESS|PENDING|RESOLVED|CLOSED`, `Priority::LOW|MEDIUM|HIGH|URGENT` (+ `Priority::SLA_HOURS`). Seeder wajib memakai nilai yang sama persis.
- `User` **tidak** memakai trait `Notifiable`, karena `notifications()` adalah relasi ke model `Notification` buatan sendiri.
- `users` hanya memiliki `created_at` (tanpa `updated_at`), dan `ticket_logs`/`ticket_comments` hanya `created_at`. Set `public $timestamps = false` dan isi `created_at` manual/`useCurrent()`, atau definisikan `UPDATED_AT = null` pada model.
- **Jangan menambah kolom/tabel di luar PRD** tanpa konfirmasi (mis. "kode departemen"). Kolom `email_verified_at` bawaan Laravel tidak dipakai. `remember_token` **dipakai** (sudah ada di PRD).
- `tickets.subject` adalah varchar(200) sesuai FR-03. Validasi `max:200` dan view (`maxlength="200"`) harus konsisten.
- Tabel `notifications` adalah tabel **buatan sendiri** (bukan tabel `notifications` morph bawaan Laravel). Jangan menjalankan `php artisan notifications:table`. `read_at` null berarti belum dibaca.

### Sitemap UI

| Route | Keterangan | Akses |
| ----- | ---------- | ----- |
| `/login` | Form login + 3 tombol demo login | Tamu |
| `/` (alias `/dashboard`) | Dashboard: KPI, grafik (admin/teknisi saja), 5 tiket terbaru yang butuh perhatian | Semua role |
| `/tickets` | Tabel tiket + tab filter cepat (Semua, Open, In Progress, Resolved, Closed) + tombol buat tiket | Semua role (data dibatasi per role) |
| `/tickets/create` | Form tiket baru + preview gambar | Semua role |
| `/tickets/{ticket_code}` | Detail 2 kolom: kiri (detail + diskusi), kanan (panel status, penugasan, SLA, log) | Pemilik tiket, teknisi terkait, admin |
| `/reports` | Ringkasan + filter rentang tanggal + export PDF | **Admin** |
| `/master/users`, `/master/departments`, `/master/categories` | CRUD master data | **Admin** |
| `/master/roles`, `/master/statuses` | CRUD master Role dan Status (tambahan, sudah disetujui dan dicatat di PRD) | **Admin** |
| `/settings` | Pengaturan profil dan ganti password milik sendiri (tambahan, sudah disetujui dan dicatat di PRD) | Semua role |

Route `/master/roles`, `/master/statuses`, dan `/settings` adalah **tambahan resmi**, jadi pertahankan. Perhatikan bahwa penggunaan path jamak `/master/departments` (PRD lama menulis `/master/department`).

### Kondisi Proyek Saat Ini

- **Tampilan:** seluruh view Blade sudah tersambung ke controller di [routes/web.php](../routes/web.php). Zona waktu aplikasi `Asia/Jakarta` (`APP_TIMEZONE`) dan locale Carbon `id`.
- **Sudah ada (Fase 1 backend):** 11 migration skema PRD (`database/migrations/2026_12_25_*`, termasuk `password_reset_tokens`), model + relasi + factory untuk semua tabel, seeder lengkap (`DatabaseSeeder` memanggil Role, Priority, Status, Department, Category, User, Ticket), serta test skema dan seeder (`tests/Feature/TicketSchemaTest.php`, `tests/Feature/DatabaseSeederTest.php`).
- **Akun demo (password `password`):** `admin@helpdesk.test` (Admin), `support@helpdesk.test` (IT Support), `user@helpdesk.test` (User); ditambah satu IT Support dan empat User lain. Jalankan `php artisan migrate:fresh --seed` untuk mereset data.
- **Sudah ada (Fase 1-3 backend):** autentikasi email + demo login (`Auth\LoginController`, throttle 5x), middleware `role:` ([EnsureUserHasRole](../app/Http/Middleware/EnsureUserHasRole.php)), `TicketPolicy`, `TicketService` (buat tiket + kode unik, penugasan, ambil alih, transisi status, komentar, log, notifikasi), 14 Form Request, dan controller: `Dashboard`, `Ticket`, `TicketStatus`, `TicketAssignment`, `TicketComment`, `Notification`, `Report`, `Setting`, serta `Master\User|Role|Department|Category|Status`. Tabel `priority` sengaja tanpa controller (4 nilai tetap yang terikat SLA).
- **Sudah ada (Fase 4 sebagian):** semua view tersambung ke controller (data nyata, bukan dummy), alert flash/validasi di layout, lonceng notifikasi lewat View Composer, command `tickets:auto-close` (FR-11) yang dijadwalkan `hourly()` di [routes/console.php](../routes/console.php). Di server, jalankan scheduler dengan cron `* * * * * php artisan schedule:run`.
- **Belum ada:** README (screenshot + ERD), polishing responsif/aksesibilitas, dan paginasi server-side untuk halaman laporan (saat ini DataTables client-side karena dibatasi periode).
- **Konvensi data controller ke view:** halaman daftar menerima `$records` (+ `$filters`, `$categories`, `$priorities`, dst.), halaman detail menerima `$record`, dan `$role` (`admin` | `it_support` | `user`) dikirim dari `User::roleKey()`. Kemampuan per tiket dikirim sebagai `$can` (`updateStatus`, `assign`, `takeOver`, `comment`) dari `TicketPolicy`; **jangan** menyimpulkan hak akses dari `$role` di view. Form memakai route bernama; field: tiket `title` (= kolom `subject`), komentar `comment`, penugasan `assigned_id`, status `status`, master `name` (dipetakan lewat `modelData()` di Form Request). Partial master data: `master/_actions` dan `master/_scripts`.
- Reset password (FR-14) memakai `Auth\PasswordResetController` + broker `users`; `User` hanya memakai trait `RoutesNotifications` (bukan `Notifiable`) agar relasi `notifications()` tetap milik tabel PRD. Email memakai `MAIL_MAILER` (default `log`: tautan ada di `storage/logs/laravel.log`). Login memakai **email** (FR-01) dengan tombol demo login (FR-02) yang dikendalikan `config('helpdesk.demo_login.enabled')`; di production nonaktif kecuali `DEMO_LOGIN_ENABLED=true`. Lampiran disimpan di disk `public` (jalankan `php artisan storage:link`).

### Rencana Pengerjaan Bertahap (PRD Bagian 8)

1. **Fase 1: Fondasi & Autentikasi:** setup proyek, migrasi tabel, login multi-role, tombol akun demo.
2. **Fase 2: Siklus Utama Tiket:** buat tiket + upload, generator kode, daftar tiket + filter, alur perubahan status.
3. **Fase 3: Kolaborasi & Audit Log:** komentar dua arah, `ticket_logs` otomatis.
4. **Fase 4: Dashboard, Laporan & Polishing:** Chart.js, export PDF, seeder realistis (20-30 tiket berbagai status), README + screenshot + ERD (`docs/ERD.png`).

---

## Conventions

### Aturan Umum

- Ikuti konvensi dan struktur Laravel yang ada. Periksa file sibling sebelum membuat file baru. Jangan mengubah dependensi tanpa persetujuan.
- Gunakan nama yang deskriptif (`isResolvedLongerThan48Hours`, bukan `check()`).
- Gunakan `php artisan make:*` untuk membuat model, migration, controller, request, policy, dsb. Beri `--no-interaction`.
- Jalankan `vendor/bin/pint --dirty` sebelum menyelesaikan perubahan PHP.
- Jangan membuat file dokumentasi baru kecuali diminta.
- Lakukan perubahan **seminimal dan sefokus mungkin** sesuai permintaan. Jangan merombak area yang tidak diminta.

### Arsitektur Backend

- **Controller tipis.** Validasi di **Form Request**, logika bisnis di **Service/Action class** (mis. `TicketService`, `TicketCodeGenerator`, `TicketStatusTransition`), bukan di controller atau view.
- **Model:** definisikan relasi dengan return type, `$fillable`/`casts()`, dan scope (`scopeOpen`, `scopeForUser`, `scopeBetweenDates`). Gunakan Enum PHP untuk role dan status (`App\Enums\TicketStatus`, `Role`, `TicketPriority`).
- **Otorisasi:** gunakan **Policy** (`TicketPolicy`) dan **middleware role** (mis. `role:admin`). Jangan hanya menyembunyikan tombol di view.
  - User yang membuka `/tickets/{ticket_code}` milik orang lain harus mendapat **403/404**, meskipun kode di URL diubah.
  - `/reports` dan `/master/*` hanya untuk `admin`.
  - Query daftar tiket **dibatasi per role** (user: miliknya; teknisi: ditugaskan padanya atau Open; admin: semua).
- **Route model binding** memakai `ticket_code`: `getRouteKeyName()` mengembalikan `'ticket_code'`.
- **Kode tiket:** `TKT-` + `Ymd` + `-` + urutan 4 digit per hari. Buat dalam transaksi atau dengan lock agar tidak bentrok, dan pastikan unik di level database.
- **Log aktivitas:** setiap pembuatan tiket, penugasan, ambil alih, dan perubahan status menulis ke `ticket_logs` dalam transaksi yang sama dengan perubahannya. Format teks mengikuti FR-07. Aksi sistem (auto-close) boleh `user_id` null.
- **Auto-close (FR-11):** buat Artisan command (mis. `tickets:auto-close`) dan daftarkan di scheduler `->hourly()`. Syarat: status `Resolved` dan `resolved_at <= now()->subHours(48)`. Beri test untuk batas 47 jam dan 49 jam.
- **`resolved_at`:** isi saat status menjadi `Resolved`. Kosongkan lagi jika kembali ke `Pending`/`In Progress`.
- **SLA:** hitung di model/accessor dari `created_at`, `resolved_at`, dan target prioritas. Tampilan menghitung real-time di JavaScript, tetapi sumber target tetap dari backend.
- **Notifikasi:** gunakan model `Notification` sendiri (tabel `notifications` di PRD), dibuat lewat observer/service pada tiga pemicu FR-13 (`assigned`, `new_comment`, `status_changed`). Jumlah belum dibaca = `read_at IS NULL` milik user login. Sediakan route `POST /notifications/mark-all-read`.
- **Transaksi dan kinerja:** bungkus operasi multi-tabel dengan `DB::transaction`. Gunakan eager loading (`with(['user','assignee','category','priority','status'])`) untuk menghindari N+1. Daftar tiket **<2 detik untuk 1000 data**: pakai server-side processing DataTables atau `paginate()`, dan tambahkan index pada `status_id`, `priority_id`, `category_id`, `user_id`, `assigned_id`, `created_at`.
- **Jangan** memakai `env()` di luar file `config/`. Gunakan `config()`.

### Keamanan (Non-Fungsional)

- **CSRF** pada semua form (`@csrf`, plus `@method` bila perlu).
- **Upload file:** validasi **server-side** untuk tipe (`mimes:jpg,jpeg,png` dan `mimetypes`) dan ukuran (`max:2048` KB). Simpan lewat `Storage` (disk `public` atau privat) dengan nama acak (hash), **bukan** nama asli. Jangan pernah mengeksekusi atau menyajikan file unggahan sebagai skrip. Validasi klien hanyalah kenyamanan.
- Password di-hash dengan Bcrypt (`Hash::make` / cast `hashed`).
- Gunakan mass-assignment yang aman. Jangan `$request->all()` ke `create()`.
- Escape output Blade (`{{ }}`). Hindari `{!! !!}` untuk data pengguna.
- Rate limit pada login. Regenerasi session setelah login.
- Akun demo (FR-02) hanya boleh aktif di lingkungan non-produksi atau dikendalikan lewat config.

### Konvensi Frontend (Blade + Tailwind)

- Semua halaman memakai `@extends('layouts.app')`, `@section('title', '... - Tolong Aku')`, `@section('content')`, dan skrip halaman di `@push('scripts')`.
- Layout: [resources/views/layouts/](../resources/views/layouts/) (`app`, `header`, `sidebar`, `footer`). **Lonceng notifikasi berada di sidebar** (bukan header). Panel notifikasi memakai posisi `fixed` agar tidak terpotong `overflow` sidebar.
- Gunakan utility Tailwind yang sudah dipakai (kartu `rounded-2xl`, `border-gray-200`, `shadow-sm`, tombol `bg-blue-600 hover:bg-blue-700`). Jaga konsistensi tampilan.
- **Responsif:** optimal di desktop >=1280px dan mobile >=360px (teknisi memperbarui status dari lapangan). Uji tabel (`overflow-x-auto`) dan form di lebar kecil.
- **Warna prioritas:** Urgent `bg-red-600 text-white`, High `bg-orange-500 text-white`, Medium `bg-amber-400 text-gray-900`, Low `bg-blue-500 text-white`.
- **Warna status (badge):** Open `bg-rose-100 text-rose-700`, In Progress `bg-amber-100 text-amber-700`, Pending `bg-gray-200 text-gray-700`, Resolved `bg-green-100 text-green-700`, Closed `bg-gray-800 text-white`. Sumber warna sebaiknya satu tempat (helper/Enum/komponen Blade), bukan disalin ke tiap view.
- **Terminologi baku UI:** gunakan *Open, In Progress, Pending, Resolved, Closed*. **Jangan** memakai "Finish". Kartu KPI: *Total Tiket, Perlu Ditangani, Sedang Dikerjakan, Selesai*.
- **Kategori awal (seeder):** Jaringan & Internet, Hardware/PC/Laptop, Software/Aplikasi, Printer/Scanner.
- **Pesan alert (FR-13):** tampilkan flash `success`/`error` yang konsisten di layout untuk setiap aksi.
- Ekstrak potongan UI yang berulang (badge status/prioritas, kartu) menjadi **Blade component** saat backend mulai dibuat.
- Tabel interaktif: DataTables dengan `language` bahasa Indonesia (sudah ada di view). Untuk data besar gunakan server-side processing.
- Grafik: Chart.js. Label sumbu memakai nama kategori sebenarnya, tren 30 hari memakai tanggal `d/m`.

### Pengujian

- Gunakan **PHPUnit** (bukan Pest) kecuali ada persetujuan. Buat test dengan `php artisan make:test --phpunit`.
- Gunakan factory dan seeder. Jangan membuat data manual berulang.
- Prioritaskan test untuk: otorisasi per role (terutama akses tiket milik orang lain), transisi status yang sah/tidak sah, tiket `Closed` read-only, pembuatan kode tiket, validasi upload (tipe dan ukuran), auto-close (batas 48 jam), dan pembuatan log.
- Jalankan test yang relevan: `php artisan test --compact --filter=NamaTest`.

### Seeding Data Demo

- Seeder wajib menyediakan: 3 role, 4 prioritas, 5 status, departemen contoh, 4 kategori, **minimal satu akun per role** (untuk demo login), dan **20-30 tiket** dengan variasi status, prioritas, kategori, serta komentar dan log yang realistis.
- Contoh kode tiket pada data contoh harus mengikuti format `TKT-YYYYMMDD-XXXX`.

### Git dan Dokumentasi

- Pesan commit singkat dan jelas, memakai prefiks konvensional (`feat:`, `fix:`, `chore:`, `docs:`, `refactor:`, `test:`).
- Perbarui `README.md` (screenshot, diagram ERD `docs/ERD.png`, cara instalasi dan akun demo) saat fase polishing.
- Jika menambah/mengubah perilaku yang menyentuh PRD, catat perbedaannya dan konfirmasi ke pemilik proyek, jangan mengubah PRD diam-diam.

### Hal yang Harus Dihindari

- Mengubah status tiket dari role `user`, atau melewati `TicketPolicy`.
- Menaruh logika bisnis di Blade atau route closure (closure di `routes/web.php` hanya sementara).
- Menambah kolom/tabel/fitur di luar PRD tanpa konfirmasi.
- Menyimpan file unggahan dengan nama asli atau tanpa validasi server-side.
- Query di dalam loop Blade (N+1).
- Menghapus tiket yang sudah `Closed` atau mengubah isinya.
