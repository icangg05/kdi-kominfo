<?php

use App\Models\Opd;
use App\Models\ProfilDinas;
use Illuminate\Database\Migrations\Migration;

/**
 * Kode yang diminta formulir pengajuan layanan: kunci `kode_layanan` di baris pengaturan. Diisi acak supaya formulir
 * langsung terlindungi sesudah `migrate --force`; kodenya berbeda di tiap server dan diatur dari Pengaturan Situs.
 */
return new class extends Migration
{
  public function up(): void
  {
    $baris = ProfilDinas::where('jenis', 'pengaturan')->first();

    if (! $baris || array_key_exists('kode_layanan', ProfilDinas::pengaturan())) {
      return;
    }

    $baris->konten = [...(array) $baris->konten, ['id' => 'kode_layanan', 'value' => Opd::kodeBaru()]];
    $baris->save();
  }

  public function down(): void
  {
    $baris = ProfilDinas::where('jenis', 'pengaturan')->first();

    if ($baris) {
      $baris->konten = array_values(array_filter((array) $baris->konten, fn ($item) => ($item['id'] ?? null) !== 'kode_layanan'));
      $baris->save();
    }
  }
};
