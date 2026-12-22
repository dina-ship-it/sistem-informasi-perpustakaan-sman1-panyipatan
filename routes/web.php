<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DendaController;
use App\Http\Controllers\Admin\KatalogController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Siswa\DashboardController as SiswaDashboardController;
use App\Http\Controllers\Siswa\DendaController as SiswaDendaController;
use App\Http\Controllers\Siswa\KatalogController as SiswaKatalogController;
use App\Http\Controllers\Siswa\NotificationController as SiswaNotificationController;
use App\Http\Controllers\Siswa\PeminjamanController as SiswaPeminjamanController;
use App\Http\Controllers\Siswa\ProfileController as SiswaProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

/* ---------- Webhook Midtrans (publik: tanpa login, tanpa CSRF; diverifikasi lewat signature_key) ---------- */
Route::post('/midtrans/notifikasi', [DendaController::class, 'notifikasi'])->name('midtrans.notification');

/* ---------- Autentikasi ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/* ---------- Dashboard per peran (ganti closure dengan controller/view) ---------- */
Route::middleware('auth')->group(function () {

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Notifikasi
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');

        // Profil saya
        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::post('/profil/foto', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
        Route::delete('/profil/foto', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');

        // Kelola Pengguna
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('users');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('users.store');
        Route::get('/pengguna/{user}', [PenggunaController::class, 'show'])->name('users.show');
        Route::put('/pengguna/{user}', [PenggunaController::class, 'update'])->name('users.update');
        Route::post('/pengguna/{user}/reset-password', [PenggunaController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/pengguna/{user}', [PenggunaController::class, 'destroy'])->name('users.destroy');

        // Katalog & Koleksi
        Route::get('/katalog', [KatalogController::class, 'index'])->name('catalog');

        // Import buku (taruh sebelum route {buku} supaya "template" tidak dianggap id buku)
        Route::get('/katalog/template', [KatalogController::class, 'template'])->name('katalog.template');
        Route::post('/katalog/import', [KatalogController::class, 'import'])->name('katalog.import');

        Route::get('/katalog/{buku}', [KatalogController::class, 'show'])->whereNumber('buku')->name('catalog.show');
        Route::post('/katalog', [KatalogController::class, 'store'])->name('catalog.store');
        Route::put('/katalog/{buku}', [KatalogController::class, 'update'])->name('catalog.update');
        Route::delete('/katalog/{buku}', [KatalogController::class, 'destroy'])->name('catalog.destroy');

        Route::post('/katalog/kategori', [KategoriController::class, 'store'])->name('catalog.categories.store');
        Route::delete('/katalog/kategori/{kategori}', [KategoriController::class, 'destroy'])->name('catalog.categories.destroy');

        // Denda & Pembayaran
        Route::prefix('denda')->group(function () {
            Route::get('/', [DendaController::class, 'index'])->name('fines');
            Route::post('/', [DendaController::class, 'store'])->name('fines.store');
            Route::post('/{denda}/midtrans', [DendaController::class, 'bayarMidtrans'])->whereNumber('denda')->name('fines.midtrans');
            Route::post('/{denda}/konfirmasi', [DendaController::class, 'konfirmasiManual'])->whereNumber('denda')->name('fines.confirm');
            Route::post('/{denda}/batal', [DendaController::class, 'batalkan'])->whereNumber('denda')->name('fines.cancel');
            Route::delete('/{denda}', [DendaController::class, 'destroy'])->whereNumber('denda')->name('fines.destroy');
        });

        Route::view('/log-whatsapp', 'admin.placeholder', ['title' => 'Log WhatsApp'])->name('whatsapp');
        Route::view('/pengaturan', 'admin.placeholder', ['title' => 'Pengaturan Sistem'])->name('settings');
    });

    Route::prefix('petugas')->name('petugas.')->middleware('role:petugas,admin')->group(function () {
        Route::get('/dashboard', fn () => 'Dashboard Petugas')->name('dashboard');
    });

    Route::prefix('kepala')->name('kepala.')->middleware('role:kepala,admin')->group(function () {
        Route::get('/dashboard', fn () => 'Dashboard Kepala Sekolah')->name('dashboard');
    });

    Route::prefix('guru')->name('guru.')->middleware('role:guru')->group(function () {
        Route::get('/dashboard', fn () => 'Dashboard Guru')->name('dashboard');
    });

    Route::prefix('siswa')->name('siswa.')->middleware('role:siswa')->group(function () {
        Route::get('/dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');

        // Notifikasi (tandai semua sudah dibaca)
        Route::post('/notifications/read-all', [SiswaNotificationController::class, 'readAll'])->name('notifications.readAll');

        // Katalog Buku
        Route::get('/katalog', [SiswaKatalogController::class, 'index'])->name('katalog');
        Route::post('/katalog/{buku}/pinjam', [SiswaKatalogController::class, 'pinjam'])->whereNumber('buku')->name('katalog.pinjam');

        // Riwayat Peminjaman
        Route::get('/peminjaman', [SiswaPeminjamanController::class, 'index'])->name('peminjaman');
        Route::post('/peminjaman/{peminjaman}/perpanjang', [SiswaPeminjamanController::class, 'perpanjang'])->whereNumber('peminjaman')->name('peminjaman.extend');

        // Denda & Pembayaran
        Route::get('/denda', [SiswaDendaController::class, 'index'])->name('fines');
        Route::post('/denda/{denda}/bayar', [SiswaDendaController::class, 'bayar'])->whereNumber('denda')->name('fines.pay');

        // Profil Saya
        Route::get('/profil', [SiswaProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [SiswaProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/password', [SiswaProfileController::class, 'updatePassword'])->name('profile.password');
        Route::post('/profil/foto', [SiswaProfileController::class, 'updatePhoto'])->name('profile.photo');
        Route::delete('/profil/foto', [SiswaProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    });
});