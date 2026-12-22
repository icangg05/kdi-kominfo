{{--
  Satu isian formulir Livewire: label, kontrol, teks bantuan, dan pesan galat dari validasi.
  `model` = properti Livewire (mis. "email" atau "rincian.subdomain"); disinkronkan saat kontrol ditinggalkan
  (wire:model.blur) supaya galat muncul per isian tanpa menunggu tombol kirim.
  `jenis`: text, email, tel, date, number, textarea, select, subdomain (teks berakhiran .kendarikota.go.id),
  select-cari (pilihan panjang yang disaring dengan mengetik; `pilihan` tanpa baris kosong, `placeholder` jadi petunjuknya).
  `angka` = hanya angka (NIK, NIP, nomor HP): papan ketik angka, dan huruf/spasi/tanda yang diketik atau ditempel
  langsung dibuang oleh situs.js ([data-angka]). `digit` = jumlah angka yang pasti (NIK 16, NIP 18), `maks` = batas atas.
  `autocapitalize` = huruf besar otomatis di papan ketik ponsel: "words" untuk nama, "sentences" untuk kalimat.
--}}
@props([
  'model',
  'label',
  'jenis' => 'text',
  'wajib' => true,
  'bantuan' => null,
  'placeholder' => null,
  'pilihan' => [],
  'autocomplete' => null,
  'angka' => false,
  'digit' => null,
  'maks' => null,
  'autocapitalize' => null,
])
@php
  $id = 'isian-' . str_replace('.', '-', $model);
  $galat = $errors->has($model);
  $kontrol = 'w-full rounded border bg-white px-4 py-2.5 text-sm text-teks outline-none transition placeholder:text-teks-lembut/70 focus:ring-2 dark:bg-malam-kartu '
    . ($galat
      ? 'border-darurat focus:border-darurat focus:ring-darurat/25'
      : 'border-biru-200 focus:border-biru-500 focus:ring-biru-200 dark:border-biru-800 dark:focus:ring-biru-800');
  $terkait = trim(($bantuan ? "{$id}-bantuan " : '') . ($galat ? "{$id}-galat" : ''));
  $polaAngka = $digit ? '[0-9]{' . $digit . '}' : '[0-9]*';
@endphp

<div {{ $attributes->class(['min-w-0']) }}>
  <label for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-biru-950 dark:text-white">
    {{ $label }}
    @if ($wajib)
      <span class="text-darurat dark:text-[#ff8a80]" aria-hidden="true">*</span>
    @else
      <span class="font-normal text-teks-lembut">(opsional)</span>
    @endif
  </label>

  @if ($jenis === 'textarea')
    <textarea id="{{ $id }}" wire:model.blur="{{ $model }}" rows="4" placeholder="{{ $placeholder }}" @if ($autocapitalize) autocapitalize="{{ $autocapitalize }}" @endif @if ($wajib) required @endif @if ($terkait) aria-describedby="{{ $terkait }}" @endif @if ($galat) aria-invalid="true" @endif class="{{ $kontrol }} resize-y leading-relaxed"></textarea>
  @elseif ($jenis === 'select')
    <select id="{{ $id }}" wire:model.live="{{ $model }}" @if ($wajib) required @endif @if ($terkait) aria-describedby="{{ $terkait }}" @endif @if ($galat) aria-invalid="true" @endif class="{{ $kontrol }}">
      @foreach ($pilihan as $nilai => $teks)
        <option value="{{ $nilai }}">{{ $teks }}</option>
      @endforeach
    </select>
  @elseif ($jenis === 'select-cari')
    @php $opsi = collect($pilihan)->map(fn ($nama, $nilai) => ['id' => (string) $nilai, 'nama' => $nama])->values(); @endphp
    {{-- Combobox ARIA: ketik untuk menyaring, panah atas/bawah dan Enter untuk memilih, Escape untuk batal. Daftar digambar
         Alpine di dalam wire:ignore, karena render ulang Livewire membuang butir x-for yang tidak ada di HTML server. --}}
    <div
      class="relative"
      x-data="{
        daftar: @js($opsi),
        nilai: '',
        kata: '',
        buka: false,
        aktif: 0,
        init() {
          this.nilai = String($wire.get(@js($model)) ?? '');
          this.kata = this.terpilih?.nama ?? '';
        },
        get terpilih() { return this.daftar.find((o) => o.id === this.nilai) },
        get hasil() {
          if (this.kata === this.terpilih?.nama) return this.daftar;
          const cari = this.kata.toLowerCase().split(/\s+/).filter(Boolean);
          return this.daftar.filter((o) => cari.every((k) => o.nama.toLowerCase().includes(k)));
        },
        // Di ponsel keyboard menutup separuh layar: isian dinaikkan ke dekat atas supaya daftarnya tetap terlihat.
        naikkan(isian) {
          if (window.matchMedia('(max-width: 639px)').matches) isian.scrollIntoView({ block: 'start' });
        },
        tampil(indeks) {
          this.aktif = indeks;
          this.buka = true;
          this.$nextTick(() => document.getElementById(`{{ $id }}-${indeks}`)?.scrollIntoView({ block: 'nearest' }));
        },
        gerak(arah) {
          if (! this.buka) return this.tampil(Math.max(this.hasil.indexOf(this.terpilih), 0));
          if (this.hasil.length) this.tampil((this.aktif + arah + this.hasil.length) % this.hasil.length);
        },
        pilih(o) {
          this.nilai = o?.id ?? '';
          this.kata = o?.nama ?? '';
          this.buka = false;
          $wire.set(@js($model), this.nilai);
        },
        tutup() {
          this.buka = false;
          if (this.kata.trim() === '' && this.nilai !== '') this.pilih(null);
          else this.kata = this.terpilih?.nama ?? '';
        },
      }"
    >
      <input
        id="{{ $id }}"
        type="text"
        role="combobox"
        aria-autocomplete="list"
        aria-controls="{{ $id }}-daftar"
        aria-expanded="false"
        autocomplete="off"
        spellcheck="false"
        placeholder="{{ $placeholder }}"
        x-model="kata"
        x-bind:aria-expanded="buka ? 'true' : 'false'"
        x-bind:aria-activedescendant="buka && hasil.length ? `{{ $id }}-${aktif}` : null"
        x-on:click="tampil(Math.max(hasil.indexOf(terpilih), 0)); $el.select(); naikkan($el)"
        x-on:input="tampil(0)"
        x-on:blur="tutup()"
        x-on:keydown.arrow-down.prevent="gerak(1)"
        x-on:keydown.arrow-up.prevent="gerak(-1)"
        x-on:keydown.enter="if (buka) { $event.preventDefault(); if (hasil[aktif]) pilih(hasil[aktif]) }"
        x-on:keydown.escape="tutup()"
        @if ($wajib) aria-required="true" @endif
        @if ($terkait) aria-describedby="{{ $terkait }}" @endif
        @if ($galat) aria-invalid="true" @endif
        class="{{ $kontrol }} scroll-mt-28 pr-10"
      />
      <x-situs.ikon nama="cari" class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-teks-lembut" />

      <ul
        id="{{ $id }}-daftar"
        role="listbox"
        aria-label="{{ $label }}"
        wire:ignore
        x-show="buka"
        x-cloak
        x-on:mousedown.prevent
        class="absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-y-auto rounded border border-garis bg-white py-1.5 text-sm shadow-[0_18px_40px_-16px_rgba(7,31,61,0.35)] dark:bg-malam-kartu"
      >
        <template x-for="(o, i) in hasil" :key="o.id">
          <li
            role="option"
            x-bind:id="`{{ $id }}-${i}`"
            x-bind:aria-selected="o.id === nilai ? 'true' : 'false'"
            x-on:click="pilih(o)"
            x-on:mousemove="aktif = i"
            x-bind:class="i === aktif ? 'bg-langit text-biru-700 dark:bg-white/10 dark:text-white' : 'text-teks'"
            class="flex cursor-pointer items-center justify-between gap-3 px-4 py-2"
          >
            <span x-text="o.nama"></span>
            <x-situs.ikon nama="centang" class="size-4 shrink-0" x-show="o.id === nilai" />
          </li>
        </template>
        <li x-show="! hasil.length" role="option" aria-disabled="true" class="px-4 py-2 text-teks-lembut">Tidak ditemukan.</li>
      </ul>
    </div>
  @elseif ($jenis === 'subdomain')
    <div @class(['flex overflow-hidden rounded border transition focus-within:ring-2', $galat ? 'border-darurat focus-within:ring-darurat/25' : 'border-biru-200 focus-within:border-biru-500 focus-within:ring-biru-200 dark:border-biru-800 dark:focus-within:ring-biru-800'])>
      <input id="{{ $id }}" type="text" wire:model.blur="{{ $model }}" placeholder="{{ $placeholder }}" autocomplete="off" autocapitalize="none" spellcheck="false" @if ($wajib) required @endif @if ($terkait) aria-describedby="{{ $terkait }}" @endif @if ($galat) aria-invalid="true" @endif class="min-w-0 flex-1 bg-white px-4 py-2.5 text-sm text-teks outline-none placeholder:text-teks-lembut/70 dark:bg-malam-kartu" />
      <span class="flex items-center border-l border-biru-200 bg-langit px-3 text-sm whitespace-nowrap text-teks-lembut dark:border-biru-800">.kendarikota.go.id</span>
    </div>
  @else
    <input
      id="{{ $id }}"
      type="{{ $jenis }}"
      wire:model.blur="{{ $model }}"
      placeholder="{{ $placeholder }}"
      @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
      @if ($jenis === 'number') min="1" inputmode="numeric" @elseif ($angka) inputmode="numeric" pattern="{{ $polaAngka }}" data-angka @endif
      @if ($digit) minlength="{{ $digit }}" maxlength="{{ $digit }}" @elseif ($maks) maxlength="{{ $maks }}" @endif
      @if ($autocapitalize) autocapitalize="{{ $autocapitalize }}" @endif
      @if ($jenis === 'date') max="{{ now()->toDateString() }}" @endif
      @if ($wajib) required @endif
      @if ($terkait) aria-describedby="{{ $terkait }}" @endif
      @if ($galat) aria-invalid="true" @endif
      class="{{ $kontrol }}"
    />
  @endif

  @if ($bantuan)
    <p id="{{ $id }}-bantuan" class="mt-1.5 text-xs text-teks-lembut">{{ $bantuan }}</p>
  @endif
  @error($model)
    <p id="{{ $id }}-galat" class="mt-1.5 flex items-start gap-1.5 text-sm font-medium text-darurat dark:text-[#ff8a80]">
      <x-situs.ikon nama="peringatan" class="mt-0.5 size-4 shrink-0" />
      {{ $message }}
    </p>
  @enderror
</div>
