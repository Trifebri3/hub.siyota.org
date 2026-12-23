<?php

namespace App\Http\Controllers;

use App\Models\RegistrationApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JoinApplicationController extends Controller
{
    public function create(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Bergabung', [
            'applications' => $user
                ? RegistrationApplication::where('core_user_id', $user->core_user_id)
                    ->latest()
                    ->get()
                : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'application_type' => ['required', 'in:membership,volunteer'],
            'motivation' => ['required', 'string', 'min:10', 'max:2000'],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['string', 'max:60'],
        ]);

        RegistrationApplication::create([
            'core_user_id' => $user->core_user_id,
            'application_type' => $validated['application_type'],
            'motivation' => $validated['motivation'],
            'skills' => $validated['skills'] ?? [],
            'status' => 'submitted',
        ]);

        $label = $validated['application_type'] === 'volunteer' ? 'Volunteer' : 'Anggota YOTA';

        return back()->with('flash_success', "Pengajuan {$label} berhasil dikirim! Status seleksimu dapat dipantau di sini dan di Profil.");
    }
}
