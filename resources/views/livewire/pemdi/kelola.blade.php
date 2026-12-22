@use('App\Models\PemdiBerkas')
@use('App\Support\AksesOpd')
@use('App\Support\Situs')
@php
  $langkah = ['Pilih OPD Anda', 'Ketik kode OPD', 'Ubah judul, ganti, atau hapus berkas'];
  $sekunder = 'inline-flex items-center gap-1.5 rounded border border-biru-200 px-3 py-1.5 text-xs font-semibold text-biru-700 transition hover:bg-biru-50 dark:border-biru-800 dark:text-biru-200 dark:hover:bg-white/5';
  $utama = 'inline-flex items-center gap-1.5 rounded bg-biru-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-biru-700 disabled:cursor-wait disabled:opacity-60';
@endphp

<div>
  <x-situs.judul-halaman
    judul="Kelola Berkas OPD"
    keterangan="Ubah judul, ganti, atau hapus berkas PEMDI yang sudah dikirim OPD Anda, cukup dengan kode OPD."
    :remah="[['label' => 'PEMDI', 'href' => '/pemdi'], ['label' => 'Kelola Berkas']]"
  />

  <div class="wadah py-12">
    @if ($pesan)
      <p class="mb-6 flex items-start gap-3 rounded border border-toska/40 bg-toska/10 p-4 text-sm font-medium text-biru-950 dark:text-white" role="status">
        <x-situs.ikon nama="centang" class="mt-0.5 size-5 shrink-0" />
        {{ $pesan }}
      </p>
    @endif

    @if ($opd)
      <div wire:key="kelola-terbuka">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div class="min-w-0">
            <p class="text-xs font-bold tracking-wide text-biru-600 uppercase dark:text-biru-300">Berkas OPD</p>
            <h2 class="mt-1 text-xl leading-tight font-bold text-biru-950 lg:text-2xl dark:text-white">{{ $opd->nama }}</h2>
            <p class="mt-1 text-sm text-teks-lembut">Akses berakhir otomatis sesudah {{ AksesOpd::MENIT_SESI }} menit tidak aktif.</p>
          </div>
          <button type="button" wire:click="keluar" class="{{ $sekunder }} shrink-0 self-start sm:self-auto">
            <x-situs.ikon nama="keluar" class="size-4" />
            Keluar
          </button>
        </div>

        @forelse ($daftar as $kelompok)
          @php $indikator = $kelompok->first()->indikator; @endphp
          <section class="mb-8" wire:key="indikator-{{ $indikator->id }}" aria-labelledby="indikator-{{ $indikator->id }}">
            <h3 id="indikator-{{ $indikator->id }}" class="mb-3 text-sm font-bold text-biru-950 dark:text-white">
              <a href="/pemdi/{{ $indikator->slug }}" wire:navigate class="hover:text-biru-600 hover:underline dark:hover:text-biru-300">Indikator {{ $indikator->nomor }}: {{ $indikator->nama }}</a>
            </h3>

            <ul class="space-y-3">
              @foreach ($kelompok as $b)
                @php $lihat = $b->urlLihat(); @endphp
                <li class="kartu-tipis overflow-hidden" wire:key="berkas-{{ $b->id }}">
                  <div class="flex flex-col sm:flex-row sm:items-center">
                    <div class="flex min-w-0 flex-1 items-center gap-3 p-3 sm:p-4">
                      <div class="flex h-14 w-12 shrink-0 flex-col items-center justify-center gap-1 rounded bg-langit text-biru-600 dark:bg-biru-900/40 dark:text-biru-300" aria-hidden="true">
                        <x-situs.ikon :nama="PemdiBerkas::JENIS[$b->jenis]['ikon'] ?? 'berkas'" class="size-5" />
                        <span class="text-[10px] leading-none font-bold uppercase">{{ $b->ekstensi() ?: 'Berkas' }}</span>
                      </div>
                      <div class="min-w-0">
                        <p class="line-clamp-2 text-sm leading-snug font-semibold text-biru-950 dark:text-white" title="{{ $b->judul }}">{{ $b->judul }}</p>
                        <p class="mt-1 text-xs text-teks-lembut">{{ Situs::ukuran($b->ukuran) }} · {{ Situs::tanggal($b->created_at) }}</p>
                      </div>
                    </div>

                    <div class="flex flex-wrap gap-2 border-t border-garis p-3 sm:shrink-0 sm:border-t-0 sm:pl-0">
                      @if ($b->jenis === 'gambar')
                        {{-- Dibuka di dialog (data-perbesar, situs.js). Img tersembunyi hanya membawa alamat dan keterangannya;
                             lazy, jadi gambarnya baru diunduh saat dibuka. --}}
                        <span data-perbesar class="contents">
                          <button type="button" class="{{ $sekunder }}">
                            <img src="{{ $lihat }}" alt="{{ $b->judul }}" data-judul="{{ $b->judul }}" data-tanggal="{{ Situs::tanggal($b->created_at) }}" loading="lazy" class="hidden" />
                            <x-situs.ikon nama="mata" class="size-3.5" />
                            Lihat
                          </button>
                        </span>
                      @else
                        <a href="{{ $lihat ?? $b->urlUnduh() }}" @if ($lihat) target="_blank" rel="noopener" @endif class="{{ $sekunder }}">
                          <x-situs.ikon :nama="$lihat ? 'mata' : 'unduh'" class="size-3.5" />
                          {{ $lihat ? 'Lihat' : 'Unduh' }}
                        </a>
                      @endif
                      <button type="button" wire:click="mulaiUbah({{ $b->id }})" class="{{ $sekunder }}">
                        <x-situs.ikon nama="pensil" class="size-3.5" />
                        Ubah judul
                      </button>
                      <button type="button" wire:click="mulaiGanti({{ $b->id }})" class="{{ $sekunder }}">
                        <x-situs.ikon nama="ulang" class="size-3.5" />
                        Ganti berkas
                      </button>
                      <button
                        type="button"
                        wire:click="hapus({{ $b->id }})"
                        wire:confirm="Hapus berkas ini? Berkas hilang dari halaman PEMDI, dan hanya Diskominfo yang bisa memulihkannya dalam {{ PemdiBerkas::HARI_SAMPAH }} hari."
                        class="inline-flex items-center gap-1.5 rounded border border-darurat/40 px-3 py-1.5 text-xs font-semibold text-darurat transition hover:bg-darurat/5 dark:text-[#ff8a80]"
                      >
                        <x-situs.ikon nama="sampah" class="size-3.5" />
                        Hapus
                      </button>
                    </div>
                  </div>

                  @if ($ubahId === $b->id)
                    <form wire:submit="simpanJudul" class="space-y-3 border-t border-garis bg-langit/50 p-4 dark:bg-white/5">
                      <x-situs.isian model="judul" label="Judul berkas" :maks="255" />
                      <div class="flex flex-wrap gap-2">
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpanJudul" class="{{ $utama }}">Simpan judul</button>
                        <button type="button" wire:click="batal" class="{{ $sekunder }}">Batal</button>
                      </div>
                    </form>
                  @elseif ($gantiId === $b->id)
                    <form wire:submit="simpanPengganti" class="space-y-3 border-t border-garis bg-langit/50 p-4 dark:bg-white/5">
                      <x-situs.unggah
                        model="pengganti"
                        label="Berkas pengganti"
                        :berkas="$pengganti"
                        :jenis="PemdiBerkas::ekstensiDiterima()"
                        bantuan="Berkas lama masuk tempat sampah selama {{ PemdiBerkas::HARI_SAMPAH }} hari."
                        :maks-mb="config('app.upload.file_maks_kb') / 1024"
                      />
                      <div class="flex flex-wrap gap-2">
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpanPengganti, pengganti" class="{{ $utama }}">Simpan pengganti</button>
                        <button type="button" wire:click="batal" class="{{ $sekunder }}">Batal</button>
                      </div>
                    </form>
                  @endif
                </li>
              @endforeach
            </ul>
          </section>
        @empty
          <x-situs.kosong pesan="Belum ada berkas dari OPD ini. Pilih indikator di halaman PEMDI untuk mengunggah berkas." />
        @endforelse

        <a href="/pemdi#indikator" wire:navigate class="mt-2 inline-flex items-center gap-2 text-sm font-semibold text-biru-600 hover:underline dark:text-biru-300">
          <x-situs.ikon nama="panah-kiri" class="size-4" />
          Kembali ke daftar indikator
        </a>
      </div>
    @else
      <section class="bayangan-kartu overflow-hidden rounded border border-garis bg-white dark:bg-malam-kartu" aria-labelledby="judul-masuk" wire:key="kelola-tertutup">
        <div class="grid grid-cols-1 lg:grid-cols-[20rem_minmax(0,1fr)] xl:grid-cols-[22rem_minmax(0,1fr)]">
          <div class="motif-komdigi bg-biru-900 p-7 text-white lg:p-8">
            <p class="text-xs font-bold tracking-wide text-biru-300 uppercase">Tanpa akun</p>
            <h2 id="judul-masuk" class="mt-2 text-2xl leading-tight font-bold text-balance">Buka berkas OPD Anda</h2>
            <p class="mt-3 text-sm leading-relaxed text-biru-100">
              Hanya berkas yang dikirim OPD Anda yang bisa diubah. Tekan Keluar sesudah selesai, terutama di komputer yang dipakai bersama.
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
              <form wire:submit="masuk" novalidate class="space-y-5">
                <p class="text-xs text-teks-lembut">Isian bertanda <span class="text-darurat dark:text-[#ff8a80]">*</span> wajib diisi.</p>

                @include('livewire.pemdi.isian-opd')

                @if ($tunggu)
                  {{-- Yang mengunci tetap server; ini hanya tampilan. wire:key membuat hitungan mulai ulang dari angka server di tiap
                       render. Sisa dihitung dari jam, bukan dikurangi per tik, karena interval diperlambat di tab latar belakang.
                       Angka yang berubah disembunyikan dari pembaca layar supaya tidak dibacakan tiap detik. --}}
                  <div
                    wire:key="tunggu-{{ $tunggu }}"
                    class="-mt-3"
                    x-data="{
                      sisa: {{ $tunggu }},
                      jam: null,
                      init() {
                        const akhir = Date.now() + this.sisa * 1000;

                        this.jam = setInterval(() => {
                          this.sisa = Math.max(0, Math.ceil((akhir - Date.now()) / 1000));
                          if (this.sisa === 0) clearInterval(this.jam);
                        }, 250);
                      },
                      destroy() { clearInterval(this.jam); },
                    }"
                  >
                    <p x-show="sisa > 0" class="flex items-start gap-1.5 text-sm font-medium text-darurat dark:text-[#ff8a80]" role="alert">
                      <x-situs.ikon nama="peringatan" class="mt-0.5 size-4 shrink-0" />
                      <span>
                        Terlalu banyak percobaan kode yang salah.
                        <span class="sr-only">Coba lagi dalam {{ $tunggu }} detik.</span>
                        <span aria-hidden="true">Coba lagi dalam <span class="font-bold tabular-nums" x-text="sisa">{{ $tunggu }}</span> detik.</span>
                      </span>
                    </p>
                    <p class="text-sm font-medium text-teks-lembut" role="status" x-text="sisa > 0 ? '' : 'Waktu tunggu selesai. Silakan coba lagi.'"></p>
                  </div>
                @endif

                <div class="flex justify-end border-t border-garis pt-6">
                  <button type="submit" wire:loading.attr="disabled" wire:target="masuk" class="inline-flex shrink-0 items-center justify-center gap-2 rounded bg-biru-600 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-biru-700 active:translate-y-px disabled:cursor-wait disabled:opacity-60 max-sm:w-full">
                    <x-situs.ikon nama="panah-kanan" class="size-4" />
                    Buka berkas
                  </button>
                </div>
              </form>
            @endif
          </div>
        </div>
      </section>
    @endif
  </div>

  <x-situs.dialog-gambar />
</div>
