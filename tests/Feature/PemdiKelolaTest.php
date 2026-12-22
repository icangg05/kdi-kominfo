<?php

namespace Tests\Feature;

use App\Filament\Resources\Opds\Pages\ListOpds;
use App\Filament\Resources\PemdiIndikators\Pages\EditPemdiIndikator;
use App\Filament\Resources\PemdiIndikators\RelationManagers\BerkasRelationManager;
use App\Filament\Resources\PemdiRiwayats\Pages\ListPemdiRiwayats;
use App\Livewire\Pemdi\FormUnggah;
use App\Livewire\Pemdi\Kelola;
use App\Models\Opd;
use App\Models\PemdiBerkas;
use App\Models\PemdiIndikator;
use App\Models\PemdiRiwayat;
use App\Models\User;
use App\Support\AksesOpd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** OPD mengelola berkas kirimannya sendiri di /pemdi/kelola dengan kode OPD. */
class PemdiKelolaTest extends TestCase
{
  use RefreshDatabase;

  private Opd $opd;
  private Opd $lain;
  private PemdiIndikator $indikator;

  protected function setUp(): void
  {
    parent::setUp();
    Storage::fake('local');
    Storage::fake('public');
    RateLimiter::clear('pemdi-kode:127.0.0.1');
    RateLimiter::clear('pemdi-kelola:127.0.0.1');
    RateLimiter::clear('pemdi-kelola-tunggu:127.0.0.1');

    Opd::query()->delete();
    $this->opd = Opd::create(['nama' => 'Dinas Kesehatan', 'kode' => 'aB3kQz']);
    $this->lain = Opd::create(['nama' => 'Dinas Pendidikan', 'kode' => 'Xy7QmP']);
    $this->indikator = PemdiIndikator::where('nomor', 3)->sole();
    RateLimiter::clear("pemdi-unggah:{$this->opd->id}");
  }

  private function berkas(string $judul, ?Opd $opd = null, string $nama = 'sk.pdf', ?PemdiIndikator $indikator = null): PemdiBerkas
  {
    $path = 'pemdi/' . uniqid() . $nama;
    Storage::disk(PemdiBerkas::DISK)->put($path, '%PDF-1.4');

    return ($indikator ?? $this->indikator)->berkas()->create(['opd_id' => $opd?->id, 'judul' => $judul, 'file' => $path]);
  }

  private function masuk(?Opd $opd = null, ?string $kode = null): Testable
  {
    $opd ??= $this->opd;

    return Livewire::test(Kelola::class)
      ->set('opd_id', (string) $opd->id)
      ->set('kode', $kode ?? $opd->kode)
      ->call('masuk');
  }

  public function test_halaman_kelola_tidak_diindeks_dan_tidak_dianggap_slug_indikator(): void
  {
    $this->get('/pemdi/kelola')
      ->assertOk()
      ->assertSee('Kelola Berkas OPD')
      ->assertSee('Buka berkas')
      ->assertSee('noindex', false)
      ->assertDontSee('aB3kQz');

    $this->get('/robots.txt')->assertSee('Disallow: /pemdi/kelola');
    $this->get('/pemdi')->assertSee('href="/pemdi/kelola"', false);
  }

  public function test_tombol_kelola_ada_di_kepala_halaman_indikator(): void
  {
    // Bukan tautan "Salah kirim?" di formulir: yang itu tersembunyi selama tab Data terbuka.
    $html = $this->get("/pemdi/{$this->indikator->slug}")->assertOk()->getContent();

    $this->assertMatchesRegularExpression('#<a href="/pemdi/kelola"[^>]*border-white/40#', $html);
  }

  public function test_hanya_berkas_opd_sendiri_yang_tampil(): void
  {
    $this->berkas('SK Tim Kesehatan', $this->opd);
    $this->berkas('Laporan Pendidikan', $this->lain);
    $this->berkas('Unggahan Admin');

    $this->masuk()
      ->assertHasNoErrors()
      ->assertSee('SK Tim Kesehatan')
      ->assertSee('Ubah judul')
      ->assertDontSee('Laporan Pendidikan')
      ->assertDontSee('Unggahan Admin');
  }

  public function test_tiga_kode_salah_menunggu_satu_menit_penuh_sejak_kesalahan_terakhir(): void
  {
    $this->berkas('SK Tim Kesehatan', $this->opd);

    // Kode OPD lain dan beda kapital sama-sama ditolak.
    $this->masuk(kode: $this->lain->kode)->assertHasErrors('kode')->assertSee('Kode tidak cocok')->assertDontSee('SK Tim Kesehatan');
    $this->masuk(kode: 'AB3KQZ')->assertHasErrors('kode')->assertSee('Kode tidak cocok');

    // Waktu tunggu dihitung dari kesalahan ketiga, bukan yang pertama.
    $this->travel(50)->seconds();
    $this->masuk(kode: 'zzzzzz')->assertSee('Coba lagi dalam 60 detik');

    // Selama menunggu, kode yang benar pun ditahan.
    $this->travel(30)->seconds();
    $this->masuk()->assertSee('Coba lagi dalam 30 detik')->assertDontSee('SK Tim Kesehatan');

    $this->travel(31)->seconds();
    $this->masuk()->assertHasNoErrors()->assertSee('SK Tim Kesehatan');
  }

  public function test_hitung_mundur_mulai_dari_sisa_waktu_server_dan_bertahan_saat_dimuat_ulang(): void
  {
    $this->freezeTime();

    foreach (range(1, AksesOpd::BATAS_SALAH_KELOLA) as $_) {
      $form = $this->masuk(kode: 'zzzzzz');
    }

    // Bukan galat validasi: galat tersimpan antar-request dan masih menempel sesudah hitungan habis.
    $form->assertHasNoErrors()->assertDontSee('Kode tidak cocok')->assertSee('sisa: 60', false);

    $this->travel(20)->seconds();
    $this->get('/pemdi/kelola')->assertSee('sisa: 40', false)->assertSee('Coba lagi dalam 40 detik');

    // Mencoba lagi selama menunggu tidak memperpanjang waktunya.
    $this->masuk(kode: 'zzzzzz')->assertSee('sisa: 40', false);

    $this->travel(41)->seconds();
    $this->get('/pemdi/kelola')->assertDontSee('Coba lagi dalam');
  }

  public function test_sesudah_menunggu_jatah_tiga_kali_mulai_lagi(): void
  {
    foreach (range(1, AksesOpd::BATAS_SALAH_KELOLA) as $_) {
      $form = $this->masuk(kode: 'zzzzzz');
    }

    $form->assertSee('Coba lagi dalam');
    $this->travel(AksesOpd::DETIK_TUNGGU_KELOLA + 1)->seconds();

    $this->masuk(kode: 'zzzzzz')->assertSee('Kode tidak cocok');
    $this->masuk(kode: 'zzzzzz')->assertSee('Kode tidak cocok');
    $this->masuk(kode: 'zzzzzz')->assertSee('Coba lagi dalam');
  }

  public function test_kode_berbentuk_salah_tidak_memakan_jatah_kelola(): void
  {
    foreach (range(1, 5) as $_) {
      $this->masuk(kode: 'abc')->assertHasErrors(['kode' => 'regex']);
    }

    $this->masuk()->assertHasNoErrors();
  }

  public function test_jatah_kode_salah_kelola_terpisah_dari_formulir_unggah(): void
  {
    // Salah di formulir unggah tidak mengunci halaman kelola.
    foreach (range(1, AksesOpd::BATAS_SALAH) as $_) {
      Livewire::test(FormUnggah::class, ['indikator' => $this->indikator])
        ->set('opd_id', (string) $this->opd->id)
        ->set('kode', 'zzzzzz')
        ->set('berkas', [UploadedFile::fake()->createWithContent('sk.pdf', '%PDF-1.4')])
        ->call('kirim');
    }

    $this->assertNotNull(AksesOpd::pesanTerkunci());
    $this->masuk()->assertHasNoErrors();
    AksesOpd::tutup();
    RateLimiter::clear('pemdi-kode:127.0.0.1');

    // Dan sebaliknya.
    foreach (range(1, AksesOpd::BATAS_SALAH_KELOLA) as $_) {
      $this->masuk(kode: 'zzzzzz');
    }

    $this->assertSame(AksesOpd::DETIK_TUNGGU_KELOLA, AksesOpd::detikTungguKelola());
    $this->assertNull(AksesOpd::pesanTerkunci());
  }

  public function test_lihat_gambar_memakai_dialog_sedangkan_pdf_di_tab_baru(): void
  {
    $foto = $this->berkas('Foto Rapat', $this->opd, 'foto.webp');
    $pdf = $this->berkas('SK Tim', $this->opd);

    $html = $this->masuk()->html();

    $this->assertStringContainsString('id="dialog-gambar"', $html);
    $this->assertStringContainsString('data-perbesar', $html);
    $this->assertStringContainsString('src="' . $foto->urlLihat() . '"', $html);
    $this->assertStringContainsString('data-judul="Foto Rapat"', $html);
    $this->assertStringNotContainsString('href="' . $foto->urlLihat() . '"', $html);
    $this->assertMatchesRegularExpression('#href="' . preg_quote($pdf->urlLihat(), '#') . '"\s+target="_blank"#', $html);
  }

  public function test_ubah_judul_tercatat_di_riwayat(): void
  {
    $berkas = $this->berkas('Judul Lama', $this->opd);

    $this->masuk()
      ->call('mulaiUbah', $berkas->id)
      ->assertSet('judul', 'Judul Lama')
      ->set('judul', '  Judul Baru  ')
      ->call('simpanJudul')
      ->assertHasNoErrors()
      ->assertSet('ubahId', null)
      ->assertSee('Judul Baru');

    $this->assertSame('Judul Baru', $berkas->fresh()->judul);

    $riwayat = PemdiRiwayat::sole();
    $this->assertSame('ubah_judul', $riwayat->aksi);
    $this->assertSame('Dinas Kesehatan', $riwayat->opd_nama);
    $this->assertSame('Judul Lama', str_replace('Judul lama: ', '', $riwayat->rincian));
    $this->assertSame('127.0.0.1', $riwayat->ip);

    // Judul tidak berubah: tidak ada riwayat baru.
    $this->masuk()->call('mulaiUbah', $berkas->id)->call('simpanJudul');
    $this->assertSame(1, PemdiRiwayat::count());
  }

  public function test_ganti_berkas_menyimpan_yang_lama_di_tempat_sampah(): void
  {
    $lama = $this->berkas('Laporan', $this->opd);

    $this->masuk()
      ->call('mulaiGanti', $lama->id)
      ->set('pengganti', UploadedFile::fake()->createWithContent('Laporan Revisi.docx', 'docx'))
      ->call('simpanPengganti')
      ->assertHasNoErrors()
      ->assertSet('gantiId', null);

    $baru = $this->indikator->berkas()->sole();
    $this->assertNotSame($lama->id, $baru->id);
    $this->assertSame('Laporan', $baru->judul);
    $this->assertSame($this->opd->id, $baru->opd_id);
    $this->assertSame('dokumen', $baru->jenis);
    $this->assertStringEndsWith('.docx', $baru->file);

    $this->assertTrue($lama->fresh()->trashed());
    Storage::disk(PemdiBerkas::DISK)->assertExists($lama->file);
    $this->assertSame('ganti', PemdiRiwayat::sole()->aksi);
  }

  public function test_berkas_pengganti_mengikuti_aturan_unggahan_dan_batas_kiriman(): void
  {
    $berkas = $this->berkas('Laporan', $this->opd);

    $this->masuk()
      ->call('mulaiGanti', $berkas->id)
      ->call('simpanPengganti')
      ->assertHasErrors('pengganti')
      ->set('pengganti', UploadedFile::fake()->createWithContent('halaman.html', '<script>alert(1)</script>'))
      ->call('simpanPengganti')
      ->assertHasErrors('pengganti');

    $this->assertFalse($berkas->fresh()->trashed());

    for ($i = 0; $i < FormUnggah::BATAS_KIRIM_PER_JAM; $i++) {
      RateLimiter::hit("pemdi-unggah:{$this->opd->id}", 3600);
    }

    $this->masuk()
      ->call('mulaiGanti', $berkas->id)
      ->set('pengganti', UploadedFile::fake()->createWithContent('baru.pdf', '%PDF-1.4'))
      ->call('simpanPengganti')
      ->assertHasErrors('pengganti');

    $this->assertFalse($berkas->fresh()->trashed());
  }

  public function test_hapus_masuk_tempat_sampah_dan_hilang_dari_situs(): void
  {
    $berkas = $this->berkas('Salah Kirim', $this->opd);
    $alamat = $berkas->urlUnduh();
    $this->get($alamat)->assertOk();

    $this->masuk()
      ->call('hapus', $berkas->id)
      ->assertSee('Diskominfo masih bisa memulihkannya')
      ->assertDontSeeHtml('wire:click="mulaiUbah(' . $berkas->id . ')"');

    $this->assertTrue($berkas->fresh()->trashed());
    Storage::disk(PemdiBerkas::DISK)->assertExists($berkas->file);
    $this->get($alamat)->assertNotFound();
    $this->get("/pemdi/{$this->indikator->slug}")->assertDontSee('Salah Kirim');
    $this->get('/pemdi')->assertSee('Belum ada berkas');
    $this->assertSame('hapus', PemdiRiwayat::sole()->aksi);
  }

  public function test_berkas_opd_lain_tidak_bisa_disentuh_lewat_id(): void
  {
    $milikLain = $this->berkas('Laporan Pendidikan', $this->lain);
    $milikAdmin = $this->berkas('Unggahan Admin');

    foreach (['hapus', 'mulaiUbah', 'mulaiGanti'] as $aksi) {
      foreach ([$milikLain, $milikAdmin] as $berkas) {
        $this->masuk()->call($aksi, $berkas->id)->assertStatus(404);
        $this->assertFalse($berkas->fresh()->trashed());
      }
    }

    // Id yang disisipkan langsung ke properti juga dicek ulang saat disimpan.
    $this->masuk()->set('ubahId', $milikLain->id)->set('judul', 'Dibajak')->call('simpanJudul')->assertStatus(404);
    $this->masuk()
      ->set('gantiId', $milikLain->id)
      ->set('pengganti', UploadedFile::fake()->createWithContent('baru.pdf', '%PDF-1.4'))
      ->call('simpanPengganti')
      ->assertStatus(404);

    $this->assertSame('Laporan Pendidikan', $milikLain->fresh()->judul);
    $this->assertFalse($milikLain->fresh()->trashed());
    $this->assertSame(0, PemdiRiwayat::count());
  }

  public function test_pemberitahuan_lama_hilang_saat_aksi_berikutnya_dimulai(): void
  {
    $berkas = $this->berkas('Laporan', $this->opd);

    $this->masuk()
      ->call('mulaiUbah', $berkas->id)
      ->set('judul', 'Laporan Baru')
      ->call('simpanJudul')
      ->assertSee('Judul berkas tersimpan.')
      ->call('mulaiGanti', $berkas->id)
      ->assertDontSee('Judul berkas tersimpan.');
  }

  public function test_tanpa_akses_semua_aksi_tidak_berbuat_apa_apa(): void
  {
    $berkas = $this->berkas('Laporan', $this->opd);
    Livewire::test(Kelola::class)->call('hapus', $berkas->id)->assertSee('Akses sudah berakhir');
    $this->assertFalse($berkas->fresh()->trashed());
  }

  public function test_akses_berakhir_sesudah_tidak_aktif_dan_bertahan_selama_dipakai(): void
  {
    $berkas = $this->berkas('Laporan', $this->opd);
    $form = $this->masuk();

    // Tiap aksi memperpanjang waktunya.
    $this->travel(AksesOpd::MENIT_SESI - 1)->minutes();
    $form->call('mulaiUbah', $berkas->id)->assertSet('ubahId', $berkas->id);
    $this->travel(AksesOpd::MENIT_SESI - 1)->minutes();
    $form->call('batal')->assertSee('Laporan');

    $this->travel(AksesOpd::MENIT_SESI + 1)->minutes();
    $form->call('hapus', $berkas->id)->assertSee('Akses sudah berakhir')->assertSee('Buka berkas');
    $this->assertFalse($berkas->fresh()->trashed());
  }

  public function test_mengganti_kode_opd_langsung_memutus_akses(): void
  {
    $berkas = $this->berkas('Laporan', $this->opd);
    $form = $this->masuk();

    $this->opd->update(['kode' => 'Nw4KcD']);

    $form->call('hapus', $berkas->id)->assertSee('Akses sudah berakhir');
    $this->assertFalse($berkas->fresh()->trashed());
  }

  public function test_keluar_menutup_akses(): void
  {
    $berkas = $this->berkas('Laporan', $this->opd);

    $this->masuk()->call('keluar')->assertDontSee('Laporan')->assertSee('Buka berkas');
    $this->assertNull(AksesOpd::opd());

    Livewire::test(Kelola::class)->call('hapus', $berkas->id);
    $this->assertFalse($berkas->fresh()->trashed());
  }

  public function test_kode_opd_tidak_terkirim_ke_peramban_sesudah_masuk(): void
  {
    $this->masuk()->assertDontSee('aB3kQz')->assertDontSeeHtml('aB3kQz')->assertSet('kode', '');
  }

  public function test_isi_tempat_sampah_dibuang_permanen_sesudah_tiga_puluh_hari(): void
  {
    $tua = $this->berkas('Tua', $this->opd);
    $baru = $this->berkas('Baru', $this->opd);
    $aktif = $this->berkas('Aktif', $this->opd);
    $tua->delete();

    $this->travel(PemdiBerkas::HARI_SAMPAH - 1)->days();
    $baru->delete();
    $this->artisan('model:prune', ['--model' => [PemdiBerkas::class]]);
    $this->assertNotNull(PemdiBerkas::withTrashed()->find($tua->id));

    $this->travel(2)->days();
    $this->artisan('model:prune', ['--model' => [PemdiBerkas::class]]);

    $this->assertNull(PemdiBerkas::withTrashed()->find($tua->id));
    Storage::disk(PemdiBerkas::DISK)->assertMissing($tua->file);
    $this->assertNotNull(PemdiBerkas::withTrashed()->find($baru->id));
    Storage::disk(PemdiBerkas::DISK)->assertExists($baru->file);
    Storage::disk(PemdiBerkas::DISK)->assertExists($aktif->file);
  }

  public function test_riwayat_tetap_terbaca_sesudah_berkas_dibuang_permanen(): void
  {
    $berkas = $this->berkas('Laporan', $this->opd);
    $this->masuk()->call('hapus', $berkas->id);

    $berkas->forceDelete();

    $riwayat = PemdiRiwayat::sole();
    $this->assertNull($riwayat->pemdi_berkas_id);
    $this->assertSame('Laporan', $riwayat->judul);
  }

  public function test_admin_memulihkan_berkas_dari_riwayat(): void
  {
    $this->seed();
    $hapus = $this->berkas('Salah Hapus', $this->opd);
    $ubah = $this->berkas('Masih Ada', $this->opd);
    // Berkas yang diubah judulnya lalu dihapus: tombolnya hanya di baris hapus, bukan di baris ubah judul.
    $this->masuk()
      ->call('hapus', $hapus->id)
      ->call('mulaiUbah', $ubah->id)
      ->set('judul', 'Sudah Diubah')
      ->call('simpanJudul')
      ->call('hapus', $ubah->id);
    $this->actingAs(User::first());

    $riwayatHapus = PemdiRiwayat::where('aksi', 'hapus')->where('judul', 'Salah Hapus')->sole();
    $riwayatUbah = PemdiRiwayat::where('aksi', 'ubah_judul')->sole();
    $this->assertTrue($riwayatUbah->berkas->trashed());

    Livewire::test(ListPemdiRiwayats::class)
      ->assertSee('Salah Hapus')
      ->assertSee('Dinas Kesehatan')
      ->assertTableActionVisible('pulihkan', $riwayatHapus)
      ->assertTableActionHidden('pulihkan', $riwayatUbah)
      ->callTableAction('pulihkan', $riwayatHapus);

    $this->assertFalse($hapus->fresh()->trashed());
    $this->get($hapus->fresh()->urlUnduh())->assertOk();

    Livewire::test(ListPemdiRiwayats::class)->assertTableActionHidden('pulihkan', $riwayatHapus);
  }

  public function test_tempat_sampah_di_halaman_indikator_admin(): void
  {
    $this->seed();
    $this->actingAs(User::first());
    $berkas = $this->berkas('Di Sampah', $this->opd);
    $aktif = $this->berkas('Aktif', $this->opd);
    $berkas->delete();
    $panel = ['ownerRecord' => $this->indikator, 'pageClass' => EditPemdiIndikator::class];

    Livewire::test(BerkasRelationManager::class, $panel)
      ->assertCanSeeTableRecords([$aktif])
      ->assertCanNotSeeTableRecords([$berkas])
      ->filterTable('trashed', false)
      ->assertCanSeeTableRecords([$berkas])
      ->assertCanNotSeeTableRecords([$aktif])
      ->assertTableActionHidden('edit', $berkas)
      ->callTableAction('restore', $berkas);

    $this->assertFalse($berkas->fresh()->trashed());

    // Hapus oleh admin juga lewat tempat sampah, lalu bisa dibuang permanen.
    Livewire::test(BerkasRelationManager::class, $panel)->callTableAction('delete', $berkas);
    $this->assertTrue($berkas->fresh()->trashed());
    Storage::disk(PemdiBerkas::DISK)->assertExists($berkas->file);

    Livewire::test(BerkasRelationManager::class, $panel)->filterTable('trashed', false)->callTableAction('forceDelete', $berkas);
    $this->assertNull(PemdiBerkas::withTrashed()->find($berkas->id));
    Storage::disk(PemdiBerkas::DISK)->assertMissing($berkas->file);
  }

  public function test_opd_dengan_berkas_di_tempat_sampah_tidak_bisa_dihapus(): void
  {
    $this->seed();
    $this->actingAs(User::first());
    $this->berkas('Di Sampah', $this->opd)->delete();

    Livewire::test(ListOpds::class)
      ->assertTableActionHidden('delete', $this->opd)
      ->assertTableActionVisible('delete', $this->lain);
  }
}
