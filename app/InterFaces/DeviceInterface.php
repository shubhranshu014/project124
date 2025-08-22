<?php

namespace App\InterFaces;

interface DeviceInterface
{
    public function vehicalList();
    public function getCurrentData($vehicalNo);
    public function getPreviousDiffStateId($vehicalNo, $ignition, $speed, $status);
    public function getStartStateRecord($vehicalNo, $prevDiffStateId = 0);

     public function getTodayTravelDistance($imeiNo);

    // public function stopage($imeiNo);

    // public function overSpeed($imeiNo);
}
