<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Organisasi Perangkat Daerah yang mengunggah berkas PEMDI dari situs publik. Situs tidak punya akun OPD, jadi `kode`
 * berfungsi seperti PIN: satu-satunya bukti pengirim, dan tidak boleh tampil di halaman publik.
 */
class Opd extends Model
{
  public const PANJANG_KODE = 6;

  /**
   * Isi kode acak: huruf besar, huruf kecil, dan angka, tanpa yang mudah tertukar (O/0, I/l/1), karena kode diketik dari
   * pesan atau kertas dan salah ketik memakan jatah percobaan. 56 karakter, jadi 6 karakter = 30,8 miliar kemungkinan.
   */
  public const HURUF_KODE = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';

  /** Bentuk kode yang sah. Lebih longgar dari HURUF_KODE, supaya kode isian admin tetap bisa dipakai. */
  public const POLA_KODE = '/^[A-Za-z0-9]{' . self::PANJANG_KODE . '}$/';

  protected $table = 'opd';
  protected $guarded = [];

  public function berkas(): HasMany
  {
    return $this->hasMany(PemdiBerkas::class);
  }

  /**
   * Kode acak yang belum dipakai OPD lain. Di MySQL pengecekan ini mengabaikan besar-kecil huruf, sama seperti indeks
   * unik kolomnya, jadi tidak ada dua OPD yang kodenya hanya beda kapital.
   */
  public static function kodeBaru(): string
  {
    do {
      $kode = collect(range(1, self::PANJANG_KODE))
        ->map(fn () => Str::charAt(static::HURUF_KODE, random_int(0, strlen(static::HURUF_KODE) - 1)))
        ->implode('');
    } while (static::where('kode', $kode)->exists());

    return $kode;
  }
}
