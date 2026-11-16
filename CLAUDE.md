# CLAUDE.md — Sistem Pengelolaan Anggaran Tahunan & Kas Kantor

Aplikasi web internal BridgePro IT Solutions untuk menyusun anggaran tahunan, mengajukan dan menyetujui dana/reimburse, mencatat kas, dan melaporkan realisasi anggaran. Aplikasi ini menggantikan Excel dan WhatsApp sebagai jalur resmi tunggal. Sistem dipakai sungguhan untuk data keuangan perusahaan, jadi ketepatan aturan uang lebih penting daripada kecepatan.

- **Dokumen kebutuhan** di `technical-document/`: `BRD.md` (kenapa), `PRD.md` (fitur dan user story), `SRS.md` (spesifikasi teknis). Setiap fitur merujuk ke nomor FR, NFR, dan AB di SRS.
- **Urutan prioritas bila bertentangan:** CLAUDE.md dan catatan keputusan di `PROGRES.md` → `SRS.md` → `PRD.md` → `BRD.md`. Isu/pertanyaan terbuka di BRD dan PRD sudah diputuskan; lihat catatan keputusan di `PROGRES.md`.
- **Posisi pekerjaan terakhir:** `PROGRES.md`. Baca di awal sesi, perbarui di akhir modul.
- **Bahasa:** komunikasi, komentar, label UI, dan pesan commit memakai bahasa Indonesia.

## Stack

- PHP 8.3, Laravel 12, Filament 4 (satu panel di path `/`)
- MySQL 8 untuk lokal; SQLite in-memory untuk test
- Pest untuk test, Laravel Pint untuk format kode
- `spatie/laravel-permission` untuk peran (tanpa Filament Shield)
- `spatie/laravel-activitylog` untuk audit log
- `barryvdh/laravel-dompdf` untuk ekspor PDF; ekspor Excel memakai Export Action Filament
- Notifikasi di aplikasi: database notifications Filament
- Semua berjalan di **Docker Compose** (tanpa Sail). Proyek ada di WSL2: `~/project/BridgePro/pengelolaan-anggaran`. Belum di-deploy; nanti dikelola sebagai Stack di Portainer

## Docker

| Service | Isi | Port host |
| --- | --- | --- |
| `app` | PHP 8.3-FPM + ekstensi `intl gd pdo_mysql pdo_sqlite zip bcmath exif pcntl` + Composer + Node 22 | – |
| `web` | Nginx, meneruskan ke `app:9000` | 8080 |
| `db` | MySQL 8.0, volume bernama `db-data` | 3307 |
| `queue` | image `app`, menjalankan `php artisan queue:work --tries=3` | – |
| `vite` | image `app`, menjalankan `npm run dev -- --host 0.0.0.0` | 5173 |

- File: `compose.yaml`, `docker/php/Dockerfile`, `docker/php/php.ini`, `docker/nginx/default.conf` di root proyek.
- Container `app` berjalan sebagai user dengan UID/GID 1000 (build arg), sama dengan user WSL, supaya file yang dibuat container tidak dimiliki root.
- `.env`: `DB_HOST=db`, `DB_PORT=3306`, `DB_DATABASE=pengelolaan_anggaran`, `APP_URL=http://localhost:8080`. Port 3307 hanya untuk alat DB dari Windows.
- **Jangan menjalankan `php`, `composer`, `npm`, atau `artisan` langsung di host.** Semua lewat `docker compose exec app ...`.
- **Jangan menjalankan `docker compose down -v`** atau menghapus volume `db-data` tanpa bertanya.

## Perintah

```bash
docker compose up -d --build                              # nyalakan semua service
docker compose exec app composer install
docker compose exec app npm install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate:fresh --seed  # reset database + data contoh
docker compose exec app php artisan test                  # semua test
docker compose exec app php artisan test --filter=FR17    # satu kebutuhan
docker compose exec app vendor/bin/pint                   # format kode
docker compose logs -f app queue                          # lihat log
```

Aplikasi dibuka di http://localhost:8080. Export Action Filament butuh service `queue` menyala.

## Arsitektur

Arsitektur berlapis (NFR-10). Logika bisnis tidak boleh ditulis di Resource atau Page Filament.

```
app/
  Enums/        status dan jenis (lihat bagian Status), implement HasLabel & HasColor
  Models/       model Eloquent, relasi, query scope
  Actions/      SATU kelas per aksi bisnis, method handle(); semua aturan uang di sini
    Anggaran/   BukaPeriode, KirimRab, KembalikanRab, SetujuiRab, AjukanKeCeo, TetapkanAnggaran, KembalikanAnggaran
    Pengajuan/  AjukanPengajuan, SetujuiPengajuan, TolakPengajuan, BatalkanPengajuan, CairkanPengajuan
    Kas/        CatatKasMasuk, CatatKasKeluar, BuatTransaksiPembalik
  Policies/     otorisasi per model sesuai matriks RBAC
  Services/     Penomoran (nomor otomatis), Rupiah (format)
  Filament/     Resources, Pages, Widgets: hanya UI, memanggil Action
tests/Feature/  dikelompokkan per modul: M1/, M2/, M3/, M4/, M5/
```

- Action melempar `ValidationException` atau exception domain dengan pesan bahasa Indonesia; Filament menampilkannya sebagai notifikasi.
- Setiap Action yang mengubah data berjalan di `DB::transaction()` dan menulis audit log.
- Otorisasi lewat Policy. Pembatasan data per divisi lewat query scope di model (`scopeUntukPengguna`), dipakai di `getEloquentQuery()` setiap Resource.

## Penamaan

- Domain berbahasa Indonesia, mengikuti class diagram: `Pengajuan`, `PosAnggaran`, `TahunAnggaran`, `AnggaranDivisi`, `TransaksiKas`, `BuktiNota`, `Persetujuan`, `Divisi`, `KategoriPos`.
- Tabel snake_case jamak sesuai daftar di bawah (set `$table` di model bila perlu).
- Kata teknis tetap bahasa Inggris: `handle()`, `scope...`, `Policy`, `Resource`, `id`, `timestamps`.

## Aturan kode

**Ukuran file maksimal 300 baris** (termasuk komentar dan baris kosong). Bila mendekati batas:
- Resource Filament: pindahkan form, table, dan infolist ke kelas schema terpisah (`Schemas/PengajuanForm.php`, `Tables/PengajuanTable.php`, `Schemas/PengajuanInfolist.php`).
- Action atau Service: pecah ke kelas atau method privat yang lebih kecil; satu kelas, satu tanggung jawab.
- Method lebih dari ±40 baris: pecah menjadi method yang namanya menjelaskan langkahnya.
- Test: satu file per FR atau per kelompok FR kecil.

**Tanpa N+1 query**, terutama di halaman yang dipakai harian dan menyangkut uang: daftar pengajuan, detail pengajuan, RAB, konsolidasi, transaksi kas, realisasi, laporan, dashboard, audit log.
- `Model::shouldBeStrict(! app()->isProduction())` di `AppServiceProvider`: lazy loading, atribut yang tidak ada, dan atribut yang tidak bisa diisi langsung error saat development dan test. Kalau muncul error ini, perbaiki query-nya (eager load atau select kolom), jangan matikan strict mode.
- Relasi yang ditampilkan di tabel dimuat lewat `->modifyQueryUsing(fn ($q) => $q->with([...]))` atau `getEloquentQuery()`.
- Total dan jumlah memakai agregat SQL (`withSum`, `withCount`, `sum()`, `groupBy`), bukan menjumlah koleksi di PHP atau query di dalam loop.
- Sisa pos dihitung dari kolom (`nominal - realisasi`) di query, bukan per baris dengan query terpisah.
- Laporan dan konsolidasi: satu query agregat per tabel sumber. Test untuk FR-26, FR-27, dan FR-10 memastikan jumlah query tidak bertambah saat jumlah data bertambah (`DB::enableQueryLog()` lalu bandingkan dengan 1 vs 20 baris data).

**Integritas transaksi**
- Setiap Action transisi status (setujui, tolak, batalkan, cairkan, kirim/kembalikan/setujui RAB, ajukan/tetapkan anggaran) mengunci baris subjeknya dengan `lockForUpdate()` lalu **mengecek ulang status** di dalam `DB::transaction()`. Status yang sudah berubah → tolak dengan pesan "Data sudah diproses pengguna lain". Ini mencegah klik ganda mencairkan dua kali.
- Urutan kunci selalu sama untuk mencegah deadlock: `tahun_anggaran` → `anggaran_divisi` → `pengajuan` → `pos_anggaran` → `penomoran`.
- Test memakai SQLite yang tidak benar-benar mengunci; skenario balapan (dua pencairan bersamaan) dicek manual di MySQL dan dicatat di `PROGRES.md`.

**Mass assignment**
- Setiap model memakai `$fillable` eksplisit. Dilarang `$guarded = []`.
- `status`, `nomor`, `realisasi`, `ditetapkan_oleh`, `ditetapkan_at`, `dicatat_oleh`, dan `pembalik_dari_id` **tidak** masuk `$fillable`; hanya Action yang mengubahnya lewat assignment langsung atau `forceFill()`.
- Seeder dan factory yang perlu mengisi kolom tersebut memakai `forceFill()` atau memanggil Action.

**Validasi dan otorisasi berlapis**
- Action adalah sumber utama aturan: setiap Action memvalidasi input dan memanggil `Gate::forUser($pengguna)->authorize(...)` sendiri, meskipun form Filament sudah memvalidasi.
- Validasi di form Filament hanya cerminan untuk pengalaman pengguna; bila berbeda, Action yang benar.
- Test fitur memanggil Action langsung (selain test halaman), termasuk kasus pengguna tanpa izin.

**Konsistensi data**
- `config/app.php`: `timezone` = `Asia/Jakarta`, `locale` = `id`, `faker_locale` = `id_ID`. Nomor YYYYMM dan aturan "tanggal tidak boleh di masa depan" memakai waktu ini.
- Index di setiap foreign key dan kolom yang difilter: `status`, `tanggal`, `tanggal_transaksi`, `divisi_id`, `jenis`. Jangan menambah index untuk kolom yang tidak difilter.
- Semua tabel Filament memakai paginasi default 25 dengan pilihan 25/50/100. Ekspor mengambil seluruh data sesuai filter, bukan hanya halaman yang tampil.
- File nota disimpan dengan nama acak (`store()` bawaan, bukan nama asli), `nama_asli` disimpan di tabel dan dipakai sebagai nama saat diunduh. Tipe file divalidasi di server berdasarkan MIME, bukan hanya ekstensi.

**Error dan log**
- Dilarang `try/catch` kosong atau menelan exception.
- Exception domain (aturan bisnis dilanggar) ditampilkan sebagai notifikasi Filament yang ramah dan dicatat dengan `Log::warning`. Error tak terduga dibiarkan naik dan tercatat di log Laravel (NFR-11).

**Migration**
- Selama masih lokal dan belum ada data asli, migration boleh diedit dan `migrate:fresh` boleh dipakai.
- Setelah ada data asli (ditandai di `PROGRES.md`), migration lama **tidak boleh diedit**; setiap perubahan skema lewat migration baru.

## Skema database

| Tabel | Kolom utama | Catatan |
| --- | --- | --- |
| `users` | name, email unik, password, divisi_id nullable, is_active | CFO, CEO, Admin IT tanpa divisi. Peran via spatie |
| `divisi` | kode unik, nama, is_active | |
| `kategori_pos` | kode unik, nama, is_active | Daftar baku pos (FR-05). Yang sudah dipakai hanya bisa dinonaktifkan |
| `tahun_anggaran` | tahun unik, status, ditetapkan_oleh, ditetapkan_at | Satu tahun kalender (AB-10) |
| `anggaran_divisi` | tahun_anggaran_id, divisi_id, status | RAB; unik (tahun_anggaran_id, divisi_id) |
| `pos_anggaran` | anggaran_divisi_id, kategori_pos_id, uraian (255), nominal, realisasi | Baris RAB; unik (anggaran_divisi_id, kategori_pos_id) |
| `catatan_revisi` | morphs `subjek` (AnggaranDivisi/TahunAnggaran), user_id, aksi, catatan | Riwayat revisi (FR-09, FR-11) |
| `pengajuan` | nomor unik, user_id, divisi_id, pos_anggaran_id, jenis, nominal, tanggal_transaksi, keterangan, status | |
| `bukti_nota` | pengajuan_id, path, nama_asli, mime, ukuran | Disk privat |
| `persetujuan` | pengajuan_id, user_id, tahap, keputusan, alasan | Juga sumber riwayat status (FR-19) |
| `transaksi_kas` | nomor unik, jenis, pos_anggaran_id nullable, pengajuan_id nullable unik, nominal, tanggal, keterangan, dicatat_oleh, pembalik_dari_id nullable | Tidak pernah dihapus |
| `penomoran` | prefix, periode (YYYYMM), nomor_terakhir | Untuk nomor otomatis yang aman dari balapan |
| `activity_log` | bawaan spatie | Audit log |
| `notifications` | bawaan Laravel | |

- Semua nominal: `unsignedBigInteger`, Rupiah tanpa desimal.
- Data keuangan memakai foreign key `restrictOnDelete()`. Tidak ada soft delete untuk transaksi kas dan audit log.

## Aturan bisnis yang tidak boleh dilanggar

1. **Sisa pos** = `nominal − realisasi`. Pencairan dan kas keluar ditolak bila nominal > sisa pos (AB-05, FR-17, FR-23).
2. **Pencairan atomik** (FR-18, NFR-06): di satu `DB::transaction()`, kunci baris pos dengan `lockForUpdate()`, cek ulang sisa, buat transaksi kas keluar, tambah `realisasi`, ubah status ke Dicairkan, tulis audit log. Gagal satu, batal semua.
3. **Nomor otomatis**: pengajuan `PGJ-YYYYMM-0001`, kas masuk `KM-YYYYMM-0001`, kas keluar `KK-YYYYMM-0001`. Dibuat lewat `Services\Penomoran` dengan `lockForUpdate()` pada tabel `penomoran`. Nomor tidak bisa diubah.
4. **Pengajuan** wajib dibebankan ke pos aktif milik divisi pengaju pada tahun anggaran berstatus Aktif (AB-01). Reimburse wajib minimal 1 nota (AB-02): JPG/PNG/PDF, maks 5 MB per file, maks 5 file. Tanggal reimburse tidak boleh di masa depan. Keterangan 10–500 karakter. Nominal > 0.
5. **Rute persetujuan**: pengajuan Staf → Menunggu Kadiv; pengajuan Kepala Divisi → langsung Menunggu CFO (AB-03, AB-04). Kepala Divisi hanya memproses pengajuan divisinya (AB-09).
6. **Penolakan** wajib berisi alasan. Pengajuan yang ditolak tidak dapat diubah; pengaju membuat pengajuan baru (AB-07).
7. **Pembatalan** hanya oleh pengaju dan hanya saat Menunggu Kadiv.
8. **Tidak ada persetujuan CEO** untuk pengajuan dana dan **tidak ada plafon** reimburse per staf. Yang membatasi hanya sisa pos.
9. **Anggaran**: hanya satu tahun berstatus Penyusunan per tahun. RAB hanya bisa diubah saat Draf atau Dikembalikan. Pengembalian wajib berisi catatan. CFO hanya bisa Ajukan ke CEO bila semua RAB divisi Disetujui. Setelah CEO menetapkan, status Aktif dan semua pos terkunci (AB-06).
10. **Transaksi kas tidak pernah dihapus atau diubah nominalnya.** Koreksi lewat transaksi pembalik yang mengisi `pembalik_dari_id` dan menyesuaikan `realisasi` (FR-25).
11. **Audit log append-only** (FR-30, NFR-15): pakai model Activity turunan yang melempar exception pada event `updating` dan `deleting`; daftarkan di `config/activitylog.php`. Aksi setujui, tolak, batalkan, cairkan, tetapkan, kembalikan dicatat sebagai event tersendiri.
12. **Keamanan**: 5 kali login gagal mengunci email 15 menit (override `authenticate()` di halaman Login Filament dengan `RateLimiter`); pesan gagal login umum. `SESSION_LIFETIME=30`. Password ter-hash. File nota hanya bisa diunduh lewat route yang dicek Policy.

## Status

| Enum | Nilai | Warna (Filament) |
| --- | --- | --- |
| `StatusPengajuan` | MenungguKadiv | warning |
| | MenungguCfo | info |
| | Dicairkan | success |
| | Ditolak | danger |
| | Dibatalkan | gray |
| `StatusRab` | Draf, Dikirim, Dikembalikan, Disetujui | gray, info, warning, success |
| `StatusTahunAnggaran` | Penyusunan, Diajukan, Aktif | gray, info, success |
| `JenisPengajuan` | Reimburse, PermintaanDana | |
| `JenisKas` | Masuk, Keluar | success, danger |
| `Peran` | staf, kepala_divisi, cfo, ceo, admin_it | |

Transisi status pengajuan hanya boleh terjadi lewat Action dan mengikuti state diagram di `technical-document/SRS.md` bagian 7.2.

## Hak akses (ringkas, detail di SRS 2.3)

- **Staf**: buat dan lihat pengajuan miliknya.
- **Kepala Divisi**: RAB divisinya; buat pengajuan; setujui/tolak pengajuan staf divisinya; lihat realisasi dan laporan divisinya.
- **CFO**: periode anggaran, telaah RAB, konsolidasi; verifikasi, cairkan, tolak; transaksi kas; laporan dan ekspor; lihat audit log.
- **CEO**: tetapkan atau kembalikan anggaran; lihat semua pengajuan, kas, realisasi, laporan.
- **Admin IT**: akun, peran, divisi, kategori pos; lihat audit log. **Tidak** melihat data keuangan.
- Tidak ada akun super admin untuk pemakaian harian. Menu yang tidak berhak disembunyikan, dan aksesnya tetap ditolak Policy.

## Design system (brand BridgePro)

- **Font**: Plus Jakarta Sans (`->font('Plus Jakarta Sans')`).
- **Warna utama** (`primary`): Bridge Blue `#033077`. Gelap: Navy `#001F4D`.
- **Aksen**: Bridge Gold `#FFC550`, hanya untuk aksen kecil (indikator menu aktif, highlight angka penting). Jangan dipakai untuk teks di latar putih (kontras rendah) dan jangan dipakai sebagai warna status.
- **Pendukung**: Sky Blue `#5B9BFF` (status `info`), Light Blue `#EAF3FF` (latar kartu ringkasan), Warm Cream `#FFF8E8` (latar halaman login), Light Grey `#E5E7EB` (garis).
- **Logo**: `public/images/logo-bridgepro.svg` untuk `->brandLogo()`, logomark untuk favicon. Jangan diubah proporsi, warna, atau diberi efek (aturan brand).
- **Rupiah**: `Rp 1.250.000`, tanpa desimal, di semua tabel, form, dan ekspor (`->money('IDR', decimalPlaces: 0, locale: 'id')` atau `Services\Rupiah`). Input nominal memakai pemisah ribuan.
- **Tanggal**: format Indonesia, contoh `16 Nov 2026`.
- **Pola halaman**: daftar = tabel dengan filter status dan pencarian; detail = infolist + riwayat status + tombol aksi di header; form = section berjudul, validasi tampil di samping field.
- **Aksi penting** (kirim, tolak, cairkan, tetapkan) selalu meminta konfirmasi; tolak dan kembalikan membuka modal alasan wajib.
- Tombol yang tidak berlaku untuk peran atau status saat itu disembunyikan (`->visible()`), bukan sekadar dinonaktifkan, kecuali tombol Cairkan saat nominal > sisa pos: tampil nonaktif dengan keterangan sisa.
- Pos dengan serapan ≥ 90% ditandai warna `warning` di halaman realisasi (FR-26).

## Cara kerja

- Kerjakan berurutan per modul: **M1 → M2 → M3 → M4 → M5**. Boleh langsung jalan tanpa menunggu persetujuan rencana, kecuali kasus di bawah.
- Awal sesi: baca `PROGRES.md` dan bagian SRS untuk modul yang dikerjakan.
- Untuk setiap modul: migration dan model → enum → Action → Policy → Resource/Page Filament → test → seeder.
- Setiap FR yang dikerjakan punya minimal satu feature test. Nama test diawali nomor FR, contoh `it('FR-17 menolak pencairan melebihi sisa pos')`. Aturan uang (sisa pos, atomik, scope divisi, audit append-only) wajib diuji untuk kasus gagalnya juga.
- Selesai modul: `php artisan test` hijau, `vendor/bin/pint`, tidak ada file > 300 baris, centang di `PROGRES.md`, commit dengan format `M3: FR-12–FR-16 pengajuan dan persetujuan Kadiv`.
- Seeder membuat satu akun per peran (password `password`, hanya lokal), contoh divisi, kategori pos, dan satu tahun anggaran Aktif agar alur pengajuan bisa langsung dicoba.

## Wajib bertanya dulu bila

- Kebutuhan di SRS ambigu atau bertentangan.
- Perubahan menyentuh aturan uang di atas, skema tabel keuangan yang sudah dipakai, atau alur status.
- Ingin menambah paket composer/npm di luar daftar stack, atau menaikkan versi mayor paket yang sudah ada.
- Perlu mengubah `.env` atau `.env.example` (selain menambah key baru yang kosong). Pengecualian: saat Setup awal, isi nilai Docker di atas boleh langsung ditulis.

## Jangan

- Menambah fitur di luar SRS (misalnya persetujuan CEO untuk pengajuan, plafon, integrasi bank, notifikasi email/WhatsApp).
- Menaruh logika bisnis di Resource, Page, atau komponen Filament.
- Menghapus atau mengubah transaksi kas dan audit log, termasuk lewat seeder atau tinker di luar `migrate:fresh` lokal.
- Memakai float/decimal untuk uang.
- Melewati Policy atau scope divisi demi "cepat jadi".
