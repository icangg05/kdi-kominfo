{{-- Daftar kode OPD untuk PdfKodeOpd. Dirender dompdf, jadi gayanya CSS sederhana di sini, bukan kelas Tailwind situs. --}}
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Daftar Kode OPD</title>
  <style>
    @page { margin: 18mm 16mm 20mm; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 10pt; line-height: 1.35; color: #16233a; }
    .instansi { margin: 0; font-size: 9pt; font-weight: bold; color: #0b4ea2; }
    h1 { margin: 3pt 0 2pt; font-size: 18pt; color: #0b2f5c; }
    .waktu { margin: 0 0 10pt; font-size: 9pt; color: #51607a; }
    .rahasia { margin: 0 0 12pt; padding: 7pt 9pt; border: 0.75pt solid #d8a5a0; background: #fdf3f2; font-size: 9pt; color: #a12a20; }
    table { width: 100%; border-collapse: collapse; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    th { padding: 6pt 8pt; background: #0b2f5c; color: #ffffff; font-size: 8.5pt; text-align: left; }
    td { padding: 5pt 8pt; border-bottom: 0.75pt solid #dbe3ef; vertical-align: top; }
    .no { width: 28pt; text-align: right; }
    .kode { width: 72pt; }
    td.no { color: #51607a; }
    td.kode { font-family: 'DejaVu Sans Mono', monospace; font-size: 10.5pt; }
  </style>
</head>
<body>
  <p class="instansi">Dinas Komunikasi dan Informatika Kota Kendari</p>
  <h1>Daftar Kode OPD</h1>
  <p class="waktu">{{ $daftar->count() }} OPD, dicetak {{ $dicetak }} WITA</p>
  <p class="rahasia">
    <strong>Rahasia.</strong> Tiap kode hanya untuk OPD pemiliknya, karena kode ini bisa dipakai mengunggah, mengubah, dan
    menghapus berkas PEMDI OPD tersebut. Huruf besar dan kecil dibedakan.
  </p>

  <table>
    <thead>
      <tr>
        <th class="no">No</th>
        <th>Nama OPD</th>
        <th class="kode">Kode</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($daftar as $opd)
        <tr>
          <td class="no">{{ $loop->iteration }}</td>
          <td>{{ $opd->nama }}</td>
          <td class="kode">{{ $opd->kode }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</body>
</html>
