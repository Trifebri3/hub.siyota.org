<?php

namespace App\Http\Controllers;

use App\Mail\HubNotificationMail;
use App\Models\HubAuditLog;
use App\Models\HubEmailCampaign;
use App\Models\HubEmailLog;
use App\Models\HubUser;
use App\Services\HubEmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class EmailCenterController extends Controller
{
    public function __construct(
        private readonly HubEmailService $emailService,
    ) {}

    private function authorizeAdmin(Request $request): HubUser
    {
        $user = $request->user();
        abort_unless($user instanceof HubUser, 403);
        abort_unless($user->isSuperAdmin() || $user->hasAdminPermission('publications') || $user->hasAdminPermission('programs'), 403);

        return $user;
    }

    public function index(Request $request): Response
    {
        $this->authorizeAdmin($request);

        $settings = $this->emailService->getSettings();

        $campaigns = Schema::hasTable('hub_email_campaigns')
            ? HubEmailCampaign::orderByDesc('created_at')->limit(25)->get()
            : collect();

        $logs = Schema::hasTable('hub_email_logs')
            ? HubEmailLog::orderByDesc('created_at')->limit(40)->get()
            : collect();

        $totalSent = Schema::hasTable('hub_email_logs')
            ? HubEmailLog::where('status', 'sent')->count()
            : 0;
        $totalFailed = Schema::hasTable('hub_email_logs')
            ? HubEmailLog::where('status', 'failed')->count()
            : 0;

        $activeSubscribers = HubUser::whereNotNull('email')
            ->where('email', '!=', '')
            ->where(function ($q): void {
                $q->whereNull('account_status')->orWhere('account_status', 'active');
            })
            ->count();

        $roles = HubUser::whereNotNull('role')->distinct()->pluck('role')->filter()->values();
        $regions = HubUser::whereNotNull('region')->distinct()->pluck('region')->filter()->values();

        return Inertia::render('Admin/EmailCenter', [
            'settings' => $settings,
            'campaigns' => $campaigns,
            'logs' => $logs,
            'stats' => [
                'total_sent' => $totalSent,
                'total_failed' => $totalFailed,
                'total_campaigns' => $campaigns->count(),
                'active_subscribers' => $activeSubscribers,
                'mailer' => (string) config('mail.default', 'log'),
                'from_address' => (string) config('mail.from.address', 'hello@example.com'),
            ],
            'roles' => $roles,
            'regions' => $regions,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $user = $this->authorizeAdmin($request);

        $validated = $request->validate([
            'auto_notify_events' => ['boolean'],
            'auto_notify_programs' => ['boolean'],
            'auto_notify_classes' => ['boolean'],
            'auto_notify_challenges' => ['boolean'],
            'sender_name' => ['required', 'string', 'max:120'],
            'reply_to_email' => ['nullable', 'email', 'max:160'],
        ]);

        $settings = $this->emailService->getSettings();
        $settings->fill($validated);
        $settings->save();

        if (Schema::hasTable('hub_audit_logs')) {
            HubAuditLog::create([
                'actor_user_id' => $user->id,
                'actor_name' => $user->full_name,
                'actor_email' => $user->email,
                'workspace_role' => $user->isSuperAdmin() ? 'super_admin' : 'admin',
                'action' => 'Memperbarui pengaturan otomatis Email Center',
                'target_type' => 'hub_email_settings',
                'target_id' => (string) $settings->id,
                'created_at' => now(),
            ]);
        }

        return back()->with('flash_success', 'Pengaturan notifikasi email otomatis berhasil disimpan.');
    }

    public function send(Request $request): RedirectResponse
    {
        $user = $this->authorizeAdmin($request);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'badge_label' => ['nullable', 'string', 'max:60'],
            'body' => ['required', 'string', 'max:10000'],
            'target_audience' => ['required', 'in:all_users,role,region,custom_emails'],
            'role' => ['nullable', 'string', 'max:60'],
            'region' => ['nullable', 'string', 'max:100'],
            'custom_emails' => ['nullable', 'string', 'max:5000'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'url', 'max:300'],
        ]);

        $filter = [
            'role' => $validated['role'] ?? null,
            'region' => $validated['region'] ?? null,
            'emails' => $validated['custom_emails'] ?? null,
        ];

        $recipients = $this->emailService->resolveRecipients($validated['target_audience'], $filter);
        if ($recipients->isEmpty()) {
            return back()->with('flash_error', 'Tidak ada penerima email valid untuk target audiens yang dipilih.');
        }

        $bodyHtml = nl2br(e($validated['body']));

        $campaign = HubEmailCampaign::create([
            'type' => 'manual_broadcast',
            'badge_label' => $validated['badge_label'] ?: 'Pengumuman YOTA HUB',
            'subject' => $validated['subject'],
            'body_html' => $bodyHtml,
            'target_audience' => $validated['target_audience'],
            'target_filter' => $filter,
            'cta_label' => $validated['cta_label'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'total_recipients' => $recipients->count(),
            'status' => 'sending',
            'created_by_user_id' => $user->id,
            'created_by_name' => $user->full_name,
        ]);

        $this->emailService->processCampaign($campaign, $recipients);

        if (Schema::hasTable('hub_audit_logs')) {
            HubAuditLog::create([
                'actor_user_id' => $user->id,
                'actor_name' => $user->full_name,
                'actor_email' => $user->email,
                'workspace_role' => $user->isSuperAdmin() ? 'super_admin' : 'admin',
                'action' => "Mengirim broadcast email \"{$campaign->subject}\" ke {$recipients->count()} penerima",
                'target_type' => 'hub_email_campaign',
                'target_id' => (string) $campaign->id,
                'created_at' => now(),
            ]);
        }

        $campaign->refresh();

        return back()->with('flash_success', "Broadcast selesai diproses: {$campaign->sent_count} terkirim, {$campaign->failed_count} gagal.");
    }

    public function sendTest(Request $request): RedirectResponse
    {
        $user = $this->authorizeAdmin($request);

        $validated = $request->validate([
            'test_email' => ['nullable', 'email', 'max:160'],
            'subject' => ['nullable', 'string', 'max:200'],
            'badge_label' => ['nullable', 'string', 'max:60'],
            'body' => ['nullable', 'string', 'max:10000'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'url', 'max:300'],
        ]);

        $targetEmail = $validated['test_email'] ?: $user->email;
        abort_if(empty($targetEmail), 422, 'Email tujuan test tidak tersedia.');

        $settings = $this->emailService->getSettings();
        $subject = '[TEST] '.($validated['subject'] ?: 'Uji Coba Email Center YOTA HUB');
        $bodyHtml = nl2br(e($validated['body'] ?: 'Ini adalah email uji coba dari Admin Email Center YOTA HUB untuk memastikan konfigurasi SMTP berjalan normal.'));

        try {
            Mail::to($targetEmail)->send(new HubNotificationMail(
                emailSubject: $subject,
                badgeLabel: $validated['badge_label'] ?: 'Test Email',
                bodyHtml: $bodyHtml,
                recipientName: $user->full_name,
                ctaLabel: $validated['cta_label'] ?: 'Buka YOTA HUB',
                ctaUrl: $validated['cta_url'] ?: rtrim((string) config('app.url', 'https://hub.siyota.or.id'), '/'),
                replyToEmail: $settings->reply_to_email,
                senderName: $settings->sender_name,
            ));

            if (Schema::hasTable('hub_email_logs')) {
                HubEmailLog::create([
                    'recipient_email' => $targetEmail,
                    'recipient_name' => $user->full_name,
                    'subject' => $subject,
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
            }

            return back()->with('flash_success', "Test email berhasil dikirim ke {$targetEmail}.");
        } catch (\Throwable $e) {
            return back()->with('flash_error', 'Gagal mengirim test email: '.$e->getMessage());
        }
    }
}
