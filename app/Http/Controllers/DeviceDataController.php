<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Session;
use App\Models\SessionAlarm;
use App\Models\SessionReading;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DeviceDataController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'device_serial' => 'required|string|max:100',
            'drops_per_minute' => 'required|numeric|min:0|max:500',
            'session_id' => 'nullable|integer|exists:infusion_sessions,id',
            'recorded_at' => 'required|date',
        ]);

        $device = Device::where('serial_number', $validated['device_serial'])->first();

        if (!$device) {
            return response()->json(['error' => 'Unknown device'], 404);
        }

        if ($device->type !== 'node') {
            Log::warning('Data received from non-node device', ['device' => $device->serial_number]);
        }

        $session = null;
        if (!empty($validated['session_id'])) {
            $session = Session::find($validated['session_id']);
        }

        if (!$session || !$session->status === 'active') {
            $nodeDevice = $device;
            $gateway = $nodeDevice->gateway;
            if ($gateway) {
                $session = Session::where('gateway_device_id', $gateway->id)
                    ->where('status', 'active')
                    ->latest()
                    ->first();
            }
        }

        if (!$session) {
            $session = Session::whereHas('gatewayDevice.nodes', function ($q) use ($device) {
                $q->where('id', $device->id);
            })->where('status', 'active')->latest()->first();
        }

        if (!$session) {
            return response()->json(['error' => 'No active session found'], 404);
        }

        $dropFactor = $session->drop_factor;

        $calculatedVolumeMl = $dropFactor > 0
            ? round($validated['drops_per_minute'] / $dropFactor, 4)
            : 0;

        $reading = SessionReading::create([
            'infusion_session_id' => $session->id,
            'node_device_id' => $device->id,
            'drops_per_minute' => $validated['drops_per_minute'],
            'calculated_volume_ml' => $calculatedVolumeMl,
            'received_at' => $validated['recorded_at'],
        ]);

        $session->increment('total_infused_ml', $calculatedVolumeMl);
        $session->refresh();

        $device->update(['last_ping_at' => now()]);

        if ($session->total_infused_ml >= $session->target_volume_ml) {
            SessionAlarm::create([
                'infusion_session_id' => $session->id,
                'alarm_type' => 'volume_reached',
                'message' => "Target volume {$session->target_volume_ml}ml reached. Total infused: {$session->total_infused_ml}ml.",
            ]);

            $session->update(['status' => 'alarm']);
        }

        $dpm = $validated['drops_per_minute'];
        if ($dpm < 5 && $dpm > 0) {
            SessionAlarm::create([
                'infusion_session_id' => $session->id,
                'alarm_type' => 'rate_low',
                'message' => "Low drop rate detected: {$dpm} DPM.",
            ]);
        } elseif ($dpm > 150) {
            SessionAlarm::create([
                'infusion_session_id' => $session->id,
                'alarm_type' => 'rate_high',
                'message' => "High drop rate detected: {$dpm} DPM.",
            ]);
        } elseif ($dpm == 0) {
            SessionAlarm::create([
                'infusion_session_id' => $session->id,
                'alarm_type' => 'anomaly',
                'message' => "Zero drops detected. Possible occlusion or disconnection.",
            ]);
        }

        return response()->json([
            'success' => true,
            'reading_id' => $reading->id,
            'total_infused_ml' => $session->total_infused_ml,
        ], 201);
    }
}
