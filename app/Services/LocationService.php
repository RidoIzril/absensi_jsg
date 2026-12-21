<?php
namespace App\Services;

use App\Models\OfficeSetting;

class LocationService
{
    public function distanceInMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return 2 * $earthRadius * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function validate(float $latitude, float $longitude): array
    {
        $office = OfficeSetting::query()->first();
        if (!$office) return ['valid'=>false, 'message'=>'Lokasi kantor belum diatur oleh Admin.'];
        $distance = $this->distanceInMeters($latitude, $longitude, (float)$office->latitude, (float)$office->longitude);
        return [
            'valid' => $distance <= $office->radius_meters,
            'distance' => (int) round($distance),
            'radius' => $office->radius_meters,
            'message' => $distance <= $office->radius_meters
                ? 'Lokasi sesuai dengan radius kantor.'
                : 'Anda berada di luar radius kantor ('.round($distance).' meter).'
        ];
    }
}
