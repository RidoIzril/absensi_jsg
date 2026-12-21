<?php

namespace App\Services;

use App\Models\User;
use InvalidArgumentException;

class FaceVerificationService
{
    private const DESCRIPTOR_LENGTH = 128;

    // Nilai awal untuk diuji dan dikalibrasi pada perangkat/kondisi nyata.
    private const STRONG_MATCH_THRESHOLD = 0.42;
    private const MAX_MATCH_THRESHOLD = 0.50;

    public function normalize(mixed $descriptor): array
    {
        if (is_string($descriptor)) {
            $descriptor = json_decode($descriptor, true);
        }

        if (!is_array($descriptor) || count($descriptor) !== self::DESCRIPTOR_LENGTH) {
            throw new InvalidArgumentException('Data wajah tidak valid. Silakan pindai ulang.');
        }

        $normalized = [];
        foreach ($descriptor as $value) {
            if (!is_numeric($value) || !is_finite((float) $value)) {
                throw new InvalidArgumentException('Data wajah tidak valid. Silakan pindai ulang.');
            }
            $normalized[] = (float) $value;
        }

        return $normalized;
    }

    public function distance(User $user, mixed $candidate): float
    {
        $stored = $user->face_descriptor;
        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }
        if (!is_array($stored) || count($stored) !== self::DESCRIPTOR_LENGTH) {
            throw new InvalidArgumentException('Data wajah karyawan belum valid. Hubungi HRD.');
        }

        $candidate = $this->normalize($candidate);
        $sum = 0.0;
        foreach ($candidate as $index => $value) {
            if (!isset($stored[$index]) || !is_numeric($stored[$index]) || !is_finite((float) $stored[$index])) {
                throw new InvalidArgumentException('Data wajah terdaftar tidak valid. Hubungi HRD.');
            }
            $difference = (float) $stored[$index] - $value;
            $sum += $difference * $difference;
        }

        return sqrt($sum);
    }

    public function verify(User $user, mixed $candidate): bool
    {
        return $this->distance($user, $candidate) <= self::MAX_MATCH_THRESHOLD;
    }

    public function requiresChallenge(float $distance): bool
    {
        return $distance > self::STRONG_MATCH_THRESHOLD
            && $distance <= self::MAX_MATCH_THRESHOLD;
    }

    public function isMatch(float $distance): bool
    {
        return $distance <= self::MAX_MATCH_THRESHOLD;
    }
}
