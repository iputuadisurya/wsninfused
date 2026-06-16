<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PatientController extends Controller
{
    public function index()
    {
        $patients = Patient::withCount('sessions')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return Inertia::render('Patients/Index', [
            'patients' => $patients,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'mr_number' => 'nullable|string|max:50|unique:patients,mr_number',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string|in:Male,Female',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        if (empty($validated['mr_number'])) {
            $year = now()->year;
            $count = Patient::whereYear('created_at', $year)->count() + 1;
            $validated['mr_number'] = "MR-{$year}-" . str_pad($count, 4, '0', STR_PAD_LEFT);
        }

        Patient::create($validated);

        return redirect()->back()->with('success', 'Patient created successfully.');
    }

    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'mr_number' => 'nullable|string|max:50|unique:patients,mr_number,' . $patient->id,
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string|in:Male,Female',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $patient->update($validated);

        return redirect()->back()->with('success', 'Patient updated successfully.');
    }

    public function destroy(Patient $patient)
    {
        $patient->delete();

        return redirect()->back()->with('success', 'Patient deleted successfully.');
    }
}
