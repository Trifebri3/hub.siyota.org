<?php

namespace App\Services;

use App\Mail\HubNotificationMail;
use App\Models\HubEmailCampaign;
use App\Models\HubEmailLog;
use App\Models\HubEmailSetting;
use App\Models\HubUser;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class HubEmailService
{
    public function getSettings(): HubEmailSetting
    {
        if (! Schema::hasTable('hub_email_settings')) {
            return new HubEmailSetting([
                'auto_notify_events' => true,
                'auto_notify_programs' => true,
                'auto_notify_classes' => true,
                'auto_notify_challenges' => true,
                'sender_name' => 'YOTA HUB',
                'reply_to_email' => null,
            ]);
        }

        return HubEmailSetting::firstOrCreate([], [
            'auto_notify_events' => true,
            'auto_notify_programs' => true,
            'auto_notify_classes' => true,
            'auto_notify_challenges' => true,
            'sender_name' => 'YOTA HUB',
            'reply_to_email' => null,
        ]);
    }

    public function shouldAutoNotify(string $kind): bool
    {
        $settings = $this->getSettings();

        return match ($kind) {
            'program' => (bool) $settings->auto_notify_programs,
            'class' => (bool) $settings->auto_notify_classes,
            'challenge' => (bool) $settings->auto_notify_challenges,
            default => (bool) $settings->auto_notify_events,
        };
    }

    public static function resolveKindFromCategory(?string $category): string
    {
        $cat = strtolower(trim((string) $category));
        if (str_contains($cat, 'kelas') || str_contains($cat, 'class') || str_contains($cat, 'edu') || str_contains($cat, 'kursus') || str_contains($cat, 'pelatihan')) {
            return 'class';
        }
        if (str_contains($cat, 'program')) {
            return 'program';
        }
        if (str_contains($cat, 'challenge') || str_contains($cat, 'lomba')) {
            return 'challenge';
        }

        return 'event';
    }

    /**
     * Dispatch automatic notification email when a new event, program, class, or challenge is published.
     *
     * @param  array{title: string, description?: string|null, category?: string|null, location?: string|null, starts_at?: string|null, cta_url?: string|null, cta_label?: string|null, actor_id?: string|null, actor_name?: string|null}  $data
     */
    public function notifyNewContent(string $kind, array $data): ?HubEmailCampaign
    {
        if (! Schema::hasTable('hub_email_campaigns') || ! $this->shouldAutoNotify($kind)) {
            return null;
        }

        $badge = match ($kind) {
            'program' => 'Program Baru',
            'class' => 'Kelas Baru',
            'challenge' => 'Challenge Baru',
            default => 'Event Baru',
        };

        $title = (string) ($data['title'] ?? 'Pembaruan YOTA HUB');
        $description = nl2br(e(Str::limit(strip_tags((string) ($data['description'] ?? 'Kegiatan baru telah dibuka di YOTA HUB. Segera daftar dan bergabung bersama komunitas SIYOTA.')), 500)));
        $metaLines = [];
        if (! empty($data['category'])) {
            $metaLines[] = '<strong>Kategori:</strong> '.e((string) $data['category']);
        }
        if (! empty($data['location'])) {
            $metaLines[] = '<strong>Lokasi / Format:</strong> '.e((string) $data['location']);
        }
        if (! empty($data['starts_at'])) {
            $metaLines[] = '<strong>Jadwal:</strong> '.e((string) $data['starts_at']);
        }

        $metaHtml = $metaLines !== []
            ? '<div style="margin-top:14px;padding:12px 14px;border-radius:10px;background-color:#F3F5F4;font-size:13px;line-height:1.6;">'.implode('<br>', $metaLines).'</div>'
            : '';

        $bodyHtml = "<p style=\"margin:0 0 12px 0;\">{$description}</p>{$metaHtml}";
        $hubUrl = rtrim((string) config('app.url', 'https://hub.siyota.or.id'), '/');
        $ctaUrl = (string) ($data['cta_url'] ?? $hubUrl.'/kegiatan');
        $ctaLabel = (string) ($data['cta_label'] ?? 'Lihat Detail & Daftar');

        $recipients = $this->resolveRecipients('all_users');
        if ($recipients->isEmpty()) {
            return null;
        }

        $campaign = HubEmailCampaign::create([
            'type' => "auto_{$kind}",
            'badge_label' => $badge,
            'subject' => "[{$badge}] {$title}",
            'body_html' => $bodyHtml,
            'target_audience' => 'all_users',
            'cta_label' => $ctaLabel,
            'cta_url' => $ctaUrl,
            'total_recipients' => $recipients->count(),
            'status' => 'sending',
            'created_by_user_id' => $data['actor_id'] ?? null,
            'created_by_name' => $data['actor_name'] ?? 'Sistem Otomatis',
        ]);

        dispatch(function () use ($campaign, $recipients): void {
            $this->processCampaign($campaign, $recipients);
        })->afterResponse();

        return $campaign;
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return Collection<int, array{email: string, name: string|null}>
     */
    public function resolveRecipients(string $audience, array $filter = []): Collection
    {
        if ($audience === 'custom_emails') {
            $raw = (string) ($filter['emails'] ?? '');
            $emails = collect(preg_split('/[\s,;]+/', $raw) ?: [])
                ->map(fn (string $e) => strtolower(trim($e)))
                ->filter(fn (string $e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)
                ->unique()
                ->values();

            return $emails->map(fn (string $email) => ['email' => $email, 'name' => null]);
        }

        $query = HubUser::query()
            ->with('preference')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->where(function ($q): void {
                $q->whereNull('account_status')->orWhere('account_status', 'active');
            });

        if ($audience === 'role' && ! empty($filter['role'])) {
            $query->where('role', $filter['role']);
        } elseif ($audience === 'region' && ! empty($filter['region'])) {
            $query->where('region', 'like', '%'.$filter['region'].'%');
        }

        return $query->get()
            ->filter(function (HubUser $u): bool {
                if (! filter_var($u->email, FILTER_VALIDATE_EMAIL)) {
                    return false;
                }
                $notif = $u->preference?->notification_settings ?? [];

                return ($notif['email'] ?? true) !== false;
            })
            ->unique(fn (HubUser $u) => strtolower($u->email))
            ->map(fn (HubUser $u) => [
                'email' => strtolower(trim($u->email)),
                'name' => $u->full_name,
            ])
            ->values();
    }

    /**
     * @param  Collection<int, array{email: string, name: string|null}>  $recipients
     */
    public function processCampaign(HubEmailCampaign $campaign, Collection $recipients): void
    {
        $settings = $this->getSettings();
        $sent = 0;
        $failed = 0;

        foreach ($recipients as $recipient) {
            $email = $recipient['email'];
            $name = $recipient['name'] ?? null;

            try {
                Mail::to($email)->send(new HubNotificationMail(
                    emailSubject: $campaign->subject,
                    badgeLabel: $campaign->badge_label ?: 'Info YOTA HUB',
                    bodyHtml: $campaign->body_html,
                    recipientName: $name,
                    ctaLabel: $campaign->cta_label,
                    ctaUrl: $campaign->cta_url,
                    replyToEmail: $settings->reply_to_email,
                    senderName: $settings->sender_name,
                ));

                HubEmailLog::create([
                    'campaign_id' => $campaign->id,
                    'recipient_email' => $email,
                    'recipient_name' => $name,
                    'subject' => $campaign->subject,
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
                $sent++;
            } catch (\Throwable $e) {
                HubEmailLog::create([
                    'campaign_id' => $campaign->id,
                    'recipient_email' => $email,
                    'recipient_name' => $name,
                    'subject' => $campaign->subject,
                    'status' => 'failed',
                    'error_message' => Str::limit($e->getMessage(), 500),
                    'sent_at' => now(),
                ]);
                $failed++;
            }
        }

        $status = match (true) {
            $failed === 0 => 'sent',
            $sent === 0 => 'failed',
            default => 'partial_failed',
        };

        $campaign->update([
            'sent_count' => $sent,
            'failed_count' => $failed,
            'status' => $status,
            'sent_at' => now(),
        ]);
    }
}
