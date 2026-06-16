<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Session;
use App\Models\SessionReading;
use Carbon\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $activeSessions = Session::where('status', 'active')
            ->with('patient', 'gatewayDevice', 'nodeDevice')
            ->get();

        $activeCount = $activeSessions->count();

        $devices = Device::with('gateway')->get();

        $todayVolume = SessionReading::whereHas('session', function ($q) {
            $q->where('status', 'active');
        })->whereDate('received_at', today())->sum('calculated_volume_ml');

        $sessionReadings = $this->getSessionReadings($activeSessions);

        return Inertia::render('Dashboard', [
            'activeSessions' => $activeSessions,
            'activeCount' => $activeCount,
            'totalDevices' => $devices->count(),
            'devices' => $devices,
            'todayVolume' => round($todayVolume, 2),
            'sessionReadings' => $sessionReadings,
        ]);
    }

    public function data()
    {
        $activeSessions = Session::where('status', 'active')
            ->with('patient', 'gatewayDevice', 'nodeDevice')
            ->get();

        $activeCount = $activeSessions->count();

        $todayVolume = SessionReading::whereHas('session', function ($q) {
            $q->where('status', 'active');
        })->whereDate('received_at', today())->sum('calculated_volume_ml');

        $devices = Device::with('gateway')->get()->map(function ($device) {
            return [
                'id' => $device->id,
                'name' => $device->name,
                'type' => $device->type,
                'status' => $device->status,
                'last_ping_at' => $device->last_ping_at,
                'is_online' => $device->last_ping_at && Carbon::parse($device->last_ping_at)->diffInMinutes() < 5,
            ];
        });

        $sessionReadings = $this->getSessionReadings($activeSessions);

        return response()->json([
            'activeCount' => $activeCount,
            'todayVolume' => round($todayVolume, 2),
            'devices' => $devices,
            'sessionReadings' => $sessionReadings,
            'activeSessions' => $activeSessions,
        ]);
    }

    private function getSessionReadings($activeSessions)
    {
        return $activeSessions->mapWithKeys(function ($session) {
            $readings = SessionReading::where('infusion_session_id', $session->id)
                ->where('received_at', '>=', now()->subMinutes(30))
                ->orderBy('received_at')
                ->get(['drops_per_minute', 'received_at']);

            return [$session->id => $readings];
        });
    }
}
