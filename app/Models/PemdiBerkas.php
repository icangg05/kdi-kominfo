<?php

namespace App\Models;

use App\Support\KompresGambar;
use App\Support\NamaBerkas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Berkas pendukung satu indikator PEMDI, diunggah admin dari panel atau OPD dari situs publik (`opd_id` terisi).
 * Disimpan di disk privat, bukan public: berkas HTML atau SVG yang bisa dibuka langsung lewat /storage akan menjalankan
 * skrip di origin situs. Keluarnya hanya lewat rute /pemdi/{slug}/berkas/{id} (routes/web.php): unduhan, atau tampilan
 * di peramban untuk jenis yang aman. Berkas yang dihapus masuk tempat sampah: hilang dari situs publik, tetap di disk,
 * dan bisa dipulihkan admin selama HARI_SAMPAH sebelum dibuang permanen oleh `model:prune` (routes/console.php).
 */
class PemdiBerkas extends Model
{
  use Prunable;
  use SoftDeletes;

  public const DISK = 'local';

  public const HARI_SAMPAH = 30;

  protected $table = 'pemdi_berkas';
  protected $guarded = [];

  /**
   * Jenis berkas untuk tab di halaman indikator, ditentukan dari ekstensinya; yang tidak terdaftar masuk "lainnya".
   * Gambar hanya format yang tampil di semua peramban; SVG sengaja tidak, karena bisa memuat skrip bila dibuka langsung.
   * Ekstensi di sini juga daftar yang diterima formulir OPD (ekstensiDiterima); admin tidak dibatasi.
   */
  public const JENIS = [
    'gambar' => ['label' => 'Gambar', 'ikon' => 'foto', 'ekstensi' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'bmp']],
    'dokumen' => ['label' => 'Dokumen', 'ikon' => 'berkas', 'ekstensi' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'csv', 'txt', 'rtf']],
    'video' => ['label' => 'Video', 'ikon' => 'video', 'ekstensi' => ['mp4', 'webm', 'mov', 'm4v', 'mkv', 'avi']],
    'lainnya' => ['label' => 'Lainnya', 'ikon' => 'arsip', 'ekstensi' => ['zip', 'rar', '7z']],
  ];

  /**
   * Yang boleh dibuka di peramban ("Lihat") beserta Content-Type-nya; sisanya selalu diunduh. Tipenya ditetapkan di sini,
   * tidak ditebak dari isi berkas: HTML kiriman OPD yang dinamai .pdf akan terbaca text/html dan dijalankan peramban.
   */
  private const TIPE_TAMPILAN = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    'gif' => 'image/gif',
    'avif' => 'image/avif',
    'bmp' => 'image/bmp',
    'pdf' => 'application/pdf',
    'mp4' => 'video/mp4',
    'webm' => 'video/webm',
  ];

  public function indikator(): BelongsTo
  {
    return $this->belongsTo(PemdiIndikator::class, 'pemdi_indikator_id');
  }

  public function opd(): BelongsTo
  {
    return $this->belongsTo(Opd::class);
  }

  /** @return list<string> */
  public static function ekstensiDiterima(): array
  {
    return array_merge(...array_column(self::JENIS, 'ekstensi'));
  }

  /** Aturan validasi satu berkas kiriman OPD. */
  public static function aturanUnggahan(): array
  {
    return ['file', 'extensions:' . implode(',', self::ekstensiDiterima()), 'max:' . config('app.upload.file_maks_kb')];
  }

  /** Foto dikompres ke WebP; selain itu disimpan utuh dengan ekstensi aslinya, yang sudah lolos aturanUnggahan(). */
  public static function simpanUnggahan(TemporaryUploadedFile $berkas): string
  {
    return KompresGambar::simpanWebp($berkas, Storage::disk(self::DISK), 'pemdi')
      ?? $berkas->storeAs('pemdi', NamaBerkas::acak(strtolower($berkas->getClientOriginalExtension())), self::DISK);
  }

  /** Dipakai `model:prune`: isi tempat sampah yang sudah melewati HARI_SAMPAH. */
  public function prunable(): Builder
  {
    return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::HARI_SAMPAH));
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
    return isset(self::TIPE_TAMPILAN[$this->ekstensi()]);
  }

  /** Content-Type untuk /lihat; hanya untuk berkas yang bisaDilihat(). */
  public function tipeTampilan(): string
  {
    return self::TIPE_TAMPILAN[$this->ekstensi()];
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

    // Bukan `deleted`: event itu juga jalan saat berkas masuk tempat sampah, padahal berkasnya masih harus bisa dipulihkan.
    static::forceDeleted(function (PemdiBerkas $berkas) {
      Storage::disk(self::DISK)->delete($berkas->file);
    });
  }
}
