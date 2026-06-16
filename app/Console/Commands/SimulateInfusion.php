<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\Session;
use App\Models\SessionAlarm;
use App\Models\SessionReading;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SimulateInfusion extends Command
{
    protected $signature = 'inspire:simulate
        {--interval=5 : Seconds between readings}
        {--sessions=1 : Number of active sessions to simulate}';

    protected $description = 'Simulate infusion node data for demo';

    public function handle(): void
    {
        $interval = (int) $this->option('interval');
        $sessionCount = (int) $this->option('sessions');

        $nodes = Device::where('type', 'node')->where('status', 'active')->get();
        $sessions = Session::where('status', 'active')->latest()->limit($sessionCount)->get();

        if ($nodes->isEmpty()) {
            $this->error('No active node devices found. Run seeders first.');
            return;
        }

        if ($sessions->isEmpty()) {
            $this->error('No active sessions found. Create one via the Admission page first.');
            return;
        }

        $this->info("Simulating infusion data — {$nodes->count()} nodes, {$sessions->count()} sessions");
        $this->info("Interval: {$interval}s | Ctrl+C to stop");
        $this->newLine();

        $count = 0;

        while (true) {
            $nodes->each(function (Device $node) use ($interval, &$count) {
                $session = Session::where('node_device_id', $node->id)
                    ->where('status', 'active')
                    ->latest()
                    ->first();

                if (!$session) {
                    return;
                }

                if ($session->total_infused_ml >= $session->target_volume_ml) {
                    return;
                }

                $baseDpm = 35;
                $noise = rand(-8, 8);
                $dpm = max(0, $baseDpm + $noise);

                $volume = round($dpm / max(1, $session->drop_factor), 4);

                $now = now();

                SessionReading::create([
                    'infusion_session_id' => $session->id,
                    'node_device_id' => $node->id,
                    'drops_per_minute' => $dpm,
                    'calculated_volume_ml' => $volume,
                    'received_at' => $now,
                ]);

                $session->increment('total_infused_ml', $volume);
                $session->refresh();

                $node->update(['last_ping_at' => $now]);

                $this->line(sprintf(
                    ' [%s] Session #%d | %s | %4d DPM | %6.2f ml infused (%.1f%% of target)',
                    $now->format('H:i:s'),
                    $session->id,
                    str_pad($node->name, 8),
                    $dpm,
                    $session->total_infused_ml,
                    $session->target_volume_ml > 0
                        ? ($session->total_infused_ml / $session->target_volume_ml) * 100
                        : 0
                ));

                if ($session->total_infused_ml >= $session->target_volume_ml) {
                    $alreadyWarned = SessionAlarm::where('infusion_session_id', $session->id)
                        ->where('alarm_type', 'volume_reached')
                        ->exists();

                    if (!$alreadyWarned) {
                        SessionAlarm::create([
                            'infusion_session_id' => $session->id,
                            'alarm_type' => 'volume_reached',
                            'message' => "Target volume {$session->target_volume_ml}ml reached. Total infused: {$session->total_infused_ml}ml.",
                        ]);

                        $session->update(['status' => 'alarm']);

                        $this->warn("   ⚠ Session #{$session->id} — target volume reached!");
                    }
                }

                $dpmInt = (int) $dpm;
                if ($dpmInt === 0) {
                    SessionAlarm::create([
                        'infusion_session_id' => $session->id,
                        'alarm_type' => 'anomaly',
                        'message' => "Zero drops detected on {$node->name}.",
                    ]);
                } elseif ($dpmInt > 150) {
                    SessionAlarm::create([
                        'infusion_session_id' => $session->id,
                        'alarm_type' => 'rate_high',
                        'message' => "High drop rate: {$dpm} DPM on {$node->name}.",
                    ]);
                }
            });

            $count++;

            if ($count % 12 === 0) {
                $this->newLine();
                $this->info(" [status] {$count} cycles completed — " . Session::where('status', 'active')->count() . ' active sessions');
                $this->newLine();
            }

            sleep($interval);
        }
    }
}
