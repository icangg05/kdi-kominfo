@use('App\Models\PemdiBerkas')
@use('App\Models\PemdiIndikator')
@use('App\Support\Situs')

<div>
  <x-situs.judul-halaman
    :judul="$indikator->nama"
    :remah="[['label' => 'PEMDI', 'href' => '/pemdi'], ['label' => 'Indikator ' . $indikator->nomor]]"
  >
    <dl class="mt-6 flex flex-wrap gap-2 text-sm">
      @foreach ([
        'Aspek' => "Aspek {$indikator->aspek?->nomor}: {$indikator->aspek?->nama}",
        'Bobot' => 'Bobot ' . PemdiIndikator::persen($indikator->bobot),
        'Jumlah berkas' => Situs::angka($tab['']['jumlah']) . ' berkas pendukung',
      ] as $label => $nilai)
        <div class="rounded border border-white/25 bg-white/10 px-3 py-1.5">
          <dt class="sr-only">{{ $label }}</dt>
          <dd>{{ $nilai }}</dd>
        </div>
      @endforeach
    </dl>
    <a href="/pemdi/kelola" wire:navigate class="mt-5 inline-flex items-center gap-2 rounded border border-white/40 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10 active:translate-y-px">
      <x-situs.ikon nama="pensil" class="size-4" />
      Kelola berkas OPD
    </a>
  </x-situs.judul-halaman>

  <div class="wadah scroll-mt-16 py-12" data-awal-daftar>
    @if ($indikator->keterangan)
      <p class="mb-10 max-w-[68ch] leading-relaxed whitespace-pre-line text-teks-lembut">{{ $indikator->keterangan }}</p>
    @endif

    {{-- Tab pakai wire:click supaya form yang sudah terisi tidak hilang; href tetap ada untuk tautan langsung ke ?tab=form. --}}
    <nav aria-label="Bagian halaman indikator" class="mb-8 flex gap-2">
      @foreach (['data' => ['label' => 'Data', 'ikon' => 'berkas', 'jumlah' => $tab['']['jumlah']], 'form' => ['label' => 'Form Unggah', 'ikon' => 'unggah', 'jumlah' => null]] as $kunci => $b)
        <a
          href="/pemdi/{{ $indikator->slug }}{{ $kunci === 'form' ? '?tab=form' : '' }}"
          wire:click.prevent="pilihBagian('{{ $kunci }}')"
          wire:key="bagian-{{ $kunci }}"
          @if ($bagianAktif === $kunci) aria-current="page" @endif
          @class([
            'inline-flex items-center gap-2 rounded border px-4 py-2 text-sm font-semibold transition',
            $bagianAktif === $kunci ? 'border-biru-600 bg-biru-600 text-white' : 'border-garis bg-white text-biru-800 hover:border-biru-300 hover:bg-langit dark:bg-malam-kartu dark:text-biru-100 dark:hover:border-biru-700',
          ])
        >
          <x-situs.ikon :nama="$b['ikon']" class="size-4" />
          {{ $b['label'] }}
          @if ($b['jumlah'] !== null)
            <span @class(['font-normal tabular-nums', $bagianAktif === $kunci ? 'text-biru-100' : 'text-teks-lembut'])>{{ Situs::angka($b['jumlah']) }}</span>
          @endif
        </a>
      @endforeach
    </nav>

    {{-- Form selalu terpasang dan hanya disembunyikan, supaya pilihan dan berkasnya tidak hilang saat menengok tab Data. --}}
    <div @class(['hidden' => $bagianAktif !== 'form'])>
      <livewire:pemdi.form-unggah :indikator="$indikator" :wire:key="'form-unggah-' . $indikator->id" />
    </div>

    @if ($bagianAktif === 'data')
      @if ($pesan)
        <p class="mb-6 flex items-start gap-3 rounded border border-toska/40 bg-toska/10 p-4 text-sm font-medium text-biru-950 dark:text-white" role="status">
          <x-situs.ikon nama="centang" class="mt-0.5 size-5 shrink-0" />
          {{ $pesan }}
        </p>
      @endif

      <div class="mb-8 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <h2 class="text-lg font-bold tracking-wide text-biru-950 uppercase lg:text-xl dark:text-white">Berkas Pendukung</h2>

        @if ($tab['']['jumlah'] > 0)
          <nav class="-mx-4 flex min-w-0 gap-2 overflow-x-auto px-4 pb-2 [scrollbar-width:thin] lg:mx-0 lg:px-0 lg:pb-0" aria-label="Jenis berkas">
            @foreach ($tab as $kunci => $t)
              <a
                href="/pemdi/{{ $indikator->slug }}{{ $kunci !== '' ? '?jenis=' . $kunci : '' }}"
                wire:click.prevent="pilihJenis('{{ $kunci }}')"
                wire:key="tab-{{ $kunci ?: 'semua' }}"
                @if ($jenisAktif === $kunci) aria-current="page" @endif
                @class([
                  'inline-flex shrink-0 items-center gap-2 rounded border px-4 py-1.5 text-sm whitespace-nowrap transition',
                  $jenisAktif === $kunci ? 'border-biru-600 bg-biru-600 font-semibold text-white' : 'border-biru-200 hover:bg-biru-50 dark:border-biru-800 dark:hover:bg-white/5',
                ])
              >
                @isset(PemdiBerkas::JENIS[$kunci])
                  <x-situs.ikon :nama="PemdiBerkas::JENIS[$kunci]['ikon']" class="size-4" />
                @endisset
                {{ $t['label'] }}
                <span @class(['tabular-nums', $jenisAktif === $kunci ? 'text-biru-100' : 'text-teks-lembut'])>{{ Situs::angka($t['jumlah']) }}</span>
              </a>
            @endforeach
          </nav>
        @endif
      </div>

      <div wire:loading.class="opacity-60" wire:target="pilihJenis, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($daftar->isNotEmpty())
          {{-- Kartu ringkas berbentuk baris: pratinjau di kiri (gambar kecil, atau ikon dan ekstensi), rincian dan tombol
               di kanan. Gambar dibuka di dialog (data-perbesar, situs.js); PDF dan video di tab baru; sisanya cukup diunduh. --}}
          <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3" data-perbesar>
            @foreach ($daftar as $b)
              @php $lihat = $b->urlLihat(); @endphp
              <li class="kartu-tipis flex overflow-hidden" wire:key="berkas-{{ $b->id }}">
                @if ($b->jenis === 'gambar')
                  <div class="relative min-h-24 w-24 shrink-0 overflow-hidden bg-biru-900 sm:w-28">
                    <img
                      src="{{ $lihat ?? Situs::GAMBAR_DEFAULT }}"
                      alt="{{ $b->judul }}"
                      data-judul="{{ $b->judul }}"
                      data-tanggal="{{ Situs::tanggal($b->created_at) }}"
                      loading="lazy"
                      onerror="{{ Situs::CADANGAN_GAMBAR }}"
                      tabindex="0"
                      class="absolute inset-0 size-full cursor-zoom-in object-cover transition duration-500 hover:scale-105 focus-visible:-outline-offset-2"
                    />
                  </div>
                @else
                  <div class="flex min-h-24 w-24 shrink-0 flex-col items-center justify-center gap-2 bg-langit text-biru-600 sm:w-28 dark:bg-biru-900/40 dark:text-biru-300" aria-hidden="true">
                    <x-situs.ikon :nama="PemdiBerkas::JENIS[$b->jenis]['ikon'] ?? 'berkas'" class="size-7" />
                    <span class="rounded bg-biru-600 px-1.5 py-0.5 text-[11px] leading-none font-bold tracking-wide text-white uppercase">{{ $b->ekstensi() ?: 'Berkas' }}</span>
                  </div>
                @endif

                <div class="flex min-w-0 flex-1 flex-col p-3 sm:p-4">
                  <h3 class="line-clamp-2 text-sm leading-snug font-semibold text-biru-950 dark:text-white" title="{{ $b->judul }}">{{ $b->judul }}</h3>
                  <p class="mt-1 text-xs text-teks-lembut">
                    <span class="uppercase">{{ $b->ekstensi() ?: 'Berkas' }}</span> · {{ Situs::ukuran($b->ukuran) }} · {{ Situs::tanggal($b->created_at) }}
                  </p>
                  @if ($b->opd)
                    <p class="mt-0.5 truncate text-xs font-medium text-biru-700 dark:text-biru-300" title="{{ $b->opd->nama }}">{{ $b->opd->nama }}</p>
                  @endif
                  <div class="mt-auto flex flex-wrap gap-2 pt-3">
                    <a href="{{ $b->urlUnduh() }}" class="inline-flex items-center gap-1.5 rounded bg-biru-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-biru-700">
                      <x-situs.ikon nama="unduh" class="size-3.5" />
                      Unduh
                    </a>
                    @if ($lihat && $b->jenis !== 'gambar')
                      <a href="{{ $lihat }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded border border-biru-200 px-3 py-1.5 text-xs font-semibold text-biru-700 transition hover:bg-biru-50 dark:border-biru-800 dark:text-biru-200 dark:hover:bg-white/5">
                        <x-situs.ikon nama="mata" class="size-3.5" />
                        Lihat
                      </a>
                    @endif
                  </div>
                </div>
              </li>
            @endforeach
          </ul>
          {{ $daftar->links('livewire.paginasi') }}
        @else
          <x-situs.kosong :pesan="$jenisAktif !== '' ? 'Belum ada berkas ' . strtolower($tab[$jenisAktif]['label']) . ' untuk indikator ini.' : 'Belum ada berkas pendukung untuk indikator ini.'" />
        @endif
      </div>
    @endif

    <nav class="mt-14 grid gap-4 border-t border-garis pt-8 sm:grid-cols-2" aria-label="Indikator lain">
      @if ($sebelum)
        <a href="/pemdi/{{ $sebelum->slug }}" wire:navigate.hover class="kartu-tipis group flex items-center gap-4 p-4">
          <span class="flex size-9 shrink-0 items-center justify-center rounded border border-biru-300 text-biru-600 transition group-hover:border-biru-600 group-hover:bg-biru-600 group-hover:text-white dark:border-biru-700 dark:text-biru-300">
            <x-situs.ikon nama="panah-kiri" class="size-4" />
          </span>
          <span class="min-w-0">
            <span class="block text-xs text-teks-lembut">Indikator {{ $sebelum->nomor }}</span>
            <span class="line-clamp-2 text-sm leading-snug font-semibold text-biru-950 dark:text-white">{{ $sebelum->nama }}</span>
          </span>
        </a>
      @endif
      @if ($sesudah)
        <a href="/pemdi/{{ $sesudah->slug }}" wire:navigate.hover class="kartu-tipis group flex items-center justify-end gap-4 p-4 text-right sm:col-start-2">
          <span class="min-w-0">
            <span class="block text-xs text-teks-lembut">Indikator {{ $sesudah->nomor }}</span>
            <span class="line-clamp-2 text-sm leading-snug font-semibold text-biru-950 dark:text-white">{{ $sesudah->nama }}</span>
          </span>
          <span class="flex size-9 shrink-0 items-center justify-center rounded border border-biru-300 text-biru-600 transition group-hover:border-biru-600 group-hover:bg-biru-600 group-hover:text-white dark:border-biru-700 dark:text-biru-300">
            <x-situs.ikon nama="panah-kanan" class="size-4" />
          </span>
        </a>
      @endif
    </nav>

    <a href="/pemdi#indikator" wire:navigate class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-biru-600 hover:underline dark:text-biru-300">
      <x-situs.ikon nama="panah-kiri" class="size-4" />
      Kembali ke daftar indikator
    </a>
  </div>

  <x-situs.dialog-gambar />
</div>
