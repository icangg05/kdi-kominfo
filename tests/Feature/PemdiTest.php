<?php

namespace Tests\Feature;

use App\Filament\Resources\PemdiIndikators\Pages\EditPemdiIndikator;
use App\Filament\Resources\PemdiIndikators\RelationManagers\BerkasRelationManager;
use App\Livewire\Pemdi\Rincian;
use App\Models\PemdiAspek;
use App\Models\PemdiBerkas;
use App\Models\PemdiIndikator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PemdiTest extends TestCase
{
  use RefreshDatabase;

  protected function setUp(): void
  {
    parent::setUp();
    Storage::fake('local');
    Storage::fake('public');
  }

  /** Berkas di disk privat, dibuat seperti hasil unggah admin. */
  private function berkas(PemdiIndikator $indikator, string $judul, string $nama, string $isi = 'isi'): PemdiBerkas
  {
    Storage::disk(PemdiBerkas::DISK)->put("pemdi/{$nama}", $isi);

    return $indikator->berkas()->create(['judul' => $judul, 'file' => "pemdi/{$nama}"]);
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

  public function test_menghapus_berkas_atau_indikator_ikut_menghapus_berkas_di_disk(): void
  {
    $indikator = PemdiIndikator::where('nomor', 4)->sole();
    $satu = $this->berkas($indikator, 'Satu', 'satu.pdf');
    $dua = $this->berkas($indikator, 'Dua', 'dua.pdf');

    $satu->delete();
    Storage::disk(PemdiBerkas::DISK)->assertMissing($satu->file);
    Storage::disk(PemdiBerkas::DISK)->assertExists($dua->file);

    // Mengganti berkas membuang yang lama, dan jenis serta ukurannya ikut diperbarui.
    Storage::disk(PemdiBerkas::DISK)->put('pemdi/dua-baru.png', 'png');
    $dua->update(['file' => 'pemdi/dua-baru.png']);
    Storage::disk(PemdiBerkas::DISK)->assertMissing('pemdi/dua.pdf');
    $this->assertSame('gambar', $dua->fresh()->jenis);

    $indikator->delete();
    Storage::disk(PemdiBerkas::DISK)->assertMissing('pemdi/dua-baru.png');
    $this->assertSame(0, PemdiBerkas::count());
  }

  public function test_slug_indikator_mengikuti_nama_dan_tetap_unik(): void
  {
    $indikator = PemdiIndikator::where('nomor', 16)->sole();
    $this->assertSame('integrasi-aplikasi', $indikator->slug);

    $indikator->update(['nama' => 'Interoperabilitas Data']);
    $this->assertSame('interoperabilitas-data-2', $indikator->slug);
  }
}
