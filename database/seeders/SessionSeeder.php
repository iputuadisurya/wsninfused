<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\Patient;
use App\Models\Session;
use App\Models\SessionAlarm;
use App\Models\SessionReading;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SessionSeeder extends Seeder
{
    public function run(): void
    {
        $gateway = Device::where('type', 'gateway')->first();
        $nodes = Device::where('type', 'node')->get();
        $patient = Patient::first();

        if (!$gateway || $nodes->isEmpty() || !$patient) {
            return;
        }

        $session = Session::create([
            'patient_id' => $patient->id,
            'gateway_device_id' => $gateway->id,
            'node_device_id' => $nodes->first()->id,
            'target_volume_ml' => 500,
            'total_infused_ml' => 0,
            'drop_factor' => 20,
            'status' => 'active',
            'started_at' => now()->subMinutes(30),
        ]);

        $startTime = now()->subMinutes(30);
        for ($i = 0; $i < 30; $i++) {
            $time = $startTime->copy()->addMinutes($i);
            $dpm = round(35 + sin($i * 0.3) * 10 + (rand(-5, 5)), 1);
            $node = $nodes->random();

            SessionReading::create([
                'infusion_session_id' => $session->id,
                'node_device_id' => $node->id,
                'drops_per_minute' => $dpm,
                'calculated_volume_ml' => round($dpm / 20, 4),
                'received_at' => $time,
            ]);
        }

        $session->update([
            'total_infused_ml' => $session->readings()->sum('calculated_volume_ml'),
        ]);
    }
}
