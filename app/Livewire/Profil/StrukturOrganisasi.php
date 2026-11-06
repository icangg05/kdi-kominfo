<?php

namespace App\Livewire\Profil;

use App\Livewire\HalamanSitus;
use App\Models\Pegawai;
use App\Models\ProfilDinas;
use App\Support\Situs;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class StrukturOrganisasi extends Component
{
  use HalamanSitus;

  public function render(): View
  {
    $bagan = $this->pejabat(ProfilDinas::konten('bagan-organisasi'), Pegawai::get(['id', 'nama', 'foto'])->keyBy('id')->all());
    $bagan = is_array($bagan) ? $bagan : [];
    $gambar = Situs::url(ProfilDinas::konten('struktur-organisasi'));

    return $this->halaman('livewire.profil.struktur-organisasi', 'Struktur Organisasi', [
      'bagan' => $bagan,
      'adaBagan' => filled($bagan['nama'] ?? null) || filled($bagan['pejabat'] ?? null) || ! empty($bagan['anak']),
      'gambar' => $gambar,
      // Bagan resmi bisa gambar atau PDF; PDF cukup ditautkan.
      'pdf' => str_ends_with(strtolower((string) $gambar), '.pdf'),
    ], ['deskripsi' => 'Bagan struktur organisasi Diskominfo Kota Kendari.']);
  }

  /**
   * Tiap kotak bagan ({nama, pegawai_id}) diberi nama dan foto pejabatnya dari data Pegawai; pegawai yang sudah
   * dihapus jadi null. `foto` null juga bila pegawai belum berfoto atau berkasnya hilang.
   *
   * @param  array<int, Pegawai>  $pegawai
   */
  private function pejabat(mixed $simpul, array $pegawai): mixed
  {
    if (! is_array($simpul)) {
      return $simpul;
    }

    $simpul = array_map(fn ($anak) => $this->pejabat($anak, $pegawai), $simpul);

    if (array_key_exists('nama', $simpul)) {
      $orang = $pegawai[$simpul['pegawai_id'] ?? ''] ?? null;
      $simpul['pejabat'] = $orang?->nama;
      $simpul['foto'] = Situs::url($orang?->foto);
      unset($simpul['pegawai_id']);
    }

    return $simpul;
  }
}
