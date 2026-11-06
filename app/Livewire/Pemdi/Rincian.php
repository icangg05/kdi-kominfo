<?php

namespace App\Livewire\Pemdi;

use App\Livewire\HalamanSitus;
use App\Models\PemdiBerkas;
use App\Models\PemdiIndikator;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Satu indikator PEMDI dan berkas pendukungnya, bisa disaring per jenis (gambar, dokumen, video, lainnya). */
class Rincian extends Component
{
  use HalamanSitus;
  use WithPagination;

  public PemdiIndikator $indikator;

  #[Url(except: '')]
  public string $jenis = '';

  public function mount(string $slug): void
  {
    $this->indikator = PemdiIndikator::with('aspek')->where('slug', $slug)->firstOrFail();
  }

  public function pilihJenis(string $jenis): void
  {
    $this->jenis = isset(PemdiBerkas::JENIS[$jenis]) ? $jenis : '';
    $this->resetPage();
  }

  public function render(): View
  {
    $indikator = $this->indikator;
    // Nilai dari URL yang bukan jenis terdaftar diperlakukan sebagai "Semua".
    $jenis = isset(PemdiBerkas::JENIS[$this->jenis]) ? $this->jenis : '';

    $daftar = $indikator->berkas()
      ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
      ->latest()->latest('id')
      ->paginate(12);
    // Untuk urlUnduh(), tanpa kueri ulang per berkas.
    $daftar->getCollection()->each->setRelation('indikator', $indikator);

    // Tab "Semua" selalu ada; tab jenis lain hanya bila ada berkasnya (atau sedang dipilih).
    $jumlah = $indikator->berkas()->selectRaw('jenis, count(*) as n')->groupBy('jenis')->pluck('n', 'jenis');
    $tab = ['' => ['label' => 'Semua', 'jumlah' => $jumlah->sum()]];

    foreach (PemdiBerkas::JENIS as $kunci => $atur) {
      if (($jumlah[$kunci] ?? 0) > 0 || $kunci === $jenis) {
        $tab[$kunci] = ['label' => $atur['label'], 'jumlah' => $jumlah[$kunci] ?? 0];
      }
    }

    return $this->halaman('livewire.pemdi.rincian', $indikator->nama, [
      'daftar' => $daftar,
      'jenisAktif' => $jenis,
      'tab' => $tab,
      'sebelum' => PemdiIndikator::where('nomor', '<', $indikator->nomor)->orderByDesc('nomor')->first(['nomor', 'nama', 'slug']),
      'sesudah' => PemdiIndikator::where('nomor', '>', $indikator->nomor)->orderBy('nomor')->first(['nomor', 'nama', 'slug']),
    ], ['deskripsi' => "Berkas pendukung indikator {$indikator->nomor} Indeks PEMDI: {$indikator->nama}."]);
  }
}
