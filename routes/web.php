<?php

use App\Http\Controllers\Admin\ServiceRecapPdfController;
use App\Http\Controllers\Admin\ServiceRequestAttachmentController;
use App\Http\Controllers\Admin\ServiceRequestLetterController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\GuestBookController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InformationRequestController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\LetterVerificationController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\OfficialController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\PublicWidgetController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\ServiceSurveyController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StatisticController;
use App\Services\TenantContext;
use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;

// Route untuk SEO & Robots
Route::get('/sitemap.xml', [SitemapController::class, 'index']);
Route::get('/robots.txt', [SitemapController::class, 'robots']);
Route::get('/feed', [SitemapController::class, 'feed'])->name('feed');

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/profil', [PageController::class, 'profil'])->name('profil');
Route::get('/layanan', [PageController::class, 'layanan'])->name('layanan');
Route::post('/layanan/ajukan', [ServiceRequestController::class, 'store'])
    ->name('service-requests.store')
    ->middleware(['throttle:5,1', 'public.form.protect']);
Route::get('/layanan/lacak', [ServiceRequestController::class, 'track'])
    ->name('service-requests.track')
    ->middleware('throttle:15,1');
Route::post('/layanan/unduh-surat', [ServiceRequestController::class, 'downloadSignedLetter'])
    ->name('service-requests.download-letter')
    ->middleware('throttle:10,1');
Route::get('/verifikasi/{token}', [LetterVerificationController::class, 'show'])
    ->name('letters.verify')
    ->middleware('throttle:30,1');

Route::middleware(FilamentAuthenticate::class)->prefix('admin')->group(function () {
    Route::get('/service-request-attachments/{attachment}/preview', [ServiceRequestAttachmentController::class, 'preview'])
        ->name('admin.service-request-attachments.preview');
    Route::get('/service-request-attachments/{attachment}/download', [ServiceRequestAttachmentController::class, 'download'])
        ->name('admin.service-request-attachments.download');
    Route::get('/service-request-letters/{serviceRequest}/{type}/preview', [ServiceRequestLetterController::class, 'preview'])
        ->name('admin.service-request-letters.preview');
    Route::get('/service-request-letters/{serviceRequest}/{type}/download', [ServiceRequestLetterController::class, 'download'])
        ->name('admin.service-request-letters.download');
    Route::get('/service-recap/signed/{recapDocument}', [ServiceRecapPdfController::class, 'downloadSigned'])
        ->name('admin.service-recap.signed');
    Route::get('/service-recap/preview/{module}', ServiceRecapPdfController::class)
        ->name('admin.service-recap.preview');
});

Route::get('/kontak', [PageController::class, 'kontak'])->name('kontak');
Route::get('/faq', [PageController::class, 'faq'])->name('faq.index');
Route::get('/peta-situs', [PageController::class, 'sitemap'])->name('sitemap.page');
Route::get('/ppid', [PageController::class, 'ppid'])->name('ppid.index');
Route::post('/ppid/permohonan', [InformationRequestController::class, 'store'])
    ->name('ppid.requests.store')
    ->middleware(['throttle:5,1', 'public.form.protect']);
Route::get('/ppid/lacak', [InformationRequestController::class, 'track'])
    ->name('ppid.requests.track')
    ->middleware('throttle:15,1');
Route::get('/ppid/unduh', [InformationRequestController::class, 'downloadResponse'])
    ->name('ppid.requests.download')
    ->middleware('throttle:15,1');
Route::get('/cari', [SearchController::class, 'index'])->name('search.index');
Route::get('/kebijakan-privasi', [PageController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('/potensi', [PageController::class, 'potensi'])->name('potensi');
Route::get('/peta', [MapController::class, 'index'])->name('peta.index');

Route::get('/buku-tamu', [GuestBookController::class, 'index'])->name('guest-book.index');
Route::post('/buku-tamu', [GuestBookController::class, 'store'])
    ->name('guest-book.store')
    ->middleware(['throttle:5,1', 'public.form.protect']);

Route::get('/pengaduan', [ComplaintController::class, 'index'])->name('complaints.index');
Route::post('/pengaduan', [ComplaintController::class, 'store'])
    ->name('complaints.store')
    ->middleware(['throttle:5,1', 'public.form.protect']);
Route::get('/pengaduan/lacak', [ComplaintController::class, 'track'])
    ->name('complaints.track')
    ->middleware('throttle:15,1');

Route::get('/survei', [ServiceSurveyController::class, 'index'])->name('survei.index');
Route::post('/survei', [ServiceSurveyController::class, 'store'])
    ->name('survei.store')
    ->middleware(['throttle:5,1', 'public.form.protect']);

Route::get('/aparatur', [OfficialController::class, 'index'])->name('officials.index');
Route::get('/lembaga', [InstitutionController::class, 'index'])->name('institutions.index');

Route::get('/berita', [PostController::class, 'index'])->name('posts.index');
Route::get('/berita/{slug}', [PostController::class, 'show'])->name('posts.show');

Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('announcements.index');
Route::get('/agenda', [AgendaController::class, 'index'])->name('agendas.index');
Route::get('/agenda/{agenda:slug}/ics', [AgendaController::class, 'ics'])->name('agendas.ics');

Route::get('/galeri', [GalleryController::class, 'index'])->name('galleries.index');
Route::get('/dokumen', [DocumentController::class, 'index'])->name('documents.index');

Route::get('/statistik', [StatisticController::class, 'index'])->name('statistics.index');
Route::get('/api/widgets/public-info', [PublicWidgetController::class, 'index'])->name('widgets.public-info');

Route::get('/dataset', [DatasetController::class, 'index'])->name('datasets.index');
Route::get('/dataset/download/{type}', [DatasetController::class, 'download'])
    ->name('datasets.download')
    ->middleware('throttle:10,1');

Route::get('/publikasi', [PublicationController::class, 'index'])->name('publications.index');

Route::get('/init', function () {
    if (! auth()->user()?->hasRole('super_admin')) {
        abort(403, 'Akses ditolak. Hanya Super Admin yang dapat mengakses perbaikan media storage ini.');
    }

    $src = storage_path('app/public');
    $dst = public_path('storage');

    // Pastikan folder public/storage dibuat sebagai folder fisik
    if (! file_exists($dst)) {
        if (! @mkdir($dst, 0755, true)) {
            return 'Gagal membuat folder public/storage fisik. Harap buat folder tersebut secara manual melalui cPanel File Manager dengan hak akses 755.';
        }
    }

    // Fungsi rekursif menyalin isi folder
    $copyRecursive = function ($src, $dst) use (&$copyRecursive) {
        if (! file_exists($src)) {
            return;
        }
        $dir = opendir($src);
        @mkdir($dst, 0755, true);
        while (false !== ($file = readdir($dir))) {
            if (($file != '.') && ($file != '..')) {
                if (is_dir($src.'/'.$file)) {
                    $copyRecursive($src.'/'.$file, $dst.'/'.$file);
                } else {
                    @copy($src.'/'.$file, $dst.'/'.$file);
                }
            }
        }
        closedir($dir);
    };

    $copyRecursive($src, $dst);

    // Perbaiki tautan 404 di DB jika file .webp fisik tidak ada tetapi tautan di DB sudah terlanjur ber-ekstensi .webp
    $tablesAndColumns = [
        'posts' => ['featured_image'],
        'officials' => ['photo'],
        'popup_infographics' => ['image'],
        'galleries' => ['image'],
        'village_potentials' => ['image'],
        'kelurahan_potentials' => ['image'],
        'institutions' => ['logo'],
        'publications' => ['cover'],
        'settings' => ['value'],
    ];

    $revertedCount = 0;
    foreach ($tablesAndColumns as $table => $columns) {
        if (! Schema::hasTable($table)) {
            continue;
        }
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }

            $rows = DB::table($table)
                ->where($column, 'LIKE', '%.webp')
                ->get();

            foreach ($rows as $row) {
                $val = $row->{$column};
                if (! $val) {
                    continue;
                }

                $fullWebpPath = storage_path('app/public/'.ltrim($val, '/'));
                $publicWebpPath = public_path('storage/'.ltrim($val, '/'));

                // Jika file .webp fisiknya tidak ada di storage_path maupun public_path
                if (! file_exists($fullWebpPath) && ! file_exists($publicWebpPath)) {
                    $basePathWithoutExt = preg_replace('/\.webp$/i', '', $val);
                    $foundExt = null;

                    // 1. Coba konversi file asli (.jpg/.jpeg/.png) ke .webp di tempat jika file fisiknya ada
                    foreach (['.jpg', '.jpeg', '.png', '.JPG', '.JPEG', '.PNG'] as $testExt) {
                        $origFile = storage_path('app/public/'.ltrim($basePathWithoutExt.$testExt, '/'));
                        $publicOrigFile = public_path('storage/'.ltrim($basePathWithoutExt.$testExt, '/'));
                        $targetOrigFile = file_exists($origFile) ? $origFile : (file_exists($publicOrigFile) ? $publicOrigFile : null);

                        if ($targetOrigFile) {
                            $img = null;
                            $lowerExt = strtolower($testExt);
                            if (in_array($lowerExt, ['.jpg', '.jpeg']) && function_exists('imagecreatefromjpeg')) {
                                $img = @imagecreatefromjpeg($targetOrigFile);
                            } elseif ($lowerExt === '.png' && function_exists('imagecreatefrompng')) {
                                $img = @imagecreatefrompng($targetOrigFile);
                            }

                            if ($img) {
                                @imagewebp($img, $fullWebpPath, 82);
                                imagedestroy($img);
                                @copy($fullWebpPath, $publicWebpPath);
                                $foundExt = 'converted_to_webp';
                                break;
                            } else {
                                $foundExt = $basePathWithoutExt.$testExt;
                                break;
                            }
                        }
                    }

                    // 2. Jika tidak ada file fisik untuk dikonversi, kembalikan tautan DB ke ekstensi asli atau .jpg/.png
                    if ($foundExt !== 'converted_to_webp') {
                        $targetValue = $foundExt ?: ($basePathWithoutExt.'.jpg');
                        DB::table($table)
                            ->where('id', $row->id)
                            ->update([$column => $targetValue]);
                        $revertedCount++;
                    }
                }
            }
        }
    }

    // Bersihkan cache aplikasi agar data beranda/slider langsung terbarui
    Cache::flush();

    return "Berhasil menyalin data media, memulihkan {$revertedCount} tautan gambar 404 & menghapus cache aplikasi!";
})->middleware('auth');

// Endpoint pratinjau Livewire yang kompatibel dengan reverse proxy/Hostinger CDN
// Hostinger CDN memotong query string (signature) pada URL berekstensi gambar,
// sehingga rute kustom ini menangani validasi signature, autentikasi sesi, serta menyajikan file secara inline.
Route::get('/livewire/preview-file/{filename}', function (string $filename) {
    abort_if(str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\'), 404);

    $disk = FileUploadConfiguration::disk();
    $path = FileUploadConfiguration::path($filename);
    $storage = Storage::disk($disk);

    abort_unless($storage->exists($path), 404);

    // Izinkan akses hanya jika URL bertanda tangan sah ATAU pengguna terautentikasi pada kelurahan yang sesuai
    $user = auth()->user();
    $activeTenant = app(TenantContext::class)->get();
    $isTenantAuthorized = $user !== null && (
        ! $activeTenant
        || (int) $user->kelurahan_id === (int) $activeTenant->id
        || (Schema::hasTable('roles') && $user->hasRole('super_admin'))
    );
    $isAuthorized = request()->hasValidSignature() || $isTenantAuthorized;

    abort_unless($isAuthorized, 401);

    $mimeType = $storage->mimeType($path) ?: 'application/octet-stream';
    $safeInlineMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];
    $disposition = in_array($mimeType, $safeInlineMimes, true) ? 'inline' : 'attachment';

    return response()->file($storage->path($path), [
        'Content-Type' => $mimeType,
        'Content-Disposition' => $disposition.'; filename="'.basename($filename).'"',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->name('livewire.preview-file')->middleware('web');
