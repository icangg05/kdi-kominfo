@use('App\Livewire\Pemdi\FormUnggah')
@use('App\Models\PemdiBerkas')
@php
  $langkah = ['Pilih OPD Anda', 'Ketik kode OPD', 'Pilih berkas, lalu kirim'];
@endphp

<section id="form-unggah" aria-labelledby="judul-unggah">
  <div class="bayangan-kartu overflow-hidden rounded border border-garis bg-white dark:bg-malam-kartu">
    {{-- grid-cols-1 = minmax(0, 1fr): tanpa kolom eksplisit, nama berkas panjang melebarkan kolom di ponsel. --}}
    <div class="grid grid-cols-1 lg:grid-cols-[20rem_minmax(0,1fr)] xl:grid-cols-[22rem_minmax(0,1fr)]">
      <div class="motif-komdigi bg-biru-900 p-7 text-white lg:p-8">
        <p class="text-xs font-bold tracking-wide text-biru-300 uppercase">Unggah berkas OPD</p>
        <h2 id="judul-unggah" class="mt-2 text-2xl leading-tight font-bold text-balance">Indikator {{ $indikator->nomor }}</h2>
        <p class="mt-3 text-sm leading-relaxed text-biru-100">
          Berkas yang Anda kirim langsung tampil di tab Data bersama nama OPD Anda. Kode OPD diberikan oleh Diskominfo;
          jangan dibagikan ke luar OPD Anda.
        </p>

        <ol class="mt-7 space-y-3 text-sm">
          @foreach ($langkah as $i => $l)
            <li class="flex items-center gap-3">
              <span class="flex size-7 shrink-0 items-center justify-center rounded bg-white/15 text-xs font-bold tabular-nums">{{ $i + 1 }}</span>
              {{ $l }}
            </li>
          @endforeach
        </ol>
      </div>

      <div class="p-6 sm:p-8 lg:p-10">
        @if ($daftarOpd->isEmpty())
          <x-situs.kosong pesan="Daftar OPD belum tersedia. Hubungi Diskominfo Kota Kendari." />
        @else
          <form wire:submit="kirim" novalidate class="space-y-5">
            @if ($errors->any())
              <div class="flex items-start gap-3 rounded border border-darurat/30 bg-darurat/5 p-4 text-sm text-darurat dark:text-[#ff8a80]" role="alert">
                <x-situs.ikon nama="peringatan" class="mt-0.5 size-5 shrink-0" />
                <p>Ada {{ $errors->count() }} isian yang perlu diperbaiki. Periksa bagian yang ditandai merah.</p>
              </div>
            @endif

            <p class="text-xs text-teks-lembut">Isian bertanda <span class="text-darurat dark:text-[#ff8a80]">*</span> wajib diisi.</p>

            @include('livewire.pemdi.isian-opd')

            <x-situs.unggah-banyak
              model="berkas"
              label="Berkas pendukung"
              :berkas="$berkas"
              :jenis="PemdiBerkas::ekstensiDiterima()"
              :bantuan="'Dokumen, gambar, video, atau arsip (ZIP, RAR, 7Z), paling banyak ' . FormUnggah::MAKS_BERKAS . ' berkas sekali kirim.'"
              :maks-mb="config('app.upload.file_maks_kb') / 1024"
            />

            <div class="flex flex-col gap-3 border-t border-garis pt-6 sm:flex-row sm:items-center sm:justify-between">
              <p class="text-xs leading-relaxed text-teks-lembut">Salah kirim? <a href="/pemdi/kelola" wire:navigate class="font-semibold text-biru-600 hover:underline dark:text-biru-300">Kelola berkas OPD Anda</a>.</p>
              {{-- Antrean unggah dipantau Alpine, bukan wire:loading: tiap berkas yang selesai memicu render ulang, yang membuang
                   atribut disabled padahal berkas berikutnya masih berjalan. wire:ignore menjaga tombol dari render ulang itu. --}}
              <button
                type="submit"
                wire:ignore
                x-data="{ mengunggah: false }"
                x-on:livewire-upload-start.window="mengunggah = true"
                x-on:livewire-upload-finish.window="mengunggah = false"
                x-bind:disabled="mengunggah"
                wire:loading.attr="disabled"
                wire:target="kirim"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded bg-biru-600 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-biru-700 active:translate-y-px disabled:cursor-wait disabled:opacity-60"
              >
                {{-- Anak langsung tombol: wire:loading.remove meninggalkan display inline-block, dan wire:ignore mencegah
                     render ulang membersihkannya, jadi span pembungkus ikon + teks akan menumpuk sesudah pengiriman pertama. --}}
                <span wire:loading.remove wire:target="kirim"><x-situs.ikon nama="unggah" class="size-4" /></span>
                <span wire:loading.remove wire:target="kirim">Kirim berkas</span>
                <span wire:loading wire:target="kirim">Mengirim…</span>
              </button>
            </div>
          </form>
        @endif
      </div>
    </div>
  </div>
</section>
