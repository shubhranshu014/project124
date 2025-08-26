<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\DeviceService;

class VehicalController extends Controller
{
    /**
     * Helper: Determine vehicle status & duration
     */
    private $deviceService;

    public function __construct(DeviceService $deviceService)
    {
        $this->deviceService = $deviceService;
    }


    /**
     * Vehicle list
     */
    public function vehicleList(Request $request)
    {
        $vehicles = $this->deviceService->vehicalList();
        return  response()->json([
            'vehicles' => $vehicles,
        ]);
    }



    public function vehicalMap($vehicalNo)
    {
        return $this->deviceService->vehicalMap($vehicalNo);
    }

    public function matrixView()
    {
        return $this->deviceService->matrixView();
    }


    /**
     * Route playback for today
     */
    public function routePlayBack($imeiNo)
    {
        return $this->deviceService->routePlayBack($imeiNo);
    }

    /**
     * Stopage report for today
     */
    public function stopage($imeiNo)
    {
        return $this->deviceService->stopage($imeiNo);
    }

    /**
     * Overspeed report for today
     */
    public function overSpeed($imeiNo)
    {
       return $this->deviceService->overSpeed($imeiNo);
    }

    public function checkGeofence(Request $request, $imeiNo)
    {
        $request->validate([
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $lat = $request->input('latitude');
        $lng = $request->input('longitude');

        return response()->json($this->deviceService->checkGeofence($lat, $lng, $imeiNo));
    }

    public function sosAlert($imeiNo)
    {
        return $this->deviceService->sosAlert($imeiNo);
    }
}
