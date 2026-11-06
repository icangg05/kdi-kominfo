<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Berkas pendukung satu indikator PEMDI. Formatnya bebas, jadi disimpan di disk privat, bukan public: berkas HTML atau
 * SVG yang bisa dibuka langsung lewat /storage akan menjalankan skrip di origin situs. Keluarnya hanya lewat rute
 * /pemdi/{slug}/berkas/{id} (routes/web.php): unduhan, atau tampilan di peramban untuk jenis yang aman.
 */
class PemdiBerkas extends Model
{
  public const DISK = 'local';

  protected $table = 'pemdi_berkas';
  protected $guarded = [];

  /**
   * Jenis berkas untuk tab di halaman indikator, ditentukan dari ekstensinya; yang tidak terdaftar masuk "lainnya".
   * Gambar hanya format yang tampil di semua peramban; SVG sengaja tidak, karena bisa memuat skrip bila dibuka langsung.
   */
  public const JENIS = [
    'gambar' => ['label' => 'Gambar', 'ikon' => 'foto', 'ekstensi' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'bmp']],
    'dokumen' => ['label' => 'Dokumen', 'ikon' => 'berkas', 'ekstensi' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'csv', 'txt', 'rtf']],
    'video' => ['label' => 'Video', 'ikon' => 'video', 'ekstensi' => ['mp4', 'webm', 'mov', 'm4v', 'mkv', 'avi']],
    'lainnya' => ['label' => 'Lainnya', 'ikon' => 'arsip', 'ekstensi' => []],
  ];

  /** Selain gambar, hanya ini yang boleh dibuka di peramban ("Lihat"); sisanya selalu diunduh. */
  private const DIBUKA_PERAMBAN = ['pdf', 'mp4', 'webm'];

  public function indikator(): BelongsTo
  {
    return $this->belongsTo(PemdiIndikator::class, 'pemdi_indikator_id');
  }

  public static function jenisDari(string $path): string
  {
    $ekstensi = strtolower(pathinfo($path, PATHINFO_EXTENSION));

    foreach (self::JENIS as $jenis => $atur) {
      if (in_array($ekstensi, $atur['ekstensi'], true)) {
        return $jenis;
      }
    }

    return 'lainnya';
  }

  public function ekstensi(): string
  {
    return strtolower(pathinfo((string) $this->file, PATHINFO_EXTENSION));
  }

  /** Gambar, PDF, atau video yang aman ditampilkan langsung (inline) di peramban. */
  public function bisaDilihat(): bool
  {
    return $this->jenis === 'gambar' || in_array($this->ekstensi(), self::DIBUKA_PERAMBAN, true);
  }

  public function urlUnduh(): string
  {
    return "/pemdi/{$this->indikator->slug}/berkas/{$this->id}";
  }

  /**
   * Alamat tampilan di peramban, null bila berkasnya hanya bisa diunduh. `v` = nama acak berkas di disk, berganti
   * bila berkasnya diganti, jadi respons boleh disimpan lama di cache peramban.
   */
  public function urlLihat(): ?string
  {
    return $this->bisaDilihat() ? $this->urlUnduh() . '/lihat?v=' . pathinfo($this->file, PATHINFO_FILENAME) : null;
  }

  /** Nama berkas saat diunduh: judul, bukan nama acak di disk. */
  public function namaUnduhan(): string
  {
    return (Str::slug($this->judul) ?: 'berkas') . ($this->ekstensi() ? ".{$this->ekstensi()}" : '');
  }

  protected static function booted(): void
  {
    static::saving(function (PemdiBerkas $berkas) {
      if ($berkas->isDirty('file')) {
        $berkas->jenis = self::jenisDari($berkas->file);
        $berkas->ukuran = Storage::disk(self::DISK)->exists($berkas->file) ? Storage::disk(self::DISK)->size($berkas->file) : 0;
      }
    });

    // Dipasang di updated, bukan updating, supaya berkas lama tidak hilang kalau query UPDATE-nya gagal.
    static::updated(function (PemdiBerkas $berkas) {
      if ($berkas->wasChanged('file') && $berkas->getOriginal('file')) {
        Storage::disk(self::DISK)->delete($berkas->getOriginal('file'));
      }
    });

    static::deleted(function (PemdiBerkas $berkas) {
      Storage::disk(self::DISK)->delete($berkas->file);
    });
  }
}
