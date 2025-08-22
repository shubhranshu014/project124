<?php

namespace App\Repositories;

use App\Models\GpsData;

class DeviceRepo implements \App\InterFaces\DeviceInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct() {}

    public function vehicalList()
    {
        $vehicles = \App\Models\MapDeviceDetails::with('barcodes')
            ->where('mapDevice_id', auth('api')->id())
            ->get();
    }

    public function getCurrentData($vehicalNo)
    {
        $data = GpsData::select('id', 'latitude', 'longitude', 'speed', 'ignitionStatus', 'headDegree', 'mainsPowerStatus', 'created_at')
            ->where('IMEINumber', $vehicalNo)
            ->latest('created_at')
            ->first();
        return $data;
    }



    public function getPreviousDiffStateId($vehicalNo, $ignition, $speed, $status)
    {
        return GpsData::where('IMEINumber', $vehicalNo)
            ->where(function ($query) use ($ignition, $speed, $status) {
                $query->where('ignitionStatus', '!=', $ignition)
                    ->orWhere(function ($sub) use ($speed, $status) {
                        if ($status === 'Idle') {
                            $sub->where('speed', '!=', 0);
                        } elseif ($status === 'Moving') {
                            $sub->where('speed', 0);
                        } elseif ($status === 'Parking') {
                            $sub->where('speed', '>', 0);
                        }
                    });
            })
            ->orderByDesc('created_at')
            ->value('id');
    }

    /**
     * Get first record of current state after last state change
     */
    public function getStartStateRecord($vehicalNo, $prevDiffStateId = 0)
    {
        return GpsData::select('created_at')
            ->where('IMEINumber', $vehicalNo)
            ->where('id', '>', $prevDiffStateId)
            ->orderBy('created_at', 'asc')
            ->first();
    }



    public function getTodayTravelDistance($vehicalNo)
    {
        // Get today's records
        $records = GpsData::select('latitude', 'longitude', 'created_at')
            ->where('IMEINumber', $vehicalNo)
            ->whereDate('created_at', now()->toDateString())
            ->orderBy('created_at', 'asc')
            ->get();

        if ($records->count() < 2) {
            return 0; // Not enough data to calculate distance
        }

        $distance = 0;
        for ($i = 1; $i < $records->count(); $i++) {
            $lat1 = $records[$i - 1]->latitude;
            $lon1 = $records[$i - 1]->longitude;
            $lat2 = $records[$i]->latitude;
            $lon2 = $records[$i]->longitude;

            $distance += $this->haversineGreatCircleDistance($lat1, $lon1, $lat2, $lon2);
        }

        return round($distance, 2); // in KM
    }

    /**
     * Calculate Haversine Distance in KM
     */
    private function haversineGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371)
    {
        $latFrom = deg2rad($latitudeFrom);
        $lonFrom = deg2rad($longitudeFrom);
        $latTo = deg2rad($latitudeTo);
        $lonTo = deg2rad($longitudeTo);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return $angle * $earthRadius;
    }
}
