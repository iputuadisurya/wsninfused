<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Session;
use App\Models\SessionAlarm;
use App\Models\SessionReading;
use Carbon\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $devices = Device::with('gateway')->get();
        $nodeSlots = $this->buildNodeSlots();

        $activeCount = collect($nodeSlots)->filter(fn ($s) => $s['session'] !== null)->count();
        $todayVolume = SessionReading::whereHas('session', function ($q) {
            $q->whereIn('status', ['active', 'alarm']);
        })->whereDate('received_at', today())->sum('calculated_volume_ml');

        $recentAlarmIds = SessionAlarm::whereHas('session', function ($q) {
                $q->whereIn('status', ['active', 'alarm']);
            })
            ->where('created_at', '>=', now()->subMinutes(5))
            ->pluck('id')
            ->toArray();

        return Inertia::render('Dashboard', [
            'nodeSlots' => $nodeSlots,
            'activeCount' => $activeCount,
            'totalDevices' => $devices->count(),
            'devices' => $devices,
            'todayVolume' => round($todayVolume, 2),
            'recentAlarmIds' => $recentAlarmIds,
        ]);
    }

    public function data()
    {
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

        $nodeSlots = $this->buildNodeSlots();
        $activeCount = collect($nodeSlots)->filter(fn ($s) => $s['session'] !== null)->count();
        $todayVolume = SessionReading::whereHas('session', function ($q) {
            $q->whereIn('status', ['active', 'alarm']);
        })->whereDate('received_at', today())->sum('calculated_volume_ml');

        $recentAlarmIds = SessionAlarm::whereHas('session', function ($q) {
                $q->whereIn('status', ['active', 'alarm']);
            })
            ->where('created_at', '>=', now()->subMinutes(5))
            ->pluck('id')
            ->toArray();

        return response()->json([
            'nodeSlots' => $nodeSlots,
            'activeCount' => $activeCount,
            'todayVolume' => round($todayVolume, 2),
            'devices' => $devices,
            'recentAlarmIds' => $recentAlarmIds,
        ]);
    }

    private function buildNodeSlots(): array
    {
        $nodes = Device::where('type', 'node')->where('status', 'active')->get();
        $slots = [];

        foreach ($nodes as $node) {
            $session = Session::with('patient')
                ->where('node_device_id', $node->id)
                ->whereIn('status', ['active', 'alarm'])
                ->latest()
                ->first();

            $readings = collect();
            if ($session) {
                $readings = SessionReading::where('infusion_session_id', $session->id)
                    ->where('received_at', '>=', now()->subMinutes(30))
                    ->orderBy('received_at')
                    ->get(['drops_per_minute', 'received_at']);
            }

            $slots[] = [
                'node' => [
                    'id' => $node->id,
                    'name' => $node->name,
                    'is_online' => $node->last_ping_at && Carbon::parse($node->last_ping_at)->diffInMinutes() < 5,
                ],
                'session' => $session ? [
                    'id' => $session->id,
                    'patient' => $session->patient ? ['name' => $session->patient->name] : null,
                    'target_volume_ml' => (float) $session->target_volume_ml,
                    'total_infused_ml' => (float) $session->total_infused_ml,
                    'status' => $session->status,
                ] : null,
                'readings' => $readings,
            ];
        }

        return $slots;
    }
}
