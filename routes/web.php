<?php

use App\Http\Controllers\App\Banner\BannerController;
use App\Http\Controllers\App\CampusHiring\CampusHiringController;
use App\Http\Controllers\App\HakAkses\HakAksesController;
use App\Http\Controllers\App\Home\HomeController;
use App\Http\Controllers\App\Landingpage\LandingpageController;
use App\Http\Controllers\App\LowonganPekerjaan\LowonganPekerjaanController;
use App\Http\Controllers\App\Perusahaan\PerusahaanController;
use App\Http\Controllers\App\Todo\TodoController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\App\Pengumuman\PengumumanController;
use App\Http\Controllers\App\Berita\BeritaController;
use App\Http\Controllers\App\Artikel\ArtikelController;
use App\Http\Controllers\Guest\GuestSurveyController;
use App\Http\Controllers\App\UserSurvey\UserSurveyController;

Route::middleware(['throttle:req-limit', 'handle.inertia'])->group(function () {

    Route::post('/apply-campus-hiring', [LandingpageController::class, 'storeLamaran'])
        ->name('landing.lamar-campus-hiring')
        ->middleware([\App\Http\Middleware\OptionalAuthMiddleware::class]);

    // ==========================================================
    // 1. GROUP LANDING PAGE (SISI USER / PUBLIK)
    //    URL Bersih: /berita, /artikel, /pengumuman
    // ==========================================================
    Route::middleware(['throttle:req-limit', \App\Http\Middleware\OptionalAuthMiddleware::class])->group(function () {

    Route::get('/', [LandingpageController::class, 'index'])
        ->name('landing.index');

    Route::get('/berita', [LandingpageController::class, 'berita'])
        ->name('landing.berita');

    Route::get('/berita/{id}', [LandingpageController::class, 'detailBerita'])
        ->name('landing.berita.detail');

    Route::get('/pengumuman', [LandingpageController::class, 'pengumuman'])
        ->name('landing.pengumuman');

    Route::get('/pengumuman/{id}', [LandingpageController::class, 'detailPengumuman'])
        ->name('landing.pengumuman.detail');

    Route::get('/artikel', [LandingpageController::class, 'artikel'])
        ->name('landing.artikel');

    Route::get('/artikel/{id}', [LandingpageController::class, 'detailArtikel'])
        ->name('landing.artikel.detail');

    Route::get('/daftar-perusahaan', [LandingpageController::class, 'perusahaan'])
        ->name('landing.perusahaan');

    Route::get('/daftar-lowongan', [LandingpageController::class, 'lowongan'])
        ->name('landing.lowongan');

    Route::get('/program-campus-hiring', [LandingpageController::class, 'campusHiring'])
        ->name('landing.campus-hiring');
});
    // ==========================================================
    // 2. AUTHENTICATION & SSO
    // ==========================================================
    Route::group(['prefix' => 'sso'], function () {
        Route::get('/callback', [AuthController::class, 'ssoCallback'])->name('sso.callback');
    });

    Route::prefix('auth')->group(function () {
        Route::get('/login', [AuthController::class, 'login'])->name('auth.login');
        Route::post('/login-check', [AuthController::class, 'postLoginCheck'])->name('auth.login-check');
        Route::post('/login-post', [AuthController::class, 'postLogin'])->name('auth.login-post');
        Route::get('/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/totp', [AuthController::class, 'totp'])->name('auth.totp');
        Route::post('/totp-post', [AuthController::class, 'postTotp'])->name('auth.totp-post');
    });

    // ==========================================================
    // 3. SURVEY GUEST
    // ==========================================================
    Route::prefix('survey')->group(function () {
        Route::get('/', [GuestSurveyController::class, 'showAccessPage'])->name('survey.access');
        Route::post('/check', [GuestSurveyController::class, 'checkToken'])->name('survey.check');
        Route::get('/form/{token}', [GuestSurveyController::class, 'showForm'])->name('survey.form');
        Route::post('/submit', [GuestSurveyController::class, 'submit'])->name('survey.submit');
    });

    // ==========================================================
    // 4. ADMIN DASHBOARD (SISI ADMIN)
    //    Wajib Login. Semua URL ditambahkan prefix 'app/' 
    //    agar TIDAK BENTROK dengan Landing Page.
    // ==========================================================
    Route::group(['middleware' => 'check.auth'], function () {
        Route::get('/dashboard', [HomeController::class, 'index'])->name('home');

        // Hak Akses
        Route::prefix('hak-akses')->group(function () {
            Route::get('/', [HakAksesController::class, 'index'])->name('hak-akses');
            Route::post('/change', [HakAksesController::class, 'postChange'])->name('hak-akses.change-post');
            Route::post('/delete', [HakAksesController::class, 'postDelete'])->name('hak-akses.delete-post');
            Route::post('/delete-selected', [HakAksesController::class, 'postDeleteSelected'])->name('hak-akses.delete-selected-post');
        });

        // Todo
        Route::prefix('todo')->group(function () {
            Route::get('/', [TodoController::class, 'index'])->name('todo');
            Route::post('/change', [TodoController::class, 'postChange'])->name('todo.change-post');
            Route::post('/delete', [TodoController::class, 'postDelete'])->name('todo.delete-post');
        });

        // Perusahaan
        Route::prefix('perusahaan')->group(function () {
            Route::get('/', [PerusahaanController::class, 'index'])->name('perusahaan');
            Route::post('/change', [PerusahaanController::class, 'postChange'])->name('perusahaan.change-post');
            Route::post('/delete', [PerusahaanController::class, 'postDelete'])->name('perusahaan.delete-post');
        });

        // --- ADMIN PENGUMUMAN (Prefix: /app/pengumuman) ---
        Route::prefix('app/pengumuman')->name('pengumuman.')->group(function () {
            Route::get('/', [PengumumanController::class, 'index'])->name('index');
            Route::post('/change', [PengumumanController::class, 'postChange'])->name('change');
            Route::post('/delete', [PengumumanController::class, 'postDelete'])->name('delete');
        });

        // --- ADMIN BERITA (Prefix: /app/berita) ---
        // Catatan: route name tetap 'berita.index' agar sidebar tidak error
        Route::prefix('app/berita')->name('berita.')->group(function () {
            Route::get('/', [BeritaController::class, 'index'])->name('index');
            Route::post('/change', [BeritaController::class, 'postChange'])->name('store');
            Route::post('/delete', [BeritaController::class, 'postDelete'])->name('delete');
        });

        // --- ADMIN ARTIKEL (Prefix: /app/artikel) ---
        // Perbaikan: Kita gunakan group tapi mendefinisikan nama route 'artikel' secara eksplisit
        // untuk index agar Test yang mencari route('artikel') berhasil.
        Route::prefix('app/artikel')->group(function () {
            
            // Route Index (Menjadi: route('artikel'))
            // Ini untuk memperbaiki error "Route [artikel] not defined" di test
            Route::get('/', [ArtikelController::class, 'index'])->name('artikel');

            // Group untuk action lainnya (change, delete, detail)
            // Menggunakan prefix nama 'artikel.' -> hasil: artikel.change-post, dll.
            Route::name('artikel.')->group(function () {
                Route::post('/change', [ArtikelController::class, 'postChange'])->name('change-post');
                Route::post('/delete', [ArtikelController::class, 'postDelete'])->name('delete-post');
                Route::get('/detail/{id}', [ArtikelController::class, 'show'])->name('detail');
            });
        });

        // Admin User Survey
        Route::prefix('app/user-survey')->group(function () {
            Route::get('/', [UserSurveyController::class, 'index'])->name('user-survey');
            Route::post('/store', [UserSurveyController::class, 'store'])->name('user-survey.store');
            Route::post('/delete', [UserSurveyController::class, 'destroy'])->name('user-survey.delete');
            Route::get('/export', [UserSurveyController::class, 'export'])->name('user-survey.export');
        });

        // Lowongan
        Route::prefix('lowongan-pekerjaan')->group(function () {
            Route::get('/', [LowonganPekerjaanController::class, 'index'])->name('lowongan-pekerjaan');
            Route::post('/change', [LowonganPekerjaanController::class, 'postChange'])->name('lowongan-pekerjaan.change-post');
            Route::post('/delete', [LowonganPekerjaanController::class, 'postDelete'])->name('lowongan-pekerjaan.delete-post');
        });

        // Campus Hiring
        Route::prefix('campus-hiring')->group(function () {
            Route::get('/', [CampusHiringController::class, 'index'])->name('campus-hiring');
            Route::post('/change', [CampusHiringController::class, 'postChange'])->name('campus-hiring.change-post');
            Route::post('/delete', [CampusHiringController::class, 'postDelete'])->name('campus-hiring.delete-post');
            Route::get('/download/{id}', [CampusHiringController::class, 'downloadApplicants'])->name('campus-hiring.download');
        });

        // Banner
        Route::prefix('banner')->group(function () {
            Route::get('/', [BannerController::class, 'index'])->name('banner');
            Route::post('/change', [BannerController::class, 'postChange'])->name('banner.change-post');
            Route::post('/delete', [BannerController::class, 'postDelete'])->name('banner.delete-post');
        });
    });
});