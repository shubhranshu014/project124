<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MapDeviceDetails;
use App\Models\GpsData;
use Illuminate\Support\Carbon;

class VehicalController extends Controller
{
    /**
     * Helper: Determine vehicle status & duration
     */
    private function getVehicleStatus($imei)
    {
        $data = GpsData::where('IMEINumber', $imei)->latest()->first();

        if (!$data) {
            return null;
        }

        $ignition = (int) $data->ignitionStatus;
        $speed = (float) $data->speed;

        // Determine status
        $status = match (true) {
            $ignition === 1 && $speed === 0.0 => 'Idle',
            $ignition === 1 && $speed > 0     => 'Moving',
            $ignition === 0                   => 'Parking',
            default                           => 'Unknown',
        };

        // Find when this state started
        $startStateRecord = GpsData::where('IMEINumber', $imei)
            ->where('ignitionStatus', $ignition)
            ->when($status === 'Idle' || $status === 'Parking', fn($q) => $q->where('speed', 0))
            ->when($status === 'Moving', fn($q) => $q->where('speed', '>', 0))
            ->orderBy('created_at', 'asc')
            ->first();

        $startTime = $startStateRecord ? Carbon::parse($startStateRecord->created_at) : Carbon::parse($data->created_at);
        $now = Carbon::parse($data->created_at);
        $duration = $startTime->diffForHumans($now, [
            'parts' => 2,
            'join'  => true,
            'short' => true,
        ]);

        return [
            'latitude'       => $data->latitude,
            'longitude'      => $data->longitude,
            'speed'          => $speed,
            'ignitionStatus' => $ignition,
            'status'         => $status,
            'duration'       => $duration,
            'timestamp'      => $data->created_at->toDateTimeString(),
            'rawData'        => $data
        ];
    }

    /**
     * Vehicle list
     */
    public function vehicalList(Request $request)
    {
        $vehicles = MapDeviceDetails::with('barcodes')
            ->where('mapDevice_id', auth('api')->id())
            ->get();

        return response()->json($vehicles);
    }

    /**
     * Single vehicle map
     */
    public function vehicalMap($vehicalNo)
    {
        $statusData = $this->getVehicleStatus($vehicalNo);

        if (!$statusData) {
            return response()->json(['message' => 'Data not found for the provided vehicle number'], 404);
        }

        return response()->json($statusData);
    }

    /**
     * Matrix view for all vehicles
     */
    public function matrixView(Request $request)
    {
        $vehicles = MapDeviceDetails::with('barcodes')
            ->where('mapDevice_id', auth('sanctum')->id())
            ->get();

        $result = [];

        foreach ($vehicles as $vehicle) {
            if ($vehicle->barcodes->isEmpty()) {
                $result[] = [
                    'vehicle_registration_number' => $vehicle->vehicle_registration_number,
                    'message' => 'No barcodes found for this vehicle',
                ];
                continue;
            }

            foreach ($vehicle->barcodes as $barcode) {
                if (empty($barcode->IMEINO)) {
                    continue;
                }

                $statusData = $this->getVehicleStatus(trim($barcode->IMEINO));

                if (!$statusData) {
                    $result[] = [
                        'vehicle_registration_number' => $vehicle->vehicle_registration_number,
                        'imei' => $barcode->IMEINO,
                        'message' => 'No GPS data found for this IMEI',
                    ];
                    continue;
                }

                $result[] = array_merge([
                    'vehicle_registration_number' => $vehicle->vehicle_registration_number,
                    'imei' => $barcode->IMEINO,
                ], $statusData);
            }
        }

        return response()->json(['vehicles' => $result]);
    }

    /**
     * Route playback for today
     */
    public function routePlayBack($imeiNo)
    {
        $data = GpsData::where('IMEINumber', $imeiNo)
            ->whereDate('created_at', today())
            ->get(['latitude', 'longitude']);

        return response()->json($data);
    }

    /**
     * Stopage report for today
     */
    public function stopage($imeiNo)
    {
        $records = GpsData::where('IMEINumber', $imeiNo)
            ->whereDate('created_at', today())
            ->orderBy('created_at')
            ->get();

        $stoppages = [];
        $isStopped = false;
        $stopStart = null;
        $stopLat = null;
        $stopLng = null;

        foreach ($records as $record) {
            if ($record->speed == 0) {
                if (!$isStopped) {
                    $isStopped = true;
                    $stopStart = $record->created_at;
                    $stopLat = $record->latitude;
                    $stopLng = $record->longitude;
                }
            } elseif ($isStopped) {
                $stopEnd = $record->created_at;
                $duration = $stopEnd->diffInSeconds($stopStart);

                $stoppages[] = [
                    'start_time'      => $stopStart->toDateTimeString(),
                    'end_time'        => $stopEnd->toDateTimeString(),
                    'duration_seconds'=> $duration,
                    'duration_human'  => gmdate('H:i:s', $duration),
                    'latitude'        => $stopLat,
                    'longitude'       => $stopLng,
                ];

                $isStopped = false;
            }
        }

        if ($isStopped && $stopStart) {
            $stopEnd = now();
            $duration = $stopEnd->diffInSeconds($stopStart);

            $stoppages[] = [
                'start_time'      => $stopStart->toDateTimeString(),
                'end_time'        => $stopEnd->toDateTimeString(),
                'duration_seconds'=> $duration,
                'duration_human'  => gmdate('H:i:s', $duration),
                'latitude'        => $stopLat,
                'longitude'       => $stopLng,
            ];
        }

        return response()->json($stoppages);
    }

    /**
     * Overspeed report for today
     */
    public function overSpeed($imeiNo)
    {
        $overspeedLimit = 60; // can be made dynamic

        $data = GpsData::where('IMEINumber', $imeiNo)
            ->where('speed', '>', $overspeedLimit)
            ->whereBetween('created_at', [today(), now()])
            ->get(['latitude', 'longitude', 'speed', 'created_at']);

        return response()->json($data);
    }
}
