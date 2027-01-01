<?php

namespace App\Console\Commands;

use App\Models\HubPublication;
use App\Models\HubUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SeedSamplePublicationsCommand extends Command
{
    protected $signature = 'hub:seed-sample-publications {--email=trifebriansah321@gmail.com}';

    protected $description = 'Buat contoh 1 artikel biasa (Non-Official) untuk akun HUB dan kirim ke antrean review OMC';

    public function handle(): int
    {
        $email = (string) $this->option('email');
        $user = HubUser::where('email', $email)->first();

        if (! $user) {
            $this->error("Akun HUB dengan email {$email} tidak ditemukan.");
            return self::FAILURE;
        }

        $title = 'Peran Pemuda dalam Membangun Ketahanan Iklim Berbasis Komunitas di Kawasan Hulu';
        $summary = 'Artikel opini dan refleksi komunitas mengenai kolaborasi anak muda, literasi kebencanaan, dan aksi pelestarian mata air dari akar rumput.';
        $content = '<p>Perubahan iklim tidak lagi menjadi isu yang jauh dari kehidupan sehari-hari masyarakat. Di berbagai wilayah hulu Jawa Barat, fluktuasi curah hujan ekstrem mulai berdampak langsung pada ketersediaan air bersih dan stabilitas lereng.</p>'
            . '<h2>Mengapa Aksi Komunitas Menjadi Kunci?</h2>'
            . '<p>Pendekatan berbasis komunitas memungkinkan warga lokal dan generasi muda menjadi garda terdepan dalam pemantauan lingkungan, edukasi mitigasi di sekolah, serta pemulihan tutupan vegetasi di sekitar sumber mata air.</p>'
            . '<blockquote>Ketahanan iklim bukan hanya tentang teknologi tinggi, melainkan tentang kepedulian kolektif yang bergerak konsisten dari tingkat desa.</blockquote>'
            . '<ul><li>Pemetaan titik rawan banjir dan longsor secara partisipatif bersama relawan lokal.</li><li>Integrasi edukasi kebencanaan kreatif untuk anak usia sekolah dasar.</li><li>Kolaborasi lintas sektor antara komunitas pemuda, pemerintah desa, dan akademisi.</li></ul>'
            . '<p>Melalui ekosistem YOTA HUB, setiap inisiatif kecil di tingkat tapak dapat terdokumentasi dan menjadi inspirasi bagi komunitas di daerah lain.</p>';

        $authorName = $user->full_name ?: ($user->email ?? 'Tri Febriansah');

        $pub = HubPublication::updateOrCreate(
            [
                'author_user_id' => (string) $user->id,
                'title' => $title,
            ],
            [
                'core_user_id' => $user->core_user_id,
                'author_name' => $authorName,
                'author_yota_id' => $user->yota_id,
                'kind' => 'artikel_umum',
                'is_official' => false,
                'source_type' => 'none',
                'source_id' => null,
                'source_title' => null,
                'summary' => $summary,
                'content' => $content,
                'status' => 'pending_review',
            ]
        );

        $publicUrl = rtrim((string) config('yota.apps.public', 'https://siyota.or.id'), '/');
        $syncKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');

        try {
            $resp = Http::timeout(10)
                ->withHeaders(['X-Ecosystem-Key' => $syncKey])
                ->post("{$publicUrl}/api/ecosystem/hub-publications", [
                    'hub_submission_id' => $pub->id,
                    'kind' => $pub->kind,
                    'title' => $pub->title,
                    'summary' => $pub->summary,
                    'content' => $pub->content,
                    'author_name' => $pub->author_name,
                    'co_authors' => [],
                    'source_ref' => null,
                    'banner_url' => $pub->banner_url,
                    'is_official' => false,
                ]);
            $this->info("Sinkron ke OMC ({$publicUrl}): HTTP {$resp->status()}");
        } catch (\Throwable $e) {
            $this->warn('Gagal kirim HTTP ke OMC: ' . $e->getMessage());
        }

        $this->info("Contoh artikel biasa untuk {$authorName} ({$user->email}) berhasil dibuat (ID #{$pub->id}).");

        return self::SUCCESS;
    }
}
