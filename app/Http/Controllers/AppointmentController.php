<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Requests\StoreAppointmentRequest;

class AppointmentController extends Controller
{
    // 🔹 List appointments based on role
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return Appointment::with(['patient', 'doctor'])->get();
        }

        if ($user->isDoctor()) {
            return $user->doctorAppointments()->with('patient')->get();
        }

        return $user->patientAppointments()->with('doctor')->get();
    }

    // 🔹 Book appointment (PATIENT)
    public function store(StoreAppointmentRequest $request)
    {
        $user = $request->user();

        // 🔥 Only patients can book
        if (! $user->isPatient()) {
            return response()->json([
                'message' => 'Only patients can book appointments'
            ], 403);
        }

        // 🔥 Ensure selected user is a doctor
        $doctor = User::findOrFail($request->doctor_id);

        if (! $doctor->isDoctor()) {
            return response()->json([
                'message' => 'Selected user is not a doctor'
            ], 422);
        }

        // 🔥 Prevent double booking (same doctor + same time)
        $exists = Appointment::where('doctor_id', $doctor->id)
            ->where('appointment_time', $request->appointment_time)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'This time slot is already booked'
            ], 422);
        }

        // 🔥 Create appointment
        $appointment = Appointment::create([
            'patient_id' => $user->id,
            'doctor_id' => $doctor->id,
            'appointment_time' => $request->appointment_time,
            'notes' => $request->notes,
            'status' => 'pending',
        ]);

        return response()->json($appointment, 201);
    }

    // 🔹 Update appointment (DOCTOR / ADMIN)
    public function update(Request $request, Appointment $appointment)
    {
        $user = $request->user();

        // 🔥 Only doctor assigned OR admin
        if (! $user->isAdmin() && $appointment->doctor_id !== $user->id) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $request->validate([
            'status' => ['required', 'in:confirmed,cancelled,completed'],
        ]);

        $appointment->update([
            'status' => $request->status
        ]);

        return response()->json($appointment);
    }
}