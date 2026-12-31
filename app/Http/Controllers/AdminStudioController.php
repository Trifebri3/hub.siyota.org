<?php

namespace App\Http\Controllers;

use App\Models\HubBanner;
use App\Models\HubMission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class AdminStudioController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        abort_unless($user !== null && in_array($user->role, ['admin', 'super_admin', 'staff', 'executive_director'], true), 403);
    }

    public function index(Request $request): Response
    {
        $this->authorizeAdmin($request);

        return Inertia::render('AdminStudio', [
            'banners' => Schema::hasTable('hub_banners') ? HubBanner::orderBy('sort_order')->get() : [],
            'missions' => Schema::hasTable('hub_missions') ? HubMission::latest()->get() : [],
        ]);
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'badge' => ['nullable', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'cta_label' => ['required', 'string', 'max:60'],
            'cta_url' => ['required', 'string', 'max:300'],
            'is_active' => ['boolean'],
        ]);

        HubBanner::create([
            ...$validated,
            'sort_order' => HubBanner::count() + 1,
        ]);

        return back()->with('flash_success', 'Banner Beranda berhasil ditambahkan.');
    }

    public function toggleBanner(Request $request, HubBanner $banner): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('flash_success', 'Status banner diperbarui.');
    }

    public function destroyBanner(Request $request, HubBanner $banner): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $banner->delete();

        return back()->with('flash_success', 'Banner dihapus.');
    }

    public function storeMission(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'in:beranda,jelajah,siaga,komunitas'],
            'xp_reward' => ['required', 'integer', 'min:5', 'max:500'],
            'target_url' => ['required', 'string', 'max:200'],
        ]);

        HubMission::create([
            ...$validated,
            'is_active' => true,
        ]);

        return back()->with('flash_success', 'Misi baru berhasil dipublikasikan di Siaga Mission Studio.');
    }

    public function toggleMission(Request $request, HubMission $mission): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $mission->update(['is_active' => ! $mission->is_active]);

        return back()->with('flash_success', 'Status misi diperbarui.');
    }
}
