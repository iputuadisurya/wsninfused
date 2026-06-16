<?php

namespace App\Http\Controllers;

use App\Models\Session;
use Inertia\Inertia;

class SessionController extends Controller
{
    public function index()
    {
        $sessions = Session::with('patient', 'gatewayDevice', 'nodeDevice')
            ->withCount('readings', 'alarms')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return Inertia::render('Sessions/Index', [
            'sessions' => $sessions,
        ]);
    }

    public function show(Session $session)
    {
        $session->load('patient', 'gatewayDevice', 'nodeDevice', 'alarms.acknowledgedBy');

        $readings = $session->readings()
            ->orderBy('received_at', 'desc')
            ->limit(200)
            ->get();

        $chartData = $readings->reverse()->values()->map(function ($r) {
            return [
                'dpm' => (float) $r->drops_per_minute,
                'time' => $r->received_at->format('H:i:s'),
            ];
        });

        return Inertia::render('Sessions/Show', [
            'session' => $session,
            'chartData' => $chartData,
        ]);
    }

    public function endSession(Session $session)
    {
        if (in_array($session->status, ['active', 'alarm'])) {
            $session->update([
                'status' => 'completed',
                'ended_at' => now(),
            ]);
        }

        return redirect()->back()->with('success', 'Session ended successfully.');
    }
}
