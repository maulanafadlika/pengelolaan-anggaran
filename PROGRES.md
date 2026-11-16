# Progres Pengembangan

Perbarui file ini setiap selesai satu bagian. Tulis catatan singkat bila ada keputusan atau penyimpangan dari SRS.

## Setup
- [x] Docker: `compose.yaml`, Dockerfile PHP 8.3, Nginx, MySQL, queue, vite; container berjalan sebagai UID 1000
- [x] Proyek Laravel 12 + Filament 4, panel di `/`, warna dan font brand diatur. Logo belum dipasang (`public/images/logo-bridgepro.svg` belum ada) — `->brandLogo()` ditambahkan nanti begitu aset logo tersedia.
- [x] Paket: spatie/laravel-permission, spatie/laravel-activitylog, barryvdh/laravel-dompdf, Pest (dengan pest-plugin-laravel, RefreshDatabase aktif di `tests/Pest.php`)
- [x] Enum status dan peran (`Peran`, `StatusPengajuan`, `StatusRab`, `StatusTahunAnggaran`, `JenisPengajuan`, `JenisKas`), `Services\Penomoran` (tabel `penomoran` + `lockForUpdate()`), `Services\Rupiah`
- [x] Audit log append-only (`App\Models\Activity` melempar exception pada `updating`/`deleting`, didaftarkan di `config/activitylog.php`)

Catatan Setup:
- `technical-document/` berisi `BRD_Anggaran_Kas_Kantor.docx`, `PRD_Anggaran_Kas_Kantor.docx`, `SRS_Anggaran_Kas_Kantor.docx` (format .docx, bukan .md seperti disebut di CLAUDE.md). Dibaca sesuai nama file ini.
- `.env` lokal: `DB_CONNECTION=mysql`, `DB_HOST=db`, `DB_DATABASE=pengelolaan_anggaran`, `SESSION_LIFETIME=30`, `APP_LOCALE=id`, timezone `Asia/Jakarta` di `config/app.php`.
- `http://localhost:8080` sudah terbuka (HTTP 200) lewat service `web` (Nginx) → `app` (PHP-FPM).
- Container `app`/`queue`/`vite` berjalan sebagai `www-data` UID/GID 1000 (build arg); file proyek di host harus dimiliki UID/GID 1000 agar Composer dan Pint bisa menulis.

## M1 Akun dan Hak Akses (FR-01–FR-05)
- [x] Login, lockout 5x/15 menit, sesi 30 menit (FR-01, FR-02)
- [x] Peran dan Policy sesuai RBAC (FR-03)
- [x] Kelola akun (FR-04)
- [x] Kelola divisi dan kategori pos (FR-05)

Catatan M1:
- Login kustom di `App\Filament\Pages\Auth\Login` meng-override `authenticate()`: kunci berdasarkan email (bukan IP) dengan `RateLimiter` 5 percobaan / 900 detik (15 menit), pesan generik tanpa menyebut field yang salah. Rate limit bawaan Filament (per-IP, 60 detik) tetap aktif sebagai lapis tambahan.
- Panel Filament dipasang di path `/`; route bawaan `routes/web.php` (`GET /` → welcome) dihapus karena konflik dengan dashboard panel di URI yang sama.
- Peran disimpan lewat `spatie/laravel-permission` (tabel pivot), bukan kolom `peran` di `users`. Form akun di Filament punya field virtual `peran` yang disinkronkan ke `syncRoles()` di `CreateUser`/`EditUser` (tidak masuk `$fillable` karena bukan kolom asli).
- Divisi dan Kategori Pos: delete tidak pernah diekspos di UI maupun Policy (`delete()` selalu `false`) — sesuai aturan "hanya dinonaktifkan, tidak dihapus", diterapkan lebih ketat (tidak ada jalur hapus sama sekali, bukan hanya untuk yang sudah dipakai).
- Login diuji dengan `Livewire::test()` (bukan `POST /login`) karena autentikasi Filament berjalan lewat method Livewire `authenticate()`, bukan route form klasik.
- Browser (Playwright) tidak bisa dipakai untuk verifikasi UI manual di lingkungan ini (Chromium sandboxing gagal karena berjalan sebagai root) — verifikasi dilakukan lewat feature test `actingAs()` + curl.

## M2 Anggaran Tahunan (FR-06–FR-11)
- [x] Buka periode (FR-06)
- [x] Susun dan kirim RAB (FR-07, FR-08)
- [x] Telaah, kembalikan, setujui RAB + riwayat revisi (FR-09)
- [x] Konsolidasi dan ajukan ke CEO (FR-10)
- [x] Tetapkan atau kembalikan anggaran, kunci pos (FR-11)

Catatan M2:
- 7 Action di `app/Actions/Anggaran/`: `BukaPeriode`, `KirimRab`, `KembalikanRab`, `SetujuiRab`, `AjukanKeCeo`, `TetapkanAnggaran`, `KembalikanAnggaran`. Semua pakai `lockForUpdate()` + cek ulang status di `DB::transaction()`, otorisasi lewat `Gate::forUser()->authorize()`, dan audit log lewat `activity()`.
- `TahunAnggaranResource` dan `AnggaranDivisiResource` tidak punya form create/edit standar untuk transisi status — transisi dipicu lewat tombol aksi tabel/halaman yang langsung memanggil Action (bukan `->update()` biasa), supaya validasi dan audit log Action selalu terpakai.
- `AnggaranDivisi` (RAB) di-generate otomatis oleh `BukaPeriode` untuk tiap divisi aktif saat periode dibuka — tidak ada halaman "create" RAB manual.
- Pos RAB diedit lewat Filament `Repeater` terhubung ke relasi `posAnggaran` di halaman Edit (hanya aktif saat status Draf/Dikembalikan via Policy `update()`); "Total RAB" dihitung otomatis dari `withSum()`/`sum()` agregat, bukan kolom tersimpan.
- Scope data per divisi: `AnggaranDivisi::scopeUntukPengguna()` dipakai di `getEloquentQuery()` resource — Kepala Divisi hanya melihat RAB divisinya, CFO/CEO/Admin IT (yang berwenang) melihat semua.
- Ditemukan bug: `database/factories/UserFactory.php` tidak men-default `is_active`, menyebabkan `MissingAttributeException` di strict mode saat test memakai `User::factory()->create()` tanpa eksplisit `is_active`. Sudah diperbaiki — factory sekarang selalu set `is_active => true`.
- Ditemukan bug: `routes/web.php` bawaan Laravel (`GET /` → view welcome) bentrok dengan Filament panel di path `/`, menyebabkan route dashboard panel tidak pernah terdaftar. Sudah dihapus (lihat catatan M1).
- Test FR-10 N+1 (`QueryPerformaTest`) sempat false-positive karena `DB::enableQueryLog()` tetap aktif saat loop insert data sampel di antara dua pengukuran — bukan N+1 asli. Pola untuk test serupa ke depan: `DB::disableQueryLog()` setelah pengukuran pertama, baru `enableQueryLog()` lagi tepat sebelum pengukuran kedua.
- Seeder `TahunAnggaranSeeder` ditambahkan: membuka periode tahun berjalan, mengisi satu pos ATK per divisi, kirim (lewat Kadiv asli untuk divisi IT; divisi lain di-set langsung karena belum ada akun Kadiv-nya di seeder) → setujui (CFO) → ajukan ke CEO → tetapkan, sehingga ada satu tahun anggaran Aktif siap pakai untuk modul pengajuan (M3).

## M3 Pengajuan dan Reimburse (FR-12–FR-21)
- [x] Form pengajuan, nota, nomor PGJ (FR-12–FR-14)
- [x] Rute Staf/Kadiv, persetujuan Kadiv (FR-15, FR-16)
- [x] Verifikasi CFO dengan sisa pos, pencairan atomik (FR-17, FR-18)
- [x] Status, riwayat, notifikasi, pembatalan, aturan ditolak (FR-19–FR-21)

Catatan M3:
- 5 Action di `app/Actions/Pengajuan/`: `AjukanPengajuan`, `SetujuiPengajuan`, `TolakPengajuan`, `BatalkanPengajuan`, `CairkanPengajuan`. Pola sama seperti M2: `lockForUpdate()` + recheck status di `DB::transaction()`, otorisasi via `PengajuanPolicy`, audit log lewat `activity()`.
- **Tabel `transaksi_kas` dibuat lebih awal di M3** (bukan menunggu M4) karena FR-18 ("CFO mengonfirmasi pencairan → kas keluar dan realisasi pos dalam satu transaksi") butuh tabel ini. `CairkanPengajuan` menulis baris `transaksi_kas` (nomor `KK-YYYYMM-0001` via `Services\Penomoran`) sekaligus menambah `pos_anggaran.realisasi`. M4 nanti menambahkan Action `Kas/CatatKasMasuk`, `CatatKasKeluar`, `BuatTransaksiPembalik` yang memakai tabel yang sama.
- Alur persetujuan CFO di tahap "Menunggu CFO" **tidak punya langkah approve terpisah** — persetujuan CFO dan pencairan adalah satu aksi (`CairkanPengajuan`), sesuai state diagram SRS 7.2 yang langsung lompat ke status Dicairkan. "Setujui" (`SetujuiPengajuan`) hanya berlaku di tahap Kadiv (meneruskan ke CFO).
- Upload bukti nota pakai pola Filament `FileUpload::saveUploadedFileUsing()` yang menyimpan nama asli/mime/ukuran ke properti Livewire (`$livewire->buktiNotaMeta`) sebelum file di-hash-rename oleh Filament — perlu karena nama asli tidak tersimpan otomatis begitu file dipindah ke disk permanen. Lihat `PengajuanForm` + `CreatePengajuan` page.
- Unduh nota lewat route `bukti-nota.unduh` (`BuktiNotaController`) yang mengecek `Gate::authorize('view', $buktiNota->pengajuan)` — bukan file publik.
- `Pengajuan` tidak punya halaman "edit" sama sekali (hanya create + view) karena pengajuan terkirim tidak boleh diubah (AB-07); semua transisi status lewat tombol aksi yang memanggil Action, bukan form update biasa.
- Ditemukan: migrasi default `notifications` (dibutuhkan `sendToDatabase()` Filament) tidak otomatis ada di Laravel 12 — perlu `php artisan notifications:table` secara eksplisit. Sudah ditambahkan.
- Notifikasi FR-19 (status berubah → notifikasi in-app) diimplementasikan lewat `Services\NotifikasiStatus` (dipakai ulang oleh `AjukanPengajuan`, `SetujuiPengajuan`, `TolakPengajuan`, `CairkanPengajuan`). FR-32 (notifikasi perubahan status anggaran/RAB di M2) belum dicek ulang — perlu ditinjau saat M5.

## M4 Transaksi Kas (FR-22–FR-25)
- [x] Kas masuk/keluar, nomor KM/KK, batas sisa pos (FR-22, FR-23)
- [x] Saldo kas dan sisa pos (FR-24)
- [x] Transaksi pembalik (FR-25)

Catatan M4:
- 3 Action di `app/Actions/Kas/`: `CatatKasMasuk`, `CatatKasKeluar`, `BuatTransaksiPembalik` — pola kunci baris + `DB::transaction()` + audit log yang sama dengan M2/M3. Tabel `transaksi_kas` sendiri sudah dibuat di M3 (lihat catatan M3) karena dipakai `CairkanPengajuan`; M4 hanya menambah jalur pencatatan manual.
- `BuatTransaksiPembalik`: jenis entri pembalik **dibalik** dari transaksi asli (asli Keluar → pembalik Masuk, dan sebaliknya) dengan `pembalik_dari_id` mengacu ke transaksi asli. `pos_anggaran.realisasi` hanya disesuaikan (dikurangi) jika transaksi asli berjenis Keluar dan punya `pos_anggaran_id`; transaksi asli tidak pernah diubah/dihapus.
- `TransaksiKasResource`: form tunggal dengan field `jenis` (Masuk/Keluar) yang menampilkan field Pos Anggaran hanya untuk Keluar; halaman Create meneruskan ke `CatatKasMasuk` atau `CatatKasKeluar` sesuai jenis. Tidak ada halaman edit (transaksi kas tidak pernah diubah, FR-25) — koreksi hanya lewat aksi "Buat Transaksi Pembalik" di tabel.
- Saldo kas (FR-24) ditampilkan lewat widget `SaldoKasWidget` (`Saldo = total Masuk − total Keluar`), hanya tampil untuk CFO/CEO.
- RBAC: CFO C R (+ koreksi via pembalik), CEO R saja (tidak bisa tambah/koreksi), Staf/Kepala Divisi/Admin IT tidak ada akses sama sekali — sesuai matriks "Transaksi kas" di SRS 2.3.

## M5 Laporan dan Audit (FR-26–FR-32)
- [x] Realisasi per pos, penanda ≥ 90% (FR-26)
- [x] Laporan realisasi dan arus kas (FR-27)
- [x] Ekspor PDF dan Excel (FR-28)
- [x] Audit log dan filter (FR-29–FR-31)
- [x] Notifikasi perubahan status (FR-32)

Catatan M5:
- FR-32 ternyata belum lengkap di M2 — hanya pengajuan (M3) yang sudah kirim notifikasi. Ditambahkan sekarang ke 6 Action Anggaran (`BukaPeriode`, `KirimRab`, `KembalikanRab`, `SetujuiRab`, `AjukanKeCeo`, `TetapkanAnggaran`, `KembalikanAnggaran`). `Services\NotifikasiStatus` di-refactor dari method khusus Pengajuan (`kePengaju`, `keKadivDivisi`, `keSemuaCfo`) menjadi generik (`kePengguna`, `kePeran`, `kePeranDiDivisi`) supaya dipakai ulang oleh Action Anggaran maupun Pengajuan.
- `RealisasiAnggaran` dan `LaporanKeuangan` adalah Filament **Page** (bukan Resource) yang mengimplementasikan `HasTable` + `InteractsWithTable` secara langsung — dipilih karena datanya agregat lintas tabel (PosAnggaran + TransaksiKas), bukan satu model CRUD. Scope data: Kepala Divisi hanya lihat pos divisinya (FR-26); Laporan Keuangan dan Audit Log dibatasi CFO/CEO dan CFO/Admin IT lewat `canAccess()`.
- Ekspor Excel pakai `Filament\Actions\ExportAction` + `Exporter` (`PosAnggaranExporter`) sesuai arahan CLAUDE.md "ekspor Excel memakai Export Action Filament". Ekspor PDF pakai `barryvdh/laravel-dompdf` lewat route `laporan.pdf` (blade → PDF), dicek manual role CFO/CEO di controller (bukan lewat Policy karena scope-nya beda dari FR-26's PosAnggaranPolicy yang juga mengizinkan Kepala Divisi).
- Ditemukan: migrasi `exports`/`imports`/`failed_import_rows` (dibutuhkan Filament `ExportAction`) tidak otomatis ada di Laravel 12 — perlu `php artisan vendor:publish --tag=filament-actions-migrations` secara eksplisit. Sudah ditambahkan, mengikuti pola yang sama dengan migrasi `notifications` di M3.
- Audit Log (FR-29–31) menampilkan model `Activity` (append-only, sudah dibuat di Setup) dengan filter pengguna (`causer_id`), aksi (`event`), dan rentang tanggal. Test FR-30 memverifikasi `update()`/`delete()` pada baris log melempar `RuntimeException` sesuai Action `App\Models\Activity`.
- Test N+1 ditambahkan untuk halaman Realisasi Anggaran (FR-26), mengikuti pola yang sama dengan FR-10 di M2 (ukur query di 1 baris vs 20 baris, harus sama).

## Verifikasi manual (MySQL)
- [ ] Dua pencairan bersamaan pada pos yang sama tidak melewati sisa pos
- [ ] Klik Cairkan dua kali hanya membuat satu transaksi kas

## Status data
- Data asli: **belum ada** (migration masih boleh diedit, `migrate:fresh` boleh)

## Catatan keputusan
Keputusan ini menjawab isu/pertanyaan terbuka di BRD bagian 11 dan PRD bagian 12.

- 2026-11-16: Tidak ada persetujuan CEO untuk pengajuan dana (diputuskan CFO).
- 2026-11-16: Tidak ada plafon reimburse per staf; pembatas hanya sisa pos (diputuskan CFO).
- 2026-11-16: Pembatalan hanya saat Menunggu Kadiv (diputuskan CFO).
- 2026-11-16: Belum di-deploy, berjalan lokal di Docker Compose (WSL2); nanti dikelola lewat Portainer. Tidak memakai XAMPP maupun Sail.
- 2026-11-16 (default sementara, bisa diubah CFO): revisi anggaran di tengah tahun belum didukung di v1.0; format laporan mengikuti FR-27; pengajuan yang ditolak boleh diajukan ulang sebagai pengajuan baru meskipun datanya sama.
