<?php

namespace App\Livewire\Pemdi;

use App\Models\Opd;
use App\Models\PemdiBerkas;
use App\Models\PemdiIndikator;
use App\Support\AksesOpd;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Tab Form di halaman indikator: OPD memilih namanya, mengetik kodenya, lalu mengunggah berkas. Berkas langsung
 * tampil di tab Data tanpa verifikasi; yang keliru dikelola OPD sendiri di /pemdi/kelola. Judul awalnya nama berkas asli, seperti
 * unggahan admin. Selesai mengunggah, halaman (Rincian) diberi tahu lewat event `berkas-terunggah`.
 */
class FormUnggah extends Component
{
  use WithFileUploads;

  public const MAKS_BERKAS = 10;

  /** Pengiriman per OPD per jam; membatasi kerusakan bila kode bocor, jauh di atas kebutuhan 20 indikator. */
  public const BATAS_KIRIM_PER_JAM = 30;

  #[Locked]
  public PemdiIndikator $indikator;

  public string $opd_id = '';
  public string $kode = '';
  /** @var list<TemporaryUploadedFile> */
  public array $berkas = [];

  protected function rules(): array
  {
    return [
      ...AksesOpd::ATURAN,
      'berkas' => ['required', 'array', 'max:' . self::MAKS_BERKAS],
      'berkas.*' => PemdiBerkas::aturanUnggahan(),
    ];
  }

  protected function messages(): array
  {
    return [
      ...AksesOpd::PESAN,
      'berkas.required' => 'Pilih minimal satu berkas.',
      'berkas.max' => 'Maksimal ' . self::MAKS_BERKAS . ' berkas sekali kirim.',
      'berkas.*.extensions' => 'Format berkas ini tidak diterima.',
      'berkas.*.max' => 'Ukuran berkas ini melebihi batas.',
    ];
  }

  protected function validationAttributes(): array
  {
    return AksesOpd::ATRIBUT;
  }

  public function updated(string $properti): void
  {
    if ($properti !== 'berkas') {
      $this->validateOnly($properti);

      return;
    }

    // Indeks butir bergeser saat berkas dihapus dari daftar, jadi galat lama tidak lagi menunjuk berkas yang sama.
    $this->resetValidation('berkas*');

    // Daftar yang baru dikosongkan bukan kesalahan; "wajib" baru ditagih saat mengirim.
    if ($this->berkas) {
      $this->validateOnly('berkas');
      $this->validateOnly('berkas.*');
    }
  }

  public function kirim(): void
  {
    if ($terkunci = AksesOpd::pesanTerkunci()) {
      $this->addError('kode', $terkunci);

      return;
    }

    try {
      $data = $this->validate();
    } catch (ValidationException $e) {
      $this->js("setTimeout(() => document.querySelector('#form-unggah [aria-invalid]')?.focus())");

      throw $e;
    }

    $opd = Opd::find($data['opd_id']);

    if (! AksesOpd::periksa($opd, $data['kode'])) {
      $this->addError('kode', 'Kode tidak cocok dengan OPD yang dipilih.');

      return;
    }

    $kunciKirim = "pemdi-unggah:{$opd->id}";

    if (RateLimiter::tooManyAttempts($kunciKirim, self::BATAS_KIRIM_PER_JAM)) {
      $menit = (int) ceil(RateLimiter::availableIn($kunciKirim) / 60);
      $this->addError('berkas', "Batas pengiriman OPD ini tercapai. Coba lagi dalam {$menit} menit.");

      return;
    }

    RateLimiter::hit($kunciKirim, 3600);

    foreach ($this->berkas as $berkas) {
      $this->indikator->berkas()->create([
        'opd_id' => $opd->id,
        'judul' => Str::limit(pathinfo($berkas->getClientOriginalName(), PATHINFO_FILENAME), 255, '') ?: 'Berkas',
        'file' => PemdiBerkas::simpanUnggahan($berkas),
      ]);
    }

    $jumlah = count($this->berkas);
    // OPD dan kode dibiarkan terisi supaya bisa langsung mengirim berkas berikutnya.
    $this->reset('berkas');
    $this->dispatch('berkas-terunggah', pesan: "{$jumlah} berkas dari {$opd->nama} sudah tersimpan dan tampil di daftar ini.");
  }

  public function render(): View
  {
    // Hanya nama dan id: kode OPD tidak boleh ikut terkirim ke peramban.
    return view('livewire.pemdi.form-unggah', ['daftarOpd' => Opd::orderBy('nama')->pluck('nama', 'id')]);
  }
}
