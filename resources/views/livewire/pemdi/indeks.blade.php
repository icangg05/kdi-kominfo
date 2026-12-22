@use('App\Models\PemdiIndikator')
@use('App\Support\Konten')
@use('App\Support\Situs')
@php
  $isi = Konten::PEMDI;
  // Kolom tabel indikator: No., Indikator, Berkas (sm ke atas), Bobot. Dipakai kepala, baris, dan total supaya sejajar.
  $kolom = 'grid grid-cols-[2.5rem_minmax(0,1fr)_3.25rem] sm:grid-cols-[3.5rem_minmax(0,1fr)_8.5rem_4.5rem]';
@endphp

<div>
  <x-situs.judul-halaman
    judul="Pemerintahan Digital (PEMDI)"
    keterangan="Aspek, indikator, dan bobot penilaian Indeks PEMDI. Setiap indikator memuat berkas pendukung yang dapat dilihat dan diunduh, dan OPD mengunggah berkasnya langsung dari halaman indikator."
    :remah="[['label' => 'PEMDI']]"
  >
    <div class="mt-7 flex flex-wrap gap-3">
      <a href="#indikator" class="inline-flex items-center gap-2 rounded bg-white px-5 py-3 text-sm font-semibold text-biru-800 transition hover:bg-biru-50 active:translate-y-px">
        <x-situs.ikon nama="panah-kanan" class="size-4 rotate-90" />
        Lihat indikator penilaian
      </a>
      <a href="/pemdi/kelola" wire:navigate class="inline-flex items-center gap-2 rounded border border-white/40 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10 active:translate-y-px">
        <x-situs.ikon nama="pensil" class="size-4" />
        Kelola berkas OPD
      </a>
    </div>
  </x-situs.judul-halaman>

  <div class="wadah py-12 lg:py-16">
    <section class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-16" aria-labelledby="judul-tentang">
      <div>
        <x-situs.judul-bagian id="judul-tentang" judul="Tentang PEMDI" />
        <div class="max-w-[68ch] space-y-4 leading-relaxed text-teks-lembut">
          @foreach ($isi['paragraf'] as $p)
            <p>{{ $p }}</p>
          @endforeach
        </div>
      </div>

      <aside class="flex flex-col rounded bg-toska p-6 text-white lg:p-8" aria-label="Ringkasan Indeks PEMDI">
        <p class="text-sm font-semibold">Indikator penilaian</p>
        <p class="mt-2 text-6xl leading-none font-bold tracking-tight tabular-nums lg:text-7xl">{{ $total['indikator'] }}</p>
        <p class="mt-3 text-sm">dalam {{ $aspek->count() }} aspek penilaian Indeks PEMDI</p>
        <dl class="mt-8 divide-y divide-white/20 border-t border-white/20 text-sm lg:mt-auto">
          <div class="flex items-baseline justify-between gap-4 py-3">
            <dt>Total bobot</dt>
            <dd class="text-xl font-bold tabular-nums">{{ PemdiIndikator::persen($total['bobot']) }}</dd>
          </div>
          <div class="flex items-baseline justify-between gap-4 py-3">
            <dt>Berkas pendukung</dt>
            <dd class="text-xl font-bold tabular-nums">{{ Situs::angka($total['berkas']) }}</dd>
          </div>
          <div class="pt-3">
            <dt class="sr-only">Dasar hukum</dt>
            <dd>Mengacu pada {{ $isi['rujukan'] }}.</dd>
          </div>
        </dl>
      </aside>
    </section>

    <section class="mt-16" aria-labelledby="judul-pelaksanaan">
      <x-situs.judul-bagian
        id="judul-pelaksanaan"
        judul="Pelaksanaan PEMDI Tahun {{ $isi['tahun'] }}"
        keterangan="Secara umum, berikut poin-poin ringkas mengenai pelaksanaan PEMDI pada tahun {{ $isi['tahun'] }}."
      />
      <ul class="grid gap-5 md:grid-cols-2">
        @foreach ($isi['poin'] as $p)
          <li class="bayangan-kartu flex gap-4 rounded border border-garis bg-white p-5 sm:p-6 dark:bg-malam-kartu">
            <span class="flex size-11 shrink-0 items-center justify-center rounded bg-biru-50 text-biru-600 dark:bg-biru-900 dark:text-biru-300">
              <x-situs.ikon :nama="$p['ikon']" class="size-6" />
            </span>
            <div>
              <h3 class="leading-snug font-bold text-biru-900 dark:text-white">{{ $p['judul'] }}</h3>
              <p class="mt-2 text-sm leading-relaxed text-teks-lembut">{{ $p['isi'] }}</p>
            </div>
          </li>
        @endforeach
      </ul>
    </section>

    <section id="indikator" class="mt-16 scroll-mt-20" aria-labelledby="judul-indikator">
      <x-situs.judul-bagian
        id="judul-indikator"
        judul="Aspek dan Indikator Penilaian"
        keterangan="Pilih indikator untuk melihat berkas pendukungnya atau mengunggah berkas OPD Anda."
      />

      @if ($aspek->isNotEmpty())
        {{-- Daftar tautan berkelompok, bukan <table>: setiap baris harus bisa diklik utuh, dan <tr> tidak bisa
             dijadikan tautan. Kepala kolom hanya visual; tiap baris sudah menyebut isinya untuk pembaca layar. --}}
        <div class="bayangan-kartu overflow-hidden rounded border border-garis bg-white dark:bg-malam-kartu">
          <div class="{{ $kolom }} bg-biru-900 py-2.5 text-xs font-semibold tracking-wide text-white uppercase" aria-hidden="true">
            <span class="pl-3 sm:pl-5">No.</span>
            <span class="pr-3">Indikator</span>
            <span class="hidden pr-3 text-right sm:block">Berkas</span>
            <span class="pr-3 text-right sm:pr-5">Bobot</span>
          </div>

          @foreach ($aspek as $a)
            <section aria-labelledby="aspek-{{ $a->nomor }}" wire:key="aspek-{{ $a->id }}">
              <h3 id="aspek-{{ $a->nomor }}" @class(['flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5 bg-langit px-3 py-2 sm:px-5', 'border-t border-garis' => ! $loop->first])>
                <span class="text-xs font-bold tracking-wide text-biru-600 uppercase dark:text-biru-300">Aspek {{ $a->nomor }}</span>
                <span class="text-sm font-bold text-biru-950 dark:text-white">{{ $a->nama }}</span>
                <span class="ml-auto text-xs font-semibold text-teks-lembut tabular-nums">Bobot aspek {{ PemdiIndikator::persen($a->indikator->sum('bobot')) }}</span>
              </h3>

              <ol>
                @foreach ($a->indikator as $i)
                  @php $berkas = $i->berkas_count ? Situs::angka($i->berkas_count) . ' berkas' : 'Belum ada berkas'; @endphp
                  <li class="border-t border-garis" wire:key="indikator-{{ $i->id }}">
                    <a href="/pemdi/{{ $i->slug }}" wire:navigate.hover class="{{ $kolom }} group items-baseline py-2.5 text-sm transition-colors hover:bg-biru-50/70 focus-visible:-outline-offset-2 dark:hover:bg-white/5">
                      <span class="pl-3 font-bold text-biru-700 tabular-nums sm:pl-5 dark:text-biru-300"><span class="sr-only">Indikator </span>{{ $i->nomor }}.</span>
                      <span class="pr-3 leading-snug">
                        <span class="text-biru-950 transition-colors group-hover:text-biru-600 dark:text-white dark:group-hover:text-biru-300">{{ $i->nama }}</span>
                        {{-- Di ponsel kolom Berkas disembunyikan; jumlahnya menyambung nama, hanya bila ada. --}}
                        @if ($i->berkas_count)
                          <span class="text-xs whitespace-nowrap text-teks-lembut sm:hidden">· {{ $berkas }}</span>
                        @endif
                      </span>
                      <span class="hidden items-center justify-end gap-1.5 pr-3 text-xs whitespace-nowrap text-teks-lembut sm:flex">
                        <span class="sr-only">, </span>{{ $berkas }}
                        <x-situs.ikon nama="panah-kanan" class="size-3.5 shrink-0 text-biru-400 transition group-hover:translate-x-0.5 group-hover:text-biru-600" />
                      </span>
                      <span class="pr-3 text-right font-bold text-biru-950 tabular-nums sm:pr-5 dark:text-white"><span class="sr-only">, bobot </span>{{ PemdiIndikator::persen($i->bobot) }}</span>
                    </a>
                  </li>
                @endforeach
              </ol>
            </section>
          @endforeach

          <p class="{{ $kolom }} border-t-2 border-biru-900 py-2.5 text-sm font-bold text-biru-950 dark:border-biru-700 dark:text-white">
            <span aria-hidden="true"></span>
            <span class="pr-3">Total bobot</span>
            <span class="hidden sm:block" aria-hidden="true"></span>
            <span class="pr-3 text-right tabular-nums sm:pr-5">{{ PemdiIndikator::persen($total['bobot']) }}</span>
          </p>
        </div>
      @else
        <x-situs.kosong pesan="Indikator penilaian belum diisi." />
      @endif
    </section>
  </div>
</div>
