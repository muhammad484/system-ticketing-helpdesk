

| Nama | Keterangan |
| ----- | ----- |
| Nama Produk | Tolong Aku |
| Versi | 1.0 |
| Tujuan Utama | Digitalisasi pelaporan kendala teknis, pelacakan proges perbaikan dan evaluasi kinerja tim |
| Target Stack | Laravel, MySQL, Tailwind CSS, JS DataTables, Chart.js |

1. Latar Belakang & Tujuan Produk

Di banyak instansi, kampus, maupun perusahaan skala menengah, pelaporan kendala perangkat keras, jaringan, atau aplikasi masih dilakukan secara informal melalui pesan singkat (WhatsApp) atau lisan. Hal ini menyebabkan laporan sering terlewat, sulit melacak siapa yang bertanggung jawab, tidak ada riwayat penanganan kerusakan berulang, serta sulit mengukur kecepatan penyelesaian masalah.  
Tujuan Produk:

1) Sentralisasi Laporan: menyediakan satu pintu pelaporan kendala teknis yang terstruktur.  
2) Tranparasi Status: memungkinkan pelapor memantau progres penanganan ticket kepada teknisi secara real-time tanpa harus bertanya secara berulang.  
3) Akuntabilitas & Dokumentasi: mencatat setiap perubahan status, catatan teknisi, dan waktu penyelesaian sebagai basis data evaluasi.  
4) Showcase Portfolio: mendemonstrasikan kemampuan arsitektur database relasional, sole-based access control (RBAC), pengelolaan status transaksi, dan antarmuka operasional yang bersih.  
2. Peran Pengguna & Hak Akses (User Role)

Sistem membagi hak akses kedalam tiga peran utama untuk mencerminkan alur kerja operasional didunia nyata:

| Role | Deskripsi | Hak Akses Utama |
| ----- | ----- | ----- |
| User (Karyawan/Pelapor) | Pengguna umum yang mengalami gangguan teknis atau yang membutuhkan bantuan. | Membuat ticket gangguan baru Melihat daftar dan detail ticket milik sendiri Menambahkan balasan/komentar pada ticket milik sendiri |
| IT Support (Teknisi) | Staff teknis yang bertugas menganalisis dan menyelesaikan ticket gangguan. | Melihat daftar ticket yang ditugaskan atau ticket yang berstatus Open Mengambil alih tiket Mengubah status tiket (In Progress, Pending, Resolved) Menuliskan catatan teknis/solusi pada tiket |
| Administrator (Admin) | Koordinator tim atau manajer IT yang mengawasi keseluruhan operasional | Semua hak akses teknisi Menugaskan tiket ke teknisi tertentu Mengelola master data (User, Kategori Gangguan, Departemen) Mengakses dashboard analitik lengkap dan export laporan bulanan |

3. Siklus Hidup Tiket (Ticket Lifecycle)

Setiap tiket memiliki aturan transisi status yang jelas untuk menjaga validitas data:

- Open: tiket baru dibuat oleh user dan belum ditangani oleh teknisi manapun.  
- In Progress: tiket sudah diambil/ditugaskan ke teknisi dan sedang dalam proses pengerjaan.  
- Pending: pengerjaan tertunda sementara karena menunggu komponen pengganti, vendor pihak ke 3, atau konfirmasi tambahan dari user.  
- Resolved: teknisi telah menyelesaikan perbaikan dan mengonfirmasi hasil penanganan kepada user.  
- Closed: tiket ditutup oleh teknisi setelah perbaikan dinyatakan tuntas, atau tertutup oleh sistem secara otomatis setelah 2x24 jam dan berada pada status resolved tanpa ad keluhan dari pelapor. Tiket yang sudah closed bersifat read-only.

Aturan Otoritas Perubahan Status:

- Seluruh perubahan status tiket (dari Open hingga Resolved maupun Pending) hanya dapat dilakukan oleh IT Support (Teknisi) dan Administrator.  
- User (Pelapor) tidak memiliki akses untuk mengubah status tiket secara langsung, melainkan hanya dapat memantau status terkini dan menyampaikan keluhan lanjutan melalui kolom diskusi/komentar.  
- Alur Resolved \> Pending: Apabila tiket yang berstatus Resolved ternyata masih menyisakan kendala (berdasarkan laporan user di kolom komentar atau hasil pengecekan ulang) dan penanganannya tertahan karena menunggu komponen pengganti atau vendor pihak ketiga, Teknisi akan mengubah status tiket tersebut ke Pending sebelum dilanjutkan kembali ke In Progresss.  
4. Kebuutuhan Fungsional (Functional Requirements)  
1. Autentikasi & Fitur Demo Portofolio  
- FR-01 (Login & Logout): autentikasi berbasi email dan katasandi dengan enkripsi standar (Bcrypt).  
- FR-02 (One Click Demo Login): pada halaman login, tersedia 3 tombol pintas (Admin, IT Suport, & User) agar rekruter atau penguji langsung mencoba sistem tanpa registrasi manual.  
- FR-14 (Reset Password via Email): pengguna yang lupa password dapat meminta tautan reset lewat email. Tautan berisi token sekali pakai yang disimpan ter-hash pada tabel password\_reset\_tokens dan kedaluwarsa dalam 60 menit. Respons permintaan selalu sama baik email terdaftar maupun tidak (mencegah penebakan akun), dan permintaan dibatasi (throttle).  
2. Manajemen Tiket (Core CRUD)  
- FR-03 (Pembuatan Tiket): form pembuatan tiket berisi:  
1) Judul Permasalahan (Wajib, maks. 200 karakter)  
2) Kategori Gangguan (cth. Jaringan & Internet, Hardware/PC/Laptop, Software/Aplikasi, Printer/Scanner)  
3) Tingkat Prioritas (Low, Medium, High, & Urgent) dengan panduan deskripsi singkat di setiap level  
4) Deskripsi Detail Kendala  
5) Lampiran Bukti (format JPG/PNG maks. 2 MB)  
- FR-04 (Penomoran Otomatis): sistem men-generate kode tiket unik secara otomatis dengan format (TKT-YYYYMMDD-XXXX)  
- FR-05 (Pencarian & Filter Tabel): daftar tiket menggunakan tabel interaktif yang mendukung pencarian kata kunci, filter berdasarkan status prioritas, kategori, dan rentang tanggal  
3. Kolaborasi & Audit Trail  
- FR-06 (Diskusi 2 Arah): di halaman detail tiket, user dan teknisi dapat bertukar pesan/komentar serta melampirkan foto tambahan  
- FR-07 (Log Aktivitas Otomatis): sistem mencatat riwayat perubahan secara otomatis disisi samping/ bawah tiket (cth. “17 Nov 2025 10:12 – status diubah Open menjadi In Progresss oleh teknisi (Budi)”)  
4. Dashboard & Pelaporan  
- FR-08 (Kartu Ringkasan KPI): menampilkan jumlah tiket berdasarkan status (Total Tiket, Perlu Ditangani (Open), Sedang Dikerjakan (In Progresss), Selesai)  
- FR-09 (Visualisasi Grafik):   
1) Grafik batang distribusi tiket berdasarkan kategori gangguan  
2) Grafik tren jumlah laporan yang masuk dalam 30 hari terakhir atau setiap bulan  
- FR-10 (Export Laporan): admin dapat mengunduh rekap data laporan berdasarkan periode tanggal dengan format PDF  
5. Mekanisme Auto-Close Tiket  
- FR-11 (Auto-Close Tiket Otomatis): sistem menjalankan penjadwalan tugas otomatis (Laravel Task Scheduler) setiap 1 jam sekali untuk memeriksa tiket berstatus Resolved. Apabila selisih waktu saat ini dengan kolom resolved\_at telah melewati 48 jam (2x24 jam), sistem secara otomatis mengubah status tiket menjadi Closed dan mencatat aktivitas tersebut ke dalam ticket\_logs dengan keterangan "Ditutup otomatis oleh sistem (melewati batas konfirmasi 48 jam)".  
6. Definisi & Perhitungan SLA/Durasi Penanganan  
- FR-12 (Pelacakan Durasi & Target SLA): pada halaman detail tiket, sisten menghitung dan menampilkan indikator waktu:  
1) Selisih waktu sejak tiket dibuat hingga tiket diselesaikan, atau berjalan secara real-time jika tidak atau belum diselesaikan.  
2) Target untuk batas waktu maks penyelesaian berdasarkan tingkat prioritas tiket:  
1) Urgent: maks 4 jam  
2) High: maks 8 jam  
3) Medium: 24 jam  
4) Low: 48 jam  
7. Umpan Balik & Notifikasi Pengguna  
- FR-13 (notifikasi dan umpan balik sistem):  
1) Sistem menampilkan pesan alert setiap pengguna berhasil atau gagal melakukan aksi.  
2) Terdapat icon lonceng notifikasi pada sidebar yang memiliki indikator jumlah pembaruan yang belum dibaca, ketika: (admin meneruskan tiket tertentu kepada teknisi tertentu, terdapat balasan komentar baru pada tiket terkai, dan teknisi mengubah status tiket milik user).  
5. Kebutuhan Non-Fungsional (Non-Functional Requirement)  
1. Responsivitas Antarmuka: tampilan harus optimal pada layar dekstop (1280px ke atas) maupun perangkat mobile (360px ke atas) agar teknisi di lapangan dapat memperbaharui status tiket secara mobile.  
2. Keamanan Aplikasi:  
- Proteksi CSRF pada seluruh kolom input  
- Validasi server-side untuk tipe dan ukuran file unggahan untuk mencegah eksekusi skrip berbahaya  
- Pembatasan otorisasi (middleware): user tidak bisa mengakses detail tiket milik pengguna lain meskipun mengubah ID di URL  
3. Performa: waktu muat ulang halaman daftar tiket harus kurang dari 2 detik untuk hingga 1000 data dengan memanfaatkan server-side pagination atau optimasi query (menghindari N+1 query problem)  
6. Desain Database (Skema Relational)

Struktur tabel dirancang ternormalisasi (3NF) agar mudah dikembangkan dan dipresentasikan dalam diagram ERD pada dokumentasi portofolio:

1. Tabel User

| kolom | Tipe Data | Keterangan |
| ----- | ----- | ----- |
| id\_user | Bigint (PK) |  |
| name | Varchar (100) |  |
| email | Varchar (100) |  |
| password | Varchar (255) |  |
| remember\_token | Varchar (100, Nullable) | Token fitur "ingat saya" bawaan Laravel |
| role\_id | Int (FK) |  |
| department\_id | Int (FK) |  |
| created\_at | Timestamp  |  |

   

2. Tabel Categories

| Kolom  | Tipe Data | Keterangan  |
| ----- | ----- | ----- |
| id\_categories | Int (PK) |  |
| categories | Varchar (100) |  |
| description | Text (Nullable) |  |

   

3. Tabel Tickets

| Kolom  | Tipe Data | Keterangan |
| ----- | ----- | ----- |
| Id\_ticket | Bigint (PK) |  |
| Tickett\_code | Varchar (100) |  |
| User\_id | Bigint (FK) |  |
| Assigned\_id | Bigint (FK, Nullable) |  |
| Category\_id | Int (FK) |  |
| Subject | Varchar (200) | Sesuai FR-03 (maks. 200 karakter) |
| Description | Text |  |
| Priority\_id | Int (FK) |  |
| Status\_id | Int (FK) |  |
| Attachment | Varchar (100) |  |
| Resolved\_at | Timestamp |  |
| Created\_at | Timestamp |  |
| Updated\_at | Timestamp |  |

   

4. Tabel Roles

| Kolom  | Tipe Data | Keterangan  |
| ----- | ----- | ----- |
| Id\_role | Int (PK) |  |
| Role  | Varchar (100) |  |

   

5. Tabel Priority

| Kolom  | Tipe Data | Keterangan |
| ----- | ----- | ----- |
| Id\_priority | Int (PK) |  |
| priority | Varchar (100) |  |

   

6. Tabel Status

| Kolom  | Tipe Data | Keterangan  |
| ----- | ----- | ----- |
| Id\_status | Int (PK) |  |
| Status | Varchar (100) |  |

   

7. Tabel Departments

| Kolom  | Tipe Data | Keterangan  |
| ----- | ----- | ----- |
| Id\_department | Int (PK) |  |
| department | Varchar (150) |  |

   

8. Tabel Ticket\_logs

| Kolom | Tipe Data | Keterangan |
| ----- | ----- | ----- |
| Id\_ticket\_log | Bigint (PK) |  |
| Ticket\_id | Bigint (FK) |  |
| User\_id | Bigint (FK, Nullable) | Null untuk aksi sistem (auto-close) |
| Action | Varchar |  |
| Created\_at | Timestamp |  |

   

9. Tabel Ticket\_comments

| Kolom  | Tipe Data | Keterangan |
| ----- | ----- | ----- |
| Id\_ticket\_comment | Bigint (PK) |  |
| Ticket\_id | Bigint (FK) |  |
| User\_id | Bigint (FK) |  |
| Message | Text |  |
| Attachment | Varchar  |  |
| Created\_at | Timestamp |  |

   

10. Tabel Notifications

| Kolom | Tipe Data | Keterangan |
| ----- | ----- | ----- |
| Id\_notification | Bigint (PK) |  |
| User\_id | Bigint (FK) | Penerima notifikasi |
| Ticket\_id | Bigint (FK) | Tiket terkait |
| Type | Varchar (50) | assigned / new\_comment / status\_changed |
| Message | Varchar (255) | Teks yang ditampilkan di panel lonceng |
| Read\_at | Timestamp (Nullable) | Kosong \= belum dibaca |
| Created\_at | Timestamp |  |

   

11. Tabel Password\_reset\_tokens

| Kolom | Tipe Data | Keterangan |
| ----- | ----- | ----- |
| Email | Varchar (100) (PK) | Email user yang meminta reset password (sama dengan Users.Email) |
| Token | Varchar (255) | Token reset yang sudah di-hash |
| Created\_at | Timestamp (Nullable) | Waktu token dibuat; dipakai untuk menentukan kedaluwarsa |

   

7. Daftar Halaman Utama (Sitemap UI)  
1. /login : halaman masuk (form login) bersih dilengkapi dengan tombol demo login untuk mengganti peran.  
   /forgot-password & /reset-password/{token} : halaman permintaan dan pengaturan ulang password (FR-14), dapat diakses tanpa login.  
2. /dashboard : (halaman utama) menampilkan ringkasan statistik, grafik distribusi katagori (admin/teknisi), serta daftar 5 tiket terbaru yang membutuhkan perhatian segera.  
3. /tickets : daftar tiket yang berupa tampilan tabel dengan filter cepat (semua, open, In Progress, resolved, closed), indikator warna prioritas dan tombol untuk membuat ticket baru.  
4. /tickets/create : form untuk membuat tiket baru dengan priview gambar sebelum diunggah.  
5. /tickets/{ticket\_code} : detail tiket dengan layout 2 kolom, kolom kiri berisi informasi detail kendala dan kolom diskusi, sedangkan kolom kanan berisi panel kontrol status, penugasan teknisi, informasi SLA/durasi, dan riwayat log.  
6. /report : merupakan laporan hasil ringkasan dengan filter tanggal serta tombol export PDF.  
7. /master/users, /master/departments & /master/categories : manajemen data master khusus admin untuk CRUD akun user, data department dan kategori gangguan.  
8. /master/roles & /master/statuses : manajemen data master tambahan khusus admin untuk CRUD role dan status tiket.  
9. /settings : halaman pengaturan akun untuk semua role (ubah profil dan ganti password milik sendiri).  
8. Rencana Pengerjaan Bertahap  
1. Fase 1: Fondasi & Autentikasi (Hari 1–2): Setup proyek, konfigurasi database dan migrasi tabel, sistem login multi-role, serta tombol akun demo otomatis.  
2. Fase 2: Siklus Utama Tiket (Hari 3–5): Pembuatan tiket dengan upload lampiran, generator kode tiket otomatis, halaman daftar tiket dengan filter DataTables, serta alur perubahan status.  
3. Fase 3: Kolaborasi & Audit Log (Hari 6–7): Fitur komentar dua arah di halaman detail tiket dan pencatatan riwayat perubahan status otomatis (ticket\_logs).  
4. Fase 4: Dashboard, Laporan & Polishing (Hari 8–10): Integrasi grafik Chart.js, fitur ekspor PDF, seeding data dummy yang realistis (20–30 tiket sampel dengan berbagai status), serta penulisan dokumentasi README.md lengkap dengan tangkapan layar dan diagram ERD.