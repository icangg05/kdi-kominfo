<?php

namespace App\Filament\Resources\PemdiIndikators\RelationManagers;

use App\Models\PemdiBerkas;
use App\Support\KompresGambar;
use App\Support\Situs;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

/**
 * Berkas pendukung satu indikator PEMDI, kiriman OPD dari situs publik (Pemdi\FormUnggah) dan unggahan admin. Di sini
 * banyak berkas bisa diunggah sekaligus dan formatnya bebas; judul awalnya nama berkas asli (tanpa ekstensi), bisa
 * diubah sesudahnya. Gambar JPEG/PNG/WebP dikompres jadi WebP. Berkas yang dihapus (oleh admin atau OPD) tampil lewat
 * filter tempat sampah dan bisa dipulihkan atau dibuang permanen.
 */
class BerkasRelationManager extends RelationManager
{
    protected static string $relationship = 'berkas';

    protected static ?string $title = 'Berkas Pendukung';

    /** Dipakai unggah (banyak berkas) dan ubah (satu berkas pengganti). */
    private static function unggahan(string $nama): FileUpload
    {
        $maks = config('app.upload.file_maks_kb');

        return FileUpload::make($nama)
            ->disk(PemdiBerkas::DISK)
            ->directory('pemdi')
            ->visibility('private')
            ->maxSize($maks)
            ->saveUploadedFileUsing(KompresGambar::simpan(...))
            ->required()
            ->helperText('Format bebas: dokumen, gambar, video, atau arsip. Maksimal ' . ($maks / 1024) . ' MB per berkas; gambar JPG, PNG, dan WebP dikompres otomatis.');
    }

    /**
     * Pratinjau berkas bukan gambar: lembar berkas dengan label ekstensinya (PDF, DOCX, ...), berwarna menurut jenis.
     * Dibuat sebagai SVG data URI supaya tidak butuh view atau CSS tambahan; panel admin tidak punya build Vite.
     */
    private static function ikonBerkas(PemdiBerkas $berkas): string
    {
        $warna = ['dokumen' => '#0b4ea2', 'video' => '#2f3f9e'][$berkas->jenis] ?? '#475a76';
        $ekstensi = strtoupper(Str::limit($berkas->ekstensi(), 4, ''));
        $label = $ekstensi === '' ? '' : sprintf(
            '<rect x="5" y="18" width="30" height="13" rx="2" fill="%s"/><text x="20" y="27.6" text-anchor="middle" font-family="IBM Plex Sans,Segoe UI,Arial,sans-serif" font-size="%s" font-weight="700" fill="#fff">%s</text>',
            $warna,
            strlen($ekstensi) > 3 ? '8' : '9',
            e($ekstensi),
        );

        return 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="4" fill="#f2f7fd"/>'
            . '<path d="M12 5.5h12l6 6v23H12z" fill="#fff" stroke="#8bb9ea"/><path d="M24 5.5v6h6" fill="none" stroke="#8bb9ea"/>'
            . $label . '</svg>'
        );
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('judul')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                self::unggahan('file')
                    ->label('Berkas')
                    ->placeholder('Seret berkas pengganti ke sini atau klik untuk memilih')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel('berkas')
            ->pluralModelLabel('berkas')
            ->recordTitleAttribute('judul')
            ->columns([
                TextColumn::make('no')->label('No')->rowIndex(),
                ImageColumn::make('pratinjau')
                    ->label('')
                    // Alamat berkas di tempat sampah sudah 404, jadi pratinjaunya jatuh ke ikon.
                    ->state(fn (PemdiBerkas $record): ?string => $record->jenis === 'gambar' && ! $record->trashed() ? url($record->urlLihat()) : null)
                    ->defaultImageUrl(fn (PemdiBerkas $record): string => self::ikonBerkas($record))
                    ->imageSize(40)
                    ->square(),
                TextColumn::make('judul')
                    ->searchable()
                    ->wrap()
                    ->description(fn (PemdiBerkas $record): string => strtoupper($record->ekstensi() ?: 'berkas') . ' · ' . Situs::ukuran($record->ukuran)),
                TextColumn::make('jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PemdiBerkas::JENIS[$state]['label'] ?? $state),
                TextColumn::make('opd.nama')
                    ->label('Pengirim')
                    ->placeholder('Admin')
                    ->wrap(),
                TextColumn::make('created_at')->label('Diunggah')->date('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('jenis')->options(array_map(fn (array $j): string => $j['label'], PemdiBerkas::JENIS)),
                SelectFilter::make('opd_id')->label('OPD')->relationship('opd', 'nama')->searchable()->preload(),
                TrashedFilter::make()->label('Tempat sampah'),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([SoftDeletingScope::class]))
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('unggah')
                    ->label('Unggah berkas')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->modalHeading('Unggah berkas pendukung')
                    ->modalSubmitActionLabel('Simpan')
                    ->schema([
                        self::unggahan('berkas')
                            ->label('Berkas')
                            ->multiple()
                            ->storeFileNamesIn('nama_asli')
                            ->placeholder('Seret beberapa berkas sekaligus ke sini atau klik untuk memilih'),
                        // Diisi FileUpload (path => nama asli); tanpa komponen di path ini, nilainya tidak ikut ke $data.
                        Hidden::make('nama_asli'),
                    ])
                    ->action(function (array $data): void {
                        foreach ($data['berkas'] as $path) {
                            $this->getOwnerRecord()->berkas()->create([
                                'judul' => pathinfo($data['nama_asli'][$path] ?? $path, PATHINFO_FILENAME),
                                'file' => $path,
                            ]);
                        }

                        Notification::make()->title(count($data['berkas']) . ' berkas tersimpan')->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('buka')
                    ->label(fn (PemdiBerkas $record): string => $record->bisaDilihat() ? 'Lihat' : 'Unduh')
                    ->icon(fn (PemdiBerkas $record): Heroicon => $record->bisaDilihat() ? Heroicon::OutlinedEye : Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->url(fn (PemdiBerkas $record): string => $record->urlLihat() ?? $record->urlUnduh(), shouldOpenInNewTab: true)
                    ->hidden(fn (PemdiBerkas $record): bool => $record->trashed()),
                EditAction::make()->hidden(fn (PemdiBerkas $record): bool => $record->trashed()),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
