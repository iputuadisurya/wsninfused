<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Patient;
use App\Models\Session;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdmissionController extends Controller
{
    public function index()
    {
        $activeNodeIds = Session::where('status', 'active')
            ->whereNotNull('node_device_id')
            ->pluck('node_device_id')
            ->toArray();

        $gateways = Device::where('type', 'gateway')
            ->where('status', 'active')
            ->with(['nodes' => function ($q) use ($activeNodeIds) {
                $q->where('status', 'active');
            }])
            ->get()
            ->map(function ($gateway) use ($activeNodeIds) {
                $gateway->nodes->each(function ($node) use ($activeNodeIds) {
                    $node->in_use = in_array($node->id, $activeNodeIds);
                });
                return $gateway;
            });

        return Inertia::render('Admission/Index', [
            'gateways' => $gateways,
        ]);
    }

    public function startSession(Request $request)
    {
        $validated = $request->validate([
            'patient_name' => 'required|string|max:255',
            'patient_mr_number' => 'nullable|string|max:50|unique:patients,mr_number',
            'patient_date_of_birth' => 'nullable|date',
            'patient_gender' => 'nullable|string|in:Male,Female',
            'patient_phone' => 'nullable|string|max:20',
            'gateway_device_id' => 'required|exists:devices,id',
            'node_device_id' => [
                'required',
                'exists:devices,id',
                function ($attribute, $value, $fail) {
                    if (Session::where('node_device_id', $value)->where('status', 'active')->exists()) {
                        $fail('This node is already assigned to an active session.');
                    }
                },
            ],
            'target_volume_ml' => 'required|numeric|min:1|max:999999',
            'drop_factor' => 'required|integer|min:1|max:100',
        ]);

        $year = now()->year;
        $count = Patient::whereYear('created_at', $year)->count() + 1;
        $mrNumber = $validated['patient_mr_number'] ?? "MR-{$year}-" . str_pad($count, 4, '0', STR_PAD_LEFT);

        $patient = Patient::create([
            'name' => $validated['patient_name'],
            'mr_number' => $mrNumber,
            'date_of_birth' => $validated['patient_date_of_birth'],
            'gender' => $validated['patient_gender'],
            'phone' => $validated['patient_phone'],
        ]);

        $session = Session::create([
            'patient_id' => $patient->id,
            'gateway_device_id' => $validated['gateway_device_id'],
            'node_device_id' => $validated['node_device_id'],
            'target_volume_ml' => $validated['target_volume_ml'],
            'drop_factor' => $validated['drop_factor'],
            'status' => 'active',
            'started_at' => now(),
            'total_infused_ml' => 0,
        ]);

        return redirect()->route('sessions.show', $session->id)
            ->with('success', 'Infusion session started successfully.');
    }
}
