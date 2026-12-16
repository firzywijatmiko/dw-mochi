<?php

namespace App\Services;

class LocationValidationService
{
    // Koordinat pusat (Ganti dengan koordinat kos kamu atau titik lokasi uji coba)
    //protected $officeLat = -7.772540348956686; 
    //protected $officeLng = 110.35613807281246;

    //protected $officeLat = -7.830265109507962;
    //protected $officeLng = 110.34049926851924;

    //protected $officeLat = -7.773030269905099;//dw mochi
    //protected $officeLng = 110.35588790098235;//dw mochi


    protected $officeLat = -7.9119866447222575; //ini rumah wildan
    protected $officeLng = 110.28604856188676; //ini rumah wildan

    protected $maxRadius = 10000; // Diperbesar jadi 10 km selama masa testing di kos

    public function isWithinRadius($lat, $lng)
    {

        $distance = $this->calculateHaversineDistance($lat, $lng, $this->officeLat, $this->officeLng);
        return $distance <= $this->maxRadius;
    }

    private function calculateHaversineDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // Radius bumi dalam meter

        $dLat = deg2rad($lat2 - $lat1); // Diperbaiki operator pengurangannya
        $dLon = deg2rad($lon2 - $lon1); // Diperbaiki operator pengurangannya

        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * asin(sqrt($a)); // Diperbaiki operator perkaliannya
        
        return $earthRadius * $c; // Diperbaiki operator perkaliannya (Jarak dalam meter)
    }
}