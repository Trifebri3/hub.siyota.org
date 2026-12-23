<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\UserJourneyItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function register(Request $request, Event $event): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        if ($event->capacity !== null) {
            $activeCount = EventRegistration::where('event_id', $event->id)
                ->whereIn('status', ['registered', 'confirmed', 'attended'])
                ->count();

            if ($activeCount >= $event->capacity) {
                return back()->with('flash_error', 'Maaf, kuota peserta untuk kegiatan ini sudah penuh.');
            }
        }

        EventRegistration::updateOrCreate(
            ['event_id' => $event->id, 'core_user_id' => $user->core_user_id],
            ['status' => 'registered']
        );

        return back()->with('flash_success', "Kamu berhasil terdaftar di {$event->title}.");
    }

    public function cancel(Request $request, Event $event): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        EventRegistration::where('event_id', $event->id)
            ->where('core_user_id', $user->core_user_id)
            ->update(['status' => 'cancelled']);

        return back()->with('flash_success', 'Pendaftaran kegiatan dibatalkan.');
    }

    public function checkIn(Request $request, Event $event): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $registration = EventRegistration::where('event_id', $event->id)
            ->where('core_user_id', $user->core_user_id)
            ->whereIn('status', ['registered', 'confirmed'])
            ->first();

        if (! $registration) {
            return back()->with('flash_error', 'Daftar terlebih dahulu sebelum melakukan presensi.');
        }

        $registration->update([
            'status' => 'attended',
            'checked_in_at' => now(),
        ]);

        UserJourneyItem::firstOrCreate(
            [
                'core_user_id' => $user->core_user_id,
                'source_app' => 'hub',
                'category' => 'event',
                'title' => "Mengikuti {$event->title}",
            ],
            [
                'description' => "Presensi tercatat di {$event->location_name}.",
                'occurred_at' => now(),
            ]
        );

        return back()->with('flash_success', 'Presensi berhasil! Kegiatan ditambahkan ke Perjalanan Saya.');
    }
}
