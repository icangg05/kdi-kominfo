<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Aspek penilaian Indeks PEMDI (mis. "Tata Kelola dan Manajemen"); tiap aspek memuat beberapa indikator. */
class PemdiAspek extends Model
{
  protected $table = 'pemdi_aspek';
  protected $guarded = [];

  public function indikator(): HasMany
  {
    return $this->hasMany(PemdiIndikator::class)->orderBy('nomor');
  }
}
