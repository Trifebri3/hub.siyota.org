<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Auth\KeycloakBffController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\HubController;
use App\Http\Controllers\JoinApplicationController;
use App\Http\Controllers\MessagingController;
use Illuminate\Support\Facades\Route;

// OIDC BFF Authentication (Keycloak id.siyota.or.id)
Route::get('/auth/login', [KeycloakBffController::class, 'redirect'])->name('auth.login');
Route::get('/auth/callback', [KeycloakBffController::class, 'callback'])->name('auth.callback');
Route::post('/auth/backchannel-logout', [KeycloakBffController::class, 'backchannelLogout'])->name('auth.backchannel-logout');
Route::post('/auth/logout', [KeycloakBffController::class, 'logout'])->name('auth.logout');
Route::post('/auth/demo-login', [KeycloakBffController::class, 'demoLogin'])->name('auth.demo-login');

// 6 Menu Utama YOTA Hub
Route::get('/', [HubController::class, 'home'])->name('hub.home');
Route::get('/kegiatan', [HubController::class, 'activities'])->name('hub.activities');
Route::get('/komunitas', [HubController::class, 'communities'])->name('hub.communities');
Route::get('/temukan', [HubController::class, 'discover'])->name('hub.discover');
Route::get('/pesan', [MessagingController::class, 'index'])->name('hub.messages');
Route::post('/pesan/percakapan/{conversation}/kirim', [MessagingController::class, 'send'])->name('hub.messages.send');
Route::post('/pesan/pesan/{message}/reaksi', [MessagingController::class, 'react'])->name('hub.messages.react');
Route::post('/pesan/pesan/{message}/pin', [MessagingController::class, 'togglePin'])->name('hub.messages.pin');
Route::get('/profil', [HubController::class, 'profile'])->name('hub.profile');

// Pengajuan Keanggotaan & Rekrutmen Volunteer
Route::get('/bergabung', [JoinApplicationController::class, 'create'])->name('hub.join');
Route::post('/bergabung', [JoinApplicationController::class, 'store'])->name('hub.join.store');

// Aksi Kegiatan (Daftar, Batalkan, QR Check-in)
Route::post('/kegiatan/{event}/daftar', [ActivityController::class, 'register'])->name('hub.activities.register');
Route::delete('/kegiatan/{event}/daftar', [ActivityController::class, 'cancel'])->name('hub.activities.cancel');
Route::post('/kegiatan/{event}/checkin', [ActivityController::class, 'checkIn'])->name('hub.activities.checkin');

// Aksi Komunitas Hybrid (Gabung / Keluar)
Route::post('/komunitas/{community}/gabung', [CommunityController::class, 'join'])->name('hub.communities.join');
Route::delete('/komunitas/{community}/gabung', [CommunityController::class, 'leave'])->name('hub.communities.leave');

// Aksi Temukan Kawan (Opt-in Lokasi, QR Scan, Koneksi, Blokir, Lapor)
Route::post('/temukan/visibilitas', [HubController::class, 'toggleNearbyVisibility'])->name('hub.discover.visibility');
Route::post('/temukan/qr', [DiscoveryController::class, 'scanQr'])->name('hub.discover.qr');
Route::post('/temukan/koneksi', [DiscoveryController::class, 'connect'])->name('hub.discover.connect');
Route::post('/temukan/koneksi/{connection}/terima', [DiscoveryController::class, 'accept'])->name('hub.discover.accept');
Route::post('/temukan/koneksi/{connection}/blokir', [DiscoveryController::class, 'block'])->name('hub.discover.block');
Route::post('/temukan/laporkan', [DiscoveryController::class, 'report'])->name('hub.discover.report');
