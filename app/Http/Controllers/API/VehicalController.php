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
    public function vehicalList(Request $request)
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
}
