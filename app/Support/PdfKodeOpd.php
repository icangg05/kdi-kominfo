<?php

namespace App\Support;

use App\Models\Opd;
use Dompdf\Dompdf;

/**
 * PDF semua OPD beserta kodenya, supaya Diskominfo bisa membagikan kode tanpa menyalin satu per satu. Isinya setara
 * kunci semua OPD, jadi hanya keluar lewat tombol di panel admin (ListOpds), tidak lewat rute yang bisa dibuka langsung.
 */
final class PdfKodeOpd
{
  public static function nama(): string
  {
    return 'kode-opd-' . WaktuWita::sekarang()->format('Y-m-d') . '.pdf';
  }

  public static function html(): string
  {
    return view('pdf.kode-opd', [
      'daftar' => Opd::orderBy('nama')->get(['nama', 'kode']),
      'dicetak' => WaktuWita::sekarang()->translatedFormat('j F Y, H.i'),
    ])->render();
  }

  public static function isi(): string
  {
    $pdf = new Dompdf();
    $pdf->loadHtml(self::html());
    $pdf->setPaper('A4');
    $pdf->addInfo('Title', 'Daftar Kode OPD');
    $pdf->render();

    $kanvas = $pdf->getCanvas();
    $kanvas->page_text(
      $kanvas->get_width() - 112,
      $kanvas->get_height() - 34,
      'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
      $pdf->getFontMetrics()->getFont('helvetica'),
      8,
      [0.32, 0.38, 0.48],
    );

    return $pdf->output();
  }
}
