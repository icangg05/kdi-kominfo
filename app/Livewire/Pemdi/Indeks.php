<?php

namespace App\Livewire\Pemdi;

use App\Livewire\HalamanSitus;
use App\Models\PemdiAspek;
use App\Models\PemdiBerkas;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Penjelasan PEMDI dan tabel aspek, indikator, serta bobot penilaian; tiap indikator menuju halaman berkasnya. */
class Indeks extends Component
{
  use HalamanSitus;

  public function render(): View
  {
    $aspek = PemdiAspek::with(['indikator' => fn ($q) => $q->withCount('berkas')])->orderBy('nomor')->get();
    $indikator = $aspek->flatMap->indikator;

    return $this->halaman('livewire.pemdi.indeks', 'Pemerintahan Digital (PEMDI)', [
      'aspek' => $aspek,
      'total' => [
        'indikator' => $indikator->count(),
        'bobot' => $indikator->sum('bobot'),
        'berkas' => PemdiBerkas::count(),
      ],
    ], ['deskripsi' => 'Pemerintahan Digital (PEMDI): aspek, indikator, dan bobot penilaian Indeks PEMDI beserta berkas pendukung tiap indikator.']);
  }
}
