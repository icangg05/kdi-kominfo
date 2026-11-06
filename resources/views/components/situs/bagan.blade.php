{{--
  Bagan struktur organisasi. Panggilan teratas memakai `bagan` (akar = pimpinan); panggilan rekursif memakai
  `rel` (sub unit yang digambar sebagai rel menurun). Tiap simpul: nama, pejabat, foto, posisi (staf/lini/bawah), anak.
  Isi tiap kotak (jabatan, foto, pejabat) di x-situs.kotak-bagan.
  Gayanya di resources/css/situs.css bagian "Bagan struktur organisasi".
--}}
@props(['bagan' => null, 'rel' => null])

@if ($rel !== null)
  <ul class="anak">
    @foreach ($rel as $x)
      <li>
        <x-situs.kotak-bagan :simpul="$x" kelas="kecil" />
        @if (! empty($x['anak']))
          <x-situs.bagan :rel="$x['anak']" />
        @endif
      </li>
    @endforeach
  </ul>
@else
  @php
    // Unit langsung di bawah pimpinan: staf di samping batang, lini berjajar, bawah di ujung batang.
    $anak = collect($bagan['anak'] ?? [])->map(fn ($x) => [...$x, 'letak' => in_array($x['posisi'] ?? null, ['staf', 'bawah'], true) ? $x['posisi'] : 'lini']);
    $lini = $anak->where('letak', 'lini')->values();
    $susunan = $anak->where('letak', 'staf')->concat($lini)->concat($anak->where('letak', 'bawah'))->values();
  @endphp
  <div class="bagan" style="--kolom: {{ max($lini->count(), 1) }}">
    <x-situs.kotak-bagan :simpul="[...$bagan, 'nama' => filled($bagan['nama'] ?? null) ? $bagan['nama'] : 'Kepala Dinas']" kelas="utama" />
    @if ($susunan->isNotEmpty())
      <ul @class(['cabang', 'ada-bawah' => $susunan->last()['letak'] === 'bawah'])>
        @php $urutLini = 0; @endphp
        @foreach ($susunan as $x)
          @php $keLini = $x['letak'] === 'lini' ? $urutLini++ : null; @endphp
          <li @class([$x['letak'], 'awal' => $keLini === 0, 'akhir' => $keLini !== null && $keLini === $lini->count() - 1])>
            <x-situs.kotak-bagan :simpul="$x" kelas="tengah" />
            @if (! empty($x['anak']))
              <x-situs.bagan :rel="$x['anak']" />
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </div>
@endif
