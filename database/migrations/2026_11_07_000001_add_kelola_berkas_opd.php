<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tempat sampah berkas PEMDI dan riwayat perubahan OPD, untuk halaman /pemdi/kelola. */
return new class extends Migration
{
  public function up(): void
  {
    Schema::table('pemdi_berkas', function (Blueprint $table) {
      // Berkas terhapus tetap di disk selama PemdiBerkas::HARI_SAMPAH, supaya admin bisa memulihkannya.
      $table->softDeletes();
    });

    Schema::create('pemdi_riwayat', function (Blueprint $table) {
      $table->id();
      $table->foreignId('opd_id')->nullable()->constrained('opd')->nullOnDelete();
      $table->string('opd_nama');
      $table->foreignId('pemdi_berkas_id')->nullable()->constrained('pemdi_berkas')->nullOnDelete();
      $table->string('judul');
      // Kunci PemdiRiwayat::AKSI.
      $table->string('aksi', 20)->index();
      $table->string('rincian')->nullable();
      $table->string('ip', 45)->nullable();
      $table->timestamp('created_at')->nullable()->index();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('pemdi_riwayat');

    Schema::table('pemdi_berkas', function (Blueprint $table) {
      $table->dropSoftDeletes();
    });
  }
};
