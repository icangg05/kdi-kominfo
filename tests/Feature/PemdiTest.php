<?php

namespace Tests\Feature;

use App\Filament\Resources\Opds\Pages\ListOpds;
use App\Filament\Resources\PemdiIndikators\Pages\EditPemdiIndikator;
use App\Filament\Resources\PemdiIndikators\RelationManagers\BerkasRelationManager;
use App\Livewire\Pemdi\FormUnggah;
use App\Livewire\Pemdi\Rincian;
use App\Models\Opd;
use App\Models\PemdiAspek;
use App\Models\PemdiBerkas;
use App\Models\PemdiIndikator;
use App\Models\User;
use App\Support\AksesOpd;
use App\Support\PdfKodeOpd;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PemdiTest extends TestCase
{
  use RefreshDatabase;

  /** Daftar dari migrasi (nama => kode). */
  private Collection $opdMigrasi;

  protected function setUp(): void
  {
    parent::setUp();
    Storage::fake('local');
    Storage::fake('public');
    RateLimiter::clear('pemdi-kode:127.0.0.1');

    // Tiap tes membuat OPD-nya sendiri: kode migrasi acak, jadi kode tetap di tes bisa sesekali bentrok dengannya.
    $this->opdMigrasi = Opd::pluck('kode', 'nama');
    Opd::query()->delete();
  }

  /** Berkas di disk privat, dibuat seperti hasil unggah admin. */
  private function berkas(PemdiIndikator $indikator, string $judul, string $nama, string $isi = 'isi'): PemdiBerkas
  {
    Storage::disk(PemdiBerkas::DISK)->put("pemdi/{$nama}", $isi);

    return $indikator->berkas()->create(['judul' => $judul, 'file' => "pemdi/{$nama}"]);
  }

  /** Formulir unggah yang sudah terisi OPD dan kodenya. */
  private function form(PemdiIndikator $indikator, Opd $opd, ?string $kode = null)
  {
    return Livewire::test(FormUnggah::class, ['indikator' => $indikator])
      ->set('opd_id', (string) $opd->id)
      ->set('kode', $kode ?? $opd->kode);
  }

  public function test_tujuh_aspek_dan_dua_puluh_indikator_terisi_dari_migrasi(): void
  {
    $this->assertSame(7, PemdiAspek::count());
    $this->assertSame(20, PemdiIndikator::count());
    $this->assertEquals(100, PemdiIndikator::sum('bobot'));

    $this->assertSame(
      ['Tingkat Kematangan Penyelenggaraan Informasi Geospasial', 'Data', 3.0],
      (fn ($i) => [$i->nama, $i->aspek->nama, (float) $i->bobot])(PemdiIndikator::where('nomor', 6)->sole()),
    );
    $this->assertEquals(15, PemdiIndikator::where('nomor', 20)->value('bobot'));
  }

  public function test_halaman_pemdi_menampilkan_penjelasan_dan_tabel_indikator(): void
  {
    $data = PemdiIndikator::where('nomor', 5)->sole();
    $this->berkas($data, 'SK Walidata', 'sk.pdf');

    $this->get('/pemdi')
      ->assertOk()
      ->assertSee('PermenPANRB Nomor 8 Tahun 2026')
      ->assertSee('Evaluasi Kinerja Nasional')
      ->assertSeeInOrder(['Aspek 1', 'Tata Kelola dan Manajemen', 'Bobot aspek 10%', 'Aspek 7', 'Bobot aspek 25%', 'Total bobot', '100%'])
      ->assertSee('href="/pemdi/' . $data->slug . '" wire:navigate.hover', false)
      ->assertSee('1 berkas')
      ->assertSee('Belum ada berkas');

    // Menu utama: PEMDI tepat sesudah Dokumen.
    $this->get('/')->assertSeeInOrder(['href="/dokumen"', 'href="/pemdi"'], false);
  }

  public function test_halaman_indikator_menyaring_berkas_per_jenis(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    $this->berkas($indikator, 'Foto rapat tim SPBE', 'rapat.webp');
    $this->berkas($indikator, 'Peraturan Wali Kota', 'perwali.pdf');
    $this->berkas($indikator, 'Arsip notulen', 'notulen.zip');

    $this->get("/pemdi/{$indikator->slug}")
      ->assertOk()
      ->assertSee($indikator->nama)
      ->assertSee('Aspek 1: Tata Kelola dan Manajemen')
      ->assertSee('3 berkas pendukung')
      ->assertSee('Foto rapat tim SPBE')
      ->assertSee('Peraturan Wali Kota')
      // Tab jenis yang kosong (video) tidak ditampilkan.
      ->assertSee('?jenis=gambar', false)
      ->assertSee('?jenis=lainnya', false)
      ->assertDontSee('?jenis=video', false);

    Livewire::test(Rincian::class, ['slug' => $indikator->slug])
      ->call('pilihJenis', 'dokumen')
      ->assertSet('jenis', 'dokumen')
      ->assertSee('Peraturan Wali Kota')
      ->assertDontSee('Foto rapat tim SPBE')
      ->assertDontSee('Arsip notulen')
      ->call('pilihJenis', 'bukan-jenis')
      ->assertSet('jenis', '')
      ->assertSee('Arsip notulen');

    $this->get('/pemdi/indikator-yang-tidak-ada')->assertNotFound();
  }

  public function test_berkas_diunduh_dengan_nama_dari_judul_dan_hanya_jenis_aman_dibuka_di_peramban(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    $lain = PemdiIndikator::where('nomor', 2)->sole();
    $pdf = $this->berkas($indikator, 'Peraturan Wali Kota 2026', 'a1b2c3.pdf', '%PDF-1.4');
    $html = $this->berkas($indikator, 'Halaman uji', 'x9y8z7.html', '<script>alert(1)</script>');

    $this->get($pdf->urlUnduh())
      ->assertOk()
      ->assertDownload('peraturan-wali-kota-2026.pdf');

    $this->assertStringContainsString('/lihat?v=a1b2c3', $pdf->urlLihat());
    $this->get($pdf->urlLihat())
      ->assertOk()
      ->assertHeader('X-Content-Type-Options', 'nosniff')
      ->assertHeader('Content-Disposition', 'inline; filename="peraturan-wali-kota-2026.pdf"');

    // HTML (format bebas) hanya bisa diunduh, tidak pernah ditampilkan, dan tidak ada di disk public.
    $this->assertNull($html->urlLihat());
    $this->get($html->urlUnduh() . '/lihat')->assertNotFound();
    $this->get($html->urlUnduh())->assertDownload('halaman-uji.html');
    $this->assertFalse(Storage::disk('public')->exists($html->file));

    // Berkas milik indikator lain tidak bisa dibuka lewat alamat indikator ini.
    $this->get("/pemdi/{$lain->slug}/berkas/{$pdf->id}")->assertNotFound();
  }

  public function test_admin_mengunggah_banyak_berkas_sekaligus_dan_gambar_dikompres(): void
  {
    $this->seed();
    $this->actingAs(User::first());
    $indikator = PemdiIndikator::where('nomor', 3)->sole();

    Livewire::test(BerkasRelationManager::class, ['ownerRecord' => $indikator, 'pageClass' => EditPemdiIndikator::class])
      ->mountTableAction('unggah')
      ->set('mountedActions.0.data.berkas', [
        UploadedFile::fake()->image('Pelatihan ASN Digital.jpg', 3000, 2000),
        UploadedFile::fake()->createWithContent('Daftar Hadir.pdf', "%PDF-1.4\n%%EOF"),
        UploadedFile::fake()->createWithContent('Peta Kompetensi.xlsx', 'xlsx'),
      ])
      ->callMountedTableAction()
      ->assertHasNoTableActionErrors()
      // Selain gambar, pratinjau di tabel berupa ikon berkas berlabel ekstensi.
      ->assertSeeHtml('data:image/svg+xml;base64,');

    $berkas = $indikator->berkas()->orderBy('id')->get();
    $this->assertSame(['Pelatihan ASN Digital', 'Daftar Hadir', 'Peta Kompetensi'], $berkas->pluck('judul')->all());
    $this->assertSame(['gambar', 'dokumen', 'dokumen'], $berkas->pluck('jenis')->all());

    $foto = $berkas[0];
    $this->assertStringStartsWith('pemdi/', $foto->file);
    $this->assertStringEndsWith('.webp', $foto->file);
    [$lebar] = getimagesizefromstring(Storage::disk(PemdiBerkas::DISK)->get($foto->file));
    $this->assertSame(config('app.upload.kompres_gambar.lebar_maks'), $lebar);
    $this->assertSame(Storage::disk(PemdiBerkas::DISK)->size($foto->file), $foto->ukuran);

    // Selain gambar disimpan utuh.
    $this->assertSame("%PDF-1.4\n%%EOF", Storage::disk(PemdiBerkas::DISK)->get($berkas[1]->file));
  }

  public function test_menghapus_masuk_tempat_sampah_dan_baru_hilang_dari_disk_saat_permanen(): void
  {
    $indikator = PemdiIndikator::where('nomor', 4)->sole();
    $satu = $this->berkas($indikator, 'Satu', 'satu.pdf');
    $dua = $this->berkas($indikator, 'Dua', 'dua.pdf');

    // Masuk tempat sampah: hilang dari situs, berkasnya tetap di disk.
    $satu->delete();
    Storage::disk(PemdiBerkas::DISK)->assertExists($satu->file);
    $this->assertSame(1, $indikator->berkas()->count());
    $this->get($satu->urlUnduh())->assertNotFound();

    $satu->restore();
    $this->get($satu->urlUnduh())->assertOk();

    $satu->forceDelete();
    Storage::disk(PemdiBerkas::DISK)->assertMissing($satu->file);
    Storage::disk(PemdiBerkas::DISK)->assertExists($dua->file);

    // Mengganti berkas membuang yang lama, dan jenis serta ukurannya ikut diperbarui.
    Storage::disk(PemdiBerkas::DISK)->put('pemdi/dua-baru.png', 'png');
    $dua->update(['file' => 'pemdi/dua-baru.png']);
    Storage::disk(PemdiBerkas::DISK)->assertMissing('pemdi/dua.pdf');
    $this->assertSame('gambar', $dua->fresh()->jenis);

    // Menghapus indikator ikut membuang berkasnya, termasuk yang di tempat sampah.
    $dua->delete();
    $indikator->delete();
    Storage::disk(PemdiBerkas::DISK)->assertMissing('pemdi/dua-baru.png');
    $this->assertSame(0, PemdiBerkas::withTrashed()->count());
  }

  public function test_slug_indikator_mengikuti_nama_dan_tetap_unik(): void
  {
    $indikator = PemdiIndikator::where('nomor', 16)->sole();
    $this->assertSame('integrasi-aplikasi', $indikator->slug);

    $indikator->update(['nama' => 'Interoperabilitas Data']);
    $this->assertSame('interoperabilitas-data-2', $indikator->slug);
  }

  public function test_migrasi_mengisi_daftar_opd_dengan_kode_acak_yang_unik(): void
  {
    $this->assertCount(137, $this->opdMigrasi);
    $this->assertCount(137, $this->opdMigrasi->unique());
    $this->opdMigrasi->each(fn (string $kode) => $this->assertMatchesRegularExpression('/^[' . Opd::HURUF_KODE . ']{6}$/', $kode));

    foreach (['Sekretariat Daerah', 'Dinas Komunikasi dan Informatika', 'Bagian Kerjasama', 'Kelurahan Abeli dalam', 'UPTD Puskesmas Labibia'] as $nama) {
      $this->assertArrayHasKey($nama, $this->opdMigrasi->all());
    }
  }

  public function test_opd_mengunggah_banyak_berkas_dan_langsung_tampil_di_tab_data(): void
  {
    $indikator = PemdiIndikator::where('nomor', 3)->sole();
    $opd = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => '0427ab']);

    $this->form($indikator, $opd)
      ->set('berkas', [
        UploadedFile::fake()->image('Foto Pelatihan.jpg', 3000, 2000),
        UploadedFile::fake()->createWithContent('SK Tim.PDF', "%PDF-1.4\n%%EOF"),
      ])
      ->call('kirim')
      ->assertHasNoErrors()
      ->assertSet('berkas', [])
      // OPD dan kode tetap terisi supaya bisa mengirim lagi.
      ->assertSet('kode', '0427ab')
      ->assertDispatched('berkas-terunggah', pesan: '2 berkas dari Dinas Kesehatan sudah tersimpan dan tampil di daftar ini.');

    $berkas = $indikator->berkas()->orderBy('id')->get();
    $this->assertSame(['Foto Pelatihan', 'SK Tim'], $berkas->pluck('judul')->all());
    $this->assertSame([$opd->id, $opd->id], $berkas->pluck('opd_id')->all());
    $this->assertSame(['gambar', 'dokumen'], $berkas->pluck('jenis')->all());
    $this->assertStringEndsWith('.webp', $berkas[0]->file);
    $this->assertStringEndsWith('.pdf', $berkas[1]->file);
    Storage::disk(PemdiBerkas::DISK)->assertExists($berkas->pluck('file')->all());
    $this->assertFalse(Storage::disk('public')->exists($berkas[1]->file));

    // Halaman pindah ke tab Data dan kartunya menyebut OPD pengirim.
    Livewire::test(Rincian::class, ['slug' => $indikator->slug])
      ->call('pilihBagian', 'form')
      ->assertSet('bagian', 'form')
      ->dispatch('berkas-terunggah', pesan: '2 berkas tersimpan.')
      ->assertSet('bagian', 'data')
      ->assertSee('2 berkas tersimpan.')
      ->assertSee('SK Tim')
      ->assertSee('Dinas Kesehatan');
  }

  public function test_tab_form_bisa_dibuka_lewat_alamat(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => '0427ab']);

    $this->get("/pemdi/{$indikator->slug}?tab=form")
      ->assertOk()
      ->assertSee('aria-current="page"', false)
      ->assertSee('Kirim berkas')
      ->assertSee('Dinas Kesehatan')
      // OPD dipilih lewat isian yang bisa dicari, dan asal kode dijelaskan di bawah isiannya.
      ->assertSee('role="combobox"', false)
      ->assertSee('Kode OPD diberikan oleh Diskominfo Kota Kendari');

    // Nilai tab yang tidak dikenal jatuh ke tab Data.
    Livewire::withQueryParams(['tab' => 'bukan-tab'])
      ->test(Rincian::class, ['slug' => $indikator->slug])
      ->assertSee('Berkas Pendukung');
  }

  public function test_kode_opd_tidak_terkirim_ke_halaman_publik(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    $opd = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => 'Qw7ZkR']);
    $this->berkas($indikator, 'SK Tim', 'sk.pdf');
    $indikator->berkas()->update(['opd_id' => $opd->id]);

    $this->get("/pemdi/{$indikator->slug}")->assertOk()->assertSee('Dinas Kesehatan')->assertDontSee('Qw7ZkR');
    $this->get("/pemdi/{$indikator->slug}?tab=form")->assertOk()->assertDontSee('Qw7ZkR');
  }

  public function test_tanpa_data_opd_formulir_diganti_pemberitahuan(): void
  {
    Livewire::test(FormUnggah::class, ['indikator' => PemdiIndikator::first()])
      ->assertSee('Daftar OPD belum tersedia')
      ->assertDontSee('Kirim berkas');
  }

  public function test_kode_salah_ditolak_dan_percobaannya_dibatasi(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    $kesehatan = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => '0427ab']);
    $pendidikan = Opd::create(['nama' => 'Dinas Pendidikan', 'kode' => '8813cd']);
    $pdf = fn () => [UploadedFile::fake()->createWithContent('sk.pdf', "%PDF-1.4\n%%EOF")];

    // Kode OPD lain pun ditolak: kode harus cocok dengan OPD yang dipilih.
    for ($i = 0; $i < AksesOpd::BATAS_SALAH; $i++) {
      $this->form($indikator, $kesehatan, $pendidikan->kode)
        ->set('berkas', $pdf())
        ->call('kirim')
        ->assertHasErrors('kode');
    }

    $this->assertSame(0, PemdiBerkas::count());

    // Sesudah batas, kode yang benar pun ditahan.
    $this->form($indikator, $kesehatan)
      ->set('berkas', $pdf())
      ->call('kirim')
      ->assertSee('Terlalu banyak percobaan');

    $this->assertSame(0, PemdiBerkas::count());
  }

  public function test_pengiriman_per_opd_dibatasi_per_jam(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    $opd = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => '0427ab']);

    for ($i = 0; $i < FormUnggah::BATAS_KIRIM_PER_JAM; $i++) {
      RateLimiter::hit("pemdi-unggah:{$opd->id}", 3600);
    }

    $this->form($indikator, $opd)
      ->set('berkas', [UploadedFile::fake()->createWithContent('sk.pdf', "%PDF-1.4\n%%EOF")])
      ->call('kirim')
      ->assertHasErrors('berkas');

    $this->assertSame(0, PemdiBerkas::count());
    RateLimiter::clear("pemdi-unggah:{$opd->id}");
  }

  public function test_formulir_opd_menolak_format_di_luar_daftar_dan_terlalu_banyak_berkas(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    $opd = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => '0427ab']);

    foreach (['halaman.html', 'gambar.svg', 'skrip.php', 'pasang.exe'] as $nama) {
      $this->form($indikator, $opd)
        ->set('berkas', [UploadedFile::fake()->createWithContent($nama, '<script>alert(1)</script>')])
        ->assertHasErrors('berkas.0')
        ->call('kirim')
        ->assertHasErrors('berkas.0');
    }

    $this->form($indikator, $opd)
      ->set('berkas', array_map(fn ($i) => UploadedFile::fake()->createWithContent("{$i}.pdf", '%PDF-1.4'), range(1, FormUnggah::MAKS_BERKAS + 1)))
      ->assertHasErrors('berkas')
      ->call('kirim')
      ->assertHasErrors('berkas');

    $this->form($indikator, $opd)->call('kirim')->assertHasErrors('berkas');
    $this->assertSame(0, PemdiBerkas::count());
  }

  public function test_html_bernama_pdf_tidak_dijalankan_peramban(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    $opd = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => '0427ab']);

    $this->form($indikator, $opd)
      ->set('berkas', [UploadedFile::fake()->createWithContent('laporan.pdf', '<html><script>alert(1)</script></html>')])
      ->call('kirim')
      ->assertHasNoErrors();

    $this->get(PemdiBerkas::sole()->urlLihat())
      ->assertOk()
      ->assertHeader('Content-Type', 'application/pdf')
      ->assertHeader('X-Content-Type-Options', 'nosniff');
  }

  public function test_judul_dari_nama_berkas_tetap_muat_di_kolom(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    $opd = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => '0427ab']);

    $this->form($indikator, $opd)
      ->set('berkas', [
        UploadedFile::fake()->createWithContent(str_repeat('a', 240) . '.pdf', '%PDF-1.4'),
        UploadedFile::fake()->createWithContent('.pdf', '%PDF-1.4'),
      ])
      ->call('kirim')
      ->assertHasNoErrors();

    $this->assertLessThanOrEqual(255, strlen(PemdiBerkas::orderBy('id')->first()->judul));
    $this->assertSame('Berkas', PemdiBerkas::orderByDesc('id')->first()->judul);
  }

  public function test_kode_baru_tidak_memakai_karakter_yang_mudah_tertukar(): void
  {
    foreach (range(1, 300) as $_) {
      $this->assertMatchesRegularExpression('/^[A-HJ-NP-Za-km-np-z2-9]{6}$/', Opd::kodeBaru());
    }

    // Kumpulan yang sama dengan pola di atas: 24 huruf besar, 24 huruf kecil, 8 angka.
    $this->assertSame(56, strlen(Opd::HURUF_KODE));
    $this->assertSame(56, count(array_unique(str_split(Opd::HURUF_KODE))));
  }

  public function test_kode_baru_tidak_pernah_sama_dengan_opd_lain(): void
  {
    // Alfabet kecil supaya semua kemungkinannya bisa dihabiskan: 2^6 = 64 kode.
    $kecil = new class extends Opd
    {
      public const HURUF_KODE = 'ab';
    };

    $semua = collect(range(0, 63))->map(fn (int $i) => strtr(sprintf('%06b', $i), '01', 'ab'));

    foreach ($semua->reject(fn (string $kode) => $kode === 'abbaab') as $kode) {
      Opd::create(['nama' => "OPD {$kode}", 'kode' => $kode]);
    }

    // Satu-satunya kode yang tersisa.
    $this->assertSame('abbaab', $kecil::kodeBaru());
  }

  public function test_kode_membedakan_huruf_besar_dan_kecil(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    $opd = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => 'aB3kQz']);
    $pdf = fn () => [UploadedFile::fake()->createWithContent('sk.pdf', "%PDF-1.4\n%%EOF")];

    foreach (['AB3KQZ', 'ab3kqz'] as $salah) {
      $this->form($indikator, $opd, $salah)->set('berkas', $pdf())->call('kirim')->assertHasErrors('kode');
    }

    $this->assertSame(0, PemdiBerkas::count());

    $this->form($indikator, $opd)->set('berkas', $pdf())->call('kirim')->assertHasNoErrors();
    $this->assertSame(1, PemdiBerkas::count());
  }

  public function test_kode_berbentuk_salah_ditolak_tanpa_memakan_jatah_percobaan(): void
  {
    $indikator = PemdiIndikator::where('nomor', 1)->sole();
    $opd = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => 'aB3kQz']);

    foreach (['aB3', 'aB3kQzX', 'aB-kQz'] as $salah) {
      $this->form($indikator, $opd, $salah)->call('kirim')->assertHasErrors(['kode' => 'regex']);
    }

    $this->assertSame(0, RateLimiter::attempts('pemdi-kode:127.0.0.1'));
  }

  public function test_export_pdf_memuat_semua_opd_beserta_kodenya(): void
  {
    $this->seed();
    $this->actingAs(User::first());
    Opd::create(['nama' => 'Dinas Zebra & Mitra', 'kode' => 'aB3kQz']);
    Opd::create(['nama' => 'Badan Awal', 'kode' => 'Xy7QmP']);

    $this->travelTo('2026-11-07T06:30:00+00:00');

    Livewire::test(ListOpds::class)
      ->callAction('exportPdf')
      ->assertHasNoActionErrors()
      ->assertFileDownloaded('kode-opd-2026-11-07.pdf');

    // Urut nama seperti tabel admin, nama diloloskan, dan memuat peringatan serta waktu WITA.
    $html = PdfKodeOpd::html();
    $this->assertStringContainsString('2 OPD, dicetak 7 November 2026, 14.30 WITA', $html);
    $this->assertStringContainsString('Rahasia.', $html);
    $this->assertStringContainsString('Dinas Zebra &amp; Mitra', $html);
    $this->assertLessThan(strpos($html, 'Dinas Zebra'), strpos($html, 'Badan Awal'));
    $this->assertLessThan(strpos($html, 'aB3kQz'), strpos($html, 'Xy7QmP'));

    $pdf = PdfKodeOpd::isi();
    $this->assertStringStartsWith('%PDF-', $pdf);
    $this->assertStringContainsString('%%EOF', $pdf);
  }

  public function test_tombol_generate_mengisi_kode_baru_yang_belum_dipakai(): void
  {
    $this->seed();
    $this->actingAs(User::first());
    Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => 'aB3kQz']);

    $halaman = Livewire::test(ListOpds::class)->mountAction('create');

    $halaman->set('mountedActions.0.data.kode', 'aB3kQz')
      ->callAction(TestAction::make('buatKode')->schemaComponent('kode', schema: 'mountedActionSchema0'));

    $baru = $halaman->get('mountedActions.0.data.kode');
    $this->assertMatchesRegularExpression('/^[' . Opd::HURUF_KODE . ']{6}$/', $baru);
    $this->assertNotSame('aB3kQz', $baru);

    // Modal tetap terbuka dan isian lain tidak terganggu, jadi OPD bisa langsung disimpan.
    $halaman->set('mountedActions.0.data.nama', 'Dinas Pendidikan')->callMountedAction()->assertHasNoActionErrors();
    $this->assertSame($baru, Opd::where('nama', 'Dinas Pendidikan')->value('kode'));
  }

  public function test_admin_mengelola_opd_dan_opd_berkas_tidak_bisa_dihapus(): void
  {
    $this->seed();
    $this->actingAs(User::first());
    $lama = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => '0427ab']);

    $halaman = Livewire::test(ListOpds::class)
      ->assertSee('Dinas Kesehatan')
      ->assertSee('0427ab')
      // Kode bisa disalin dari tabel.
      ->assertSeeHtml('fi-copyable')
      ->assertSeeHtml('Kode disalin');

    // Kode OPD baru sudah terisi acak.
    $kode = $halaman->mountAction('create')->get('mountedActions.0.data.kode');
    $this->assertMatchesRegularExpression(Opd::POLA_KODE, $kode);

    $halaman
      ->set('mountedActions.0.data.nama', 'Dinas Pendidikan')
      ->callMountedAction()
      ->assertHasNoActionErrors();
    $this->assertSame($kode, Opd::where('nama', 'Dinas Pendidikan')->value('kode'));

    // Kode harus 4 huruf atau angka dan tidak boleh kembar.
    foreach (['12-456', '12345', '0427ab'] as $salah) {
      Livewire::test(ListOpds::class)
        ->mountAction('create')
        ->set('mountedActions.0.data.nama', "OPD {$salah}")
        ->set('mountedActions.0.data.kode', $salah)
        ->callMountedAction()
        ->assertHasActionErrors(['kode']);
    }

    // Kode isian admin yang memakai huruf juga diterima.
    Livewire::test(ListOpds::class)
      ->mountAction('create')
      ->set('mountedActions.0.data.nama', 'Dinas Sosial')
      ->set('mountedActions.0.data.kode', 'Xy7QmP')
      ->callMountedAction()
      ->assertHasNoActionErrors();
    $this->assertSame('Xy7QmP', Opd::where('nama', 'Dinas Sosial')->value('kode'));

    $this->berkas(PemdiIndikator::first(), 'SK', 'sk.pdf')->update(['opd_id' => $lama->id]);
    Livewire::test(ListOpds::class)
      ->assertTableActionHidden('delete', $lama)
      ->assertTableActionVisible('delete', Opd::where('nama', 'Dinas Pendidikan')->sole());
  }
}
