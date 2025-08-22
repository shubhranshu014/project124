<?php

namespace App\Services;

use App\InterFaces\DeviceInterface;
use Illuminate\Support\Carbon;

class DeviceService
{
    /**
     * Create a new class instance.
     */
    private $deviceInterface;
    public function __construct(DeviceInterface $deviceInterface)
    {
        $this->deviceInterface = $deviceInterface;
    }

    public function vehicalList()
    {
        $this->deviceInterface->vehicalList();
    }

    public function vehicalMap($vehicalNo)
    {
        $currentStatus = $this->deviceInterface->getCurrentData($vehicalNo);
        if (!$currentStatus) {
            return response()->json(['message' => 'Data not found for the provided vehicle number'], 404);
        }

        $ignition = (int) $currentStatus->ignitionStatus;
        $speed = (float) $currentStatus->speed;

        // Determine current status
        if ($ignition === 1 && $speed === 0.0) {
            $status = 'Idle';
        } elseif ($ignition === 1 && $speed > 0) {
            $status = 'Moving';
        } elseif ($ignition === 0) {
            $status = 'Parking';
        } else {
            $status = 'Unknown';
        }

        $prevDiffStateId = $this->deviceInterface->getPreviousDiffStateId($vehicalNo, $ignition, $speed, $status);
        $startStateRecord = $this->deviceInterface->getStartStateRecord($vehicalNo, $prevDiffStateId ?? 0);

        $startTime = $startStateRecord ? Carbon::parse($startStateRecord->created_at) : Carbon::parse($currentStatus->created_at);
        $now = Carbon::parse($currentStatus->created_at);

        $duration = $startTime->diffForHumans($now, [
            'parts' => 2,
            'join' => true,
            'short' => true,
        ]);

        // ✅ Get today's travel distance
        $todayTravel = $this->deviceInterface->getTodayTravelDistance($vehicalNo);

        return response()->json([
            'latitude' => $currentStatus->latitude,
            'longitude' => $currentStatus->longitude,
            'speed' => $speed,
            'ignitionStatus' => $ignition,
            'status' => $status,
            'headDegree' => $currentStatus->headDegree,
            'mainsPowerStatus' => $currentStatus->mainsPowerStatus,
            'duration' => $duration,
            'todayTravelKm' => $todayTravel, // <-- total distance traveled today
        ]);
    }
}
