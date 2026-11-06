<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Masuk;
use App\Filament\Pages\Auth\Profil;
use App\Filament\Widgets\RingkasanStats;
use App\Models\PengajuanLayanan;
use App\Support\BackupDatabase;
use App\Support\WaktuWita;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Masuk::class)
            ->profile(Profil::class, isSimple: false)
            ->brandName('Diskominfo Kendari')
            // Lambang Kota Kendari + tanda Komdigi putih (view filament.admin.logo); topbar admin dibuat biru
            // agar sesuai aturan logo di atas biru.
            ->brandLogo(fn () => view('filament.admin.logo'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.ico'))
            // Skala biru-* situs publik. Palet hasil Color::hex() hanya mengambil hue, sehingga shade 600
            // terlalu terang untuk teks putih. Abu-abu diberi rona biru; ujung gelapnya = mode gelap situs.
            ->colors([
                'primary' => $this->palet([
                    50 => '#f2f7fd', 100 => '#e2edfa', 200 => '#c0d8f4', 300 => '#8bb9ea', 400 => '#4f95dc', 500 => '#2777c8',
                    600 => '#0b4ea2', 700 => '#0d478e', 800 => '#0f3c75', 900 => '#0b2f5c', 950 => '#071f3d',
                ]),
                'gray' => $this->palet([
                    50 => '#f3f6fb', 100 => '#e7edf5', 200 => '#dbe3ef', 300 => '#bccadb', 400 => '#8c9db5', 500 => '#5f7290',
                    600 => '#475a76', 700 => '#33465f', 800 => '#1d3558', 900 => '#0c2344', 950 => '#05152b',
                ]),
            ])
            // IBM Plex Sans di-host sendiri (public/fonts); @font-face ada di view gaya admin.
            ->font('IBM Plex Sans', provider: LocalFontProvider::class)
            // Selalu terang, sama dengan situs publik: pengalih tema di menu akun ikut hilang.
            ->darkMode(false)
            // Pindah halaman lewat wire:navigate, tanpa memuat ulang dokumen. Unduhan backup dan tautan
            // pemicu modalnya dikecualikan: keduanya bukan halaman panel.
            ->spa()
            ->spaUrlExceptions(fn (): array => ['#backup-database', route('filament.admin.backup-database')])
            ->maxContentWidth(Width::Full)
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.admin.gaya'))
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, fn () => view('filament.admin.bilah-atas'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.admin.skrip-jam'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.admin.modal-backup'))
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups(['Layanan', 'Konten', 'PEMDI', 'Profil Dinas', 'Pengaturan'])
            // Menu membuka modal konfirmasi (view modal-backup), baru tombol di dalamnya mengunduh.
            ->navigationItems([
                NavigationItem::make('Backup Database')
                    ->url('#backup-database')
                    ->icon(Heroicon::OutlinedCircleStack)
                    ->group('Pengaturan'),
            ])
            ->authenticatedRoutes(function () {
                Route::get('backup-database', fn () => response()->streamDownload(
                    fn () => BackupDatabase::tulis(fopen('php://output', 'w')),
                    'backup-database-' . WaktuWita::sekarang()->format('Y-m-d-His') . '.sql',
                    ['Content-Type' => 'application/sql'],
                ))->name('backup-database');

                // Surat dan KTP pengajuan ada di disk privat; hanya admin yang login bisa membukanya.
                // Ditampilkan langsung (inline) supaya PDF/gambar bisa diperiksa tanpa diunduh dulu.
                Route::get('pengajuan-layanan/{pengajuan}/{berkas}', function (PengajuanLayanan $pengajuan, string $berkas) {
                    $path = $pengajuan->{$berkas};
                    abort_unless($path && Storage::disk(PengajuanLayanan::DISK)->exists($path), 404);

                    return Storage::disk(PengajuanLayanan::DISK)->response($path, "{$berkas}-{$pengajuan->nomor}." . pathinfo($path, PATHINFO_EXTENSION));
                })->whereIn('berkas', ['surat', 'ktp'])->name('pengajuan-berkas');
            })
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                RingkasanStats::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * @param  array<int, string>  $hex
     * @return array<int, string>
     */
    private function palet(array $hex): array
    {
        return array_map(Color::convertToOklch(...), $hex);
    }
}
