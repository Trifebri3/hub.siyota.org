<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AdminStudioController;
use App\Http\Controllers\Auth\KeycloakBffController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\EcosystemIntegrationController;
use App\Http\Controllers\EmailCenterController;
use App\Http\Controllers\HubController;
use App\Http\Controllers\HubPublicationController;
use App\Http\Controllers\HubV7AdminController;
use App\Http\Controllers\HubV7UserController;
use App\Http\Controllers\JoinApplicationController;
use App\Http\Controllers\MessagingController;
use App\Http\Controllers\PublicCatalogController;
use App\Http\Controllers\SiagaController;
use Illuminate\Support\Facades\Route;

// Public Catalog API (synced with siyota.or.id/hub)
Route::get('/api/public/catalog', [PublicCatalogController::class, 'index'])->name('api.public.catalog');
Route::get('/api/public/avatar/{yotaId}', function (string $yotaId) {
    $hubUser = \App\Models\HubUser::where('yota_id', $yotaId)->first(['avatar_url']);
    $url = $hubUser?->avatar_url;
    if ($url && str_starts_with($url, '/')) {
        $url = rtrim((string) config('yota.apps.hub', 'https://hub.siyota.or.id'), '/').$url;
    }

    return response()->json(['avatar_url' => $url ?: null]);
})->name('api.public.avatar');
Route::post('/api/ecosystem/sync', [EcosystemIntegrationController::class, 'receiveSync'])->name('api.ecosystem.sync');
Route::post('/api/ecosystem/biotag/adoptions/sync', [EcosystemIntegrationController::class, 'receiveBioTagAdoptionSync'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->name('api.ecosystem.biotag.adoptions.sync');
Route::post('/api/ecosystem/publication-status', [HubPublicationController::class, 'receiveStatus'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->name('api.ecosystem.publication-status');

// Login Portal, Registrasi SSO SIYOTA Core, & OIDC BFF Authentication
Route::get('/login', [KeycloakBffController::class, 'showLogin'])->name('hub.login');
Route::post('/login', [KeycloakBffController::class, 'loginStandard'])->name('hub.login.attempt');
Route::get('/register', [KeycloakBffController::class, 'showRegister'])->name('hub.register');
Route::post('/register', [KeycloakBffController::class, 'register'])->name('hub.register.store');
Route::get('/email/verify-notice', [KeycloakBffController::class, 'showVerifyNotice'])->name('hub.verification.notice');
Route::post('/email/resend-verification', [KeycloakBffController::class, 'resendVerification'])->name('hub.verification.resend');
Route::get('/forgot-password', [KeycloakBffController::class, 'showForgotPassword'])->name('hub.password.request');
Route::post('/forgot-password', [KeycloakBffController::class, 'sendForgotPassword'])->name('hub.password.email');
Route::get('/reset-password/{token}', [KeycloakBffController::class, 'showResetPassword'])->name('hub.password.reset');
Route::post('/reset-password', [KeycloakBffController::class, 'resetPassword'])->name('hub.password.update');
Route::post('/profil/password', [KeycloakBffController::class, 'changePassword'])->name('hub.password.change');
Route::get('/auth/login', [KeycloakBffController::class, 'redirect'])->name('auth.login');
Route::get('/auth/callback', [KeycloakBffController::class, 'callback'])->name('auth.callback');
Route::post('/auth/backchannel-logout', [KeycloakBffController::class, 'backchannelLogout'])->name('auth.backchannel-logout');
Route::post('/auth/logout', [KeycloakBffController::class, 'logout'])->name('auth.logout');
Route::post('/auth/demo-login', [KeycloakBffController::class, 'demoLogin'])->name('auth.demo-login');

// Menu Utama YOTA Hub V6 (Beranda, Jelajah/Kegiatan, Ruang/Komunitas, Temukan, Pesan, Saya/Profil, Siaga)
Route::get('/', [HubController::class, 'home'])->name('hub.home');
Route::get('/kegiatan', [HubController::class, 'activities'])->name('hub.activities');
Route::redirect('/jelajah', '/kegiatan');
Route::get('/komunitas', [HubController::class, 'communities'])->name('hub.communities');
Route::redirect('/ruang', '/komunitas');
Route::get('/temukan', [HubController::class, 'discover'])->name('hub.discover');
Route::get('/pesan', [MessagingController::class, 'index'])->name('hub.messages');
Route::post('/pesan/percakapan/{conversation}/kirim', [MessagingController::class, 'send'])->name('hub.messages.send');
Route::post('/pesan/pesan/{message}/reaksi', [MessagingController::class, 'react'])->name('hub.messages.react');
Route::post('/pesan/pesan/{message}/pin', [MessagingController::class, 'togglePin'])->name('hub.messages.pin');
Route::get('/profil', [HubController::class, 'profile'])->name('hub.profile');
Route::post('/profil/avatar', [HubController::class, 'updateAvatar'])->name('hub.profile.avatar');
Route::redirect('/saya', '/profil');
Route::get('/misi', [HubController::class, 'missions'])->name('hub.missions');
Route::post('/misi/{mission}/selesai', [HubController::class, 'completeMission'])->name('hub.missions.complete');
Route::get('/ruang-karya', [HubController::class, 'works'])->name('hub.works');
Route::post('/ruang-karya', [HubController::class, 'storeWork'])->name('hub.works.store');
Route::get('/publikasi-saya', [HubPublicationController::class, 'index'])->name('hub.publications.index');
Route::post('/publikasi-saya', [HubPublicationController::class, 'store'])->name('hub.publications.store');
Route::post('/publikasi-saya/upload-image', [HubPublicationController::class, 'uploadImage'])->name('hub.publications.upload-image');
Route::put('/publikasi-saya/{publication}', [HubPublicationController::class, 'update'])->name('hub.publications.update');
Route::delete('/publikasi-saya/{publication}', [HubPublicationController::class, 'destroy'])->name('hub.publications.destroy');
Route::post('/publikasi-saya/{publication}/submit', [HubPublicationController::class, 'submitForReview'])->name('hub.publications.submit');
Route::post('/publikasi-saya/{publication}/comment', [HubPublicationController::class, 'postComment'])->name('hub.publications.comment');
Route::get('/peta-petualangan', [HubController::class, 'adventureMap'])->name('hub.adventure-map');
Route::get('/tiket-saya', [HubController::class, 'tickets'])->name('hub.tickets');

// Siaga (Cek Harian, Tas Siaga, P3K, Rencana Rumah Privat, Quiz)
Route::get('/siaga', [SiagaController::class, 'index'])->name('hub.siaga');
Route::post('/siaga/checkin', [SiagaController::class, 'storeCheckin'])->name('hub.siaga.checkin');
Route::post('/siaga/checklist', [SiagaController::class, 'saveChecklist'])->name('hub.siaga.checklist');
Route::post('/siaga/quiz', [SiagaController::class, 'submitQuiz'])->name('hub.siaga.quiz');

// SIYOTA Admin & Super Admin Management System
Route::get('/admin', [AdminStudioController::class, 'dashboard'])->name('hub.admin.index');
Route::get('/super-admin', [AdminStudioController::class, 'dashboard'])->name('hub.super-admin.index');
Route::get('/admin/guide', [AdminStudioController::class, 'guide'])->name('hub.admin.guide');
Route::get('/admin/studio', [AdminStudioController::class, 'dashboard'])->name('hub.admin.studio');
Route::get('/admin/folders', [AdminStudioController::class, 'folders'])->name('hub.admin.folders');
Route::get('/admin/folders/{folder}', [AdminStudioController::class, 'folders'])->name('hub.admin.folders.show');
Route::get('/admin/m/{module}', [AdminStudioController::class, 'module'])->name('hub.admin.module');
Route::get('/admin/approvals', [AdminStudioController::class, 'approvals'])->name('hub.admin.approvals');
Route::get('/admin/directory', [AdminStudioController::class, 'directory'])->name('hub.admin.directory');
Route::get('/admin/access', [AdminStudioController::class, 'access'])->name('hub.admin.access');
Route::get('/admin/audit', [AdminStudioController::class, 'audit'])->name('hub.admin.audit');
Route::get('/admin/analytics', [AdminStudioController::class, 'analytics'])->name('hub.admin.analytics');
Route::get('/admin/integrations', [AdminStudioController::class, 'integrations'])->name('hub.admin.integrations');
Route::get('/admin/email-center', [EmailCenterController::class, 'index'])->name('hub.admin.email-center');
Route::post('/admin/email-center/send', [EmailCenterController::class, 'send'])->name('hub.admin.email-center.send');
Route::post('/admin/email-center/test', [EmailCenterController::class, 'sendTest'])->name('hub.admin.email-center.test');
Route::patch('/admin/email-center/settings', [EmailCenterController::class, 'updateSettings'])->name('hub.admin.email-center.settings');
Route::post('/admin/programs', [AdminStudioController::class, 'storeProgram'])->name('hub.admin.programs.store');
Route::patch('/admin/programs/{event}/status', [AdminStudioController::class, 'toggleProgramStatus'])->name('hub.admin.programs.toggle');
Route::patch('/admin/programs/{event}/config', [AdminStudioController::class, 'saveProgramConfig'])->name('hub.admin.programs.config');
Route::patch('/admin/programs/{event}/integration', [EcosystemIntegrationController::class, 'saveProgramIntegration'])->name('hub.admin.programs.integration');
Route::post('/admin/integrations/reconcile', [EcosystemIntegrationController::class, 'reconcile'])->name('hub.admin.integrations.reconcile');
Route::post('/admin/people/bulk', [AdminStudioController::class, 'bulkPeopleAction'])->name('hub.admin.people.bulk');
Route::patch('/admin/registrations/{registration}/checkin', [AdminStudioController::class, 'manualCheckin'])->name('hub.admin.registrations.checkin');
Route::post('/admin/registrations/scan-qr', [AdminStudioController::class, 'scanQr'])->name('hub.admin.registrations.scan-qr');
Route::patch('/admin/reports/{report}/resolve', [AdminStudioController::class, 'resolveReport'])->name('hub.admin.reports.resolve');
Route::patch('/admin/users/{hubUser}/access', [AdminStudioController::class, 'updateUserAccess'])->name('hub.admin.users.access');
Route::post('/admin/users', [AdminStudioController::class, 'storeHubUser'])->name('hub.admin.users.store');
Route::post('/admin/users/{hubUser}/impersonate', [AdminStudioController::class, 'impersonateUser'])->name('hub.admin.users.impersonate');
Route::post('/admin/impersonate/stop', [AdminStudioController::class, 'stopImpersonate'])->name('hub.admin.impersonate.stop');
Route::patch('/admin/features/{key}/toggle', [AdminStudioController::class, 'toggleFeature'])->name('hub.admin.features.toggle');
Route::post('/admin/studio/banners', [AdminStudioController::class, 'storeBanner'])->name('hub.admin.banners.store');
Route::patch('/admin/studio/banners/{banner}/toggle', [AdminStudioController::class, 'toggleBanner'])->name('hub.admin.banners.toggle');
Route::delete('/admin/studio/banners/{banner}', [AdminStudioController::class, 'destroyBanner'])->name('hub.admin.banners.destroy');
Route::post('/admin/studio/missions', [AdminStudioController::class, 'storeMission'])->name('hub.admin.missions.store');
Route::patch('/admin/studio/missions/{mission}/toggle', [AdminStudioController::class, 'toggleMission'])->name('hub.admin.missions.toggle');

// Pengajuan Keanggotaan & Rekrutmen Volunteer
Route::get('/bergabung', [JoinApplicationController::class, 'create'])->name('hub.join');
Route::post('/bergabung', [JoinApplicationController::class, 'store'])->name('hub.join.store');

// Aksi Kegiatan (Daftar, Batalkan, QR Check-in, & Gerbang Seminar Gratis YOTA EDU)
Route::post('/kegiatan/{event}/daftar', [ActivityController::class, 'register'])->name('hub.activities.register');
Route::delete('/kegiatan/{event}/daftar', [ActivityController::class, 'cancel'])->name('hub.activities.cancel');
Route::post('/kegiatan/{event}/checkin', [ActivityController::class, 'checkIn'])->name('hub.activities.checkin');
Route::post('/kegiatan/edu/{productId}/daftar', [HubController::class, 'enrollEduSeminar'])->name('hub.activities.edu.enroll');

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

// YOTA HUB V7 — Workspace Switch, User Experience Flows, Admin Wizard, Checkpoint Scanner & Super Admin
Route::middleware('auth')->group(function (): void {
    Route::post('/workspace/switch-mode', [HubV7UserController::class, 'switchMode'])->name('hub.workspace.switch');
    Route::get('/onboarding', [HubV7UserController::class, 'onboarding'])->name('hub.onboarding');
    Route::post('/onboarding', [HubV7UserController::class, 'saveOnboarding'])->name('hub.onboarding.save');
    Route::get('/aktivitas', [HubV7UserController::class, 'activities'])->name('hub.activities.mine');
    Route::get('/kredensial', [HubV7UserController::class, 'credentials'])->name('hub.credentials');
    Route::get('/adopsi-pohon', [HubV7UserController::class, 'bioTagAdoptions'])->name('hub.biotag.index');
    Route::post('/adopsi-pohon', [HubV7UserController::class, 'adoptBioTagTree'])->name('hub.biotag.adopt');
    Route::get('/challenge', [HubV7UserController::class, 'challenges'])->name('hub.challenges');
    Route::post('/challenge/{challengeId}/submit', [HubV7UserController::class, 'submitChallenge'])->name('hub.challenges.submit');
    Route::get('/ide/{slug}', [HubV7UserController::class, 'ideaRoom'])->name('hub.ideas.show');
    Route::post('/ide/{ideaId}/join', [HubV7UserController::class, 'requestJoinIdea'])->name('hub.ideas.join');
    Route::post('/ide/{ideaId}/progress', [HubV7UserController::class, 'postIdeaProgress'])->name('hub.ideas.progress');
    Route::post('/ide/{ideaId}/official-collaborator', [HubV7UserController::class, 'requestOfficialCollaborator'])->name('hub.ideas.official');
    Route::get('/rewards', [HubV7UserController::class, 'rewards'])->name('hub.rewards');
    Route::post('/rewards/{rewardId}/redeem', [HubV7UserController::class, 'redeemReward'])->name('hub.rewards.redeem');

    // Admin Program V7 (Server-side RBAC + Workspace Mode Isolation)
    Route::middleware('hub.permission:events.create')->group(function (): void {
        Route::get('/admin/events/create', [HubV7AdminController::class, 'eventWizard'])->name('hub.admin.events.wizard');
        Route::post('/admin/events/wizard', [HubV7AdminController::class, 'storeEventWizard'])->name('hub.admin.events.wizard.store');
    });
    Route::post('/admin/attendance/scan', [HubV7AdminController::class, 'scanCheckpoint'])
        ->middleware('hub.permission:attendance.scan')
        ->name('hub.admin.attendance.scan');
    Route::get('/admin/siaga/aggregate', [HubV7AdminController::class, 'siagaAggregate'])
        ->middleware('hub.permission:siaga.aggregate')
        ->name('hub.admin.siaga.aggregate');

    // Super Admin V7 Governance
    Route::middleware('hub.permission:governance.manage')->group(function (): void {
        Route::post('/super-admin/folders', [HubV7AdminController::class, 'storeFolder'])->name('hub.super-admin.folders.store');
        Route::post('/super-admin/folders/delegate', [HubV7AdminController::class, 'assignFolderRole'])->name('hub.super-admin.folders.delegate');
        Route::post('/super-admin/approvals/{approvalId}/review', [HubV7AdminController::class, 'reviewApproval'])->name('hub.super-admin.approvals.review');
    });
});
