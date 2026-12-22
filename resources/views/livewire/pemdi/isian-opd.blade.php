{{-- Pilih OPD dan ketik kodenya; dipakai formulir unggah dan halaman kelola. --}}
@use('App\Models\Opd')

<x-situs.isian model="opd_id" jenis="select-cari" label="OPD" placeholder="Ketik untuk mencari OPD" :pilihan="$daftarOpd->all()" />
<x-situs.isian
  model="kode"
  label="Kode OPD"
  placeholder="{{ Opd::PANJANG_KODE }} karakter"
  autocomplete="off"
  autocapitalize="none"
  bantuan="Kode OPD diberikan oleh Diskominfo Kota Kendari kepada tiap OPD. Belum punya atau lupa kodenya? Hubungi Diskominfo."
  :digit="Opd::PANJANG_KODE"
  class="[&_input]:max-w-40 [&_input]:font-mono [&_input]:tracking-widest"
/>
