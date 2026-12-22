<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan perubahan yang dilakukan OPD di halaman kelola, supaya admin bisa menelusuri bila kode OPD bocor. Nama OPD dan
 * judul disalin ke sini karena riwayat harus tetap terbaca sesudah berkasnya terhapus permanen.
 */
class PemdiRiwayat extends Model
{
  public const UPDATED_AT = null;

  public const AKSI = ['ubah_judul' => 'Ubah judul', 'ganti' => 'Ganti berkas', 'hapus' => 'Hapus'];

  protected $table = 'pemdi_riwayat';
  protected $guarded = [];

  public function opd(): BelongsTo
  {
    return $this->belongsTo(Opd::class);
  }

  public function berkas(): BelongsTo
  {
    return $this->belongsTo(PemdiBerkas::class, 'pemdi_berkas_id')->withTrashed();
  }

  public static function catat(Opd $opd, string $aksi, PemdiBerkas $berkas, ?string $rincian = null): void
  {
    static::create([
      'opd_id' => $opd->id,
      'opd_nama' => $opd->nama,
      'pemdi_berkas_id' => $berkas->id,
      'judul' => $berkas->judul,
      'aksi' => $aksi,
      'rincian' => $rincian,
      'ip' => request()->ip(),
    ]);
  }
}
