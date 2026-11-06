<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Indeks Pemerintahan Digital (PEMDI): 7 aspek dan 20 indikator penilaian beserta bobotnya, lalu berkas pendukung
 * tiap indikator. Aspek dan indikator diisi di sini (bukan seeder) supaya produksi langsung mendapatkannya lewat
 * `migrate --force`; sesudahnya dikelola dari admin › PEMDI.
 */
return new class extends Migration
{
  /** [nama aspek, [[nama indikator, bobot %], ...]]; nomor aspek dan indikator mengikuti urutannya. */
  private const DATA = [
    ['Tata Kelola dan Manajemen', [
      ['Tingkat Kematangan Tata Kelola Pemerintah Digital', 5],
      ['Tingkat Kematangan Manajemen Layanan Digital Pemerintah', 5],
    ]],
    ['Penyelenggara', [
      ['Tingkat Kematangan Sumber Daya Manusia Pemerintah Digital', 5],
      ['Tingkat Kematangan Kolaborasi Pemerintah Digital', 5],
    ]],
    ['Data', [
      ['Tingkat Kematangan Tata Kelola Data', 5],
      ['Tingkat Kematangan Penyelenggaraan Informasi Geospasial', 3],
      ['Tingkat Kematangan Pembangunan Statistik', 3],
      ['Tingkat Kematangan Pelindungan Data Pribadi', 4],
    ]],
    ['Keamanan Pemerintah Digital', [
      ['Tingkat Kematangan Pelaksanaan Audit Keamanan Pemerintah Digital dan Teknologi Pemerintah Digital', 4],
      ['Tingkat Kematangan Keamanan Pemerintah Digital', 4],
      ['Tingkat Kematangan Penerapan Kriptografi untuk Keamanan Data', 3],
      ['Tingkat Kematangan Kapabilitas Penanganan Insiden Siber', 4],
    ]],
    ['Teknologi Pemerintah Digital', [
      ['Tingkat Kematangan Aplikasi Pemerintah Digital', 5],
      ['Tingkat Kematangan Infrastruktur Pemerintah Digital', 5],
    ]],
    ['Keterpaduan Layanan Digital Pemerintah', [
      ['Keterpaduan Proses Bisnis Pemerintah Digital Lintas Unit dan Instansi', 4],
      ['Integrasi Aplikasi', 4],
      ['Portal Layanan Digital Pemerintah', 4],
      ['Interoperabilitas Data', 3],
    ]],
    ['Kepuasan Pengguna Layanan Digital Pemerintah', [
      ['Fasilitas Dukungan Pengguna Layanan Digital Pemerintah', 10],
      ['Tingkat Pengelolaan Kepuasan Pengguna Layanan Digital Pemerintah', 15],
    ]],
  ];

  public function up(): void
  {
    Schema::create('pemdi_aspek', function (Blueprint $table) {
      $table->id();
      $table->unsignedTinyInteger('nomor')->unique();
      $table->string('nama');
      $table->timestamps();
    });

    Schema::create('pemdi_indikator', function (Blueprint $table) {
      $table->id();
      // Cascade seperti tabel lain (dump backup menghapus tabel induk lebih dulu); aspek yang masih punya indikator
      // tidak bisa dihapus dari admin (PemdiAspeksTable), jadi berkas indikator tidak pernah ikut terhapus diam-diam.
      $table->foreignId('pemdi_aspek_id')->constrained('pemdi_aspek')->cascadeOnDelete();
      // Nomor indikator berurutan lintas aspek (1-20), bukan per aspek.
      $table->unsignedTinyInteger('nomor')->unique();
      $table->string('nama');
      // Alamat halaman /pemdi/{slug}, dari nama indikator.
      $table->string('slug')->unique();
      // Persen; seluruh indikator berjumlah 100.
      $table->decimal('bobot', 5, 2);
      $table->text('keterangan')->nullable();
      $table->timestamps();
    });

    Schema::create('pemdi_berkas', function (Blueprint $table) {
      $table->id();
      $table->foreignId('pemdi_indikator_id')->constrained('pemdi_indikator')->cascadeOnDelete();
      $table->string('judul');
      // Path di disk privat `local` (PemdiBerkas::DISK); format bebas, gambar JPEG/PNG/WebP dikompres jadi WebP.
      $table->string('file');
      // Dari ekstensi berkas (PemdiBerkas::JENIS): gambar, dokumen, video, lainnya. Untuk tab di halaman indikator.
      $table->string('jenis', 10)->index();
      $table->unsignedBigInteger('ukuran')->default(0);
      $table->timestamps();
    });

    $sekarang = now();
    $nomorIndikator = 0;

    foreach (self::DATA as $i => [$aspek, $indikator]) {
      $idAspek = DB::table('pemdi_aspek')->insertGetId([
        'nomor' => $i + 1,
        'nama' => $aspek,
        'created_at' => $sekarang,
        'updated_at' => $sekarang,
      ]);

      foreach ($indikator as [$nama, $bobot]) {
        DB::table('pemdi_indikator')->insert([
          'pemdi_aspek_id' => $idAspek,
          'nomor' => ++$nomorIndikator,
          'nama' => $nama,
          'slug' => Str::slug($nama),
          'bobot' => $bobot,
          'created_at' => $sekarang,
          'updated_at' => $sekarang,
        ]);
      }
    }
  }

  public function down(): void
  {
    Schema::dropIfExists('pemdi_berkas');
    Schema::dropIfExists('pemdi_indikator');
    Schema::dropIfExists('pemdi_aspek');
  }
};
