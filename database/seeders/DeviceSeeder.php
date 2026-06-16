<?php

namespace Database\Seeders;

use App\Models\Device;
use Illuminate\Database\Seeder;

class DeviceSeeder extends Seeder
{
    public function run(): void
    {
        $gateway = Device::create([
            'name' => 'Gateway-01',
            'serial_number' => 'ESP32C6-GW-001',
            'type' => 'gateway',
            'status' => 'active',
            'api_token' => 'gw-token-001',
            'last_ping_at' => now()->subMinute(),
        ]);

        Device::create([
            'name' => 'Node-A',
            'serial_number' => 'ESP32-NODE-A1',
            'type' => 'node',
            'gateway_id' => $gateway->id,
            'status' => 'active',
            'last_ping_at' => now()->subMinute(),
        ]);

        Device::create([
            'name' => 'Node-B',
            'serial_number' => 'ESP32-NODE-B2',
            'type' => 'node',
            'gateway_id' => $gateway->id,
            'status' => 'active',
            'last_ping_at' => now()->subSeconds(30),
        ]);

        Device::create([
            'name' => 'Node-C',
            'serial_number' => 'ESP32-NODE-C3',
            'type' => 'node',
            'gateway_id' => $gateway->id,
            'status' => 'active',
            'last_ping_at' => now()->subSeconds(45),
        ]);
    }
}
