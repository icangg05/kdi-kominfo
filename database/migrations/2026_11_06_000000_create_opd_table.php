<?php

use App\Models\Opd;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perangkat daerah yang boleh mengunggah berkas PEMDI dari situs publik, dan penanda OPD pengirim di tiap berkas.
 * Daftar OPD diisi di sini (bukan seeder) supaya produksi langsung mendapatkannya lewat `migrate --force`; sesudahnya
 * dikelola dari admin › PEMDI › OPD. Kodenya diacak saat migrasi berjalan, jadi tidak tersimpan di repositori dan
 * berbeda di tiap server; lihat di menu admin itu.
 */
return new class extends Migration
{
  private const DATA = [
    'Sekretariat Daerah',
    'Sekretariat DPRD',
    'Dinas Kesehatan',
    'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia',
    'Badan Kesatuan Bangsa dan Politik',
    'Badan Pelaksanaan Penyuluhan Pertanian, Perikanan dan Kehutanan',
    'Badan Penanggulangan Bencana Daerah',
    'Badan Pengelola Keuangan dan Aset Daerah',
    'Badan Pengelola Pajak dan Retribusi Daerah',
    'Badan Perencanaan Pembangunan Daerah',
    'Dinas Kebakaran',
    'Dinas Kebudayaan dan Pariwisata Kota Kendari',
    'Dinas Kelautan dan Perikanan',
    'Dinas Kependudukan dan Pencatatan Sipil',
    'Dinas Komunikasi dan Informatika',
    'Dinas Lingkungan Hidup dan Kehutanan',
    'Dinas Pangan',
    'Dinas Pekerjaan Umum dan Penataan Ruang',
    'Dinas Pemberdayaan Perempuan dan Perlindungan Anak Kota Kendari',
    'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu',
    'Dinas Pendidikan, Kepemudaan dan Olahraga',
    'Dinas Pengendalian Penduduk dan Kb',
    'Dinas Perdagangan, Koperasi dan Ukm',
    'Dinas Perhubungan',
    'Dinas Perpustakaan dan Kearsipan',
    'Dinas Pertanian',
    'Dinas Perumahan, Kawasan Permukiman dan Pertanahan',
    'Dinas Sosial',
    'Dinas Tenaga Kerja dan Perindustrian',
    'Inspektorat',
    'Pemerintah Kota Kendari',
    'Rumah Sakit Umum Daerah Kota Kendari',
    'Satuan Polisi Pamong Praja',
    'Sekretariat Korpri',
    'Bagian Adm. Humas dan Protokol',
    'Bagian Adm. Kesejahteraan Rakyat',
    'Bagian Adm. Pembangunan',
    'Bagian Adm. Pemberdayaan Masyarakat',
    'Bagian Adm. Pemerintahan dan Otonomi Daerah',
    'Bagian Adm. Sumber Daya Alam',
    'Bagian Adm. Umum dan Perlengkapan',
    'Bagian Hukum dan Hak Asasi Manusia',
    'Bagian Kerjasama',
    'Bagian Pengadaan Barang dan Jasa',
    'Bagian Perekonomian',
    'Bagian Perencanaan dan Keuangan Setda',
    'Kecamatan Abeli',
    'Kecamatan Baruga',
    'Kecamatan Kadia',
    'Kecamatan Kambu',
    'Kecamatan Kendari',
    'Kecamatan Kendari Barat',
    'Kecamatan Mandonga',
    'Kecamatan Nambo',
    'Kecamatan Poasia',
    'Kecamatan Puuwatu',
    'Kecamatan Wua-wua',
    'Kelurahan Abeli',
    'Kelurahan Abeli dalam',
    'Kelurahan Alolama',
    'Kelurahan Anaiwoi',
    'Kelurahan Anawai',
    'Kelurahan Anduonohu',
    'Kelurahan Anggalomelai',
    'Kelurahan Anggilowu',
    'Kelurahan Anggoeya',
    'Kelurahan Baruga',
    'Kelurahan Bende',
    'Kelurahan Benu-benua',
    'Kelurahan Benua Nirae',
    'Kelurahan Bonggoeya',
    'Kelurahan Bungkutoko',
    'Kelurahan Dapu-dapura',
    'Kelurahan Gunung Jati',
    'Kelurahan Jati Mekar',
    'Kelurahan Kadia',
    'Kelurahan Kambu',
    'Kelurahan Kampung Salo',
    'Kelurahan Kandai',
    'Kelurahan Kemaraya',
    'Kelurahan Kendari Caddi',
    'Kelurahan Kessilampe',
    'Kelurahan Korumba',
    'Kelurahan Labibia',
    'Kelurahan Lahundape',
    'Kelurahan Lalodati',
    'Kelurahan Lalolara',
    'Kelurahan Lapulu',
    'Kelurahan Lepo-lepo',
    'Kelurahan Mandonga',
    'Kelurahan Mangga Dua',
    'Kelurahan Mata',
    'Kelurahan Matabubu',
    'Kelurahan Mataiwoi',
    'Kelurahan Mokoau',
    'Kelurahan Nambo',
    'Kelurahan Padaleu',
    'Kelurahan Petoaha',
    'Kelurahan Poasia',
    'Kelurahan Pondambea',
    'Kelurahan Puday',
    'Kelurahan Punggaloba',
    'Kelurahan Punggolaka',
    'Kelurahan Purirano',
    'Kelurahan Puuwatu',
    'Kelurahan Rahandouna',
    'Kelurahan Sambuli',
    'Kelurahan Sanua',
    'Kelurahan Sodohoa',
    'Kelurahan Talia',
    'Kelurahan Tipulu',
    'Kelurahan Tobimeita',
    'Kelurahan Tobuuha',
    'Kelurahan Tondonggeu',
    'Kelurahan Watu-watu',
    'Kelurahan Watubangga',
    'Kelurahan Watulondo',
    'Kelurahan Wawombalata',
    'Kelurahan Wowawanggu',
    'Kelurahan Wua-wua',
    'Kelurahan Wundudopi',
    'Kelurahan Wundumbatu',
    'Puskesmas Jatiraya',
    'Puskesmas Lepo-lepo',
    'Puskesmas Mata',
    'Puskesmas Mekar',
    'Puskesmas Mokoau',
    'Puskesmas Nambo',
    'Puskesmas Perumnas',
    'Puskesmas Poasia',
    'Puskesmas Puuwatu',
    'Puskesmas Wua-wua',
    'UPTD Puskesmas Abeli',
    'UPTD Puskesmas Kandai',
    'UPTD Puskesmas Kemaraya',
    'UPTD Puskesmas Benu-benua',
    'UPTD Puskesmas Labibia',
  ];

  public function up(): void
  {
    Schema::create('opd', function (Blueprint $table) {
      $table->id();
      $table->string('nama')->unique();
      // Diketik OPD saat mengunggah; besar-kecil huruf dibedakan oleh FormUnggah, bukan oleh collation kolom ini.
      $table->char('kode', Opd::PANJANG_KODE)->unique();
      $table->timestamps();
    });

    Schema::table('pemdi_berkas', function (Blueprint $table) {
      // Null = diunggah admin dari panel. OPD yang sudah punya berkas tidak bisa dihapus dari admin (OpdsTable).
      $table->foreignId('opd_id')->nullable()->after('pemdi_indikator_id')->constrained('opd')->nullOnDelete();
    });

    $sekarang = now();

    // Satu per satu, supaya tiap kode dicek terhadap baris yang sudah masuk (Opd::kodeBaru).
    foreach (self::DATA as $nama) {
      DB::table('opd')->insert([
        'nama' => $nama,
        'kode' => Opd::kodeBaru(),
        'created_at' => $sekarang,
        'updated_at' => $sekarang,
      ]);
    }
  }

  public function down(): void
  {
    Schema::table('pemdi_berkas', function (Blueprint $table) {
      $table->dropConstrainedForeignId('opd_id');
    });

    Schema::dropIfExists('opd');
  }
};
