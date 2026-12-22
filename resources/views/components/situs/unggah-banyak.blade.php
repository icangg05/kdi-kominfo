{{--
  Unggahan banyak berkas untuk formulir Livewire, dengan bidang seret-lepas seperti x-situs.unggah. Bedanya, berkas
  dikirim satu per satu lewat $wire.$uploadMultiple, bukan wire:model pada input multiple: wire:model mengirim semuanya
  dalam satu POST, yang ditolak post_max_size (docker/php/upload.ini) walau tiap berkasnya di bawah batas.
  Event livewire-upload-start/finish dikirim manual sekali per antrean; tombol kirim mendengarnya untuk menahan pengiriman.
  `berkas` = daftar TemporaryUploadedFile yang sudah terunggah; galat tiap butir ada di kunci "{model}.{indeks}".
--}}
@props(['model', 'label', 'berkas' => [], 'jenis' => [], 'bantuan' => null, 'maksMb' => 10])
@use('App\Support\Situs')
@php
  $id = 'unggah-' . $model;
  $galat = $errors->has($model);
  $accept = collect($jenis)->map(fn ($e) => ".{$e}")->implode(',');
@endphp

<div {{ $attributes->class(['min-w-0']) }}
  x-data="{
    antre: 0,
    kemajuan: 0,
    kebesaran: [],
    tanda(peristiwa) { $dispatch('livewire-upload-' + peristiwa, { id: $wire.$id, property: @js($model) }) },
    selesai() { if (--this.antre === 0) this.tanda('finish') },
    kirim(daftar) {
      const maks = {{ $maksMb }} * 1024 * 1024;
      this.kebesaran = daftar.filter((b) => b.size > maks).map((b) => b.name);

      for (const b of daftar.filter((b) => b.size <= maks)) {
        if (this.antre++ === 0) this.tanda('start');
        $wire.$uploadMultiple(@js($model), [b], () => this.selesai(), () => this.selesai(), (e) => this.kemajuan = e.detail.progress, () => this.selesai());
      }
    },
  }"
>
  <p id="{{ $id }}-label" class="mb-1.5 block text-sm font-semibold text-biru-950 dark:text-white">
    {{ $label }}
    <span class="text-darurat dark:text-[#ff8a80]" aria-hidden="true">*</span>
  </p>

  @if ($berkas)
    <ul class="mb-3 space-y-2">
      @foreach ($berkas as $i => $b)
        @php $galatButir = $errors->first("{$model}.{$i}"); @endphp
        <li wire:key="{{ $id }}-{{ $b->getFilename() }}" @class([
          'flex items-center gap-3 rounded border p-3',
          $galatButir ? 'border-darurat/60 bg-darurat/5' : 'border-biru-200 bg-langit dark:border-biru-800',
        ])>
          <span class="flex h-11 w-9 shrink-0 items-center justify-center rounded bg-biru-600 text-[10px] font-bold text-white uppercase">{{ $b->getClientOriginalExtension() }}</span>
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-biru-950 dark:text-white">{{ $b->getClientOriginalName() }}</p>
            @if ($galatButir)
              <p class="text-xs font-medium text-darurat dark:text-[#ff8a80]">{{ $galatButir }}</p>
            @else
              <p class="text-xs text-teks-lembut">{{ Situs::ukuran($b->getSize()) }} · siap dikirim</p>
            @endif
          </div>
          <button type="button" x-on:click="$wire.$removeUpload(@js($model), @js($b->getFilename()))" class="flex size-9 shrink-0 items-center justify-center rounded text-teks-lembut transition hover:bg-white hover:text-darurat dark:hover:bg-white/10" aria-label="Hapus {{ $b->getClientOriginalName() }}">
            <x-situs.ikon nama="silang" class="size-4" />
          </button>
        </li>
      @endforeach
    </ul>
  @endif

  <div @class([
    'group relative flex flex-col items-center justify-center gap-2 rounded border-2 border-dashed px-4 py-7 text-center transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-biru-300',
    $galat ? 'border-darurat/60 bg-darurat/5' : 'border-biru-200 bg-biru-50/40 hover:border-biru-400 hover:bg-langit dark:border-biru-800 dark:bg-white/5 dark:hover:border-biru-600',
  ])>
    <input
      id="{{ $id }}"
      type="file"
      multiple
      accept="{{ $accept }}"
      x-on:change="kirim([...$event.target.files]); $event.target.value = ''"
      aria-labelledby="{{ $id }}-label"
      aria-describedby="{{ $id }}-bantuan"
      aria-required="true"
      @if ($galat) aria-invalid="true" @endif
      class="absolute inset-0 size-full cursor-pointer opacity-0"
    />
    <span class="flex size-11 items-center justify-center rounded bg-white text-biru-600 shadow-sm transition group-hover:-translate-y-0.5 dark:bg-biru-900 dark:text-biru-300">
      <x-situs.ikon nama="unggah" class="size-5" />
    </span>
    <p class="text-sm text-teks">
      <span class="font-semibold text-biru-600 dark:text-biru-300">{{ $berkas ? 'Tambah berkas' : 'Pilih berkas' }}</span> atau seret ke sini
    </p>
    <p id="{{ $id }}-bantuan" class="text-xs text-teks-lembut">{{ $bantuan ? $bantuan . ' ' : '' }}Maksimal {{ $maksMb }} MB per berkas.</p>

    <div x-show="antre > 0" x-cloak class="absolute inset-x-4 bottom-3 rounded bg-white/90 p-1 dark:bg-malam-kartu/90">
      <div class="h-1.5 overflow-hidden rounded bg-biru-100 dark:bg-biru-900">
        <div class="h-full bg-biru-600 transition-[width]" x-bind:style="`width: ${kemajuan}%`"></div>
      </div>
      <p class="mt-1 text-xs text-teks-lembut" aria-live="polite">Mengunggah <span x-text="antre"></span> berkas, <span x-text="kemajuan"></span>%</p>
    </div>
  </div>

  <p x-show="kebesaran.length" x-cloak class="mt-1.5 text-sm font-medium text-darurat dark:text-[#ff8a80]" x-text="`${kebesaran.join(', ')} melebihi {{ $maksMb }} MB, tidak diunggah.`"></p>

  @error($model)
    <p class="mt-1.5 flex items-start gap-1.5 text-sm font-medium text-darurat dark:text-[#ff8a80]">
      <x-situs.ikon nama="peringatan" class="mt-0.5 size-4 shrink-0" />
      {{ $message }}
    </p>
  @enderror
</div>
