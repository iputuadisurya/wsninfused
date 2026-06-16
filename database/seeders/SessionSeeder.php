<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\Patient;
use App\Models\Session;
use App\Models\SessionReading;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SessionSeeder extends Seeder
{
    public function run(): void
    {
        $gateway = Device::where('type', 'gateway')->first();
        $nodes = Device::where('type', 'node')->get();
        $patients = Patient::all();

        if (!$gateway || $nodes->isEmpty() || $patients->isEmpty()) {
            return;
        }

        $startTime = now()->subMinutes(30);

        foreach ($nodes as $i => $node) {
            $patient = $patients[$i] ?? $patients->first();

            $session = Session::create([
                'patient_id' => $patient->id,
                'gateway_device_id' => $gateway->id,
                'node_device_id' => $node->id,
                'target_volume_ml' => 50,
                'total_infused_ml' => 0,
                'drop_factor' => 20,
                'status' => 'active',
                'started_at' => $startTime,
            ]);

            for ($j = 0; $j < 30; $j++) {
                $time = $startTime->copy()->addMinutes($j);
                $dpm = round(35 + sin($j * 0.3) * 10 + (rand(-5, 5)), 1);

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
}
