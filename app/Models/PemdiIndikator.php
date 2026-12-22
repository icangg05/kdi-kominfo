<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/** Indikator penilaian Indeks PEMDI dengan bobotnya; berkas pendukungnya tampil di /pemdi/{slug}. */
class PemdiIndikator extends Model
{
  protected $table = 'pemdi_indikator';
  protected $guarded = [];

  public function aspek(): BelongsTo
  {
    return $this->belongsTo(PemdiAspek::class, 'pemdi_aspek_id');
  }

  public function berkas(): HasMany
  {
    return $this->hasMany(PemdiBerkas::class);
  }

  /** Bobot seperti di tabel penilaian: 5%, 2,5%. */
  public static function persen(float|string|null $bobot): string
  {
    return Number::format((float) $bobot, maxPrecision: 2, locale: 'id') . '%';
  }

  /** Slug nama yang belum dipakai indikator lain; nama kembar diberi akhiran -2, -3, dst. */
  public function slugUnik(): string
  {
    $dasar = Str::slug($this->nama) ?: 'indikator';
    $slug = $dasar;

    for ($i = 2; static::where('slug', $slug)->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))->exists(); $i++) {
      $slug = "{$dasar}-{$i}";
    }

    return $slug;
  }

  protected static function booted(): void
  {
    // Slug dipakai di alamat halaman indikator, jadi ikut berganti bila nama diubah.
    static::saving(function (PemdiIndikator $indikator) {
      if (! $indikator->slug || $indikator->isDirty('nama')) {
        $indikator->slug = $indikator->slugUnik();
      }
    });

    // Lewat model satu per satu (bukan cascade basis data) supaya berkasnya ikut terhapus dari disk, termasuk yang di
    // tempat sampah: tanpa indikator, berkas itu tidak bisa dipulihkan lagi.
    static::deleting(function (PemdiIndikator $indikator) {
      $indikator->berkas()->withTrashed()->get()->each->forceDelete();
    });
  }
}
