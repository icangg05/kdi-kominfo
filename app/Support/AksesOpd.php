<?php

namespace App\Support;

use App\Models\Opd;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Akses OPD tanpa akun: OPD membuktikan dirinya dengan kode (lihat Opd). Kode salah dibatasi per IP, terpisah untuk
 * formulir unggah dan halaman kelola. Sesudah kode cocok, halaman kelola terbuka lewat sesi yang berakhir sendiri bila
 * tidak dipakai, dan langsung berakhir bila admin mengganti kode OPD itu.
 */
final class AksesOpd
{
  /** Formulir unggah: kode salah per IP per 15 menit. Kode pendek, jadi batas inilah yang menahan tebakan. */
  public const BATAS_SALAH = 5;

  /** Halaman kelola: sesudah sekian kode salah, IP itu menunggu DETIK_TUNGGU_KELOLA. */
  public const BATAS_SALAH_KELOLA = 3;

  public const DETIK_TUNGGU_KELOLA = 60;

  /** Komputer kantor sering dipakai bersama, jadi akses tidak boleh terbuka lama. */
  public const MENIT_SESI = 30;

  public const ATURAN = [
    'opd_id' => ['required', 'exists:opd,id'],
    'kode' => ['required', 'regex:' . Opd::POLA_KODE],
  ];

  public const PESAN = [
    'opd_id.required' => 'Pilih OPD Anda.',
    'kode.regex' => 'Kode OPD terdiri dari ' . Opd::PANJANG_KODE . ' huruf atau angka.',
  ];

  public const ATRIBUT = ['opd_id' => 'OPD', 'kode' => 'kode OPD'];

  private const SESI = 'pemdi_opd';

  /** Pesan untuk ditampilkan bila IP ini sedang terkunci karena terlalu banyak kode salah. */
  public static function pesanTerkunci(): ?string
  {
    if (! RateLimiter::tooManyAttempts(self::kunciBatas(), self::BATAS_SALAH)) {
      return null;
    }

    $menit = (int) ceil(RateLimiter::availableIn(self::kunciBatas()) / 60);

    return "Terlalu banyak percobaan kode yang salah. Coba lagi dalam {$menit} menit.";
  }

  /** Dibandingkan di PHP, bukan lewat kueri: collation kolom `kode` mengabaikan besar-kecil huruf. */
  public static function periksa(Opd $opd, string $kode): bool
  {
    if (hash_equals($opd->kode, $kode)) {
      return true;
    }

    RateLimiter::hit(self::kunciBatas(), 15 * 60);

    return false;
  }

  /** Sisa detik sebelum IP ini boleh mencoba kode lagi di halaman kelola; 0 bila tidak sedang menunggu. */
  public static function detikTungguKelola(): int
  {
    if (! RateLimiter::tooManyAttempts(self::kunciTungguKelola(), 1)) {
      return 0;
    }

    // availableIn dibulatkan per detik, jadi bisa 0 walau kuncinya masih berlaku di detik terakhir.
    return max(1, RateLimiter::availableIn(self::kunciTungguKelola()));
  }

  /**
   * Waktu tunggu punya kunci sendiri yang baru dibuat pada kesalahan terakhir: RateLimiter menghitung mundur dari
   * kesalahan pertama, jadi dengan satu kunci, salah di detik 0, 50, dan 59 hanya menunggu 1 detik.
   */
  public static function periksaKelola(Opd $opd, string $kode): bool
  {
    if (hash_equals($opd->kode, $kode)) {
      return true;
    }

    $kunci = 'pemdi-kelola:' . request()->ip();

    if (RateLimiter::hit($kunci, 15 * 60) >= self::BATAS_SALAH_KELOLA) {
      RateLimiter::clear($kunci);
      RateLimiter::hit(self::kunciTungguKelola(), self::DETIK_TUNGGU_KELOLA);
    }

    return false;
  }

  public static function buka(Opd $opd): void
  {
    session()->regenerate();
    session()->put(self::SESI, ['id' => $opd->id, 'sidik' => self::sidik($opd), 'aktif' => now()->getTimestamp()]);
  }

  /** OPD yang sedang membuka halaman kelola; null bila belum, sudah habis waktunya, atau kodenya sudah diganti. */
  public static function opd(): ?Opd
  {
    $sesi = session(self::SESI);

    if (! $sesi) {
      return null;
    }

    $opd = Opd::find($sesi['id']);

    if (! $opd || ! hash_equals($sesi['sidik'], self::sidik($opd)) || now()->getTimestamp() - $sesi['aktif'] > self::MENIT_SESI * 60) {
      self::tutup();

      return null;
    }

    session()->put(self::SESI . '.aktif', now()->getTimestamp());

    return $opd;
  }

  public static function tutup(): void
  {
    session()->forget(self::SESI);
  }

  private static function kunciBatas(): string
  {
    return 'pemdi-kode:' . request()->ip();
  }

  private static function kunciTungguKelola(): string
  {
    return 'pemdi-kelola-tunggu:' . request()->ip();
  }

  /** Sidik kode, bukan kodenya: sesi tersimpan di basis data dan ikut terbawa di backup. */
  private static function sidik(Opd $opd): string
  {
    return hash_hmac('sha256', $opd->kode, config('app.key'));
  }
}
