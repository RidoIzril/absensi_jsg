<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FaceVerificationService;
use App\Services\LivenessChallengeService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class FaceController extends Controller
{
    public function registerEmployee(User $employee)
    {
        $this->ensureEmployee($employee);
        return view('face.register-employee', [
            'employee' => $employee,
            'hasFace' => is_array($employee->face_descriptor),
        ]);
    }

    public function storeEmployee(Request $request, User $employee, FaceVerificationService $face)
    {
        $this->ensureEmployee($employee);
        $data = $request->validate([
            'descriptor' => ['required', 'string', 'max:12000'],
            'biometric_consent' => ['accepted'],
        ], [
            'biometric_consent.accepted' => 'Pastikan karyawan sudah memberikan persetujuan pendaftaran biometrik.',
        ]);

        try {
            $descriptor = $face->normalize($data['descriptor']);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['face' => $exception->getMessage()])->withInput();
        }

        $employee->forceFill([
            'face_descriptor' => $descriptor,
            'face_registered_at' => now(),
            'face_consent_at' => now(),
        ])->save();

        return redirect()->route('employees.edit', $employee)
            ->with('success', 'Data wajah ' . $employee->name . ' berhasil didaftarkan.');
    }

    public function destroyEmployee(User $employee)
    {
        $this->ensureEmployee($employee);
        $employee->forceFill([
            'face_descriptor' => null,
            'face_registered_at' => null,
            'face_consent_at' => null,
        ])->save();

        return redirect()->route('employees.edit', $employee)
            ->with('success', 'Data wajah karyawan berhasil dihapus. Karyawan perlu didaftarkan ulang sebelum absensi.');
    }

    public function scan(string $mode)
    {
        abort_unless(in_array($mode, ['check-in', 'check-out'], true), 404);
        $user = auth()->user();
        if (!is_array($user->face_descriptor) && !is_string($user->face_descriptor)) {
            return redirect()->route('dashboard')->withErrors([
                'face' => 'Data wajah belum didaftarkan HRD. Silakan hubungi HRD.',
            ]);
        }
        return view('face.scan', compact('mode'));
    }

    public function evaluate(Request $request, string $mode, FaceVerificationService $face)
    {
        abort_unless(in_array($mode, ['check-in', 'check-out'], true), 404);
        $data = $request->validate(['descriptor' => ['required', 'string', 'max:12000']]);

        try {
            $distance = $face->distance($request->user(), $data['descriptor']);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        if (!$face->isMatch($distance)) {
            return response()->json([
                'matched' => false,
                'message' => 'Wajah tidak cocok dengan data yang terdaftar. Posisikan wajah dan coba kembali.',
            ], 422);
        }

        return response()->json([
            'matched' => true,
            'requires_challenge' => $face->requiresChallenge($distance),
        ]);
    }

    public function createLivenessChallenge(Request $request, string $mode, LivenessChallengeService $liveness)
    {
        abort_unless(in_array($mode, ['check-in', 'check-out'], true), 404);
        $user = $request->user();
        if (!$user->face_descriptor) {
            return response()->json(['message' => 'Data wajah belum didaftarkan.'], 422);
        }
        return response()->json($liveness->create((int) $user->id, $mode));
    }

    private function ensureEmployee(User $employee): void
    {
        abort_unless($employee->role === 'karyawan', 404);
    }
}
