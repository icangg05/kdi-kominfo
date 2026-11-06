{{--
  Satu kotak bagan struktur organisasi (dipakai x-situs.bagan): nama jabatan, lalu pejabatnya bila ada.
  Kotak berpejabat diberi foto di kiri (dari data Pegawai); belum berfoto = ikon orang, seperti di Profil Pegawai.
  Foto bisa diperbesar lewat dialog gambar ([data-perbesar] di wadah bagan): judulnya nama, keterangannya jabatan.
  `simpul`: {nama, pejabat, foto}. `kelas`: utama (pimpinan), tengah (unit), kecil (sub unit).
--}}
@props(['simpul', 'kelas'])
@php
  $jabatan = $simpul['nama'] ?? '';
  $pejabat = $simpul['pejabat'] ?? null;
@endphp
<div @class(['kotak', $kelas, 'berfoto' => filled($pejabat)])>
  @if (filled($pejabat))
    <span class="foto">
      @if ($simpul['foto'] ?? null)
        <img src="{{ $simpul['foto'] }}" alt="Foto {{ $pejabat }}" data-judul="{{ $pejabat }}" data-tanggal="{{ $jabatan }}" loading="lazy" tabindex="0" />
      @else
        <x-situs.ikon nama="orang" />
      @endif
    </span>
  @endif
  <span class="teks">
    <span>{{ $jabatan }}</span>
    @if (filled($pejabat))
      <span class="pejabat">{{ $pejabat }}</span>
    @endif
  </span>
</div>
