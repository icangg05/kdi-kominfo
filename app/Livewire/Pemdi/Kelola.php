<?php

namespace App\Livewire\Pemdi;

use App\Livewire\HalamanSitus;
use App\Models\Opd;
use App\Models\PemdiBerkas;
use App\Models\PemdiRiwayat;
use App\Support\AksesOpd;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * /pemdi/kelola: OPD mengelola berkas kirimannya sendiri tanpa akun, cukup dengan kode OPD (AksesOpd). Hanya berkas
 * ber-`opd_id` OPD itu yang bisa disentuh, dan pemiliknya dicek ulang di server pada setiap aksi. Kode yang bocor kini
 * bisa dipakai menghapus, jadi hapus dan ganti selalu lewat tempat sampah dan tercatat di PemdiRiwayat.
 */
class Kelola extends Component
{
  use HalamanSitus;
  use WithFileUploads;

  public string $opd_id = '';
  public string $kode = '';

  /** Berkas yang sedang diubah atau diganti; hanya satu formulir yang terbuka sekaligus. */
  public ?int $ubahId = null;
  public string $judul = '';
  public ?int $gantiId = null;
  /** @var TemporaryUploadedFile|null */
  public $pengganti;

  /** Pemberitahuan hasil aksi terakhir. */
  public ?string $pesan = null;

  public function masuk(): void
  {
    // Waktu tunggu tampil lewat `tunggu` di render, bukan addError: galat Livewire tersimpan antar-request, jadi pesannya
    // masih menempel sesudah hitung mundur selesai.
    if (AksesOpd::detikTungguKelola()) {
      return;
    }

    $data = $this->validate(AksesOpd::ATURAN, AksesOpd::PESAN, AksesOpd::ATRIBUT);
    $opd = Opd::find($data['opd_id']);

    if (! AksesOpd::periksaKelola($opd, $data['kode'])) {
      if (! AksesOpd::detikTungguKelola()) {
        $this->addError('kode', 'Kode tidak cocok dengan OPD yang dipilih.');
      }

      return;
    }

    AksesOpd::buka($opd);
    $this->reset('opd_id', 'kode', 'pesan');
  }

  public function keluar(): void
  {
    AksesOpd::tutup();
    $this->batal();
  }

  public function mulaiUbah(int $id): void
  {
    if (! $opd = $this->opdAktif()) {
      return;
    }

    $berkas = $this->milik($opd, $id);
    $this->batal();
    $this->ubahId = $berkas->id;
    $this->judul = $berkas->judul;
  }

  public function simpanJudul(): void
  {
    if (! $opd = $this->opdAktif()) {
      return;
    }

    $berkas = $this->milik($opd, $this->ubahId);
    $data = $this->validate(['judul' => ['required', 'string', 'max:255']], [], ['judul' => 'judul berkas']);
    $lama = $berkas->judul;
    $baru = trim($data['judul']);

    if ($baru !== $lama) {
      DB::transaction(function () use ($opd, $berkas, $baru, $lama) {
        $berkas->update(['judul' => $baru]);
        PemdiRiwayat::catat($opd, 'ubah_judul', $berkas, "Judul lama: {$lama}");
      });
    }

    $this->batal();
    $this->pesan = 'Judul berkas tersimpan.';
  }

  public function mulaiGanti(int $id): void
  {
    if (! $opd = $this->opdAktif()) {
      return;
    }

    $berkas = $this->milik($opd, $id);
    $this->batal();
    $this->gantiId = $berkas->id;
  }

  /** Berkas baru menggantikan yang lama di daftar; yang lama masuk tempat sampah supaya tetap bisa dipulihkan. */
  public function simpanPengganti(): void
  {
    if (! $opd = $this->opdAktif()) {
      return;
    }

    $lama = $this->milik($opd, $this->gantiId);

    $this->validate(
      ['pengganti' => ['required', ...PemdiBerkas::aturanUnggahan()]],
      ['pengganti.extensions' => 'Format berkas ini tidak diterima.', 'pengganti.max' => 'Ukuran berkas ini melebihi batas.'],
      ['pengganti' => 'berkas pengganti'],
    );

    // Satu jatah dengan formulir unggah: mengganti juga menambah isi disk selama masa tempat sampah.
    $kunci = "pemdi-unggah:{$opd->id}";

    if (RateLimiter::tooManyAttempts($kunci, FormUnggah::BATAS_KIRIM_PER_JAM)) {
      $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);
      $this->addError('pengganti', "Batas pengiriman OPD ini tercapai. Coba lagi dalam {$menit} menit.");

      return;
    }

    RateLimiter::hit($kunci, 3600);
    $file = PemdiBerkas::simpanUnggahan($this->pengganti);

    DB::transaction(function () use ($opd, $lama, $file) {
      $lama->indikator->berkas()->create(['opd_id' => $opd->id, 'judul' => $lama->judul, 'file' => $file]);
      $lama->delete();
      PemdiRiwayat::catat($opd, 'ganti', $lama);
    });

    $this->batal();
    $this->pesan = 'Berkas diganti. Berkas lama masih bisa dipulihkan Diskominfo selama ' . PemdiBerkas::HARI_SAMPAH . ' hari.';
  }

  public function hapus(int $id): void
  {
    if (! $opd = $this->opdAktif()) {
      return;
    }

    $berkas = $this->milik($opd, $id);

    DB::transaction(function () use ($opd, $berkas) {
      $berkas->delete();
      PemdiRiwayat::catat($opd, 'hapus', $berkas);
    });

    $this->batal();
    $this->pesan = "Berkas \"{$berkas->judul}\" dihapus. Diskominfo masih bisa memulihkannya selama " . PemdiBerkas::HARI_SAMPAH . ' hari.';
  }

  public function batal(): void
  {
    $this->reset('ubahId', 'judul', 'gantiId', 'pengganti', 'pesan');
    $this->resetValidation();
  }

  /** OPD yang sedang membuka halaman ini, dicek ulang di setiap aksi karena aksesnya bisa berakhir kapan saja. */
  private function opdAktif(): ?Opd
  {
    $opd = AksesOpd::opd();

    if (! $opd) {
      $this->batal();
      $this->pesan = 'Akses sudah berakhir. Ketik kode OPD lagi untuk melanjutkan.';
    }

    return $opd;
  }

  /** Id berasal dari peramban, jadi berkas selalu dicari di antara milik OPD ini saja. */
  private function milik(Opd $opd, ?int $id): PemdiBerkas
  {
    return $opd->berkas()->findOrFail($id);
  }

  public function render(): View
  {
    $opd = AksesOpd::opd();

    return $this->halaman('livewire.pemdi.kelola', 'Kelola Berkas OPD', [
      'opd' => $opd,
      'daftar' => $opd?->berkas()->with('indikator')->latest()->latest('id')->get()->sortBy('indikator.nomor')->groupBy('pemdi_indikator_id'),
      // Hanya nama dan id: kode OPD tidak boleh ikut terkirim ke peramban.
      'daftarOpd' => $opd ? collect() : Opd::orderBy('nama')->pluck('nama', 'id'),
      'tunggu' => $opd ? 0 : AksesOpd::detikTungguKelola(),
    ], ['noindex' => true, 'deskripsi' => 'Kelola berkas PEMDI yang dikirim OPD dengan kode OPD.']);
  }
}
