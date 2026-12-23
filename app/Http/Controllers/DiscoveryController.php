<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\HubUser;
use App\Models\QrScanLog;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DiscoveryController extends Controller
{
    public function scanQr(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:120'],
        ]);

        // Support either raw token or yota://connect/<token>
        $rawToken = preg_replace('#^yota://connect/#', '', trim($validated['qr_token']));

        $target = HubUser::where('qr_token', $rawToken)->first();

        if (! $target) {
            return back()->with('flash_error', 'QR YOTA ID tidak ditemukan atau tidak valid.');
        }

        if ($target->core_user_id === $user->core_user_id) {
            return back()->with('flash_error', 'Itu adalah QR YOTA ID milikmu sendiri.');
        }

        QrScanLog::create([
            'scanner_core_user_id' => $user->core_user_id,
            'scanned_core_user_id' => $target->core_user_id,
            'scanned_at' => now(),
        ]);

        Connection::firstOrCreate(
            [
                'requester_core_user_id' => $user->core_user_id,
                'addressee_core_user_id' => $target->core_user_id,
            ],
            [
                'source' => 'qr_scan',
                'status' => 'pending',
            ]
        );

        return back()->with('flash_success', "Permintaan koneksi terkirim ke {$target->full_name} ({$target->yota_id}).");
    }

    public function connect(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'target_core_user_id' => ['required', 'uuid'],
            'source' => ['nullable', 'in:qr_scan,nearby,event,community,direct'],
        ]);

        if ($validated['target_core_user_id'] === $user->core_user_id) {
            return back()->with('flash_error', 'Tidak dapat terhubung dengan akun sendiri.');
        }

        Connection::firstOrCreate(
            [
                'requester_core_user_id' => $user->core_user_id,
                'addressee_core_user_id' => $validated['target_core_user_id'],
            ],
            [
                'source' => $validated['source'] ?? 'nearby',
                'status' => 'pending',
            ]
        );

        return back()->with('flash_success', 'Permintaan koneksi berhasil dikirim.');
    }

    public function accept(Request $request, Connection $connection): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $connection->addressee_core_user_id === $user->core_user_id, 403);

        $connection->update(['status' => 'accepted']);

        return back()->with('flash_success', 'Koneksi diterima! Kalian sekarang saling terhubung.');
    }

    public function block(Request $request, Connection $connection): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user !== null && in_array($user->core_user_id, [$connection->requester_core_user_id, $connection->addressee_core_user_id], true),
            403
        );

        $connection->update(['status' => 'blocked']);

        return back()->with('flash_success', 'Akun tersebut telah diblokir.');
    }

    public function report(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'target_type' => ['required', 'in:user,message,community,event'],
            'target_id' => ['required', 'uuid'],
            'reason' => ['required', 'string', 'max:120'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        Report::create($validated + [
            'reporter_core_user_id' => $user->core_user_id,
            'status' => 'open',
        ]);

        return back()->with('flash_success', 'Laporan keamanan diterima oleh tim moderasi YOTA.');
    }
}
