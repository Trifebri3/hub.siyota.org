<?php

namespace App\Http\Controllers;

use App\Models\HubMission;
use App\Models\HubMissionCompletion;
use App\Models\SiagaCheckin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class SiagaController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = now()->toDateString();

        $todayCheckin = null;
        $history = collect();

        if ($user && Schema::hasTable('siaga_checkins')) {
            $todayCheckin = SiagaCheckin::where('hub_user_id', $user->id)
                ->where('checkin_date', $today)
                ->first();

            $history = SiagaCheckin::where('hub_user_id', $user->id)
                ->orderByDesc('checkin_date')
                ->limit(7)
                ->get()
                ->map(fn (SiagaCheckin $c) => [
                    'date' => $c->checkin_date->format('d M Y'),
                    'status' => $c->status,
                    'quiz_score' => $c->quiz_score,
                ]);
        }

        $missions = Schema::hasTable('hub_missions')
            ? HubMission::where('is_active', true)->where('category', 'siaga')->get()
            : collect();

        return Inertia::render('Siaga', [
            'todayCheckin' => $todayCheckin,
            'history' => $history,
            'siagaMissions' => $missions,
            'defaultBagItems' => [
                'Air minum 2 liter & makanan tahan lama 3 hari',
                'Senter LED + baterai cadangan & powerbank penuh',
                'Salinan dokumen penting dalam map kedap air',
                'Peluit darurat, masker, dan jas hujan lipat',
                'Uang tunai secukupnya & daftar kontak darurat',
            ],
            'defaultP3kItems' => [
                'Perban steril, plester luka, dan kain kasa',
                'Cairan antiseptik (povidone iodine / alkohol swab)',
                'Obat pribadi rutin & pereda nyeri/demam',
                'Sarung tangan medis sekali pakai & gunting kecil',
            ],
        ]);
    }

    public function storeCheckin(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('auth.login');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:sudah,belum,perlu_bantuan'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $today = now()->toDateString();

        SiagaCheckin::updateOrCreate(
            ['hub_user_id' => $user->id, 'checkin_date' => $today],
            [
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]
        );

        // Tandai misi cek harian selesai jika ada
        if (Schema::hasTable('hub_missions') && Schema::hasTable('hub_mission_completions')) {
            $mission = HubMission::where('category', 'siaga')->where('is_active', true)->first();
            if ($mission) {
                HubMissionCompletion::firstOrCreate([
                    'hub_user_id' => $user->id,
                    'mission_id' => $mission->id,
                    'completed_date' => $today,
                ]);
            }
        }

        $msg = $validated['status'] === 'perlu_bantuan'
            ? 'Status Siaga tercatat: Perlu Bantuan. Tim koordinasi dapat melihat permintaan bantuan Anda.'
            : 'Cek harian Siaga hari ini berhasil dicatat.';

        return back()->with('flash_success', $msg);
    }

    public function saveChecklist(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('auth.login');
        }

        $validated = $request->validate([
            'bag_checklist' => ['nullable', 'array'],
            'p3k_checklist' => ['nullable', 'array'],
            'home_plan_private' => ['nullable', 'array'],
        ]);

        $today = now()->toDateString();

        $checkin = SiagaCheckin::firstOrCreate(
            ['hub_user_id' => $user->id, 'checkin_date' => $today],
            ['status' => 'sudah']
        );

        $checkin->update([
            'bag_checklist' => $validated['bag_checklist'] ?? $checkin->bag_checklist,
            'p3k_checklist' => $validated['p3k_checklist'] ?? $checkin->p3k_checklist,
            'home_plan_private' => $validated['home_plan_private'] ?? $checkin->home_plan_private,
        ]);

        return back()->with('flash_success', 'Perlengkapan Siaga & Rencana Rumah (Privat) berhasil disimpan.');
    }

    public function submitQuiz(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('auth.login');
        }

        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $today = now()->toDateString();
        $checkin = SiagaCheckin::firstOrCreate(
            ['hub_user_id' => $user->id, 'checkin_date' => $today],
            ['status' => 'sudah']
        );
        $checkin->update(['quiz_score' => $validated['score']]);

        return back()->with('flash_success', "Quiz Siaga selesai dengan skor {$validated['score']}/100.");
    }
}
