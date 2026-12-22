username: diskominfokendari@gmail.com
password: rahasia123

# Website Dinas Kominfo Kota Kendari

Situs publik dan panel admin Dinas Komunikasi dan Informatika Kota Kendari.

## Arsitektur

Satu Caddy di depan, satu aplikasi Laravel di belakangnya:

```
                    ┌─────────────────────────────┐
  Browser  ──────▶  │  Caddy  (:8000)             │
                    └──────────────┬──────────────┘
                                   ▼
                  ┌─────────────────────────────────┐
                  │ Laravel 13 + Octane/FrankenPHP  │
                  │  • situs publik: Livewire 4     │
                  │  • panel admin: Filament 5      │
                  └───────────────┬─────────────────┘
                                  ▼
                              MySQL 8.4
```

Situs publik adalah komponen Livewire halaman penuh (`app/Livewire`); tiap halaman
mengambil data langsung dari model Eloquent, tanpa API perantara. Tautan antarhalaman
memakai `wire:navigate`, jadi perpindahan halaman seperti SPA (tanpa muat ulang);
`resources/js/situs.js` memasang ulang perilaku per halaman di event
`livewire:navigated` dan memulihkan pilihan aksesibilitas saat `<body>` ditukar. Situs dan panel
admin selalu bertema terang. Panel admin juga berpindah halaman lewat `wire:navigate` (mode SPA Filament). Daftar berita,
dokumen, galeri, dan pegawai memakai Livewire untuk pencarian langsung, filter
kategori, dan paginasi tanpa memuat ulang halaman, dengan parameter URL yang sama
seperti sebelumnya (`?search=`, `?kategori=`, `?page=`).

## Tumpukan teknologi

| Bagian | Teknologi |
|---|---|
| Bahasa | PHP 8.4 |
| Framework | Laravel 13 |
| Server aplikasi | Laravel Octane di atas FrankenPHP |
| Reverse proxy | Caddy 2 |
| Situs publik | Livewire 4 (Alpine bawaan Livewire) |
| Panel admin | Filament 5 |
| CSS / skrip | Tailwind CSS 4.3 dan Vite (`resources/css/situs.css`, `resources/js/situs.js`) |
| Basis data | MySQL 8.4 |

## Menjalankan

### Produksi

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
```

Situs di `http://localhost:8000`, panel admin di `http://localhost:8000/admin`.

Seeder membuat satu akun admin dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env`.
Belum ada pembagian role — setiap akun yang bisa masuk punya akses penuh yang sama,
jadi menambah akun kedua tidak membatasi apa pun. **Ganti `ADMIN_PASSWORD` sebelum
naik ke server sungguhan.**

Kode dan aset Vite dibangun ke dalam image (`docker/php/Dockerfile`, tahap `aset`), jadi
setelah mengubah kode jalankan `docker compose up -d --build`. Untuk mengembangkan
tampilan tanpa build ulang image, `npm install && npm run build` membangun aset ke
`public/build`.

Setelah memperbarui dari versi Astro: `docker compose up -d --build --remove-orphans`
(menghapus kontainer `kdi-web` lama), lalu `docker compose exec app php artisan migrate`.

### Pengujian

```bash
docker compose exec app php artisan test
```

Pengujian memakai SQLite in-memory, dipaksa di `tests/bootstrap.php`. Ini tidak
bisa hanya diatur lewat `phpunit.xml`: compose menyuntikkan `DB_*` sebagai variabel
lingkungan asli yang mendarat di `$_SERVER`, dan Laravel membaca `$_SERVER` lebih
dulu daripada `$_ENV` — sehingga `<env force="true">` kalah dan pengujian akan
menghantam basis data pengembangan.

## Struktur

```
app/
  Filament/          Resource, halaman, dan widget panel admin
  Livewire/          Halaman situs publik (Beranda, Berita, Dokumen, Galeri, Profil, Layanan)
  Models/
  Support/Konten.php Menu, layanan, dan konten statis situs
  Support/Situs.php  Pembantu tampilan: URL berkas, tanggal, angka
resources/
  views/livewire/            View halaman situs publik
  views/components/situs/    Header, footer, logo, ikon, kartu, isian formulir
  views/components/layouts/  Layout situs publik
  css/situs.css              Token tema Komdigi (Tailwind 4)
  js/situs.js                Layar pembuka beranda, jam WITA, menu, dialog, panel aksesibilitas
public/img, public/fonts     Aset statis situs dan admin
docker/
  caddy/Caddyfile    Aturan proxy
  php/Dockerfile     Image FrankenPHP + Octane, dengan tahap build Vite
```

## Mengelola konten

Semua lewat `/admin`:

- **Layanan** — Pengajuan Layanan (lihat di bawah)
- **Konten** — Berita, Kategori Berita, Galeri, Dokumen, Kategori Dokumen
- **PEMDI** — Indikator PEMDI (nama, nomor, bobot, keterangan, dan unggah berkas
  pendukung di halaman ubahnya), Aspek PEMDI, serta OPD (lihat di bawah). Tujuh
  aspek dan dua puluh indikator awal diisi migrasi `create_pemdi_tables`. Berkas
  disimpan di disk privat (`storage/app/private/pemdi`) dan hanya keluar lewat
  `/pemdi/{indikator}/berkas/{id}` (unduhan) atau `/lihat` (gambar, PDF, video);
  gambar JPG/PNG/WebP dikompres jadi WebP.
- **Profil Dinas** — Isi Halaman (sambutan, sejarah, visi, misi, tugas, fungsi,
  struktur organisasi, foto kantor), Profil Pimpinan, Pegawai, Jabatan
- **Pengaturan** — nomor telepon, email, dan tautan media sosial yang tampil
  di bilah atas dan footer situs publik; kode formulir layanan dan notifikasi Telegram
  untuk pengajuan layanan baru (lihat di bawah). Tautan Survei Kepuasan Masyarakat tertulis di kode
  (`Konten::SURVEI`), bukan di Pengaturan.

### Unggah berkas PEMDI oleh OPD

OPD mengunggah sendiri dari situs publik: buka indikator di `/pemdi`, tab
**Form Unggah** (`/pemdi/{indikator}?tab=form`), pilih OPD, ketik kode 6 karakter,
pilih berkas. Berkas langsung tampil di tab **Data** dengan nama OPD-nya, tanpa
verifikasi; yang keliru dikelola OPD sendiri di `/pemdi/kelola` (lihat di bawah).

- Daftar OPD awal diisi migrasi `create_opd_table`, dengan kode yang diacak saat
  migrasi berjalan: kodenya tidak ada di repositori dan berbeda di tiap server.
  Lihat dan kelola di PEMDI › OPD (tabel `opd`), bagikan ke tiap OPD (tombol **Export
  PDF** mengunduh semua OPD beserta kodenya; simpan berkasnya sebagai rahasia), ganti bila
  bocor. Kode OPD baru terisi acak dan tombol **Generate kode** membuat yang lain, selalu
  berbeda dari OPD lain; OPD yang sudah punya berkas tidak bisa dihapus.
- Kode terdiri dari huruf besar, huruf kecil, dan angka (`Opd::HURUF_KODE`, tanpa
  karakter yang mudah tertukar), dan besar-kecil huruf dibedakan. Situs tidak punya
  akun OPD, jadi kode ini satu-satunya bukti pengirim dan tidak pernah tampil di
  halaman publik. Tebakan ditahan rate limit per IP: di formulir unggah 5 kode salah
  per 15 menit (`AksesOpd::BATAS_SALAH`), di halaman kelola 3 kode salah berarti
  menunggu 1 menit penuh sejak kesalahan terakhir (`AksesOpd::BATAS_SALAH_KELOLA`),
  dengan hitung mundur di formulir yang tetap tampil saat halaman dimuat ulang.
- Formulir menerima ekstensi yang terdaftar di `PemdiBerkas::JENIS` saja, maksimal
  10 berkas sekali kirim dan 100 MB per berkas; admin tetap bebas format.
- Rate limit per IP butuh IP asli pengunjung: proxy paling depan (nginx di server)
  harus meneruskan `X-Forwarded-For`, dan `trustProxies` di `bootstrap/app.php`
  jangan dikembalikan ke `'*'` atau `PRIVATE_SUBNETS`.

OPD mengelola berkasnya sendiri di **`/pemdi/kelola`**, tanpa akun: pilih OPD, ketik
kode, lalu ubah judul, ganti berkas, atau hapus. Yang tampil hanya berkas OPD itu, dan
pemiliknya dicek ulang di server pada setiap aksi. Karena kode yang bocor kini bisa
dipakai menghapus:

- Akses disimpan di sesi dan berakhir sesudah 30 menit tidak aktif, saat menekan
  **Keluar**, atau begitu admin mengganti kode OPD itu (`AksesOpd`).
- Hapus dan ganti berkas lewat tempat sampah: berkas hilang dari situs dan alamatnya
  404, tetapi tetap di disk selama 30 hari (`PemdiBerkas::HARI_SAMPAH`), lalu dibuang
  permanen oleh `model:prune` di jadwal harian. Hapus oleh admin juga begitu; filter
  **Tempat sampah** di halaman ubah indikator bisa memulihkan atau membuang permanen.
- Setiap ubah judul, ganti, dan hapus tercatat di menu PEMDI › Riwayat OPD beserta
  waktu dan IP-nya, dan berkas yang terhapus bisa dipulihkan dari sana.

### Pengajuan layanan daring

Halaman Subdomain & Hosting, Email Dinas, dan Pengajuan TTE punya formulir pengajuan
dengan isian per layanan (disimpan di kolom JSON `rincian`, daftarnya di
`PengajuanLayanan::JENIS`) dan surat permohonan (PDF/Word/JPG/PNG, maks. 10 MB):

| Layanan | Isian |
| --- | --- |
| TTE | nama, NIK, NIP, instansi, jabatan, tempat/tanggal lahir, nomor HP, KTP (JPG/PNG/PDF), surat |
| Email dinas | nama, NIP, tempat/tanggal lahir, nomor HP, instansi, surat |
| Subdomain | nama instansi/OPD, nama subdomain, jenis layanan (publik/administrasi pemerintahan), IP tujuan (opsional), lokasi hosting/server, deskripsi fungsi, nama dan nomor HP penanggung jawab, surat |

Pemohon mendapat nomor pengajuan, mis. `TTE-20261026-K7Q2`. Di `/layanan/cek-pengajuan`
pemohon cukup memasukkan nomor HP (disimpan seragam `08…`, jadi `+62 812-…` dan `0812 …`
dianggap sama) untuk melihat semua pengajuan dengan nomor itu, lalu memilih satu untuk
melihat tahapan dan catatan petugas. Halaman itu tidak menampilkan NIK, NIP, TTL, atau berkas.

Admin memeriksa di **Layanan › Pengajuan Layanan** (angka di menu = yang menunggu),
membuka surat langsung di peramban, menghubungi pemohon lewat tautan WhatsApp, lalu
**Proses**, **Setujui**, atau **Tolak**. Catatan admin (wajib saat menolak) terlihat
oleh pemohon di halaman cek status.

Surat dan KTP disimpan di disk privat `local` (`storage/app/private/pengajuan`), bukan di
`public`, jadi hanya bisa dibuka admin yang login lewat
`/admin/pengajuan-layanan/{id}/surat` (atau `/ktp`). Kiriman dibatasi 5 per IP per jam, dan
kiriman yang lebih cepat dari 3 detik sejak formulir dimuat dianggap bot (bukan isian perangkap tersembunyi, yang ikut terisi autofill peramban). Foto KTP dan pindaian surat dikompres ke WebP. Petunjuk isi surat per layanan diatur di
`PengajuanLayanan::JENIS`.

#### Kode layanan

Bila **Kode layanan** diisi di Pengaturan Situs › Formulir Layanan, pemohon harus
mengetiknya di awal formulir (satu kode untuk ketiga layanan, 6 karakter, besar-kecil
huruf dibedakan). Migrasi `add_kode_layanan_to_pengaturan` mengisinya acak, jadi
kodenya berbeda di tiap server; tombol **Salin** menyalinnya, **Generate kode** membuat
yang baru, dan mengosongkannya membuka formulir tanpa kode. Kode salah dibatasi 5 kali per IP per
15 menit (`FormPengajuan::BATAS_KODE_SALAH`).

#### Notifikasi Telegram

Setiap pengajuan baru bisa diberitahukan ke chat, grup, atau channel Telegram. Isinya layanan,
nomor, instansi, nama pemohon, jabatan (TTE), subdomain dan jenis layanannya, berkas yang dilampirkan,
waktu masuk, dan jumlah pengajuan yang perlu ditindak. Nomor HP, NIK, NIP, dan tanggal lahir tidak ikut.
Di bawah pesan ada tombol **Periksa pengajuan** yang membuka rincian pengajuan itu di panel.
Telegram hanya menerima tombol ke alamat berdomain, jadi bila `APP_URL` masih `localhost` atau
alamat IP, tautannya ditulis sebagai teks di akhir pesan.

1. Buat bot lewat [@BotFather](https://t.me/BotFather) dan salin tokennya.
2. Tambahkan bot ke channel sebagai admin yang boleh mengirim pesan (untuk grup, cukup sebagai anggota).
3. Di **Pengaturan › Pengaturan Situs › Notifikasi Telegram**, nyalakan sakelarnya. Isi token dan
   ID chat: `@namachannel` untuk channel publik, atau ID angka berawalan `-100` untuk channel
   privat dan grup. Tekan **Kirim pesan uji**, lalu **Simpan perubahan**.

Token disimpan terenkripsi dengan `APP_KEY`, jadi isi ulang tokennya bila `APP_KEY` diganti.
Pesan dikirim sesudah balasan ke pemohon terkirim (`defer()`). Bila Telegram gagal, pengajuan
tetap tersimpan dan galatnya dicatat di log.

### Berita dari portal kota

Selain diinput manual, berita yang menyebut Kominfo diambil dari WordPress
[berita.kendarikota.go.id](https://berita.kendarikota.go.id): otomatis tiap 6 jam
pada **03.00, 09.00, 15.00, dan 21.00 WITA** oleh layanan `scheduler` di
`compose.yml`, atau lewat tombol **Ambil berita sekarang** di halaman Berita.

Jamnya sengaja tetap (`SinkronBerita::JAM`), bukan `everySixHours()`, supaya
halaman admin bisa menampilkan waktu sinkron berikutnya tanpa membaca daftar
`Schedule` — `routes/console.php` hanya dimuat di konteks CLI, tidak saat request
web. Tombol **Ambil berita sekarang** dihitung sebagai sinkron manual dan tidak
menggeser catatan "sinkron otomatis terakhir".

Kata kunci pencarian, batas per sinkron, dan saklar aktif/nonaktif diatur admin
lewat tombol **Pengaturan sinkron** di halaman yang sama; nilai di
`config/app.php` (`berita_wp`) cuma dipakai sebelum admin pernah menyimpan.
Alamat portalnya sengaja tetap di config karena dipakai membatasi host saat
mengunduh gambar sampul.

Kategori tiap berita mengikuti kategorinya di portal dan dibuat otomatis di
lokal kalau belum ada — karena itu `kategori_berita` tidak di-seed. Berita yang
di sana tidak berkategori masuk ke `kategori_cadangan`.

Pencarian dibatasi ke judul (`search_columns=post_title`) supaya hasilnya sama
persis dengan halaman `/?s=kata` di portal; tanpa itu REST API ikut mencari ke
isi berita dan menarik berita yang judulnya tidak menyebut kata kuncinya.

Tiap sinkron mengambil sejumlah berita terbaru lalu melewati yang `wp_id`-nya
sudah tersimpan. Jadi berita yang dihapus di admin akan muncul lagi saat ditarik
ulang, dan berita yang sudah ada tidak pernah terambil dua kali. Dari terminal:

```bash
docker compose exec app php artisan berita:sinkron

# Hapus semua berita + kategori (beserta file thumbnail-nya) lalu tarik dari nol
docker compose exec app php artisan berita:sinkron --reset
```
